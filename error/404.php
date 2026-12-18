<?php
define('AKSES_AMAN', true);
require_once dirname(__DIR__) . '/config/db.php';
require_once dirname(__DIR__) . '/includes/auth.php';

// ============================================================================
// [PILAR 2: AUTHORIZATION - 2.4.3 PERINGATAN AKSES HALAMAN YANG TIDAK ADA (404)]
// Dipanggil otomatis melalui konfigurasi ErrorDocument 404 pada file .htaccess
// ============================================================================
http_response_code(404);
catat_log_file('Menampilkan halaman peringatan Error 404 Not Found (Dead Link)');

$tujuan_kembali = !empty($_SESSION['login'])
    ? url_beranda_role($_SESSION['role'])
    : (BASE_URL . '/index.php');
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Error 404 Halaman Tidak Ditemukan - SIMLAB</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="<?= e(BASE_URL) ?>/assets/style.css" rel="stylesheet">
</head>
<body>
<div class="container">
    <div class="error-box" style="border-top-color:#d97706;">
        <div style="font-size:3.8rem;font-weight:900;color:#d97706;line-height:1;">404</div>
        <h4 class="mt-2" style="font-weight:700;">DEAD LINK &mdash; HALAMAN TIDAK DITEMUKAN</h4>
        <p class="mt-3 text-muted">
            Maaf, alamat tautan (URL) yang Anda ketikkan tidak tersedia di dalam sistem <strong>SIMLAB</strong>.
        </p>
        <a href="<?= e($tujuan_kembali) ?>" class="btn btn-primary mt-2">Kembali ke Halaman Utama</a>
    </div>
</div>
</body>
</html>
