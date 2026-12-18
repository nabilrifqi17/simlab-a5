<?php
define('AKSES_AMAN', true);
require_once __DIR__ . '/config/db.php';
require_once __DIR__ . '/includes/logger.php';

if (!empty($_SESSION['login'])) {
    catat_log_db($koneksi, 'LOGOUT', 'Pengguna berhasil keluar (logout) dari sistem');
}

$_SESSION = [];
if (ini_get('session.use_cookies')) {
    $params = session_get_cookie_params();
    setcookie(session_name(), '', time() - 42000, $params['path'], $params['domain'], $params['secure'], $params['httponly']);
}
session_destroy();

header('Location: ' . BASE_URL . '/login.php?pesan=logout');
exit;
