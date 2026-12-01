<?php
require_once __DIR__ . '/../includes/auth.php';
require_role(['siswa']);
$labs = rows("SELECT * FROM lab_komputer WHERE status<>'Perbaikan' ORDER BY nama_lab");
$barang = rows('SELECT * FROM barang_sarpras WHERE jumlah_stok>0 ORDER BY nama_barang');
$f = ['jenis' => isset($_GET['barang']) ? 'barang' : 'lab', 'lab' => (int)($_GET['lab'] ?? 0), 'tgl' => '', 'kembali' => '', 'mulai' => '', 'selesai' => '', 'alasan' => '',
      'items' => [['id' => (int)($_GET['barang'] ?? 0), 'jml' => 1]]];
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_check();
    $f = ['jenis' => $_POST['jenis'] ?? '', 'lab' => (int)($_POST['lab'] ?? 0), 'tgl' => $_POST['tgl_pinjam'] ?? '', 'kembali' => $_POST['tgl_kembali'] ?? '',
          'mulai' => $_POST['jam_mulai'] ?? '', 'selesai' => $_POST['jam_selesai'] ?? '', 'alasan' => trim($_POST['alasan'] ?? ''), 'items' => []];
    foreach ((array)($_POST['barang'] ?? []) as $i => $bid) $f['items'][] = ['id' => (int)$bid, 'jml' => $_POST['jumlah'][$i] ?? ''];
    $errs = [];
    if (!in_array($f['jenis'], ['lab', 'barang'], true)) $errs[] = 'Pilih jenis peminjaman (laboratorium atau barang).';
    if (!valid_date($f['tgl']) || $f['tgl'] < date('Y-m-d')) $errs[] = 'Tanggal peminjaman tidak valid atau sudah lewat.';
    if ($f['jenis'] === 'lab') $f['kembali'] = $f['tgl'];
    if (!valid_date($f['kembali']) || $f['kembali'] < $f['tgl']) $errs[] = 'Tanggal rencana kembali tidak boleh sebelum tanggal pinjam.';
    if (!valid_time($f['mulai']) || !valid_time($f['selesai'])) $errs[] = 'Jam mulai dan jam selesai wajib diisi dengan benar.';
    elseif ($f['kembali'] === $f['tgl'] && $f['mulai'] >= $f['selesai']) $errs[] = 'Jam selesai harus setelah jam mulai.';
    if (mb_strlen($f['alasan']) < 5 || mb_strlen($f['alasan']) > 255) $errs[] = 'Keperluan peminjaman wajib diisi (5-255 karakter).';
    $items = [];
    if (!$errs && $f['jenis'] === 'lab') {
        $l = row('SELECT * FROM lab_komputer WHERE id_lab=?', [$f['lab']]);
        if (!$l) $errs[] = 'Laboratorium tidak ditemukan.';
        elseif ($l['status'] === 'Perbaikan') $errs[] = 'Laboratorium sedang dalam perbaikan.';
        elseif (cek_bentrok_lab($f['lab'], $f['tgl'], $f['mulai'], $f['selesai'], ['Pending', 'Approved'])) $errs[] = 'Jadwal bentrok: lab sudah dipesan pada tanggal dan jam tersebut. Pilih jam lain.';
    }
    if (!$errs && $f['jenis'] === 'barang') {
        if (!$f['items']) $errs[] = 'Pilih minimal satu barang.';
        foreach ($f['items'] as $it) {
            $b = row('SELECT * FROM barang_sarpras WHERE id_barang=?', [$it['id']]);
            $j = filter_var($it['jml'], FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]);
            if (!$b) { $errs[] = 'Barang tidak ditemukan.'; continue; }
            if ($j === false) { $errs[] = 'Jumlah "' . $b['nama_barang'] . '" harus bilangan bulat positif.'; continue; }
            if (isset($items[$b['id_barang']])) { $errs[] = 'Barang "' . $b['nama_barang'] . '" dipilih lebih dari sekali.'; continue; }
            if ($j > (int)$b['jumlah_stok']) { $errs[] = 'Jumlah "' . $b['nama_barang'] . '" melebihi stok tersedia (' . $b['jumlah_stok'] . ').'; continue; }
            $items[$b['id_barang']] = $j;
        }
    }
    if (!$errs) {
        $db->begin_transaction();
        try {
            q('INSERT INTO peminjaman (id_user,id_lab,tgl_pinjam,tgl_rencana_kembali,jam_mulai,jam_selesai,alasan_pinjam,status_pengajuan) VALUES (?,?,?,?,?,?,?,?)',
              [user()['id'], $f['jenis'] === 'lab' ? $f['lab'] : null, $f['tgl'], $f['kembali'], $f['mulai'] . ':00', $f['selesai'] . ':00', $f['alasan'], 'Pending']);
            $pid = $db->insert_id;
            foreach ($items as $bid => $j) q('INSERT INTO detail_peminjaman (id_peminjaman,id_barang,jumlah) VALUES (?,?,?)', [$pid, (int)$bid, $j]);
            $db->commit();
            flash('success', 'Pengajuan terkirim dengan status Menunggu persetujuan.');
            redirect('siswa/riwayat.php');
        } catch (Throwable $ex) { $db->rollback(); $errs[] = 'Gagal menyimpan pengajuan. Coba lagi.'; }
    }
    if ($errs) foreach ($errs as $er) flash('error', $er);
}
if (!$f['items']) $f['items'] = [['id' => 0, 'jml' => 1]];
$pageTitle = 'Ajukan Peminjaman'; include __DIR__ . '/../includes/header.php';
?>
<div class="card narrow"><h3>Formulir Pengajuan</h3>
<form method="post" data-validate novalidate id="formAjukan"><?= csrf_field() ?>
  <div class="radios"><label><input type="radio" name="jenis" value="lab" <?= $f['jenis'] === 'lab' ? 'checked' : '' ?>> Laboratorium</label>
    <label><input type="radio" name="jenis" value="barang" <?= $f['jenis'] === 'barang' ? 'checked' : '' ?>> Barang Sarpras</label></div>
  <div data-show="lab"><label>Laboratorium
    <select name="lab"><option value="0">-- Pilih laboratorium --</option>
    <?php foreach ($labs as $l): ?><option value="<?= (int)$l['id_lab'] ?>" <?= $f['lab'] === (int)$l['id_lab'] ? 'selected' : '' ?>><?= e($l['nama_lab']) ?> (kapasitas <?= (int)$l['kapasitas'] ?>)</option><?php endforeach; ?></select></label></div>
  <div data-show="barang"><div id="itemRows">
    <?php foreach ($f['items'] as $it): ?><div class="item-row">
      <select name="barang[]"><option value="0">-- Pilih barang --</option>
      <?php foreach ($barang as $b): ?><option value="<?= (int)$b['id_barang'] ?>" <?= $it['id'] === (int)$b['id_barang'] ? 'selected' : '' ?>><?= e($b['nama_barang']) ?> (stok <?= (int)$b['jumlah_stok'] ?>)</option><?php endforeach; ?></select>
      <input type="number" name="jumlah[]" min="1" step="1" value="<?= e($it['jml']) ?>" aria-label="Jumlah">
      <button type="button" class="btn btn-ghost btn-sm" data-remove-row><?= icon('x') ?></button></div><?php endforeach; ?>
    </div><button type="button" class="btn btn-ghost btn-sm" id="addRow"><?= icon('plus') ?> Tambah barang</button></div>
  <div class="row2"><label>Tanggal pinjam<input type="date" name="tgl_pinjam" min="<?= date('Y-m-d') ?>" value="<?= e($f['tgl']) ?>" required></label>
    <label data-show="barang">Rencana kembali<input type="date" name="tgl_kembali" min="<?= date('Y-m-d') ?>" value="<?= e($f['kembali']) ?>"></label></div>
  <div class="row2"><label>Jam mulai<input type="time" name="jam_mulai" value="<?= e($f['mulai']) ?>" required></label>
    <label>Jam selesai<input type="time" name="jam_selesai" value="<?= e($f['selesai']) ?>" required></label></div>
  <label>Keperluan / alasan<textarea name="alasan" rows="3" maxlength="255" required><?= e($f['alasan']) ?></textarea></label>
  <button class="btn btn-primary" type="submit">Kirim Pengajuan</button>
</form></div>
<?php include __DIR__ . '/../includes/footer.php'; ?>
