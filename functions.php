<?php
function e($v) { return htmlspecialchars((string)$v, ENT_QUOTES, 'UTF-8'); }
function url($p = '') { return BASE_URL . '/' . ltrim($p, '/'); }
function redirect($p) { header('Location: ' . url($p)); exit; }
function flash($type = null, $msg = null) {
    if ($type !== null) { $_SESSION['flash'][] = [$type, $msg]; return null; }
    $f = $_SESSION['flash'] ?? []; unset($_SESSION['flash']); return $f;
}
// ---- Database helper (selalu prepared statement) ----
function q($sql, $params = []) {
    global $db;
    $st = $db->prepare($sql);
    if ($params) {
        $t = ''; foreach ($params as $p) $t .= is_int($p) ? 'i' : 's';
        $st->bind_param($t, ...$params);
    }
    $st->execute();
    return $st;
}
function rows($sql, $p = []) { return q($sql, $p)->get_result()->fetch_all(MYSQLI_ASSOC); }
function row($sql, $p = []) { $r = rows($sql, $p); return $r[0] ?? null; }
function val($sql, $p = []) { $r = q($sql, $p)->get_result()->fetch_row(); return $r ? $r[0] : null; }
// ---- Tampilan ----
function tgl($d) { return $d ? date('d/m/Y', strtotime($d)) : '-'; }
function jam($t) { return $t ? substr($t, 0, 5) : '-'; }
function status_info($p) {
    $s = $p['status_pengajuan'];
    if ($s === 'Approved') return !empty($p['tgl_serah']) ? ['Dipakai', 'info'] : ['Disetujui', 'ok'];
    return ['Pending' => ['Menunggu', 'warn'], 'Rejected' => ['Ditolak', 'bad'], 'Selesai' => ['Selesai', 'done']][$s] ?? [$s, 'done'];
}
function badge($p) { [$l, $c] = status_info($p); return '<span class="badge b-' . $c . '">' . e($l) . '</span>'; }
function valid_date($d) { $x = DateTime::createFromFormat('Y-m-d', (string)$d); return $x && $x->format('Y-m-d') === $d; }
function valid_time($t) { return (bool)preg_match('/^([01]\d|2[0-3]):[0-5]\d$/', (string)$t); }
function icon($n) {
    $p = ['home' => '<path d="M3 11l9-8 9 8v10a1 1 0 0 1-1 1h-5v-7H9v7H4a1 1 0 0 1-1-1z"/>',
        'users' => '<circle cx="9" cy="8" r="4"/><path d="M2 21v-1a6 6 0 0 1 6-6h2a6 6 0 0 1 6 6v1M17 4a4 4 0 0 1 0 8M22 21v-1a6 6 0 0 0-4-5.6"/>',
        'box' => '<path d="M21 8l-9-5-9 5v8l9 5 9-5zM3 8l9 5 9-5M12 13v8"/>',
        'list' => '<path d="M8 6h13M8 12h13M8 18h13M3 6h.01M3 12h.01M3 18h.01"/>',
        'undo' => '<path d="M3 7v6h6M3 13a9 9 0 1 0 3-7"/>',
        'file' => '<path d="M14 3H6a1 1 0 0 0-1 1v16a1 1 0 0 0 1 1h12a1 1 0 0 0 1-1V8zM14 3v5h5M9 13h6M9 17h6"/>',
        'user' => '<circle cx="12" cy="8" r="4"/><path d="M4 21v-1a6 6 0 0 1 6-6h4a6 6 0 0 1 6 6v1"/>',
        'check' => '<path d="M20 6L9 17l-5-5"/>',
        'plus' => '<path d="M12 5v14M5 12h14"/>',
        'out' => '<path d="M9 21H5a1 1 0 0 1-1-1V4a1 1 0 0 1 1-1h4M16 17l5-5-5-5M21 12H9"/>',
        'menu' => '<path d="M3 6h18M3 12h18M3 18h18"/>',
        'clock' => '<circle cx="12" cy="12" r="9"/><path d="M12 7v5l3 2"/>',
        'x' => '<path d="M18 6L6 18M6 6l12 12"/>'];
    return '<svg class="ic" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.9" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">' . ($p[$n] ?? '') . '</svg>';
}
// ---- Statistik bulanan (6 bulan terakhir) untuk grafik ----
function monthly_counts($where = '1=1', $params = []) {
    $nm = ['01'=>'Jan','02'=>'Feb','03'=>'Mar','04'=>'Apr','05'=>'Mei','06'=>'Jun','07'=>'Jul','08'=>'Agu','09'=>'Sep','10'=>'Okt','11'=>'Nov','12'=>'Des'];
    $m = [];
    for ($i = 5; $i >= 0; $i--) $m[date('Y-m', strtotime(date('Y-m-01') . " -$i month"))] = 0;
    $r = rows("SELECT DATE_FORMAT(tgl_pinjam,'%Y-%m') ym, COUNT(*) c FROM peminjaman WHERE $where AND tgl_pinjam >= ? GROUP BY ym",
              array_merge($params, [array_key_first($m) . '-01']));
    foreach ($r as $x) if (isset($m[$x['ym']])) $m[$x['ym']] = (int)$x['c'];
    $labels = []; foreach (array_keys($m) as $k) $labels[] = $nm[substr($k, 5)] . ' ' . substr($k, 2, 2);
    return ['labels' => $labels, 'values' => array_values($m)];
}
function chart_box($title, $data) {
    echo '<div class="card"><h3>' . e($title) . '</h3><canvas class="chart" height="220" data-chart="' . e(json_encode($data)) . '"></canvas></div>';
}
function detail_items($id) {
    return rows('SELECT d.*, b.nama_barang FROM detail_peminjaman d JOIN barang_sarpras b ON b.id_barang=d.id_barang WHERE d.id_peminjaman=?', [$id]);
}
function objek_text($p) {
    if (!empty($p['nama_lab'])) return 'Lab: ' . $p['nama_lab'];
    $it = detail_items($p['id_peminjaman']); $o = [];
    foreach ($it as $i) $o[] = $i['nama_barang'] . ' (' . $i['jumlah'] . ')';
    return implode(', ', $o) ?: '-';
}
const PEM_SELECT = 'SELECT p.*, u.nama_lengkap AS peminjam, l.nama_lab, v.nama_lengkap AS verifikator
    FROM peminjaman p JOIN users u ON u.id_user=p.id_user
    LEFT JOIN lab_komputer l ON l.id_lab=p.id_lab LEFT JOIN users v ON v.id_user=p.id_petugas_verifikasi ';

