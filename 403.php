<?php
if (!defined('BASE_URL')) require_once __DIR__ . '/includes/auth.php';
http_response_code(403);
?><!DOCTYPE html><html lang="id"><head><meta charset="UTF-8"><meta name="viewport" content="width=device-width, initial-scale=1">
<title>Akses Ditolak</title><link rel="stylesheet" href="<?= url('assets/css/style.css') ?>"></head>
<body class="login-body"><div class="login-card center"><h2>403 - Akses Ditolak</h2>
<p>Anda tidak memiliki izin untuk membuka halaman ini.</p>
<a class="btn btn-primary" href="<?= url(user() ? home_for(user()['role']) : 'login.php') ?>">Kembali</a></div></body></html>
