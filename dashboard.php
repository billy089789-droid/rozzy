<?php
require_once __DIR__ . '/../includes/auth.php';
require_role(['siswa']);
$id = user()['id'];
$s = row("SELECT COUNT(*) total, SUM(status_pengajuan='Pending') pending, SUM(status_pengajuan='Approved') aktif,
          SUM(status_pengajuan='Selesai') selesai, SUM(status_pengajuan='Rejected') ditolak FROM peminjaman WHERE id_user=?", [$id]);
$recent = rows(PEM_SELECT . 'WHERE p.id_user=? ORDER BY p.id_peminjaman DESC LIMIT 5', [$id]);
$pageTitle = 'Dashboard Siswa'; include __DIR__ . '/../includes/header.php';
?>
<div class="hello"><h2>Halo, <?= e(user()['nama']) ?></h2><p>Cek ketersediaan lalu ajukan peminjaman lab atau sarpras dengan beberapa klik.</p>
  <a class="btn btn-primary" href="<?= url('siswa/ajukan_peminjaman.php') ?>"><?= icon('plus') ?> Ajukan Peminjaman</a></div>
<div class="stats">
  <div class="stat"><span>Total Pengajuan</span><strong><?= (int)$s['total'] ?></strong></div>
  <div class="stat warn"><span>Menunggu</span><strong><?= (int)$s['pending'] ?></strong></div>
  <div class="stat ok"><span>Disetujui / Dipakai</span><strong><?= (int)$s['aktif'] ?></strong></div>
  <div class="stat done"><span>Selesai</span><strong><?= (int)$s['selesai'] ?></strong></div>
  <div class="stat bad"><span>Ditolak</span><strong><?= (int)$s['ditolak'] ?></strong></div>
</div>
<div class="grid2">
  <?php chart_box('Pengajuan Saya (6 Bulan Terakhir)', monthly_counts('id_user=?', [$id])); ?>
  <div class="card"><h3>Aktivitas Terbaru</h3>
  <?php if (!$recent): ?><p class="empty">Belum ada pengajuan. Mulai dengan menekan tombol Ajukan Peminjaman.</p><?php else: ?>
    <ul class="feed"><?php foreach ($recent as $p): ?>
      <li><div><strong><?= e(objek_text($p)) ?></strong><small><?= tgl($p['tgl_pinjam']) ?> &middot; <?= jam($p['jam_mulai']) ?>-<?= jam($p['jam_selesai']) ?></small></div><?= badge($p) ?></li>
    <?php endforeach; ?></ul><?php endif; ?></div>
</div>
<?php include __DIR__ . '/../includes/footer.php'; ?>
