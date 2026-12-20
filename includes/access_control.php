<?php
// === [PILAR 2: AUTHORIZATION - 2.4.2 PROTEKSI AKSES FILE LANGSUNG] ===
if (!defined('AKSES_AMAN')) {
    die('Akses langsung tidak diizinkan!');
}

require_once __DIR__ . '/auth.php';

// ============================================================================
// PENJAGA GERBANG UTAMA (Dipanggil di baris atas setiap halaman internal)
// Menggabungkan pengecekan:
// 1. Accountability  -> Rekam kunjungan halaman ke logs/system_log.txt
// 2. Authentication  -> Cek apakah user sudah login
// 3. Revoking Access -> Cek real-time apakah akun baru saja dinonaktifkan Admin
// 4. Sistem Lock     -> Cek Lock Screen manual & Auto-Lock Idle Timeout
// 5. Limiting Access -> Cek jam kerja khusus untuk role Operator Lab
// 6. Authorization   -> Cek kesesuaian Role di sisi server (redirect 403 jika melanggar)
// ============================================================================
function cek_akses($koneksi, $role_diizinkan = []) {
    // [PILAR 4: ACCOUNTABILITY] Catat setiap request halaman ke system_log.txt
    catat_log_file('Membuka halaman internal');

    // 1. [PILAR 1: AUTHENTICATION] Wajib login terlebih dahulu
    if (empty($_SESSION['login']) || empty($_SESSION['user_id'])) {
        header('Location: ' . BASE_URL . '/login.php');
        exit;
    }

    // 2. [PILAR 3: ACCESS CONTROL - 3.4 REVOKING ACCESS] Cek status aktif di database secara real-time
    $uid  = (int)$_SESSION['user_id'];
    $stmt = mysqli_prepare($koneksi, "SELECT is_active FROM users WHERE id = ? LIMIT 1");
    mysqli_stmt_bind_param($stmt, "i", $uid);
    mysqli_stmt_execute($stmt);
    $res  = mysqli_stmt_get_result($stmt);
    $akun = mysqli_fetch_assoc($res);
    mysqli_stmt_close($stmt);

    if (!$akun || (int)$akun['is_active'] === 0) {
        catat_log_db($koneksi, 'SESI_DICABUT', 'Sesi dihentikan otomatis karena akun telah dicabut/dinonaktifkan Admin');
        session_unset();
        session_destroy();
        header('Location: ' . BASE_URL . '/login.php?pesan=dicabut');
        exit;
    }

    // 3. [PILAR 3: ACCESS CONTROL - 3.5.1 SISTEM LOCK] Cek Lock manual & Auto-Lock Idle
    if (!empty($_SESSION['is_locked'])) {
        header('Location: ' . BASE_URL . '/lock.php');
        exit;
    }

    $waktu_sekarang = time();
    if (isset($_SESSION['last_activity']) && ($waktu_sekarang - $_SESSION['last_activity']) > IDLE_TIMEOUT_DETIK) {
        $_SESSION['is_locked'] = true;
        catat_log_db($koneksi, 'AUTO_LOCK', 'Layar terkunci otomatis karena idle lebih dari ' . IDLE_TIMEOUT_DETIK . ' detik');
        header('Location: ' . BASE_URL . '/lock.php');
        exit;
    }
    // Perbarui waktu aktivitas terakhir
    $_SESSION['last_activity'] = $waktu_sekarang;

    // 4. [PILAR 2: AUTHORIZATION - 2.4.1 PEMBATASAN AKSES MENU PENGGUNA]
    // Dicek sebelum pembatasan jam kerja agar pelanggaran lintas role selalu tercatat sebagai 403
    if (!empty($role_diizinkan) && !in_array($_SESSION['role'], $role_diizinkan, true)) {
        $halaman_diminta = $_SERVER['REQUEST_URI'] ?? '';
        catat_log_db($koneksi, 'AKSES_TERLARANG', 'Mencoba mengakses menu terlarang (403): ' . $halaman_diminta);
        // Redirect 302 ke halaman error/403.php (yang mengembalikan status HTTP 403)
        header('Location: ' . BASE_URL . '/error/403.php', true, 302);
        exit;
    }

    // 5. [PILAR 3: ACCESS CONTROL - 3.5.2 PEMBATASAN JAM KERJA OPERATOR]
    if ($_SESSION['role'] === 'operator') {
        $jam_sekarang = (int)date('G'); // Format 0 s/d 23 WIB
        if ($jam_sekarang < JAM_BUKA_OPERATOR || $jam_sekarang >= JAM_TUTUP_OPERATOR) {
            catat_log_db($koneksi, 'LUAR_JAM_KERJA', 'Akses Operator ditolak karena di luar jam kerja (' . $jam_sekarang . ':00 WIB)');
            header('Location: ' . BASE_URL . '/error/waktukerja.php');
            exit;
        }
    }
}
