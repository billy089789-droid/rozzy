<?php
require_once __DIR__ . '/../includes/auth.php';
require_role(['siswa']);
$st = $_GET['status'] ?? '';
$w = 'WHERE p.id_user=?'; $pr = [user()['id']];
if (in_array($st, ['Pending', 'Approved', 'Rejected', 'Selesai'], true)) { $w .= ' AND p.status_pengajuan=?'; $pr[] = $st; }
$data = rows(PEM_SELECT . "$w ORDER BY p.id_peminjaman DESC", $pr);
$pageTitle = 'Riwayat Peminjaman'; include __DIR__ . '/../includes/header.php';
?>
<form method="get" class="toolbar"><select name="status" onchange="this.form.submit()">
  <option value="">Semua status</option>
  <?php foreach (['Pending' => 'Menunggu', 'Approved' => 'Disetujui', 'Rejected' => 'Ditolak', 'Selesai' => 'Selesai'] as $k => $v): ?>
  <option value="<?= $k ?>" <?= $st === $k ? 'selected' : '' ?>><?= $v ?></option><?php endforeach; ?></select>
  <input type="search" class="search" placeholder="Cari di tabel..." data-filter="tbody tr"></form>
<div class="card table-wrap"><table class="table"><thead><tr><th>#</th><th>Objek</th><th>Tanggal</th><th>Jam</th><th>Keperluan</th><th>Status</th><th>Keterangan</th></tr></thead><tbody>
<?php foreach ($data as $p): ?><tr>
  <td>#<?= (int)$p['id_peminjaman'] ?></td><td><?= e(objek_text($p)) ?></td>
  <td><?= tgl($p['tgl_pinjam']) ?><?= $p['tgl_rencana_kembali'] !== $p['tgl_pinjam'] ? ' s/d ' . tgl($p['tgl_rencana_kembali']) : '' ?></td>
  <td><?= jam($p['jam_mulai']) ?>-<?= jam($p['jam_selesai']) ?></td><td><?= e($p['alasan_pinjam']) ?></td><td><?= badge($p) ?></td>
  <td><?php if ($p['status_pengajuan'] === 'Rejected'): ?>Alasan penolakan: <?= e($p['alasan_tolak']) ?><?php elseif ($p['status_pengajuan'] === 'Approved'): ?><?= $p['tgl_serah'] ? 'Sedang dipakai, kembalikan ke petugas' : 'Ambil ke petugas' ?><?php elseif ($p['verifikator']): ?>Diverifikasi: <?= e($p['verifikator']) ?><?php else: ?>-<?php endif; ?></td></tr>
<?php endforeach; ?></tbody></table>
<?php if (!$data): ?><p class="empty">Belum ada riwayat peminjaman.</p><?php endif; ?></div>
<?php include __DIR__ . '/../includes/footer.php'; ?>
