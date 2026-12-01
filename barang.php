<?php
require_once __DIR__ . '/../includes/auth.php';
require_role(['siswa']);
$labs = rows('SELECT * FROM lab_komputer ORDER BY nama_lab');
$barang = rows('SELECT * FROM barang_sarpras ORDER BY nama_barang');
$pageTitle = 'Katalog Sarpras & Lab'; include __DIR__ . '/../includes/header.php';
?>
<div class="toolbar"><input type="search" class="search" placeholder="Cari nama lab atau barang..." data-filter=".catalog-item"></div>
<h3 class="section">Laboratorium</h3>
<?php if (!$labs): ?><p class="empty">Belum ada data laboratorium.</p><?php endif; ?>
<div class="catalog"><?php foreach ($labs as $l): $ok = $l['status'] !== 'Perbaikan'; ?>
  <div class="card catalog-item"><h4><?= e($l['nama_lab']) ?></h4>
    <p class="muted">Kapasitas <?= (int)$l['kapasitas'] ?> orang. <?= e($l['keterangan']) ?></p>
    <p><span class="badge <?= $l['status'] === 'Tersedia' ? 'b-ok' : ($l['status'] === 'Dipakai' ? 'b-info' : 'b-bad') ?>"><?= e($l['status']) ?></span>
       <small class="muted">Status saat ini; pilih jam saat mengajukan</small></p>
    <?php if ($ok): ?><a class="btn btn-sm btn-primary" href="<?= url('siswa/ajukan_peminjaman.php?lab=' . (int)$l['id_lab']) ?>">Ajukan</a><?php endif; ?></div>
<?php endforeach; ?></div>
<h3 class="section">Barang Sarpras</h3>
<?php if (!$barang): ?><p class="empty">Belum ada data barang.</p><?php endif; ?>
<div class="catalog"><?php foreach ($barang as $b): ?>
  <div class="card catalog-item"><h4><?= e($b['nama_barang']) ?></h4>
    <p class="muted"><?= e($b['kategori']) ?> &middot; <?= e($b['keterangan']) ?></p>
    <p><span class="badge <?= $b['jumlah_stok'] > 0 ? 'b-ok' : 'b-bad' ?>"><?= $b['jumlah_stok'] > 0 ? 'Tersedia: ' . (int)$b['jumlah_stok'] : 'Stok habis' ?></span>
       <span class="badge b-done">Kondisi: <?= e(str_replace('_', ' ', $b['kondisi_awal'])) ?></span></p>
    <?php if ($b['jumlah_stok'] > 0): ?><a class="btn btn-sm btn-primary" href="<?= url('siswa/ajukan_peminjaman.php?barang=' . (int)$b['id_barang']) ?>">Ajukan</a><?php endif; ?></div>
<?php endforeach; ?></div>
<?php include __DIR__ . '/../includes/footer.php'; ?>
