<?php
define('AKSES_AMAN', true);
require_once dirname(__DIR__) . '/config/db.php';
require_once dirname(__DIR__) . '/includes/logger.php';

// ============================================================================
// [PILAR 3: ACCESS CONTROL - 3.5.2 PEMBATASAN AKSES DI LUAR JAM KERJA OPERATOR]
// ============================================================================
http_response_code(403);
catat_log_file('Ditolak oleh pembatasan jam kerja Operator (waktukerja.php)');

$jam_buka_str  = sprintf('%02d:00', JAM_BUKA_OPERATOR);
$jam_tutup_str = sprintf('%02d:00', JAM_TUTUP_OPERATOR);
$jam_skrg_str  = date('H:i:s');
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Pembatasan Jam Kerja - SIMLAB</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="<?= e(BASE_URL) ?>/assets/style.css" rel="stylesheet">
</head>
<body style="background:#111827;">
<div class="container">
    <div class="error-box" style="background:#1f2937;color:#f9fafb;border-top:5px solid #f59e0b;">
        <div style="font-size:3rem;font-weight:900;color:#f87171;">403 &mdash; DILUAR JAM KERJA</div>
        <p class="mt-3" style="font-size:1.05rem;color:#fca5a5;">
            Tidak diperbolehkan mengakses layanan <strong>Operator Lab</strong> di luar jam operasional!
        </p>
        <div class="p-3 my-3" style="background:#111827;border-radius:8px;">
            <div style="color:#34d399;font-weight:700;font-size:1.1rem;">
                Silakan akses pada jam <?= e($jam_buka_str) ?> sampai <?= e($jam_tutup_str) ?> WIB
            </div>
            <div style="font-size:0.86rem;color:#9ca3af;" class="mt-1">
                Waktu server saat ini: <strong><?= e($jam_skrg_str) ?> WIB</strong>
            </div>
        </div>
        <a href="<?= e(BASE_URL) ?>/logout.php" class="btn btn-warning">Logout &amp; Kembali ke Halaman Login</a>
    </div>
</div>
</body>
</html>
