<?php
if (session_status() === PHP_SESSION_NONE) {
    session_set_cookie_params(['httponly' => true, 'samesite' => 'Lax', 'path' => '/']);
    session_start();
}
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/functions.php';
require_once __DIR__ . '/csrf.php';

function user() { return $_SESSION['user'] ?? null; }
function home_for($role) {
    return ['admin' => 'admin/dashboard.php', 'petugas' => 'admin/dashboard.php',
            'guru' => 'guru/dashboard.php', 'siswa' => 'siswa/dashboard.php'][$role] ?? 'login.php';
}
function require_login() {
    if (!user()) { flash('error', 'Silakan login terlebih dahulu.'); redirect('login.php'); }
}
function require_role(array $roles) {
    require_login();
    if (!in_array(user()['role'], $roles, true)) {
        http_response_code(403);
        include __DIR__ . '/../403.php';
        exit;
    }
}
