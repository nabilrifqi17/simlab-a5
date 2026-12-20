<?php
define('AKSES_AMAN', true);
require_once __DIR__ . '/config/db.php';
require_once __DIR__ . '/includes/auth.php';

// ============================================================================
// [PILAR 3: ACCESS CONTROL - 3.5.1 SISTEM LOCK SCREEN (Manual & Auto-Lock Idle)]
// ============================================================================

if (empty($_SESSION['login']) || empty($_SESSION['user_id'])) {
    header('Location: ' . BASE_URL . '/login.php');
    exit;
}

// Jika user menekan tombol "Kunci Layar" manual di Navbar (POST + CSRF)
if ($_SERVER['REQUEST_METHOD'] === 'POST' && ($_POST['aksi'] ?? '') === 'kunci') {
    if (!verifikasi_csrf()) {
        header('Location: ' . url_beranda_role($_SESSION['role']));
        exit;
    }
    $_SESSION['is_locked'] = true;
    catat_log_db($koneksi, 'MANUAL_LOCK', 'Pengguna mengunci layar sistem secara manual');
    header('Location: ' . BASE_URL . '/lock.php');
    exit;
}

// Jika sebenarnya tidak sedang terkunci, kembalikan ke beranda role
if (empty($_SESSION['is_locked'])) {
    header('Location: ' . url_beranda_role($_SESSION['role']));
    exit;
}

catat_log_file('Berada di layar terkunci (Lock Screen)');

$pesan_error = '';

