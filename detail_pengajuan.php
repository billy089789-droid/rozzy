<?php
require_once __DIR__ . '/../includes/auth.php';
require_role(['guru']);
if ($_SERVER['REQUEST_METHOD'] === 'POST') handle_persetujuan('guru/pengajuan.php');
$id = (int)($_GET['id'] ?? 0);
$p = row(PEM_SELECT . 'WHERE p.id_peminjaman=?', [$id]);
if (!$p) { include __DIR__ . '/../404.php'; exit; }
$items = detail_items($id);
$pageTitle = 'Detail Pengajuan #' . $id; include __DIR__ . '/../includes/header.php';
?>
<div class="card narrow"><h3>Pengajuan #<?= $id ?> <?= badge($p) ?></h3>
<dl class="dl"><dt>Nama siswa</dt><dd><?= e($p['peminjam']) ?></dd>
<dt>Objek</dt><dd><?php if ($p['nama_lab']): ?>Laboratorium: <?= e($p['nama_lab']) ?><?php else: ?>
  <ul><?php foreach ($items as $i): ?><li><?= e($i['nama_barang']) ?> &times; <?= (int)$i['jumlah'] ?></li><?php endforeach; ?></ul><?php endif; ?></dd>
<dt>Tanggal pinjam</dt><dd><?= tgl($p['tgl_pinjam']) ?>, <?= jam($p['jam_mulai']) ?>-<?= jam($p['jam_selesai']) ?></dd>
<dt>Rencana kembali</dt><dd><?= tgl($p['tgl_rencana_kembali']) ?></dd>
<dt>Keperluan</dt><dd><?= e($p['alasan_pinjam']) ?></dd>
<?php if ($p['verifikator']): ?><dt>Diverifikasi oleh</dt><dd><?= e($p['verifikator']) ?></dd><?php endif; ?>
<?php if ($p['alasan_tolak']): ?><dt>Alasan penolakan</dt><dd><?= e($p['alasan_tolak']) ?></dd><?php endif; ?></dl>
<?php if ($p['status_pengajuan'] === 'Pending'): echo form_persetujuan($id, url('guru/detail_pengajuan.php?id=' . $id)); endif; ?>
<a class="btn btn-ghost" href="<?= url('guru/pengajuan.php') ?>">Kembali</a></div>
<?php include __DIR__ . '/../includes/footer.php'; ?>
