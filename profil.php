<?php
require_once __DIR__ . '/includes/auth.php';
require_login();
$id = user()['id'];
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_check();
    $nama = trim($_POST['nama'] ?? ''); $lama = $_POST['lama'] ?? ''; $baru = $_POST['baru'] ?? ''; $konf = $_POST['konf'] ?? '';
    $errs = [];
    if (mb_strlen($nama) < 3 || mb_strlen($nama) > 100) $errs[] = 'Nama lengkap harus 3-100 karakter.';
    if ($baru !== '') {
        $r = row('SELECT password FROM users WHERE id_user=?', [$id]);
        if (!password_verify($lama, $r['password'])) $errs[] = 'Password lama salah.';
        if (strlen($baru) < 6) $errs[] = 'Password baru minimal 6 karakter.';
        if ($baru !== $konf) $errs[] = 'Konfirmasi password tidak sama.';
    }
    if ($errs) flash('error', implode(' ', $errs));
    else {
        q('UPDATE users SET nama_lengkap=? WHERE id_user=?', [$nama, $id]);
        if ($baru !== '') q('UPDATE users SET password=? WHERE id_user=?', [password_hash($baru, PASSWORD_DEFAULT), $id]);
        $_SESSION['user']['nama'] = $nama;
        flash('success', 'Profil berhasil diperbarui.');
    }
    redirect('profil.php');
}
$me = row('SELECT * FROM users WHERE id_user=?', [$id]);
$pageTitle = 'Profil Saya'; include __DIR__ . '/includes/header.php';
?>
<div class="card narrow"><h3>Data Akun</h3>
<form method="post" data-validate novalidate><?= csrf_field() ?>
  <label>Username<input value="<?= e($me['username']) ?>" disabled></label>
  <label>Role<input value="<?= e(ucfirst($me['role'])) ?>" disabled></label>
  <label>Nama lengkap<input name="nama" value="<?= e($me['nama_lengkap']) ?>" required minlength="3" maxlength="100"></label>
  <hr><p class="muted">Kosongkan bagian di bawah jika tidak ingin mengganti password.</p>
  <label>Password lama<input type="password" name="lama" autocomplete="current-password"></label>
  <label>Password baru<input type="password" name="baru" minlength="6" autocomplete="new-password"></label>
  <label>Konfirmasi password baru<input type="password" name="konf" autocomplete="new-password"></label>
  <button class="btn btn-primary" type="submit">Simpan Perubahan</button>
</form></div>
<?php include __DIR__ . '/includes/footer.php'; ?>