// Proses buka kunci dengan password user yang sedang login (dilengkapi proteksi brute-force DB & CSRF)
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!verifikasi_csrf()) {
        $pesan_error = 'Token keamanan tidak valid. Silakan muat ulang halaman dan coba lagi.';
    } else {
        $password_input = $_POST['password'] ?? '';
        $uid            = (int)$_SESSION['user_id'];

        $stmt = mysqli_prepare($koneksi, "SELECT username, role, password, is_active, gagal_login, terkunci_sampai FROM users WHERE id = ? LIMIT 1");
        mysqli_stmt_bind_param($stmt, "i", $uid);
        mysqli_stmt_execute($stmt);
        $res  = mysqli_stmt_get_result($stmt);
        $akun = mysqli_fetch_assoc($res);
        mysqli_stmt_close($stmt);

        if (!$akun || (int)$akun['is_active'] === 0) {
            session_unset();
            session_destroy();
            header('Location: ' . BASE_URL . '/login.php?pesan=dicabut');
            exit;
        }

        // Cek apakah akun sudah terblokir karena salah password 3x
        if (!empty($akun['terkunci_sampai']) && strtotime($akun['terkunci_sampai']) > time()) {
            $ts_buka = strtotime($akun['terkunci_sampai']);
            $uname   = $akun['username'];
            session_unset();
            session_regenerate_id(true);
            $_SESSION['terkunci_sampai_ts'] = $ts_buka;
            $_SESSION['terkunci_username']  = $uname;
            header('Location: ' . BASE_URL . '/error/bloklogin.php');
            exit;
        }

        if (password_verify($password_input, $akun['password'])) {
            $stmt_reset = mysqli_prepare($koneksi, "UPDATE users SET gagal_login = 0, terkunci_sampai = NULL WHERE id = ?");
            mysqli_stmt_bind_param($stmt_reset, "i", $uid);
            mysqli_stmt_execute($stmt_reset);
            mysqli_stmt_close($stmt_reset);

            session_regenerate_id(true);
            $_SESSION['is_locked']     = false;
            $_SESSION['last_activity'] = time();
            catat_log_db($koneksi, 'UNLOCK', 'Berhasil membuka kunci layar kembali');
            header('Location: ' . url_beranda_role($_SESSION['role']));
            exit;
        } else {
            // Salah password di Lock Screen ikut dihitung ke gagal_login di database
            $hitungan_lama = (!empty($akun['terkunci_sampai']) && strtotime($akun['terkunci_sampai']) <= time()) ? 0 : (int)$akun['gagal_login'];
            $gagal_baru    = $hitungan_lama + 1;

            if ($gagal_baru >= MAX_GAGAL_LOGIN) {
                $ts_kunci  = time() + DURASI_BLOKIR_DETIK;
                $tgl_kunci = date('Y-m-d H:i:s', $ts_kunci);

                $stmt_lock = mysqli_prepare($koneksi, "UPDATE users SET gagal_login = ?, terkunci_sampai = ? WHERE id = ?");
                mysqli_stmt_bind_param($stmt_lock, "isi", $gagal_baru, $tgl_kunci, $uid);
                mysqli_stmt_execute($stmt_lock);
                mysqli_stmt_close($stmt_lock);

                catat_log_db($koneksi, 'BLOKIR_LOGIN', 'Salah password ' . MAX_GAGAL_LOGIN . ' kali di layar Lock Screen. Sesi diakhiri dan akun dikunci ' . DURASI_BLOKIR_DETIK . ' detik.', $akun['username'], $akun['role'], $uid);

                $uname = $akun['username'];
                session_unset();
                session_regenerate_id(true);
                $_SESSION['terkunci_sampai_ts'] = $ts_kunci;
                $_SESSION['terkunci_username']  = $uname;
                header('Location: ' . BASE_URL . '/error/bloklogin.php');
                exit;
            } else {
                $stmt_fail = mysqli_prepare($koneksi, "UPDATE users SET gagal_login = ?, terkunci_sampai = NULL WHERE id = ?");
                mysqli_stmt_bind_param($stmt_fail, "ii", $gagal_baru, $uid);
                mysqli_stmt_execute($stmt_fail);
                mysqli_stmt_close($stmt_fail);

                catat_log_db($koneksi, 'GAGAL_UNLOCK', 'Memasukkan password salah pada layar Lock Screen (ke-' . $gagal_baru . ' dari ' . MAX_GAGAL_LOGIN . ')');
                $pesan_error = 'Password tidak sesuai! (Percobaan gagal ke-' . $gagal_baru . ' dari ' . MAX_GAGAL_LOGIN . ')';
            }
        }
    }
}
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Sistem Terkunci (Locked) - SIMLAB</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="<?= e(BASE_URL) ?>/assets/style.css" rel="stylesheet">
</head>
<body style="background:#0f172a;color:#f8fafc;">
<div class="container" style="max-width:430px;margin-top:90px;">
    <div class="card" style="border:none;box-shadow:0 12px 30px rgba(0,0,0,0.4);">
        <div class="card-header text-center" style="background:#d97706;color:#fff;font-weight:700;letter-spacing:1px;">
            SISTEM TERKUNCI (LOCKED)
        </div>
        <div class="card-body p-4 text-center" style="color:#1e293b;">
            <h4 class="mb-0"><?= e($_SESSION['nama_lengkap']) ?></h4>
            <p class="text-muted mb-3">@<?= e($_SESSION['username']) ?> &bull; Role: <?= e(strtoupper($_SESSION['role'])) ?></p>
            <p style="font-size:0.88rem;" class="text-muted">
                Sesi Anda dikunci sementara demi keamanan akses kontrol. Masukkan password Anda untuk melanjutkan pekerjaan.
            </p>

            <?php if ($pesan_error !== ''): ?>
                <div class="alert alert-danger py-2" style="font-size:0.88rem;"><?= e($pesan_error) ?></div>
            <?php endif; ?>

            <form method="POST" action="">
                <?= csrf_field() ?>
                <div class="mb-3 text-start">
                    <label class="form-label">Password</label>
                    <input type="password" name="password" class="form-control" placeholder="Masukkan password akun Anda" required autofocus>
                </div>
                <button type="submit" class="btn btn-primary w-100" style="width:100%;">Buka Kunci (Unlock)</button>
            </form>

            <hr>
            <a href="<?= e(BASE_URL) ?>/logout.php" style="font-size:0.86rem;color:#dc2626;text-decoration:none;">
                Bukan <?= e($_SESSION['username']) ?>? Keluar &amp; ganti akun lain
            </a>
        </div>
    </div>
</div>
</body>
</html>
