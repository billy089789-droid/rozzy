<?php
require_once __DIR__ . '/../includes/auth.php';
require_role(['admin', 'petugas']);
$bulan = $_GET['bulan'] ?? '';
$dari = $_GET['dari'] ?? '';
$smp = $_GET['sampai'] ?? '';
$st = $_GET['status'] ?? '';
$err = '';
if ($bulan !== '' && preg_match('/^\d{4}-(0[1-9]|1[0-2])$/', $bulan)) {
  $dari = $bulan . '-01';
  $smp = date('Y-m-t', strtotime($dari));
} else {
  $bulan = '';
}
if ($dari !== '' && !valid_date($dari)) {
  $err = 'Format tanggal awal tidak valid.';
  $dari = '';
}
if ($smp !== '' && !valid_date($smp)) {
  $err = 'Format tanggal akhir tidak valid.';
  $smp = '';
}
if ($dari && $smp && $dari > $smp) {
  $err = 'Tanggal awal tidak boleh setelah tanggal akhir.';
  $dari = $smp = '';
}
$w = '1=1';
$pr = [];
if ($dari) {
  $w .= ' AND p.tgl_pinjam>=?';
  $pr[] = $dari;
}
if ($smp) {
  $w .= ' AND p.tgl_pinjam<=?';
  $pr[] = $smp;
}
if (in_array($st, ['Pending', 'Approved', 'Rejected', 'Selesai'], true)) {
  $w .= ' AND p.status_pengajuan=?';
  $pr[] = $st;
}
$data = rows("SELECT p.*, u.nama_lengkap peminjam, l.nama_lab, k.tgl_kembali, k.kondisi_barang FROM peminjaman p JOIN users u ON u.id_user=p.id_user
  LEFT JOIN lab_komputer l ON l.id_lab=p.id_lab LEFT JOIN pengembalian_verifikasi k ON k.id_peminjaman=p.id_peminjaman WHERE $w ORDER BY p.tgl_pinjam DESC, p.id_peminjaman DESC", $pr);
$top = rows("SELECT b.nama_barang, SUM(d.jumlah) total, COUNT(*) kali FROM detail_peminjaman d JOIN barang_sarpras b ON b.id_barang=d.id_barang JOIN peminjaman p ON p.id_peminjaman=d.id_peminjaman
  WHERE $w AND p.status_pengajuan IN ('Approved','Selesai') GROUP BY b.id_barang ORDER BY total DESC LIMIT 10", $pr);
$kon = rows("SELECT k.kondisi_barang, COUNT(*) c FROM pengembalian_verifikasi k JOIN peminjaman p ON p.id_peminjaman=k.id_peminjaman WHERE $w GROUP BY k.kondisi_barang", $pr);
$konMap = ['Baik' => 0, 'Rusak' => 0];
foreach ($kon as $k) $konMap[$k['kondisi_barang']] = (int)$k['c'];
$stat = ['Pending' => 0, 'Approved' => 0, 'Rejected' => 0, 'Selesai' => 0];
foreach ($data as $d) $stat[$d['status_pengajuan']]++;
$pageTitle = 'Laporan Peminjaman';
include __DIR__ . '/../includes/header.php';
?>
<?php if ($err): ?><div class="alert a-error"><?= e($err) ?></div><?php endif; ?>
<form method="get" class="card filter-form no-print" data-validate novalidate>
  <label>Bulan<input type="month" name="bulan" value="<?= e($bulan) ?>"></label>
  <label>Dari tanggal<input type="date" name="dari" value="<?= e($dari) ?>"></label>
  <label>Sampai tanggal<input type="date" name="sampai" value="<?= e($smp) ?>"></label>
  <label>Status<select name="status">
      <option value="">Semua</option><?php foreach (['Pending' => 'Menunggu', 'Approved' => 'Disetujui', 'Rejected' => 'Ditolak', 'Selesai' => 'Selesai'] as $k => $v): ?><option value="<?= $k ?>" <?= $st === $k ? 'selected' : '' ?>><?= $v ?></option><?php endforeach; ?>
    </select></label>
  <div class="btn-row"><button class="btn btn-primary" type="submit">Terapkan</button><a class="btn btn-ghost" href="<?= url('admin/laporan.php') ?>">Reset</a><button class="btn btn-ok" type="button" onclick="window.print()">Cetak / Simpan PDF</button></div>
</form>
<div class="card print-area">
  <div class="print-head">
    <h2>Laporan Peminjaman &amp; Pengembalian Sarpras / Lab Komputer</h2>
    <p>Periode: <?= $dari ? tgl($dari) : 'awal' ?> s/d <?= $smp ? tgl($smp) : 'sekarang' ?> &middot; Dicetak: <?= date('d/m/Y H:i') ?> oleh <?= e(user()['nama']) ?></p>
  </div>
  <p class="summary">Total <?= count($data) ?> pengajuan &mdash; Menunggu <?= $stat['Pending'] ?>, Disetujui/Dipakai <?= $stat['Approved'] ?>, Ditolak <?= $stat['Rejected'] ?>, Selesai <?= $stat['Selesai'] ?>.
    Pengembalian kondisi Baik: <?= $konMap['Baik'] ?>, Rusak: <?= $konMap['Rusak'] ?>.</p>
  <h4>Rekap Peminjaman</h4>
  <div class="table-wrap">
    <table class="table">
      <thead>
        <tr>
          <th>#</th>
          <th>Tanggal</th>
          <th>Peminjam</th>
          <th>Objek</th>
          <th>Status</th>
          <th>Tgl Kembali</th>
          <th>Kondisi</th>
        </tr>
      </thead>
      <tbody>
        <?php foreach ($data as $p): ?><tr>
            <td><?= (int)$p['id_peminjaman'] ?></td>
            <td><?= tgl($p['tgl_pinjam']) ?></td>
            <td><?= e($p['peminjam']) ?></td>
            <td><?= e(objek_text($p)) ?></td>
            <td><?= e(status_info($p)[0]) ?></td>
            <td><?= tgl($p['tgl_kembali']) ?></td>
            <td><?= e($p['kondisi_barang'] ?? '-') ?></td>
          </tr><?php endforeach; ?>
      </tbody>
    </table><?php if (!$data): ?><p class="empty">Tidak ada data pada periode ini.</p><?php endif; ?>
  </div>
  <h4>Barang yang Sering Dipinjam</h4>
  <div class="table-wrap">
    <table class="table">
      <thead>
        <tr>
          <th>Barang</th>
          <th>Total Unit</th>
          <th>Jumlah Transaksi</th>
        </tr>
      </thead>
      <tbody>
        <?php foreach ($top as $t): ?><tr>
            <td><?= e($t['nama_barang']) ?></td>
            <td><?= (int)$t['total'] ?></td>
            <td><?= (int)$t['kali'] ?></td>
          </tr><?php endforeach; ?></tbody>
    </table>
    <?php if (!$top): ?><p class="empty">Belum ada data barang.</p><?php endif; ?>
  </div>
</div>
<?php include __DIR__ . '/../includes/footer.php'; ?>