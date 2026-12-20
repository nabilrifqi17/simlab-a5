<?php
// === [PILAR 2: AUTHORIZATION - 2.4.2 PROTEKSI AKSES FILE LANGSUNG] ===
if (!defined('AKSES_AMAN')) {
    die('Akses langsung tidak diizinkan!');
}

require_once __DIR__ . '/logger.php';

// Helper CSRF Token (melindungi semua form POST dari Cross-Site Request Forgery)
function csrf_token() {
    if (empty($_SESSION['csrf_token'])) {
        $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
    }
    return $_SESSION['csrf_token'];
}

function csrf_field() {
    return '<input type="hidden" name="csrf_token" value="' . e(csrf_token()) . '">';
}

function verifikasi_csrf($token = null) {
    $input = $token ?? ($_POST['csrf_token'] ?? '');
    if (empty($_SESSION['csrf_token']) || !is_string($input) || !hash_equals($_SESSION['csrf_token'], $input)) {
        return false;
    }
    return true;
}

// Helper untuk mendapatkan URL beranda sesuai jabatan user
function url_beranda_role($role) {
    if ($role === 'admin') {
        return BASE_URL . '/admin/index.php';
    } elseif ($role === 'operator') {
        return BASE_URL . '/operator/index.php';
    } elseif ($role === 'manajer') {
        return BASE_URL . '/manajer/index.php';
    }
    return BASE_URL . '/login.php';
}

