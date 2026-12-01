<?php
require_once __DIR__ . '/../includes/auth.php';
require_role(['admin', 'petugas']);
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_check();
    $r = catat_pengembalian((int)($_POST['id'] ?? 0), user()['id'], $_POST['tgl_kembali'] ?? '', $_POST['kondisi'] ?? '', $_POST['catatan'] ?? '', (array)($_POST['rusak'] ?? []));
    flash($r === true ? 'success' : 'error', $r === true ? 'Pengembalian dicatat. Stok dan status diperbarui.' : $r);
    redirect('admin/pengembalian.php');
}
$aktif = rows(PEM_SELECT . "WHERE p.status_pengajuan='Approved' AND p.tgl_serah IS NOT NULL ORDER BY p.tgl_rencana_kembali");
$hist = rows("SELECT k.*, p.id_peminjaman, u.nama_lengkap peminjam, l.nama_lab, t.nama_lengkap petugas FROM pengembalian_verifikasi k
  JOIN peminjaman p ON p.id_peminjaman=k.id_peminjaman JOIN users u ON u.id_user=p.id_user LEFT JOIN lab_komputer l ON l.id_lab=p.id_lab JOIN users t ON t.id_user=k.id_petugas ORDER BY k.id_pengembalian DESC LIMIT 30");
$pageTitle = 'Pengembalian Barang'; include __DIR__ . '/../includes/header.php';
?>
<h3 class="section">Sedang Dipakai</h3>
<?php if (!$aktif): ?><div class="card"><p class="empty">Tidak ada peminjaman yang sedang dipakai.</p></div><?php endif; ?>
<?php foreach ($aktif as $p): $items = detail_items($p['id_peminjaman']); ?>
<div class="card"><div class="card-head"><div><strong>#<?= (int)$p['id_peminjaman'] ?> &middot; <?= e($p['peminjam']) ?></strong><small class="block"><?= e(objek_text($p)) ?> &middot; rencana kembali <?= tgl($p['tgl_rencana_kembali']) ?></small></div><?= badge($p) ?></div>
<form method="post" data-validate novalidate class="ret-form"><?= csrf_field() ?><input type="hidden" name="id" value="<?= (int)$p['id_peminjaman'] ?>">
  <div class="row3"><label>Tanggal kembali<input type="date" name="tgl_kembali" required value="<?= date('Y-m-d') ?>" min="<?= e(substr($p['tgl_serah'], 0, 10)) ?>"></label>
  <label>Kondisi<select name="kondisi" data-kondisi required><option value="Baik">Baik</option><option value="Rusak">Rusak</option></select></label>
  <label>Catatan kondisi<input name="catatan" maxlength="255" placeholder="Opsional"></label></div>
  <?php if ($items): ?><div class="rusak-box" hidden><p class="muted">Isi jumlah yang rusak per barang (sisanya dikembalikan ke stok):</p>
  <?php foreach ($items as $i): ?><label class="inline-lab"><?= e($i['nama_barang']) ?> (dipinjam <?= (int)$i['jumlah'] ?>)<input type="number" name="rusak[<?= (int)$i['id_detail'] ?>]" min="0" max="<?= (int)$i['jumlah'] ?>" value="0"></label><?php endforeach; ?></div><?php endif; ?>
  <button class="btn btn-ok" type="submit" data-confirm="Simpan pengembalian? Tindakan ini hanya dapat dilakukan sekali.">Catat Pengembalian</button></form></div>
<?php endforeach; ?>
<h3 class="section">Riwayat Pengembalian</h3>
<div class="card table-wrap"><table class="table"><thead><tr><th>#</th><th>Peminjam</th><th>Objek</th><th>Tgl Kembali</th><th>Kondisi</th><th>Petugas</th><th>Catatan</th></tr></thead><tbody>
<?php foreach ($hist as $h): ?><tr><td>#<?= (int)$h['id_peminjaman'] ?></td><td><?= e($h['peminjam']) ?></td><td><?= e(objek_text($h + ['nama_lab' => $h['nama_lab']])) ?></td><td><?= tgl($h['tgl_kembali']) ?></td>
<td><span class="badge <?= $h['kondisi_barang'] === 'Baik' ? 'b-ok' : 'b-bad' ?>"><?= e($h['kondisi_barang']) ?></span></td><td><?= e($h['petugas']) ?></td><td><?= e($h['catatan_kondisi'] ?: '-') ?></td></tr>
<?php endforeach; ?></tbody></table><?php if (!$hist): ?><p class="empty">Belum ada pengembalian tercatat.</p><?php endif; ?></div>
<?php include __DIR__ . '/../includes/footer.php'; ?>
