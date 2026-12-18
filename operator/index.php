<?php
define('AKSES_AMAN', true);
require_once dirname(__DIR__) . '/config/db.php';
require_once dirname(__DIR__) . '/includes/access_control.php';

// [PILAR 2 & 3: AUTHORIZATION & LIMITING JAM KERJA]
// Hanya boleh diakses role 'operator' dan otomatis dicek jam operasionalnya di cek_akses()
cek_akses($koneksi, ['operator']);

$stok_siap   = (int)mysqli_fetch_assoc(mysqli_query($koneksi, "SELECT COUNT(*) AS total FROM aset WHERE stok > 0 AND kondisi = 'Baik'"))['total'];
$stok_habis  = (int)mysqli_fetch_assoc(mysqli_query($koneksi, "SELECT COUNT(*) AS total FROM aset WHERE stok <= 0 OR kondisi = 'Rusak'"))['total'];
$pinjam_aktif = mysqli_query($koneksi, "SELECT p.id, p.nama_peminjam, p.nim_nip, p.jumlah, p.tgl_pinjam, a.kode_aset, a.nama_aset
                                        FROM peminjaman p
                                        JOIN aset a ON p.aset_id = a.id
                                        WHERE p.status = 'Dipinjam'
                                        ORDER BY p.id DESC");

$judul_halaman = 'Dashboard Operator Lab - SIMLAB';
require_once dirname(__DIR__) . '/includes/header.php';
?>

<div class="alert alert-success d-flex justify-content-between align-items-center flex-wrap gap-2">
    <div>
        <strong>Selamat bertugas, <?= e($_SESSION['nama_lengkap']) ?>!</strong>
        Anda masuk sebagai <strong>Operator Laboratorium</strong>.
    </div>
    <span class="badge bg-primary">
        Jam Layanan Aktif: <?= sprintf('%02d:00', JAM_BUKA_OPERATOR) ?> &ndash; <?= sprintf('%02d:00', JAM_TUTUP_OPERATOR) ?> WIB (Sekarang: <?= e(date('H:i')) ?> WIB)
    </span>
</div>

<div class="row g-3 mb-4">
    <div class="col-md-4">
        <div class="card stat-card h-100" style="border-left-color:#16a34a;">
            <div class="card-body">
                <div class="text-muted" style="font-size:0.86rem;">Alat Siap Dipinjam</div>
                <h3 class="mt-1 mb-1"><?= $stok_siap ?> Jenis Alat</h3>
                <small class="text-muted">Kondisi baik &amp; stok tersedia</small>
            </div>
        </div>
    </div>
    <div class="col-md-4">
        <div class="card stat-card h-100" style="border-left-color:#dc2626;">
            <div class="card-body">
                <div class="text-muted" style="font-size:0.86rem;">Alat Habis / Rusak (Denying Access)</div>
                <h3 class="mt-1 mb-1"><?= $stok_habis ?> Jenis Alat</h3>
                <small class="text-muted">Otomatis ditolak jika dipinjam</small>
            </div>
        </div>
    </div>
    <div class="col-md-4">
        <div class="card stat-card h-100" style="border-left-color:#2563eb;">
            <div class="card-body d-flex flex-column justify-content-between">
                <div>
                    <div class="text-muted" style="font-size:0.86rem;">Layanan Transaksi Lab</div>
                    <h5 class="mt-1">Input Pinjam &amp; Pengembalian</h5>
                </div>
                <a href="<?= e(BASE_URL) ?>/operator/peminjaman.php" class="btn btn-primary btn-sm mt-2">Buka Menu Transaksi &rarr;</a>
            </div>
        </div>
    </div>
</div>

<div class="card">
    <div class="card-header d-flex justify-content-between align-items-center">
        <span>Daftar Alat yang Sedang Dipinjam (Belum Kembali)</span>
        <a href="<?= e(BASE_URL) ?>/operator/peminjaman.php" class="btn btn-sm btn-success">+ Transaksi Baru</a>
    </div>
    <div class="card-body p-0">
        <div class="table-responsive">
            <table class="table table-hover mb-0">
                <thead>
                    <tr>
                        <th>Waktu Pinjam</th>
                        <th>Peminjam (NIM/NIP)</th>
                        <th>Alat Lab</th>
                        <th>Jumlah</th>
                        <th>Tindak Lanjut</th>
                    </tr>
                </thead>
                <tbody>
                    <?php if ($pinjam_aktif && mysqli_num_rows($pinjam_aktif) > 0): ?>
                        <?php while ($p = mysqli_fetch_assoc($pinjam_aktif)): ?>
                            <tr>
                                <td><?= e($p['tgl_pinjam']) ?></td>
                                <td><strong><?= e($p['nama_peminjam']) ?></strong> (<?= e($p['nim_nip']) ?>)</td>
                                <td><code><?= e($p['kode_aset']) ?></code> &mdash; <?= e($p['nama_aset']) ?></td>
                                <td><span class="badge bg-warning"><?= (int)$p['jumlah'] ?> Unit</span></td>
                                <td>
                                    <a href="<?= e(BASE_URL) ?>/operator/peminjaman.php" class="btn btn-sm btn-primary">Proses Pengembalian</a>
                                </td>
                            </tr>
                        <?php endwhile; ?>
                    <?php else: ?>
                        <tr>
                            <td colspan="5" class="text-center py-4 text-muted">Tidak ada peminjaman yang sedang berlangsung.</td>
                        </tr>
                    <?php endif; ?>
                </tbody>
            </table>
        </div>
    </div>
</div>

<?php require_once dirname(__DIR__) . '/includes/footer.php'; ?>
