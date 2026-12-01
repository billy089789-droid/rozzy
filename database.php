<?php
// Konfigurasi koneksi database (XAMPP default: user root tanpa password)
define('DB_HOST', 'localhost');
define('DB_USER', 'root');
define('DB_PASS', '');
define('DB_NAME', 'si_peminjaman_sarpras');
define('APP_NAME', 'SimprasLab');

// URL dasar otomatis, sehingga folder project boleh diberi nama apa saja
$__root = rtrim(str_replace('\\', '/', realpath($_SERVER['DOCUMENT_ROOT'] ?? '')), '/');
$__app  = str_replace('\\', '/', realpath(__DIR__ . '/..'));
define('BASE_URL', $__root !== '' && strpos($__app, $__root) === 0 ? substr($__app, strlen($__root)) : '');

mysqli_report(MYSQLI_REPORT_ERROR | MYSQLI_REPORT_STRICT);
try {
    $db = new mysqli(DB_HOST, DB_USER, DB_PASS, DB_NAME);
    $db->set_charset('utf8mb4');
} catch (mysqli_sql_exception $ex) {
    http_response_code(500);
    exit('Koneksi database gagal. Pastikan MySQL aktif dan database sudah diimpor (lihat README.md).');
}

// Cek struktur database sekali per sesi: mencegah fatal error jika tabel lama masih terpakai
if (empty($_SESSION['schema_ok'])) {
    $need = ['status_pengajuan', 'alasan_tolak', 'tgl_serah', 'id_petugas_verifikasi', 'tgl_rencana_kembali'];
    $in = "'" . implode("','", $need) . "'";
    $cnt = (int)$db->query("SELECT COUNT(*) FROM information_schema.COLUMNS WHERE TABLE_SCHEMA='" . DB_NAME . "' AND TABLE_NAME='peminjaman' AND COLUMN_NAME IN ($in)")->fetch_row()[0];
    $tbl = (int)$db->query("SELECT COUNT(*) FROM information_schema.TABLES WHERE TABLE_SCHEMA='" . DB_NAME . "' AND TABLE_NAME IN ('users','lab_komputer','barang_sarpras','peminjaman','detail_peminjaman','pengembalian_verifikasi')")->fetch_row()[0];
    if ($cnt !== count($need) || $tbl !== 6) {
        http_response_code(500);
        exit('<h3>Struktur database belum sesuai</h3><p>Database <b>' . DB_NAME . '</b> masih berstruktur lama atau belum lengkap. '
           . 'Buka phpMyAdmin, pilih tab <b>Import</b>, lalu impor ulang file <b>database/si_peminjaman_sarpras.sql</b> '
           . '(file ini otomatis menghapus dan membuat ulang database), kemudian muat ulang halaman ini.</p>');
    }
    $_SESSION['schema_ok'] = true;
}
