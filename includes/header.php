<?php
// === [PILAR 2: AUTHORIZATION - 2.4.2 PROTEKSI AKSES FILE LANGSUNG] ===
if (!defined('AKSES_AMAN')) {
    die('Akses langsung tidak diizinkan!');
}

$judul_halaman = $judul_halaman ?? 'SIMLAB - Sistem Inventaris & Peminjaman Lab';
$role_aktif    = $_SESSION['role'] ?? '';
$nama_aktif    = $_SESSION['nama_lengkap'] ?? '';
$uri_aktif     = $_SERVER['SCRIPT_NAME'] ?? '';

$label_role = [
    'admin'    => 'ADMIN LAB',
    'operator' => 'OPERATOR LAB',
    'manajer'  => 'KEPALA LAB'
];
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?= e($judul_halaman) ?></title>
    <!-- Bootstrap 5 CDN + Local Fallback CSS agar tetap rapi walau offline -->
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="<?= e(BASE_URL) ?>/assets/style.css" rel="stylesheet">
</head>
<body>
<nav class="simlab-navbar mb-4">
    <div class="container simlab-nav-wrap">
        <div style="display:flex;align-items:center;gap:18px;flex-wrap:wrap;">
            <a class="simlab-brand" href="<?= e(url_beranda_role($role_aktif)) ?>">
                SIMLAB <span style="font-weight:400;font-size:0.85rem;opacity:0.85;">| Keamanan A5</span>
            </a>

            <!-- [PILAR 2 & 3: AUTHORIZATION & LIMITING ACCESS] Menu ditampilkan sesuai Role -->
            <div class="simlab-menu">
                <?php if ($role_aktif === 'admin'): ?>
                    <a href="<?= e(BASE_URL) ?>/admin/index.php" class="<?= strpos($uri_aktif, '/admin/index.php') !== false ? 'active' : '' ?>">Beranda</a>
                    <a href="<?= e(BASE_URL) ?>/admin/users.php" class="<?= strpos($uri_aktif, '/admin/users.php') !== false ? 'active' : '' ?>">Data Pengguna</a>
                    <a href="<?= e(BASE_URL) ?>/admin/aset.php" class="<?= strpos($uri_aktif, '/admin/aset.php') !== false ? 'active' : '' ?>">Data Alat Lab</a>
                    <a href="<?= e(BASE_URL) ?>/admin/logs.php" class="<?= strpos($uri_aktif, '/admin/logs.php') !== false ? 'active' : '' ?>">Activity Log</a>
                <?php elseif ($role_aktif === 'operator'): ?>
                    <a href="<?= e(BASE_URL) ?>/operator/index.php" class="<?= strpos($uri_aktif, '/operator/index.php') !== false ? 'active' : '' ?>">Beranda</a>
                    <a href="<?= e(BASE_URL) ?>/operator/peminjaman.php" class="<?= strpos($uri_aktif, '/operator/peminjaman.php') !== false ? 'active' : '' ?>">Peminjaman &amp; Pengembalian</a>
                <?php elseif ($role_aktif === 'manajer'): ?>
                    <a href="<?= e(BASE_URL) ?>/manajer/index.php" class="<?= strpos($uri_aktif, '/manajer/index.php') !== false ? 'active' : '' ?>">Dashboard Statistik</a>
                    <a href="<?= e(BASE_URL) ?>/manajer/laporan.php" class="<?= strpos($uri_aktif, '/manajer/laporan.php') !== false ? 'active' : '' ?>">Laporan Lab (Read-Only)</a>
                <?php endif; ?>
            </div>
        </div>

        <div style="display:flex;align-items:center;gap:8px;flex-wrap:wrap;">
            <span class="badge bg-info" style="font-size:0.78rem;">
                <?= e($label_role[$role_aktif] ?? strtoupper($role_aktif)) ?>: <?= e($nama_aktif) ?>
            </span>
            <!-- [PILAR 3: ACCESS CONTROL - 3.5.1 TOMBOL LOCK MANUAL (POST + CSRF)] -->
            <form method="POST" action="<?= e(BASE_URL) ?>/lock.php" style="display:inline;margin:0;">
                <?= csrf_field() ?>
                <input type="hidden" name="aksi" value="kunci">
                <button type="submit" class="btn btn-sm btn-warning" title="Kunci layar sementara">
                    Kunci Layar
                </button>
            </form>
            <a href="<?= e(BASE_URL) ?>/logout.php" class="btn btn-sm btn-danger" onclick="return confirm('Yakin ingin keluar dari sistem?');">
                Log Out
            </a>
        </div>
    </div>
</nav>
<div class="container pb-5">
