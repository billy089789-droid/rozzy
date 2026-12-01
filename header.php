<?php /* Variabel: $pageTitle */ $u = user(); ?>
<!DOCTYPE html>
<html lang="id">
<head>
<meta charset="UTF-8"><meta name="viewport" content="width=device-width, initial-scale=1">
<title><?= e($pageTitle ?? 'Halaman') ?> - <?= APP_NAME ?></title>
<link rel="stylesheet" href="<?= url('assets/css/style.css') ?>">
</head>
<body>
<div class="layout">
<?php include __DIR__ . '/sidebar.php'; ?>
<div class="main">
  <header class="topbar">
    <button class="menu-btn" id="menuBtn" type="button" aria-label="Menu"><?= icon('menu') ?></button>
    <div class="topbar-title"><?= e($pageTitle ?? '') ?></div>
    <div class="topbar-user"><span class="avatar"><?= e(strtoupper(mb_substr($u['nama'], 0, 1))) ?></span>
      <div><strong><?= e($u['nama']) ?></strong><small><?= e(ucfirst($u['role'])) ?></small></div></div>
    <form method="post" action="<?= url('logout.php') ?>" class="inline"><?= csrf_field() ?><button class="btn btn-ghost btn-sm" type="submit">Keluar</button></form>
  </header>
  <main class="content">
  <?php foreach (flash() as [$t, $m]): ?><div class="alert a-<?= e($t) ?>" role="alert"><?= e($m) ?></div><?php endforeach; ?>
