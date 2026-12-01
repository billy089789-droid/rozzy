<?php
require_once __DIR__ . '/includes/auth.php';
if (user()) redirect(home_for(user()['role']));
$err = ''; $uname = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_check();
    $uname = trim($_POST['username'] ?? ''); $pass = $_POST['password'] ?? '';
    if ($uname === '' || $pass === '') $err = 'Username dan password wajib diisi.';
    else {
        $r = row('SELECT * FROM users WHERE username=?', [$uname]);
        if (!$r || !password_verify($pass, $r['password'])) $err = 'Username atau password salah.';
        else {
            session_regenerate_id(true);
            $_SESSION['user'] = ['id' => (int)$r['id_user'], 'nama' => $r['nama_lengkap'], 'username' => $r['username'], 'role' => $r['role']];
            redirect(home_for($r['role']));
        }
    }
}
?>
<!DOCTYPE html>
<html lang="id"><head><meta charset="UTF-8"><meta name="viewport" content="width=device-width, initial-scale=1">
<title>Masuk - <?= APP_NAME ?></title><link rel="stylesheet" href="<?= url('assets/css/style.css') ?>"></head>
<body class="login-body">
<div class="login-wrap">
  <section class="login-hero"><span class="logo big">S</span><h1><?= APP_NAME ?></h1>
    <p>Sistem Informasi Manajemen Peminjaman Sarpras &amp; Lab Komputer. Ajukan, setujui, dan lacak peminjaman tanpa buku kertas.</p>
    <ul><li>Cek ketersediaan lab dan sarpras</li><li>Persetujuan cepat oleh guru/petugas</li><li>Riwayat dan kondisi barang tercatat</li></ul></section>
  <section class="login-card">
    <h2>Masuk ke akun</h2>
    <?php foreach (flash() as [$t, $m]): ?><div class="alert a-<?= e($t) ?>"><?= e($m) ?></div><?php endforeach; ?>
    <?php if ($err): ?><div class="alert a-error" role="alert"><?= e($err) ?></div><?php endif; ?>
    <form method="post" data-validate novalidate><?= csrf_field() ?>
      <label>Username<input name="username" value="<?= e($uname) ?>" required autocomplete="username"></label>
      <label>Password<input type="password" name="password" required autocomplete="current-password"></label>
      <button class="btn btn-primary btn-block" type="submit">Masuk</button>
    </form>
    <p class="hint">Akun demo ada di README.md</p>
  </section>
</div>
<script src="<?= url('assets/js/app.js') ?>"></script></body></html>