<?php
define('AKSES_AMAN', true);
require_once __DIR__ . '/config/db.php';
require_once __DIR__ . '/includes/logger.php';

// [PILAR 4: ACCOUNTABILITY] Rekam akses parameter URL ke system_log.txt
catat_log_file('Melihat detail alat lab');

// ============================================================================
// [PILAR 5: AUDITING - HALAMAN UJI ANTI SQL INJECTION (SQLMap Ready)]
// Halaman ini memiliki parameter GET ?id=... tanpa harus login sehingga sangat
// mudah diuji langsung di depan dosen dengan perintah:
// python sqlmap.py -u "http://localhost/simlab/detail_alat.php?id=1" --batch
// ============================================================================
$id_input = $_GET['id'] ?? '0';
$alat     = null;

// Tolak jika input bukan angka bulat positif, lalu gunakan Prepared Statement
if (ctype_digit((string)$id_input)) {
    $id_bersih = (int)$id_input;
    $stmt = mysqli_prepare($koneksi, "SELECT id, kode_aset, nama_aset, kategori, stok, kondisi, lokasi_rak, updated_at FROM aset WHERE id = ? LIMIT 1");
    mysqli_stmt_bind_param($stmt, "i", $id_bersih);
    mysqli_stmt_execute($stmt);
    $res  = mysqli_stmt_get_result($stmt);
    $alat = mysqli_fetch_assoc($res);
    mysqli_stmt_close($stmt);
}
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Detail Alat Lab - SIMLAB</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="<?= e(BASE_URL) ?>/assets/style.css" rel="stylesheet">
</head>
<body>
<nav class="simlab-navbar mb-4">
    <div class="container simlab-nav-wrap">
        <a class="simlab-brand" href="<?= e(BASE_URL) ?>/index.php">SIMLAB | Detail Inventaris</a>
        <a href="<?= e(BASE_URL) ?>/index.php" class="btn btn-sm btn-outline-light">&larr; Kembali ke Katalog</a>
    </div>
</nav>

<div class="container" style="max-width:720px;">
    <?php if ($alat): ?>
        <div class="card">
            <div class="card-header">Informasi Lengkap Alat Laboratorium</div>
            <div class="card-body">
                <h4 class="mb-3"><?= e($alat['nama_aset']) ?></h4>
                <table class="table">
                    <tr>
                        <th style="width:200px;">Kode Aset</th>
                        <td><code><?= e($alat['kode_aset']) ?></code></td>
                    </tr>
                    <tr>
                        <th>Kategori</th>
                        <td><?= e($alat['kategori']) ?></td>
                    </tr>
                    <tr>
                        <th>Lokasi Penyimpanan</th>
                        <td><?= e($alat['lokasi_rak']) ?></td>
                    </tr>
                    <tr>
                        <th>Stok Saat Ini</th>
                        <td>
                            <?php if ((int)$alat['stok'] > 0): ?>
                                <span class="badge bg-success"><?= (int)$alat['stok'] ?> Unit Tersedia</span>
                            <?php else: ?>
                                <span class="badge bg-danger">Stok Habis (0 Unit)</span>
                            <?php endif; ?>
                        </td>
                    </tr>
                    <tr>
                        <th>Kondisi Fisik</th>
                        <td>
                            <?php if ($alat['kondisi'] === 'Baik'): ?>
                                <span class="badge bg-primary">Baik (Siap Dipinjam)</span>
                            <?php else: ?>
                                <span class="badge bg-warning">Rusak (Tidak Dapat Dipinjam)</span>
                            <?php endif; ?>
                        </td>
                    </tr>
                    <tr>
                        <th>Pembaruan Terakhir</th>
                        <td><?= e($alat['updated_at']) ?></td>
                    </tr>
                </table>
                <div class="mt-3">
                    <a href="<?= e(BASE_URL) ?>/index.php" class="btn btn-secondary">Kembali</a>
                </div>
            </div>
        </div>
    <?php else: ?>
        <div class="alert alert-danger">
            <strong>Data Tidak Ditemukan!</strong> Parameter ID alat tidak valid atau aset tidak terdaftar di database.
        </div>
        <a href="<?= e(BASE_URL) ?>/index.php" class="btn btn-secondary">Kembali ke Katalog</a>
    <?php endif; ?>
</div>
</body>
</html>