// ================= LOGIKA TRANSAKSI =================
function cek_bentrok_lab($lab, $tgl, $mulai, $selesai, $status, $kecuali = 0) {
    $in = "'" . implode("','", $status) . "'";
    return (int)val("SELECT COUNT(*) FROM peminjaman WHERE id_lab=? AND tgl_pinjam=? AND status_pengajuan IN ($in)
        AND id_peminjaman<>? AND jam_mulai < ? AND jam_selesai > ?", [$lab, $tgl, $kecuali, $selesai, $mulai]) > 0;
}
// Persetujuan / penolakan (guru atau petugas). Stok TIDAK berubah di tahap ini.
function proses_persetujuan($id, $aksi, $alasan, $uid) {
    global $db;
    $db->begin_transaction();
    try {
        $p = row('SELECT * FROM peminjaman WHERE id_peminjaman=? FOR UPDATE', [$id]);
        if (!$p || $p['status_pengajuan'] !== 'Pending') throw new Exception('Pengajuan tidak ditemukan atau sudah diproses.');
        if ((int)$p['id_user'] === (int)$uid) throw new Exception('Anda tidak dapat memproses pengajuan milik sendiri.');
        if ($aksi === 'setuju') {
            if ($p['id_lab'] && cek_bentrok_lab($p['id_lab'], $p['tgl_pinjam'], substr($p['jam_mulai'],0,5), substr($p['jam_selesai'],0,5), ['Approved'], $id))
                throw new Exception('Jadwal laboratorium bentrok dengan peminjaman lain yang sudah disetujui.');
            q("UPDATE peminjaman SET status_pengajuan='Approved', id_petugas_verifikasi=?, alasan_tolak=NULL WHERE id_peminjaman=?", [(int)$uid, (int)$id]);
        } else {
            if (mb_strlen(trim($alasan)) < 5) throw new Exception('Alasan penolakan wajib diisi (minimal 5 karakter).');
            q("UPDATE peminjaman SET status_pengajuan='Rejected', id_petugas_verifikasi=?, alasan_tolak=? WHERE id_peminjaman=?", [(int)$uid, mb_substr(trim($alasan),0,255), (int)$id]);
        }
        $db->commit(); return true;
    } catch (Throwable $ex) { $db->rollback(); return $ex->getMessage(); }
}
// Serah terima: di sinilah stok dikurangi (sekali saja, dijaga oleh tgl_serah IS NULL + row lock)
function serah_terima($id) {
    global $db;
    $db->begin_transaction();
    try {
        $p = row('SELECT * FROM peminjaman WHERE id_peminjaman=? FOR UPDATE', [$id]);
        if (!$p || $p['status_pengajuan'] !== 'Approved') throw new Exception('Hanya pengajuan berstatus Disetujui yang dapat diserahkan.');
        if ($p['tgl_serah']) throw new Exception('Serah terima sudah pernah dicatat.');
        if ($p['id_lab']) {
            $l = row('SELECT * FROM lab_komputer WHERE id_lab=? FOR UPDATE', [(int)$p['id_lab']]);
            if (!$l || $l['status'] !== 'Tersedia') throw new Exception('Laboratorium sedang tidak tersedia (status: ' . ($l['status'] ?? '-') . ').');
            q("UPDATE lab_komputer SET status='Dipakai' WHERE id_lab=?", [(int)$p['id_lab']]);
        } else {
            foreach (detail_items($id) as $d) {
                $b = row('SELECT jumlah_stok FROM barang_sarpras WHERE id_barang=? FOR UPDATE', [(int)$d['id_barang']]);
                if (!$b || (int)$b['jumlah_stok'] < (int)$d['jumlah']) throw new Exception('Stok "' . $d['nama_barang'] . '" tidak mencukupi untuk diserahkan.');
                q('UPDATE barang_sarpras SET jumlah_stok=jumlah_stok-? WHERE id_barang=?', [(int)$d['jumlah'], (int)$d['id_barang']]);
            }
        }
        q('UPDATE peminjaman SET tgl_serah=NOW() WHERE id_peminjaman=?', [(int)$id]);
        $db->commit(); return true;
    } catch (Throwable $ex) { $db->rollback(); return $ex->getMessage(); }
}
// Pengembalian: hanya sekali (UNIQUE id_peminjaman + cek status). Barang baik kembali ke stok, rusak ke jumlah_rusak.
function catat_pengembalian($id, $uid, $tglK, $kondisi, $catatan, $rusakMap) {
    global $db;
    $db->begin_transaction();
    try {
        $p = row('SELECT * FROM peminjaman WHERE id_peminjaman=? FOR UPDATE', [$id]);
        if (!$p || $p['status_pengajuan'] !== 'Approved' || !$p['tgl_serah']) throw new Exception('Peminjaman belum diserahterimakan atau sudah selesai.');
        if (val('SELECT COUNT(*) FROM pengembalian_verifikasi WHERE id_peminjaman=?', [(int)$id])) throw new Exception('Pengembalian untuk transaksi ini sudah dicatat.');
        if (!valid_date($tglK) || $tglK < substr($p['tgl_serah'], 0, 10)) throw new Exception('Tanggal pengembalian tidak valid (tidak boleh sebelum tanggal serah terima).');
        if (!in_array($kondisi, ['Baik', 'Rusak'], true)) throw new Exception('Kondisi barang tidak valid.');
        if ($p['id_lab']) {
            q('UPDATE lab_komputer SET status=? WHERE id_lab=?', [$kondisi === 'Baik' ? 'Tersedia' : 'Perbaikan', (int)$p['id_lab']]);
        } else {
            $total = 0;
            foreach (detail_items($id) as $d) {
                $r = $kondisi === 'Rusak' ? max(0, min((int)$d['jumlah'], (int)($rusakMap[$d['id_detail']] ?? 0))) : 0;
                $total += $r;
                q('UPDATE barang_sarpras SET jumlah_stok=jumlah_stok+?, jumlah_rusak=jumlah_rusak+? WHERE id_barang=?', [(int)$d['jumlah'] - $r, $r, (int)$d['id_barang']]);
                q('UPDATE detail_peminjaman SET jumlah_rusak=? WHERE id_detail=?', [$r, (int)$d['id_detail']]);
            }
            if ($kondisi === 'Rusak' && $total < 1) throw new Exception('Kondisi Rusak: isi jumlah barang yang rusak minimal 1.');
        }
        q('INSERT INTO pengembalian_verifikasi (id_peminjaman,id_petugas,tgl_kembali,kondisi_barang,catatan_kondisi) VALUES (?,?,?,?,?)',
          [(int)$id, (int)$uid, $tglK, $kondisi, mb_substr(trim($catatan), 0, 255)]);
        q("UPDATE peminjaman SET status_pengajuan='Selesai' WHERE id_peminjaman=?", [(int)$id]);
        $db->commit(); return true;
    } catch (Throwable $ex) { $db->rollback(); return $ex->getMessage(); }
}

// Form setujui/tolak (dipakai guru dan admin/petugas)
function form_persetujuan($id, $action) {
    return '<form method="post" action="' . e($action) . '" class="approve-form" data-validate novalidate>' . csrf_field() .
        '<input type="hidden" name="id" value="' . (int)$id . '">' .
        '<label>Alasan penolakan (wajib jika menolak)<textarea name="alasan" rows="2" maxlength="255" placeholder="Contoh: jadwal bentrok / stok tidak tersedia"></textarea></label>' .
        '<div class="btn-row"><button class="btn btn-ok" name="aksi" value="setuju" type="submit" data-confirm="Setujui pengajuan ini?">Setujui</button>' .
        '<button class="btn btn-bad" name="aksi" value="tolak" type="submit" data-require="alasan" data-confirm="Tolak pengajuan ini?">Tolak</button></div></form>';
}
function handle_persetujuan($redirectTo) {
    csrf_check();
    $aksi = $_POST['aksi'] ?? '';
    if (!in_array($aksi, ['setuju', 'tolak'], true)) { flash('error', 'Aksi tidak valid.'); redirect($redirectTo); }
    $r = proses_persetujuan((int)($_POST['id'] ?? 0), $aksi, $_POST['alasan'] ?? '', user()['id']);
    if ($r === true) flash('success', $aksi === 'setuju' ? 'Pengajuan disetujui.' : 'Pengajuan ditolak dan alasan tersimpan.');
    else flash('error', $r);
    redirect($redirectTo);
}
