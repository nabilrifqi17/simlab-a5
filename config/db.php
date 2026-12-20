<?php
// === [PILAR 2: AUTHORIZATION - 2.4.2 PROTEKSI AKSES FILE LANGSUNG] ===
if (!defined('AKSES_AMAN')) {
    die('Akses langsung tidak diizinkan!');
}

// Set zona waktu WIB agar jam log dan jam kerja Operator akurat
date_default_timezone_set('Asia/Jakarta');

// Konfigurasi keamanan cookie session sebelum session_start()
if (session_status() === PHP_SESSION_NONE) {
    ini_set('session.use_strict_mode', '1');
    session_set_cookie_params([
        'lifetime' => 0,
        'path'     => '/',
        'httponly' => true,
        'samesite' => 'Lax',
    ]);
    session_start();
}

// Muat parameter keamanan A5
require_once __DIR__ . '/security_config.php';

// Matikan exception fatal otomatis di PHP 8.1+ agar penanganan error mysqli konsisten di semua versi XAMPP
mysqli_report(MYSQLI_REPORT_OFF);

// Konfigurasi Database MySQL XAMPP (Default: user "root", password kosong "")
$db_host = 'localhost';
$db_user = 'root';
$db_pass = '';
$db_name = 'simlab_a5';

$koneksi = @mysqli_connect($db_host, $db_user, $db_pass, $db_name);

if (!$koneksi) {
    die(
        '<div style="font-family:sans-serif;max-width:600px;margin:50px auto;padding:24px;border:2px solid #dc2626;border-radius:10px;background:#fef2f2;color:#991b1b;">'
        . '<h3>Koneksi Database Gagal!</h3>'
        . '<p>Pastikan layanan <b>MySQL</b> di XAMPP Control Panel sudah <b>Start (Hijau)</b> dan Anda sudah mengimpor file <code>database.sql</code> ke phpMyAdmin.</p>'
        . '<p><small>Detail teknis: ' . htmlspecialchars(mysqli_connect_error(), ENT_QUOTES, 'UTF-8') . '</small></p>'
        . '</div>'
    );
}

mysqli_set_charset($koneksi, 'utf8mb4');

// === [PILAR 5: AUDITING - PROTEKSI ANTI-XSS (Cross-Site Scripting)] ===
// Semua data yang ditampilkan ke layar HTML wajib melewati fungsi e() ini
// agar script berbahaya seperti <script>alert(1)</script> diubah menjadi teks biasa.
function e($teks) {
    return htmlspecialchars((string)($teks ?? ''), ENT_QUOTES, 'UTF-8');
}
