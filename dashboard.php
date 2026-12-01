<?php
require_once __DIR__ . '/../includes/auth.php';
require_role(['admin', 'petugas']);
$s = row("SELECT (SELECT COUNT(*) FROM users) users, (SELECT COUNT(*) FROM barang_sarpras) barang, (SELECT COUNT(*) FROM lab_komputer) lab,
  (SELECT COUNT(*) FROM peminjaman WHERE status_pengajuan='Pending') pending,
  (SELECT COUNT(*) FROM peminjaman WHERE status_pengajuan='Approved' AND tgl_serah IS NULL) siap,
  (SELECT COUNT(*) FROM peminjaman WHERE status_pengajuan='Approved' AND tgl_serah IS NOT NULL) aktif,
  (SELECT COUNT(*) FROM pengembalian_verifikasi) kembali");
$recent = rows(PEM_SELECT . 'ORDER BY p.id_peminjaman DESC LIMIT 8');
$top = rows("SELECT b.nama_barang, SUM(d.jumlah) total FROM detail_peminjaman d JOIN barang_sarpras b ON b.id_barang=d.id_barang
  JOIN peminjaman p ON p.id_peminjaman=d.id_peminjaman WHERE p.status_pengajuan IN ('Approved','Selesai') GROUP BY b.id_barang ORDER BY total DESC LIMIT 5");
$pageTitle = 'Dashboard Admin'; include __DIR__ . '/../includes/header.php';
?>
<div class="stats">
  <div class="stat"><span>Pengguna</span><strong><?= (int)$s['users'] ?></strong></div>
  <div class="stat"><span>Jenis Barang</span><strong><?= (int)$s['barang'] ?></strong></div>
  <div class="stat"><span>Laboratorium</span><strong><?= (int)$s['lab'] ?></strong></div>
  <div class="stat warn"><span>Menunggu Persetujuan</span><strong><?= (int)$s['pending'] ?></strong></div>
  <div class="stat ok"><span>Siap Diserahkan</span><strong><?= (int)$s['siap'] ?></strong></div>
  <div class="stat info"><span>Sedang Dipakai</span><strong><?= (int)$s['aktif'] ?></strong></div>
  <div class="stat done"><span>Pengembalian</span><strong><?= (int)$s['kembali'] ?></strong></div>
</div>
<div class="grid2">
  <?php chart_box('Peminjaman per Bulan', monthly_counts()); ?>
  <div class="card"><h3>Barang Paling Sering Dipinjam</h3>
  <?php if (!$top): ?><p class="empty">Belum ada data peminjaman yang disetujui.</p><?php else: $mx = max(array_column($top, 'total')); ?>
  <ul class="bars"><?php foreach ($top as $t): ?><li><span><?= e($t['nama_barang']) ?></span><div><i style="width:<?= round($t['total'] / $mx * 100) ?>%"></i></div><b><?= (int)$t['total'] ?></b></li><?php endforeach; ?></ul><?php endif; ?></div>
</div>
<div class="card table-wrap"><h3>Aktivitas Terbaru</h3><table class="table"><thead><tr><th>#</th><th>Peminjam</th><th>Objek</th><th>Tanggal</th><th>Status</th></tr></thead><tbody>
<?php foreach ($recent as $p): ?><tr><td>#<?= (int)$p['id_peminjaman'] ?></td><td><?= e($p['peminjam']) ?></td><td><?= e(objek_text($p)) ?></td><td><?= tgl($p['tgl_pinjam']) ?></td><td><?= badge($p) ?></td></tr><?php endforeach; ?>
</tbody></table><?php if (!$recent): ?><p class="empty">Belum ada aktivitas peminjaman.</p><?php endif; ?></div>
<?php include __DIR__ . '/../includes/footer.php'; ?>
