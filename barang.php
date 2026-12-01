<?php
require_once __DIR__ . '/../includes/auth.php';
require_role(['admin', 'petugas']);
$tipe = ($_GET['tipe'] ?? $_POST['tipe'] ?? 'barang') === 'lab' ? 'lab' : 'barang';
$kondisiOpt = ['baik' => 'Baik', 'rusak' => 'Rusak', 'perlu_perbaikan' => 'Perlu perbaikan'];
$statusLab = ['Tersedia', 'Dipakai', 'Perbaikan'];
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_check();
    $aksi = $_POST['aksi'] ?? ''; $id = (int)($_POST['id'] ?? 0); $back = 'admin/barang.php?tipe=' . $tipe;
    if ($aksi === 'hapus') {
        if ($tipe === 'barang') {
            if (val('SELECT COUNT(*) FROM detail_peminjaman WHERE id_barang=?', [$id])) flash('error', 'Barang memiliki riwayat transaksi sehingga tidak dapat dihapus.');
            else { q('DELETE FROM barang_sarpras WHERE id_barang=?', [$id]); flash('success', 'Barang berhasil dihapus.'); }
        } else {
            if (val('SELECT COUNT(*) FROM peminjaman WHERE id_lab=?', [$id])) flash('error', 'Laboratorium memiliki riwayat peminjaman sehingga tidak dapat dihapus.');
            else { q('DELETE FROM lab_komputer WHERE id_lab=?', [$id]); flash('success', 'Laboratorium berhasil dihapus.'); }
        }
        redirect($back);
    }
    $nama = trim($_POST['nama'] ?? ''); $ket = trim($_POST['keterangan'] ?? ''); $errs = [];
    if (mb_strlen($nama) < 2 || mb_strlen($nama) > 100) $errs[] = 'Nama harus 2-100 karakter.';
    if (mb_strlen($ket) > 255) $errs[] = 'Keterangan maksimal 255 karakter.';
    if ($tipe === 'barang') {
        $kat = trim($_POST['kategori'] ?? '');
        $stok = filter_var($_POST['stok'] ?? '', FILTER_VALIDATE_INT, ['options' => ['min_range' => 0]]);
        $rusak = filter_var($_POST['rusak'] ?? '0', FILTER_VALIDATE_INT, ['options' => ['min_range' => 0]]);
        $kond = $_POST['kondisi'] ?? '';
        if (mb_strlen($kat) < 2 || mb_strlen($kat) > 50) $errs[] = 'Kategori harus 2-50 karakter.';
        if ($stok === false) $errs[] = 'Stok harus bilangan bulat 0 atau lebih.';
        if ($rusak === false) $errs[] = 'Jumlah rusak harus bilangan bulat 0 atau lebih.';
        if (!isset($kondisiOpt[$kond])) $errs[] = 'Kondisi tidak valid.';
        if ($errs) { flash('error', implode(' ', $errs)); redirect($back . ($id ? '&edit=' . $id : '')); }
        if ($aksi === 'tambah') q('INSERT INTO barang_sarpras (nama_barang,kategori,jumlah_stok,jumlah_rusak,kondisi_awal,keterangan) VALUES (?,?,?,?,?,?)', [$nama, $kat, $stok, $rusak, $kond, $ket]);
        else q('UPDATE barang_sarpras SET nama_barang=?,kategori=?,jumlah_stok=?,jumlah_rusak=?,kondisi_awal=?,keterangan=? WHERE id_barang=?', [$nama, $kat, $stok, $rusak, $kond, $ket, $id]);
    } else {
        $kap = filter_var($_POST['kapasitas'] ?? '', FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]);
        $stt = $_POST['status'] ?? '';
        if ($kap === false) $errs[] = 'Kapasitas harus bilangan bulat positif.';
        if (!in_array($stt, $statusLab, true)) $errs[] = 'Status tidak valid.';
        if ($errs) { flash('error', implode(' ', $errs)); redirect($back . ($id ? '&edit=' . $id : '')); }
        if ($aksi === 'tambah') q('INSERT INTO lab_komputer (nama_lab,kapasitas,status,keterangan) VALUES (?,?,?,?)', [$nama, $kap, $stt, $ket]);
        else q('UPDATE lab_komputer SET nama_lab=?,kapasitas=?,status=?,keterangan=? WHERE id_lab=?', [$nama, $kap, $stt, $ket, $id]);
    }
    flash('success', $aksi === 'tambah' ? 'Data berhasil ditambahkan.' : 'Data berhasil diperbarui.');
    redirect($back);
}
$qs = trim($_GET['q'] ?? ''); $fk = $_GET['kondisi'] ?? ''; $fs = $_GET['stok'] ?? ''; $fst = $_GET['status'] ?? '';
$editId = (int)($_GET['edit'] ?? 0); $edit = null;
if ($tipe === 'barang') {
    if ($editId) $edit = row('SELECT * FROM barang_sarpras WHERE id_barang=?', [$editId]);
    $w = '1=1'; $pr = [];
    if ($qs !== '') { $w .= ' AND (nama_barang LIKE ? OR kategori LIKE ?)'; $pr[] = "%$qs%"; $pr[] = "%$qs%"; }
    if (isset($kondisiOpt[$fk])) { $w .= ' AND kondisi_awal=?'; $pr[] = $fk; }
    if ($fs === 'ada') $w .= ' AND jumlah_stok>0'; elseif ($fs === 'habis') $w .= ' AND jumlah_stok=0';
    $data = rows("SELECT * FROM barang_sarpras WHERE $w ORDER BY nama_barang", $pr);
} else {
    if ($editId) $edit = row('SELECT * FROM lab_komputer WHERE id_lab=?', [$editId]);
    $w = '1=1'; $pr = [];
    if ($qs !== '') { $w .= ' AND nama_lab LIKE ?'; $pr[] = "%$qs%"; }
    if (in_array($fst, $statusLab, true)) { $w .= ' AND status=?'; $pr[] = $fst; }
    $data = rows("SELECT * FROM lab_komputer WHERE $w ORDER BY nama_lab", $pr);
}
$pageTitle = 'Inventaris & Laboratorium'; include __DIR__ . '/../includes/header.php';
?>
<div class="tabs"><a class="<?= $tipe === 'barang' ? 'on' : '' ?>" href="?tipe=barang">Barang Sarpras</a><a class="<?= $tipe === 'lab' ? 'on' : '' ?>" href="?tipe=lab">Laboratorium</a></div>
<div class="grid2 top">
<div class="card"><h3><?= $edit ? 'Edit' : 'Tambah' ?> <?= $tipe === 'lab' ? 'Laboratorium' : 'Barang' ?></h3>
<form method="post" data-validate novalidate><?= csrf_field() ?><input type="hidden" name="tipe" value="<?= $tipe ?>"><input type="hidden" name="aksi" value="<?= $edit ? 'ubah' : 'tambah' ?>"><input type="hidden" name="id" value="<?= $editId && $edit ? $editId : 0 ?>">
  <label>Nama<input name="nama" required maxlength="100" value="<?= e($edit[$tipe === 'lab' ? 'nama_lab' : 'nama_barang'] ?? '') ?>"></label>
