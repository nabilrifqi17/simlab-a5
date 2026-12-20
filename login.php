<?php
define('AKSES_AMAN', true);
require_once __DIR__ . '/config/db.php';
require_once __DIR__ . '/includes/auth.php';

// Jika sudah login, arahkan ke halaman lock (bila terkunci) atau ke dashboard sesuai role
if (!empty($_SESSION['login'])) {
    if (!empty($_SESSION['is_locked'])) {
        header('Location: ' . BASE_URL . '/lock.php');
        exit;
    }
    header('Location: ' . url_beranda_role($_SESSION['role']));
    exit;
}

catat_log_file('Membuka halaman login');

$pesan_error = '';
$pesan_info  = '';

if (isset($_GET['pesan'])) {
    if ($_GET['pesan'] === 'logout') {
        $pesan_info = 'Anda telah berhasil keluar (logout) dari sistem.';
    } elseif ($_GET['pesan'] === 'dicabut') {
        $pesan_error = 'Sesi Anda dihentikan karena hak akses akun telah dicabut/dinonaktifkan oleh Admin.';
    }
}

// Proses saat tombol Login ditekan
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!verifikasi_csrf()) {
        $pesan_error = 'Sesi formulir tidak valid atau kedaluwarsa. Silakan muat ulang halaman dan coba lagi.';
    } else {
        $username = $_POST['username'] ?? '';
        $password = $_POST['password'] ?? '';

        if (trim($username) === '' || $password === '') {
            $pesan_error = 'Username dan Password wajib diisi!';
        } else {
            $hasil_login = proses_login($koneksi, $username, $password);
            if ($hasil_login['sukses']) {
                header('Location: ' . $hasil_login['redirect']);
                exit;
            } else {
                $pesan_error = $hasil_login['pesan'];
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
    <title>Login Sistem - SIMLAB (Konsep A5)</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="<?= e(BASE_URL) ?>/assets/style.css" rel="stylesheet">
</head>
<body>
<div class="container" style="max-width:460px;margin-top:55px;margin-bottom:50px;">
    <div class="text-center mb-3">
        <h3 style="color:#1e3a8a;font-weight:800;margin-bottom:4px;">LOGIN SIMLAB</h3>
        <div class="text-muted" style="font-size:0.9rem;">Sistem Inventaris &amp; Peminjaman Alat Laboratorium</div>
    </div>

    <div class="card" style="box-shadow:0 8px 24px rgba(15,23,42,0.08);">
        <div class="card-header text-center" style="background:#1e3a8a;color:#fff;">
            Autentikasi Pengguna (Pilar A1)
        </div>
        <div class="card-body p-4">
            <?php if ($pesan_error !== ''): ?>
                <div class="alert alert-danger" style="font-size:0.9rem;"><?= e($pesan_error) ?></div>
            <?php endif; ?>

            <?php if ($pesan_info !== ''): ?>
                <div class="alert alert-success" style="font-size:0.9rem;"><?= e($pesan_info) ?></div>
            <?php endif; ?>

            <form method="POST" action="">
                <?= csrf_field() ?>
                <div class="mb-3">
                    <label class="form-label">Username</label>
                    <input type="text" name="username" class="form-control" placeholder="Masukkan username" value="<?= e($_POST['username'] ?? '') ?>" required autofocus>
                </div>
                <div class="mb-3">
                    <label class="form-label">Password</label>
                    <input type="password" name="password" class="form-control" placeholder="Masukkan password" required>
                </div>
                <button type="submit" class="btn btn-primary w-100" style="width:100%;padding:10px;">
                    Masuk ke Sistem
                </button>
            </form>

            <div class="text-center mt-3">
                <a href="<?= e(BASE_URL) ?>/index.php" style="font-size:0.88rem;text-decoration:none;">&larr; Lihat Katalog Publik Alat Lab</a>
            </div>
        </div>
    </div>

    <!-- Panduan Akun Demo agar mudah saat ujian di depan dosen -->
    <div class="card mt-3" style="font-size:0.83rem;background:#f8fafc;">
        <div class="card-body py-2 px-3">
            <strong>Akun Demo 3 Role (+ 1 Akun Nonaktif):</strong>
            <ul class="mb-0 mt-1 ps-3">
                <li><strong>Admin Lab:</strong> <code>admin</code> / <code>admin123</code></li>
                <li><strong>Operator Lab:</strong> <code>operator</code> / <code>operator123</code></li>
                <li><strong>Kepala Lab:</strong> <code>manajer</code> / <code>manajer123</code></li>
                <li><strong>Contoh Dicabut (Revoked):</strong> <code>staf_lama</code> / <code>staf123</code></li>
            </ul>
        </div>
    </div>
</div>
</body>
</html>
