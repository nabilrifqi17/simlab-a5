<?php
define('AKSES_AMAN', true);
require_once dirname(__DIR__) . '/config/db.php';
require_once dirname(__DIR__) . '/includes/auth.php';

// ============================================================================
// [PILAR 2: AUTHORIZATION - 2.4.1 & 2.4.2 HALAMAN ERROR 403 FORBIDDEN]
// Ditampilkan saat user mengakses menu role lain atau membuka direktori terlarang
// ============================================================================
http_response_code(403);
catat_log_file('Menampilkan halaman peringatan Error 403 Forbidden');

$tujuan_kembali = !empty($_SESSION['login'])
    ? url_beranda_role($_SESSION['role'])
    : (BASE_URL . '/index.php');
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Error 403 Forbidden - SIMLAB</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="<?= e(BASE_URL) ?>/assets/style.css" rel="stylesheet">
</head>
<body>
<div class="container">
    <div class="error-box">
        <div style="font-size:3.8rem;font-weight:900;color:#dc2626;line-height:1;">403</div>
        <h4 class="mt-2" style="color:#991b1b;font-weight:700;">FORBIDDEN &mdash; AKSES DILARANG</h4>
        <p class="mt-3 text-muted">
            Anda tidak memiliki hak akses (Authorization) untuk membuka menu atau direktori sistem ini. Percobaan akses ini telah dicatat ke dalam log keamanan.
        </p>
        <p style="color:#16a34a;font-weight:600;font-size:0.92rem;">
            Halaman akan dikembalikan otomatis dalam <span id="detik">5</span> detik...
        </p>
        <a href="<?= e($tujuan_kembali) ?>" class="btn btn-primary mt-2">Kembali Sekarang</a>
    </div>
</div>
<script>
(function() {
    var s = 5;
    var el = document.getElementById('detik');
    var t = setInterval(function() {
        s--;
        if (s <= 0) {
            clearInterval(t);
            window.location.href = <?= json_encode($tujuan_kembali) ?>;
        } else {
            el.textContent = s;
        }
    }, 1000);
})();
</script>
</body>
</html>
