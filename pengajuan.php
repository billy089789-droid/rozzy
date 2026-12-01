<?php
require_once __DIR__ . '/../includes/auth.php';
require_role(['guru']);
$data = rows(PEM_SELECT . "WHERE p.status_pengajuan='Pending' ORDER BY p.created_at ASC");
$pageTitle = 'Pengajuan Masuk'; include __DIR__ . '/../includes/header.php';
?>
<div class="toolbar"><input type="search" class="search" placeholder="Cari siswa atau barang..." data-filter="tbody tr"></div>
<div class="card table-wrap"><table class="table"><thead><tr><th>#</th><th>Siswa</th><th>Objek</th><th>Tanggal</th><th>Jam</th><th>Keperluan</th><th></th></tr></thead><tbody>
<?php foreach ($data as $p): ?><tr><td>#<?= (int)$p['id_peminjaman'] ?></td><td><?= e($p['peminjam']) ?></td><td><?= e(objek_text($p)) ?></td>
  <td><?= tgl($p['tgl_pinjam']) ?></td><td><?= jam($p['jam_mulai']) ?>-<?= jam($p['jam_selesai']) ?></td><td><?= e($p['alasan_pinjam']) ?></td>
  <td><a class="btn btn-sm btn-primary" href="<?= url('guru/detail_pengajuan.php?id=' . (int)$p['id_peminjaman']) ?>">Tinjau</a></td></tr>
<?php endforeach; ?></tbody></table>
<?php if (!$data): ?><p class="empty">Tidak ada pengajuan yang menunggu persetujuan.</p><?php endif; ?></div>
<?php include __DIR__ . '/../includes/footer.php'; ?>