// ============================================================================
// [PILAR 1: AUTHENTICATION] Proses Pengesahan Identitas User
// - Prepared Statement (Anti SQL Injection)
// - Verifikasi Hash Bcrypt (password_verify)
// - Hitung gagal login 3x di Database (gagal_login & terkunci_sampai)
// - Cek Pencabutan Akses (is_active == 0)
// ============================================================================
function proses_login($koneksi, $username, $password) {
    $username = trim($username);

    // Cek jika browser/session ini sedang kena blokir karena menebak username tak terdaftar 3x
    if (!empty($_SESSION['blokir_umum_sampai']) && $_SESSION['blokir_umum_sampai'] > time()) {
        $_SESSION['terkunci_sampai_ts'] = $_SESSION['blokir_umum_sampai'];
        header('Location: ' . BASE_URL . '/error/bloklogin.php');
        exit;
    }

    // [PILAR 5: AUDITING - ANTI SQL INJECTION] Gunakan mysqli_prepare
    $sql  = "SELECT id, username, password, nama_lengkap, role, is_active, gagal_login, terkunci_sampai FROM users WHERE username = ? LIMIT 1";
    $stmt = mysqli_prepare($koneksi, $sql);
    mysqli_stmt_bind_param($stmt, "s", $username);
    mysqli_stmt_execute($stmt);
    $result = mysqli_stmt_get_result($stmt);
    $user   = mysqli_fetch_assoc($result);
    mysqli_stmt_close($stmt);

    // Jika username ditemukan di database
    if ($user) {
        // 1. Cek apakah akun ini sedang dalam masa tunggu blokir (salah password 3x di DB)
        if (!empty($user['terkunci_sampai'])) {
            $waktu_buka = strtotime($user['terkunci_sampai']);
            if ($waktu_buka > time()) {
                $_SESSION['terkunci_sampai_ts'] = $waktu_buka;
                $_SESSION['terkunci_username']  = $user['username'];
                catat_log_db($koneksi, 'BLOKIR_LOGIN', 'Mencoba login saat akun masih dalam masa tunggu blokir', $user['username'], $user['role'], $user['id']);
                header('Location: ' . BASE_URL . '/error/bloklogin.php');
                exit;
            }
        }

        // 2. [PILAR 3: ACCESS CONTROL - 3.4 REVOKING ACCESS] Cek apakah akun sudah dicabut/dinonaktifkan Admin
        if ((int)$user['is_active'] === 0) {
            catat_log_db($koneksi, 'AKSES_DICABUT', 'Percobaan login ditolak karena hak akses akun telah dicabut (nonaktif)', $user['username'], $user['role'], $user['id']);
            return [
                'sukses' => false,
                'pesan'  => 'Akses Ditolak! Hak akses akun ini telah dicabut (dinonaktifkan) oleh Administrator.'
            ];
        }

        // 3. [PILAR 1: AUTHENTICATION] Verifikasi Password dengan Hash Bcrypt
        if (password_verify($password, $user['password'])) {
            // Reset catatan gagal login di database menjadi 0
            $stmt_reset = mysqli_prepare($koneksi, "UPDATE users SET gagal_login = 0, terkunci_sampai = NULL WHERE id = ?");
            mysqli_stmt_bind_param($stmt_reset, "i", $user['id']);
            mysqli_stmt_execute($stmt_reset);
            mysqli_stmt_close($stmt_reset);

            // Perbarui ID session untuk keamanan (mencegah Session Fixation)
            session_regenerate_id(true);

            $_SESSION['login']         = true;
            $_SESSION['user_id']       = (int)$user['id'];
            $_SESSION['username']      = $user['username'];
            $_SESSION['nama_lengkap']  = $user['nama_lengkap'];
            $_SESSION['role']          = $user['role'];
            $_SESSION['is_locked']     = false;
            $_SESSION['last_activity'] = time();
            $_SESSION['gagal_umum']    = 0;

            catat_log_db($koneksi, 'LOGIN', 'Berhasil login ke dalam sistem SIMLAB');

            return [
                'sukses'   => true,
                'redirect' => url_beranda_role($user['role'])
            ];
        } else {
            // Password SALAH -> Hitung kenaikan gagal_login di database
            // Jika masa blokir sebelumnya sudah lewat, mulai hitung dari 1 lagi
            $hitungan_lama = (!empty($user['terkunci_sampai']) && strtotime($user['terkunci_sampai']) <= time()) ? 0 : (int)$user['gagal_login'];
            $gagal_baru    = $hitungan_lama + 1;

            if ($gagal_baru >= MAX_GAGAL_LOGIN) {
                $ts_kunci   = time() + DURASI_BLOKIR_DETIK;
                $tgl_kunci  = date('Y-m-d H:i:s', $ts_kunci);

                $stmt_lock = mysqli_prepare($koneksi, "UPDATE users SET gagal_login = ?, terkunci_sampai = ? WHERE id = ?");
                mysqli_stmt_bind_param($stmt_lock, "isi", $gagal_baru, $tgl_kunci, $user['id']);
                mysqli_stmt_execute($stmt_lock);
                mysqli_stmt_close($stmt_lock);

                $_SESSION['terkunci_sampai_ts'] = $ts_kunci;
                $_SESSION['terkunci_username']  = $user['username'];

                catat_log_db($koneksi, 'BLOKIR_LOGIN', 'Salah password ' . MAX_GAGAL_LOGIN . ' kali berturut-turut. Akun dikunci selama ' . DURASI_BLOKIR_DETIK . ' detik.', $user['username'], $user['role'], $user['id']);

                header('Location: ' . BASE_URL . '/error/bloklogin.php');
                exit;
            } else {
                $stmt_fail = mysqli_prepare($koneksi, "UPDATE users SET gagal_login = ?, terkunci_sampai = NULL WHERE id = ?");
                mysqli_stmt_bind_param($stmt_fail, "ii", $gagal_baru, $user['id']);
                mysqli_stmt_execute($stmt_fail);
                mysqli_stmt_close($stmt_fail);

                catat_log_db($koneksi, 'GAGAL_LOGIN', 'Gagal login (password salah ke-' . $gagal_baru . ' dari ' . MAX_GAGAL_LOGIN . ')', $user['username'], $user['role'], $user['id']);

                return [
                    'sukses' => false,
                    'pesan'  => 'Maaf, Username atau Password Anda salah! (Percobaan gagal ke-' . $gagal_baru . ' dari ' . MAX_GAGAL_LOGIN . ')'
                ];
            }
        }
    }

    // Jika username TIDAK terdaftar di database (termasuk saat uji input SQL Injection "' OR '1'='1")
    $_SESSION['gagal_umum'] = (int)($_SESSION['gagal_umum'] ?? 0) + 1;
    $percobaan = $_SESSION['gagal_umum'];

    catat_log_db($koneksi, 'GAGAL_LOGIN', 'Percobaan login dengan username tidak terdaftar: ' . substr($username, 0, 40) . ' (ke-' . $percobaan . ')', 'guest', 'publik', null);

    if ($percobaan >= MAX_GAGAL_LOGIN) {
        $ts_kunci = time() + DURASI_BLOKIR_DETIK;
        $_SESSION['blokir_umum_sampai'] = $ts_kunci;
        $_SESSION['terkunci_sampai_ts'] = $ts_kunci;
        $_SESSION['terkunci_username']  = $username;
        $_SESSION['gagal_umum']         = 0;

        catat_log_db($koneksi, 'BLOKIR_LOGIN', 'Percobaan login username tak terdaftar ' . MAX_GAGAL_LOGIN . ' kali berturut-turut: ' . substr($username, 0, 40) . '. Sesi diblokir ' . DURASI_BLOKIR_DETIK . ' detik.', 'guest', 'publik', null);

        header('Location: ' . BASE_URL . '/error/bloklogin.php');
        exit;
    }

    return [
        'sukses' => false,
        'pesan'  => 'Maaf, Username atau Password Anda salah! (Percobaan gagal ke-' . $percobaan . ' dari ' . MAX_GAGAL_LOGIN . ')'
    ];
}