<?php if ($tipe === 'barang'): ?>
  <label>Kategori<input name="kategori" required maxlength="50" value="<?= e($edit['kategori'] ?? '') ?>"></label>
  <div class="row2"><label>Stok tersedia<input type="number" name="stok" min="0" step="1" required value="<?= e($edit['jumlah_stok'] ?? 0) ?>"></label>
  <label>Jumlah rusak<input type="number" name="rusak" min="0" step="1" value="<?= e($edit['jumlah_rusak'] ?? 0) ?>"></label></div>
  <label>Kondisi<select name="kondisi"><?php foreach ($kondisiOpt as $k => $v): ?><option value="<?= $k ?>" <?= ($edit['kondisi_awal'] ?? 'baik') === $k ? 'selected' : '' ?>><?= $v ?></option><?php endforeach; ?></select></label>
<?php else: ?>
  <label>Kapasitas<input type="number" name="kapasitas" min="1" step="1" required value="<?= e($edit['kapasitas'] ?? '') ?>"></label>
  <label>Status<select name="status"><?php foreach ($statusLab as $v): ?><option <?= ($edit['status'] ?? 'Tersedia') === $v ? 'selected' : '' ?>><?= $v ?></option><?php endforeach; ?></select></label>
<?php endif; ?>
  <label>Keterangan<textarea name="keterangan" rows="2" maxlength="255"><?= e($edit['keterangan'] ?? '') ?></textarea></label>
  <div class="btn-row"><button class="btn btn-primary" type="submit"><?= $edit ? 'Simpan' : 'Tambah' ?></button><?php if ($edit): ?><a class="btn btn-ghost" href="?tipe=<?= $tipe ?>">Batal</a><?php endif; ?></div>
