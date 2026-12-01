<?php
require_once __DIR__ . '/../includes/auth.php';
require_role(['admin', 'petugas']);
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $aksi = $_POST['aksi'] ?? '';
    if (in_array($aksi, ['setuju', 'tolak'], true)) handle_persetujuan('admin/peminjaman.php');
    csrf_check();
    if ($aksi === 'serah') {
        $r = serah_terima((int)($_POST['id'] ?? 0));
        flash($r === true ? 'success' : 'error', $r === true ? 'Serah terima dicatat. Status menjadi Dipakai dan stok dikurangi.' : $r);
    } else flash('error', 'Aksi tidak valid.');
    redirect('admin/peminjaman.php');
}
$st = $_GET['status'] ?? ''; $qs = trim($_GET['q'] ?? '');
$w = '1=1'; $pr = [];
if (in_array($st, ['Pending', 'Approved', 'Rejected', 'Selesai'], true)) { $w .= ' AND p.status_pengajuan=?'; $pr[] = $st; }
if ($qs !== '') { $w .= ' AND (u.nama_lengkap LIKE ? OR p.alasan_pinjam LIKE ?)'; $pr[] = "%$qs%"; $pr[] = "%$qs%"; }
$data = rows(PEM_SELECT . "WHERE $w ORDER BY FIELD(p.status_pengajuan,'Pending','Approved','Selesai','Rejected'), p.id_peminjaman DESC", $pr);
$pageTitle = 'Daftar Peminjaman'; include __DIR__ . '/../includes/header.php';
?>
<form method="get" class="toolbar"><input type="search" class="search" name="q" value="<?= e($qs) ?>" placeholder="Cari peminjam atau keperluan...">
<select name="status"><option value="">Semua status</option><?php foreach (['Pending' => 'Menunggu', 'Approved' => 'Disetujui/Dipakai', 'Rejected' => 'Ditolak', 'Selesai' => 'Selesai'] as $k => $v): ?><option value="<?= $k ?>" <?= $st === $k ? 'selected' : '' ?>><?= $v ?></option><?php endforeach; ?></select>
<button class="btn btn-ghost btn-sm">Filter</button></form>
<div class="card table-wrap"><table class="table"><thead><tr><th>#</th><th>Peminjam</th><th>Objek</th><th>Tanggal</th><th>Jam</th><th>Status</th><th>Aksi</th></tr></thead><tbody>
<?php foreach ($data as $p): ?><tr><td>#<?= (int)$p['id_peminjaman'] ?></td><td><?= e($p['peminjam']) ?><small class="block"><?= e($p['alasan_pinjam']) ?></small></td>
<td><?= e(objek_text($p)) ?></td><td><?= tgl($p['tgl_pinjam']) ?><?= $p['tgl_rencana_kembali'] !== $p['tgl_pinjam'] ? ' - ' . tgl($p['tgl_rencana_kembali']) : '' ?></td>
<td><?= jam($p['jam_mulai']) ?>-<?= jam($p['jam_selesai']) ?></td><td><?= badge($p) ?><?php if ($p['alasan_tolak']): ?><small class="block">Alasan: <?= e($p['alasan_tolak']) ?></small><?php endif; ?></td>
<td class="actions"><?php if ($p['status_pengajuan'] === 'Pending'): ?><details><summary class="btn btn-ghost btn-sm">Verifikasi</summary><?= form_persetujuan($p['id_peminjaman'], url('admin/peminjaman.php')) ?></details>
<?php elseif ($p['status_pengajuan'] === 'Approved' && !$p['tgl_serah']): ?><form method="post" class="inline"><?= csrf_field() ?><input type="hidden" name="aksi" value="serah"><input type="hidden" name="id" value="<?= (int)$p['id_peminjaman'] ?>"><button class="btn btn-primary btn-sm" type="submit" data-confirm="Catat serah terima? Stok akan dikurangi.">Serah Terima</button></form>
<?php elseif ($p['status_pengajuan'] === 'Approved'): ?><a class="btn btn-ok btn-sm" href="<?= url('admin/pengembalian.php') ?>">Catat Kembali</a><?php else: ?><span class="muted">-</span><?php endif; ?></td></tr>
<?php endforeach; ?></tbody></table><?php if (!$data): ?><p class="empty">Tidak ada data peminjaman.</p><?php endif; ?></div>
<?php include __DIR__ . '/../includes/footer.php'; ?>
