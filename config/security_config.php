<?php
// === [PILAR 2: AUTHORIZATION - 2.4.2 PROTEKSI AKSES FILE LANGSUNG] ===
if (!defined('AKSES_AMAN')) {
    die('Akses langsung tidak diizinkan!');
}

// ============================================================================
// PUSAT KONFIGURASI KEAMANAN & MODE DEMO UJIAN (SIMLAB A5)
// Tips Demo di Depan Dosen:
// 1. Auto-Lock Idle : Ubah IDLE_TIMEOUT_DETIK dari 1800 menjadi 15 (15 detik).
// 2. Blokir Jam Kerja: Ubah JAM_BUKA_OPERATOR menjadi 23 agar Operator langsung terblokir.
// 3. Blokir Login 3x : DURASI_BLOKIR_DETIK diset 60 detik (bisa diubah ke 20 detik).
// ============================================================================

// [PILAR 1: AUTHENTICATION] Proteksi Brute-Force Salah Password
define('MAX_GAGAL_LOGIN', 3);          // Maksimal salah password 3 kali
define('DURASI_BLOKIR_DETIK', 60);     // Waktu tunggu blokir dalam detik

// [PILAR 3: ACCESS CONTROL - 3.5.1 SISTEM LOCK] Auto-Lock saat layar tidak disentuh (Idle)
define('IDLE_TIMEOUT_DETIK', 1800);    // Default: 1800 detik (30 menit). Ganti ke 15 saat demo!

// [PILAR 3: ACCESS CONTROL - 3.5.2 PEMBATASAN JAM KERJA] Khusus Role Operator Lab
define('JAM_BUKA_OPERATOR', 7);        // Buka mulai pukul 07:00 WIB
define('JAM_TUTUP_OPERATOR', 22);      // Tutup pada pukul 22:00 WIB

// Deteksi otomatis Base URL folder di dalam htdocs (case-insensitive untuk Windows)
$doc_root = rtrim(str_replace('\\', '/', $_SERVER['DOCUMENT_ROOT'] ?? ''), '/');
$app_root = rtrim(str_replace('\\', '/', dirname(__DIR__)), '/');
if ($doc_root !== '' && strcasecmp($app_root, $doc_root) === 0) {
    $auto_base = '';
} elseif ($doc_root !== '' && strncasecmp($app_root, $doc_root . '/', strlen($doc_root) + 1) === 0) {
    $auto_base = substr($app_root, strlen($doc_root));
} else {
    $auto_base = '/simlab';
}
define('BASE_URL', $auto_base);