</form></div>
<div class="card table-wrap">
<form method="get" class="toolbar"><input type="hidden" name="tipe" value="<?= $tipe ?>"><input type="search" class="search" name="q" value="<?= e($qs) ?>" placeholder="Cari...">
<?php if ($tipe === 'barang'): ?><select name="kondisi"><option value="">Semua kondisi</option><?php foreach ($kondisiOpt as $k => $v): ?><option value="<?= $k ?>" <?= $fk === $k ? 'selected' : '' ?>><?= $v ?></option><?php endforeach; ?></select>
<select name="stok"><option value="">Semua stok</option><option value="ada" <?= $fs === 'ada' ? 'selected' : '' ?>>Tersedia</option><option value="habis" <?= $fs === 'habis' ? 'selected' : '' ?>>Habis</option></select>
<?php else: ?><select name="status"><option value="">Semua status</option><?php foreach ($statusLab as $v): ?><option <?= $fst === $v ? 'selected' : '' ?>><?= $v ?></option><?php endforeach; ?></select><?php endif; ?>
<button class="btn btn-ghost btn-sm">Filter</button></form>
<table class="table"><thead><tr><?php if ($tipe === 'barang'): ?><th>Nama</th><th>Kategori</th><th>Stok</th><th>Rusak</th><th>Kondisi</th><?php else: ?><th>Nama</th><th>Kapasitas</th><th>Status</th><?php endif; ?><th></th></tr></thead><tbody>
<?php foreach ($data as $d): $did = $tipe === 'lab' ? $d['id_lab'] : $d['id_barang']; ?><tr>
<?php if ($tipe === 'barang'): ?><td><?= e($d['nama_barang']) ?></td><td><?= e($d['kategori']) ?></td><td><?= (int)$d['jumlah_stok'] ?></td><td><?= (int)$d['jumlah_rusak'] ?></td><td><?= e($kondisiOpt[$d['kondisi_awal']]) ?></td>
<?php else: ?><td><?= e($d['nama_lab']) ?></td><td><?= (int)$d['kapasitas'] ?></td><td><span class="badge <?= $d['status'] === 'Tersedia' ? 'b-ok' : ($d['status'] === 'Dipakai' ? 'b-info' : 'b-bad') ?>"><?= e($d['status']) ?></span></td><?php endif; ?>
<td class="actions"><a class="btn btn-ghost btn-sm" href="?tipe=<?= $tipe ?>&edit=<?= (int)$did ?>">Edit</a>
<form method="post" class="inline"><?= csrf_field() ?><input type="hidden" name="tipe" value="<?= $tipe ?>"><input type="hidden" name="aksi" value="hapus"><input type="hidden" name="id" value="<?= (int)$did ?>">
<button class="btn btn-bad btn-sm" type="submit" data-confirm="Hapus data ini?">Hapus</button></form></td></tr>
<?php endforeach; ?></tbody></table><?php if (!$data): ?><p class="empty">Data tidak ditemukan.</p><?php endif; ?></div>
</div>
<?php include __DIR__ . '/../includes/footer.php'; ?>
