<?php require_once __DIR__ . '/includes/auth.php'; http_response_code(404); ?>
<!DOCTYPE html><html lang="id"><head><meta charset="UTF-8"><meta name="viewport" content="width=device-width, initial-scale=1">
<title>Tidak Ditemukan</title><link rel="stylesheet" href="<?= url('assets/css/style.css') ?>"></head>
<body class="login-body"><div class="login-card center"><h2>404 - Halaman Tidak Ditemukan</h2>
<p>Data atau halaman yang Anda cari tidak tersedia.</p>
<a class="btn btn-primary" href="<?= url(user() ? home_for(user()['role']) : 'login.php') ?>">Kembali</a></div></body></html>
