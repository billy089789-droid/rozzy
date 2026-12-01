<?php
require_once __DIR__ . '/../includes/auth.php';
require_role(['admin']);
$roles = ['admin' => 'Admin', 'petugas' => 'Petugas', 'guru' => 'Guru', 'siswa' => 'Siswa'];
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_check();
    $aksi = $_POST['aksi'] ?? ''; $id = (int)($_POST['id'] ?? 0);
    if ($aksi === 'hapus') {
        $u = row('SELECT * FROM users WHERE id_user=?', [$id]);
        if (!$u) flash('error', 'Pengguna tidak ditemukan.');
        elseif ($id === user()['id'] || $u['username'] === 'admin') flash('error', 'Akun ini dilindungi dan tidak dapat dihapus.');
        elseif (val('SELECT (SELECT COUNT(*) FROM peminjaman WHERE id_user=? OR id_petugas_verifikasi=?) + (SELECT COUNT(*) FROM pengembalian_verifikasi WHERE id_petugas=?)', [$id, $id, $id]) > 0)
            flash('error', 'Pengguna masih memiliki riwayat transaksi sehingga tidak dapat dihapus.');
        else { q('DELETE FROM users WHERE id_user=?', [$id]); flash('success', 'Pengguna "' . $u['username'] . '" berhasil dihapus.'); }
        redirect('admin/users.php');
    }
    $nama = trim($_POST['nama'] ?? ''); $un = trim($_POST['username'] ?? ''); $role = $_POST['role'] ?? ''; $pw = $_POST['password'] ?? '';
    $errs = [];
    if (mb_strlen($nama) < 3 || mb_strlen($nama) > 100) $err4s[] = 'Nama lengkap harus 3-100 karakter.';
    if (!preg_match('/^[A-Za-z0-9_.]{3,30}$/', $un)) $errs[] = 'Username 3-30 karakter (huruf, angka, titik, garis bawah).';
    if (!isset($roles[$role])) $errs[] = 'Role tidak valid.';
    if (val('SELECT COUNT(*) FROM users WHERE username=? AND id_user<>?', [$un, $id])) $errs[] = 'Username sudah digunakan.';
    if ($aksi === 'tambah' && strlen($pw) < 6) $errs[] = 'Password minimal 6 karakter.';
    if ($aksi === 'ubah' && $pw !== '' && strlen($pw) < 6) $errs[] = 'Password baru minimal 6 karakter.';
    if ($aksi === 'ubah' && $id === user()['id'] && $role !== user()['role']) $errs[] = 'Anda tidak dapat mengubah role akun sendiri.';
    if ($errs) { flash('error', implode(' ', $errs)); redirect('admin/users.php' . ($aksi === 'ubah' ? '?edit=' . $id : '')); }
    if ($aksi === 'tambah') { q('INSERT INTO users (username,password,nama_lengkap,role) VALUES (?,?,?,?)', [$un, password_hash($pw, PASSWORD_DEFAULT), $nama, $role]); flash('success', 'Pengguna berhasil ditambahkan.'); }
    elseif ($aksi === 'ubah') {
        q('UPDATE users SET username=?, nama_lengkap=?, role=? WHERE id_user=?', [$un, $nama, $role, $id]);
        if ($pw !== '') q('UPDATE users SET password=? WHERE id_user=?', [password_hash($pw, PASSWORD_DEFAULT), $id]);
        flash('success', 'Data pengguna berhasil diperbarui.');
    }
    redirect('admin/users.php');
}
$edit = isset($_GET['edit']) ? row('SELECT * FROM users WHERE id_user=?', [(int)$_GET['edit']]) : null;
$qs = trim($_GET['q'] ?? '');
$data = $qs !== '' ? rows('SELECT * FROM users WHERE nama_lengkap LIKE ? OR username LIKE ? ORDER BY role, nama_lengkap', ["%$qs%", "%$qs%"]) : rows('SELECT * FROM users ORDER BY role, nama_lengkap');
$pageTitle = 'Manajemen Pengguna'; include __DIR__ . '/../includes/header.php';
?>
<div class="grid2 top">
<div class="card"><h3><?= $edit ? 'Edit Pengguna' : 'Tambah Pengguna' ?></h3>
<form method="post" data-validate novalidate><?= csrf_field() ?><input type="hidden" name="aksi" value="<?= $edit ? 'ubah' : 'tambah' ?>"><input type="hidden" name="id" value="<?= (int)($edit['id_user'] ?? 0) ?>">
  <label>Nama lengkap<input name="nama" required minlength="3" maxlength="100" value="<?= e($edit['nama_lengkap'] ?? '') ?>"></label>
  <label>Username<input name="username" required pattern="[A-Za-z0-9_.]{3,30}" value="<?= e($edit['username'] ?? '') ?>"></label>
  <label>Role<select name="role" required><?php foreach ($roles as $k => $v): ?><option value="<?= $k ?>" <?= ($edit['role'] ?? 'siswa') === $k ? 'selected' : '' ?>><?= $v ?></option><?php endforeach; ?></select></label>
  <label>Password <?= $edit ? '(kosongkan jika tidak diubah)' : '' ?><input type="password" name="password" minlength="6" <?= $edit ? '' : 'required' ?> autocomplete="new-password"></label>
  <div class="btn-row"><button class="btn btn-primary" type="submit"><?= $edit ? 'Simpan' : 'Tambah' ?></button><?php if ($edit): ?><a class="btn btn-ghost" href="<?= url('admin/users.php') ?>">Batal</a><?php endif; ?></div>
</form></div>
<div class="card table-wrap"><form method="get" class="toolbar"><input type="search" class="search" name="q" value="<?= e($qs) ?>" placeholder="Cari nama atau username..."><button class="btn btn-ghost btn-sm">Cari</button></form>
<table class="table"><thead><tr><th>Nama</th><th>Username</th><th>Role</th><th></th></tr></thead><tbody>
<?php foreach ($data as $u): ?><tr><td><?= e($u['nama_lengkap']) ?></td><td><?= e($u['username']) ?></td><td><span class="badge b-done"><?= e($roles[$u['role']]) ?></span></td>
<td class="actions"><a class="btn btn-ghost btn-sm" href="<?= url('admin/users.php?edit=' . (int)$u['id_user']) ?>">Edit</a>
<form method="post" class="inline"><?= csrf_field() ?><input type="hidden" name="aksi" value="hapus"><input type="hidden" name="id" value="<?= (int)$u['id_user'] ?>">
<button class="btn btn-bad btn-sm" type="submit" data-confirm="Hapus pengguna <?= e($u['username']) ?>? Tindakan ini tidak dapat dibatalkan.">Hapus</button></form></td></tr>
<?php endforeach; ?></tbody></table><?php if (!$data): ?><p class="empty">Pengguna tidak ditemukan.</p><?php endif; ?></div>
</div>
<?php include __DIR__ . '/../includes/footer.php'; ?>
