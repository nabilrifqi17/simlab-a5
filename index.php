<?php
define('AKSES_AMAN', true);
require_once __DIR__ . '/config/db.php';
require_once __DIR__ . '/includes/auth.php';

// [PILAR 4: ACCOUNTABILITY] Catat kunjungan halaman publik ke system_log.txt
catat_log_file('Membuka halaman katalog ketersediaan alat lab');

$cari = trim($_GET['cari'] ?? '');

// [PILAR 5: AUDITING - ANTI SQL INJECTION] Pencarian menggunakan mysqli Prepared Statement
if ($cari !== '') {
    $keyword = '%' . $cari . '%';
    $stmt = mysqli_prepare($koneksi, "SELECT id, kode_aset, nama_aset, kategori, stok, kondisi, lokasi_rak FROM aset WHERE nama_aset LIKE ? OR kategori LIKE ? OR kode_aset LIKE ? ORDER BY id ASC");
    mysqli_stmt_bind_param($stmt, "sss", $keyword, $keyword, $keyword);
    mysqli_stmt_execute($stmt);
    $hasil = mysqli_stmt_get_result($stmt);
} else {
    $hasil = mysqli_query($koneksi, "SELECT id, kode_aset, nama_aset, kategori, stok, kondisi, lokasi_rak FROM aset ORDER BY id ASC");
}
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>SIMLAB - Katalog &amp; Ketersediaan Alat Laboratorium</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="<?= e(BASE_URL) ?>/assets/style.css" rel="stylesheet">
</head>
<body>
<nav class="simlab-navbar mb-4">
    <div class="container simlab-nav-wrap">
        <a class="simlab-brand" href="<?= e(BASE_URL) ?>/index.php">
            SIMLAB <span style="font-weight:400;font-size:0.85rem;opacity:0.85;">| Portal Inventaris Laboratorium</span>
        </a>
        <div>
            <?php if (!empty($_SESSION['login'])): ?>
                <a href="<?= e(url_beranda_role($_SESSION['role'])) ?>" class="btn btn-sm btn-warning">Ke Dashboard (<?= e($_SESSION['username']) ?>)</a>
            <?php else: ?>
                <a href="<?= e(BASE_URL) ?>/login.php" class="btn btn-sm btn-light" style="background:#fff;color:#1e3a8a;font-weight:600;">Login Petugas Lab</a>
            <?php endif; ?>
        </div>
    </div>
</nav>

<div class="container pb-5">
    <div class="card mb-4">
        <div class="card-body">
            <div class="row align-items-center">
                <div class="col-md-7 mb-2 mb-md-0">
                    <h4 class="mb-1">Cek Ketersediaan Alat Laboratorium</h4>
                    <p class="text-muted mb-0" style="font-size:0.92rem;">
                        Daftar stok dan kondisi peralatan laboratorium secara real-time. Untuk meminjam alat, silakan hubungi Operator Lab pada jam operasional.
                    </p>
                </div>
                <div class="col-md-5">
                    <form method="GET" action="" style="display:flex;gap:8px;">
                        <input type="text" name="cari" class="form-control" placeholder="Cari kode, nama, atau kategori alat..." value="<?= e($cari) ?>">
                        <button type="submit" class="btn btn-primary">Cari</button>
                        <?php if ($cari !== ''): ?>
                            <a href="<?= e(BASE_URL) ?>/index.php" class="btn btn-secondary">Reset</a>
                        <?php endif; ?>
                    </form>
                </div>
            </div>
        </div>
    </div>

    <div class="card">
        <div class="card-header">Daftar Inventaris Alat Lab</div>
        <div class="card-body p-0">
            <div class="table-responsive">
                <table class="table table-hover mb-0">
                    <thead>
                        <tr>
                            <th>Kode</th>
                            <th>Nama Alat Laboratorium</th>
                            <th>Kategori</th>
                            <th>Lokasi</th>
                            <th>Stok Tersedia</th>
                            <th>Kondisi</th>
                            <th>Aksi</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php if ($hasil && mysqli_num_rows($hasil) > 0): ?>
                            <?php while ($row = mysqli_fetch_assoc($hasil)): ?>
                                <tr>
                                    <td><code><?= e($row['kode_aset']) ?></code></td>
                                    <td><strong><?= e($row['nama_aset']) ?></strong></td>
                                    <td><?= e($row['kategori']) ?></td>
                                    <td><?= e($row['lokasi_rak']) ?></td>
                                    <td>
                                        <?php if ((int)$row['stok'] > 0): ?>
                                            <span class="badge bg-success"><?= (int)$row['stok'] ?> Unit</span>
                                        <?php else: ?>
                                            <span class="badge bg-danger">Habis (0)</span>
                                        <?php endif; ?>
                                    </td>
                                    <td>
                                        <?php if ($row['kondisi'] === 'Baik'): ?>
                                            <span class="badge bg-primary">Baik</span>
                                        <?php else: ?>
                                            <span class="badge bg-warning">Rusak</span>
                                        <?php endif; ?>
                                    </td>
                                    <td>
                                        <a href="<?= e(BASE_URL) ?>/detail_alat.php?id=<?= (int)$row['id'] ?>" class="btn btn-sm btn-primary">
                                            Detail
                                        </a>
                                    </td>
                                </tr>
                            <?php endwhile; ?>
                        <?php else: ?>
                            <tr>
                                <td colspan="7" class="text-center py-4 text-muted">Data alat tidak ditemukan.</td>
                            </tr>
                        <?php endif; ?>
                    </tbody>
                </table>
            </div>
        </div>
    </div>
</div>
</body>
</html>
