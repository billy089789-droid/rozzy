<?php
$role = user()['role'];
$menus = [
  'admin' => [['admin/dashboard.php','Dashboard','home'],['admin/users.php','Pengguna','users'],['admin/barang.php','Inventaris & Lab','box'],['admin/peminjaman.php','Peminjaman','list'],['admin/pengembalian.php','Pengembalian','undo'],['admin/laporan.php','Laporan','file'],['profil.php','Profil','user']],
  'petugas' => [['admin/dashboard.php','Dashboard','home'],['admin/barang.php','Inventaris & Lab','box'],['admin/peminjaman.php','Peminjaman','list'],['admin/pengembalian.php','Pengembalian','undo'],['admin/laporan.php','Laporan','file'],['profil.php','Profil','user']],
  'guru' => [['guru/dashboard.php','Dashboard','home'],['guru/pengajuan.php','Pengajuan Masuk','list'],['guru/riwayat.php','Riwayat Persetujuan','check'],['profil.php','Profil','user']],
  'siswa' => [['siswa/dashboard.php','Dashboard','home'],['siswa/barang.php','Katalog Sarpras & Lab','box'],['siswa/ajukan_peminjaman.php','Ajukan Peminjaman','plus'],['siswa/riwayat.php','Riwayat Saya','clock'],['profil.php','Profil','user']],
][$role];
$cur = basename(dirname($_SERVER['SCRIPT_NAME'])) . '/' . basename($_SERVER['SCRIPT_NAME']);
?>
<aside class="sidebar" id="sidebar">
  <div class="brand"><span class="logo">S</span><div><strong><?= APP_NAME ?></strong><small>Sarpras &amp; Lab Komputer</small></div></div>
  <nav>
  <?php foreach ($menus as [$href, $label, $ic]):
      $active = (substr($href, -strlen($cur)) === $cur) || ($href === 'profil.php' && basename($_SERVER['SCRIPT_NAME']) === 'profil.php'); ?>
    <a href="<?= url($href) ?>" class="<?= $active ? 'active' : '' ?>"><?= icon($ic) ?><span><?= e($label) ?></span></a>
  <?php endforeach; ?>
  </nav>
  <form method="post" action="<?= url('logout.php') ?>" class="logout-form"><?= csrf_field() ?>
    <button class="nav-btn" type="submit"><?= icon('out') ?><span>Keluar</span></button></form>
</aside>
