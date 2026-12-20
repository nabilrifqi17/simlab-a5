<?php
// === [PILAR 2: AUTHORIZATION - 2.4.2 PROTEKSI AKSES FILE LANGSUNG] ===
if (!defined('AKSES_AMAN')) {
    die('Akses langsung tidak diizinkan!');
}

// ============================================================================
// [PILAR 4: ACCOUNTABILITY] Pencatatan Jejak Aktivitas Pengguna (Dual Logging)
// 1. catat_log_db()   -> Mencatat perubahan data & event keamanan ke tabel activity_logs
// 2. catat_log_file() -> Mencatat kegiatan penuh (IP, URL, Referrer, Browser) ke system_log.txt
// ============================================================================

function ambil_ip_user() {
    return $_SERVER['REMOTE_ADDR'] ?? '127.0.0.1';
}

// 4.1.1 Log Perubahan Database (Menggunakan mysqli Prepared Statement - Anti SQL Injection)
function catat_log_db($koneksi, $aksi, $deskripsi, $override_username = null, $override_role = null, $override_uid = null) {
    $user_id   = $override_uid ?? ($_SESSION['user_id'] ?? null);
    $username  = $override_username ?? ($_SESSION['username'] ?? 'guest');
    $role      = $override_role ?? ($_SESSION['role'] ?? 'publik');
    $ip        = ambil_ip_user();

    $sql  = "INSERT INTO activity_logs (user_id, username, role, aksi, deskripsi, ip_address) VALUES (?, ?, ?, ?, ?, ?)";
    $stmt = mysqli_prepare($koneksi, $sql);
    if ($stmt) {
        mysqli_stmt_bind_param($stmt, "isssss", $user_id, $username, $role, $aksi, $deskripsi, $ip);
        mysqli_stmt_execute($stmt);
        mysqli_stmt_close($stmt);
    }

    // Ikut rekam event penting ini ke file teks log
    catat_log_file("[$aksi] $deskripsi", $username, $role);
}

function bersihkan_baris_log($nilai, $batas = 500) {
    $teks = str_replace(["\r", "\n"], ' ', (string)($nilai ?? ''));
    return substr($teks, 0, $batas);
}

// 4.1.2 Log Kegiatan Penuh User ke dalam file logs/system_log.txt
function catat_log_file($catatan = 'Akses Halaman', $override_username = null, $override_role = null) {
    $ip        = bersihkan_baris_log(ambil_ip_user(), 45);
    $referrer  = bersihkan_baris_log($_SERVER['HTTP_REFERER'] ?? '-');
    $url       = bersihkan_baris_log(($_SERVER['SERVER_NAME'] ?? 'localhost') . ($_SERVER['REQUEST_URI'] ?? ''));
    $userAgent = bersihkan_baris_log($_SERVER['HTTP_USER_AGENT'] ?? 'Unknown');
    $user      = bersihkan_baris_log($override_username ?? ($_SESSION['username'] ?? 'guest'), 60);
    $role      = bersihkan_baris_log($override_role ?? ($_SESSION['role'] ?? 'publik'), 30);
    $catatan   = bersihkan_baris_log($catatan, 500);
    $waktu     = date('d-m-Y / H:i:s');

    $baris_log  = "User    : " . $user . " (" . $role . ")" . PHP_EOL;
    $baris_log .= "Time    : " . $waktu . PHP_EOL;
    $baris_log .= "IP      : " . $ip . PHP_EOL;
    $baris_log .= "From    : " . $referrer . PHP_EOL;
    $baris_log .= "Url     : " . $url . PHP_EOL;
    $baris_log .= "Browser : " . $userAgent . PHP_EOL;
    $baris_log .= "Event   : " . $catatan . PHP_EOL;
    $baris_log .= "====================================================" . PHP_EOL;

    $file_path = dirname(__DIR__) . '/logs/system_log.txt';
    @file_put_contents($file_path, $baris_log, FILE_APPEND | LOCK_EX);
}
