<?php
define('AKSES_AMAN', true);
require_once dirname(__DIR__) . '/config/db.php';
require_once dirname(__DIR__) . '/includes/logger.php';

// ============================================================================
// [PILAR 1: AUTHENTICATION - 1.1.2 HALAMAN TUNGGU SALAH PASSWORD 3 KALI]
// ============================================================================
catat_log_file('Dialihkan ke halaman tunggu blokir login 3x (bloklogin.php)');

$target_ts  = (int)($_SESSION['terkunci_sampai_ts'] ?? (time() + DURASI_BLOKIR_DETIK));
$sisa_detik = max(0, $target_ts - time());
$akun_info  = $_SESSION['terkunci_username'] ?? '';
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Akses Login Diblokir Sementara - SIMLAB</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="<?= e(BASE_URL) ?>/assets/style.css" rel="stylesheet">
</head>
<body style="background:#111827;">
<div class="container">
    <div class="error-box" style="background:#1f2937;color:#f9fafb;border-top:5px solid #ef4444;">
        <h2 style="color:#f87171;font-weight:800;">PROTEKSI LOGIN AKTIF</h2>
        <p class="mt-3" style="font-size:1.05rem;">
            Anda sudah <strong><?= (int)MAX_GAGAL_LOGIN ?> kali</strong> melakukan kesalahan kombinasi username dan password<?= $akun_info !== '' ? ' pada akun <code>' . e($akun_info) . '</code>' : '' ?>.
        </p>
        <div id="area-tunggu" style="<?= $sisa_detik <= 0 ? 'display:none;' : '' ?>">
            <p style="color:#34d399;margin-bottom:6px;">Tunggu sebentar, Anda diperbolehkan mencoba login kembali dalam:</p>
            <div style="font-size:2.4rem;font-weight:800;color:#fbbf24;">
                <span id="hitung-detik"><?= (int)$sisa_detik ?></span> Detik
            </div>
            <p class="text-muted mt-2" style="font-size:0.82rem;color:#9ca3af !important;">
                Status penguncian dicatat di database &amp; log sistem sehingga tidak dapat dilewati dengan menghapus cookie.
            </p>
        </div>

        <div id="area-selesai" class="mt-3" style="<?= $sisa_detik > 0 ? 'display:none;' : '' ?>">
            <p style="color:#34d399;font-weight:600;">Waktu tunggu telah selesai. Silakan login kembali dengan kredensial yang benar.</p>
            <a href="<?= e(BASE_URL) ?>/login.php" class="btn btn-primary">Kembali ke Halaman Login</a>
        </div>
    </div>
</div>

<script>
(function() {
    var sisa = <?= (int)$sisa_detik ?>;
    var elDetik = document.getElementById('hitung-detik');
    var elTunggu = document.getElementById('area-tunggu');
    var elSelesai = document.getElementById('area-selesai');

    if (sisa > 0) {
        var timer = setInterval(function() {
            sisa--;
            if (sisa <= 0) {
                clearInterval(timer);
                elTunggu.style.display = 'none';
                elSelesai.style.display = 'block';
            } else {
                elDetik.textContent = sisa;
            }
        }, 1000);
    }
})();
</script>
</body>
</html>
