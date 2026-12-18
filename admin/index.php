<?php
define('AKSES_AMAN', true);
require_once dirname(__DIR__) . '/config/db.php';
require_once dirname(__DIR__) . '/includes/access_control.php';

// [PILAR 2: AUTHORIZATION] Halaman ini HANYA boleh diakses oleh role 'admin'
cek_akses($koneksi, ['admin']);

// Ambil ringkasan statistik dashboard
$jml_user_aktif = (int)mysqli_fetch_assoc(mysqli_query($koneksi, "SELECT COUNT(*) AS total FROM users WHERE is_active = 1"))['total'];
$jml_aset       = (int)mysqli_fetch_assoc(mysqli_query($koneksi, "SELECT COUNT(*) AS total FROM aset"))['total'];
$jml_pinjam     = (int)mysqli_fetch_assoc(mysqli_query($koneksi, "SELECT COUNT(*) AS total FROM peminjaman WHERE status = 'Dipinjam'"))['total'];
$jml_log        = (int)mysqli_fetch_assoc(mysqli_query($koneksi, "SELECT COUNT(*) AS total FROM activity_logs"))['total'];

$log_terbaru = mysqli_query($koneksi, "SELECT waktu, username, role, aksi, deskripsi, ip_address FROM activity_logs ORDER BY id DESC LIMIT 6");

$judul_halaman = 'Dashboard Admin - SIMLAB';
require_once dirname(__DIR__) . '/includes/header.php';
?>

<div class="alert alert-info d-flex justify-content-between align-items-center flex-wrap gap-2">
    <div>
        <strong>Selamat datang, <?= e($_SESSION['nama_lengkap']) ?>!</strong>
        Anda masuk dengan hak akses penuh <strong>Administrator Laboratorium</strong>.
    </div>
    <span class="badge bg-primary">Waktu Server: <?= e(date('d-m-Y H:i')) ?> WIB</span>
</div>

<!-- Ringkasan Statistik -->
<div class="row g-3 mb-4">
    <div class="col-md-3">
        <div class="card stat-card h-100">
            <div class="card-body">
                <div class="text-muted" style="font-size:0.85rem;">Pengguna Aktif</div>
                <h3 class="mb-1 mt-1"><?= $jml_user_aktif ?> Akun</h3>
                <a href="<?= e(BASE_URL) ?>/admin/users.php" style="font-size:0.84rem;text-decoration:none;">Kelola &amp; Revoke &rarr;</a>
            </div>
        </div>
    </div>
    <div class="col-md-3">
        <div class="card stat-card h-100" style="border-left-color:#16a34a;">
            <div class="card-body">
                <div class="text-muted" style="font-size:0.85rem;">Jenis Alat Lab</div>
                <h3 class="mb-1 mt-1"><?= $jml_aset ?> Item</h3>
                <a href="<?= e(BASE_URL) ?>/admin/aset.php" style="font-size:0.84rem;text-decoration:none;">Kelola Inventaris &rarr;</a>
            </div>
        </div>
    </div>
    <div class="col-md-3">
        <div class="card stat-card h-100" style="border-left-color:#d97706;">
            <div class="card-body">
                <div class="text-muted" style="font-size:0.85rem;">Sedang Dipinjam</div>
                <h3 class="mb-1 mt-1"><?= $jml_pinjam ?> Transaksi</h3>
                <span class="text-muted" style="font-size:0.82rem;">Dikelola oleh Operator</span>
            </div>
        </div>
    </div>
    <div class="col-md-3">
        <div class="card stat-card h-100" style="border-left-color:#dc2626;">
            <div class="card-body">
                <div class="text-muted" style="font-size:0.85rem;">Rekaman Audit Log</div>
                <h3 class="mb-1 mt-1"><?= $jml_log ?> Event</h3>
                <a href="<?= e(BASE_URL) ?>/admin/logs.php" style="font-size:0.84rem;text-decoration:none;">Lihat Activity Log &rarr;</a>
            </div>
        </div>
    </div>
</div>

<!-- Panel Status Konfigurasi Keamanan A5 (Memudahkan Pengecekan Saat Demo Dosen) -->
<div class="card mb-4">
    <div class="card-header">Status Parameter Keamanan A5 Aktif (<code>config/security_config.php</code>)</div>
    <div class="card-body">
        <div class="row g-3" style="font-size:0.9rem;">
            <div class="col-md-3">
                <strong>Batas Salah Login:</strong><br>
                <span class="badge bg-danger"><?= (int)MAX_GAGAL_LOGIN ?>x Gagal</span> (Blokir <?= (int)DURASI_BLOKIR_DETIK ?> detik)
            </div>
            <div class="col-md-3">
                <strong>Auto-Lock Idle Timeout:</strong><br>
                <span class="badge bg-warning"><?= (int)IDLE_TIMEOUT_DETIK ?> Detik</span>
            </div>
            <div class="col-md-3">
                <strong>Jam Kerja Operator:</strong><br>
                <span class="badge bg-success"><?= sprintf('%02d:00', JAM_BUKA_OPERATOR) ?> &ndash; <?= sprintf('%02d:00', JAM_TUTUP_OPERATOR) ?> WIB</span>
            </div>
            <div class="col-md-3">
                <strong>Proteksi Query &amp; Output:</strong><br>
                <span class="badge bg-primary">mysqli_prepare + Anti-XSS</span>
            </div>
        </div>
    </div>
</div>

<!-- Rekaman Aktivitas Terbaru -->
<div class="card">
    <div class="card-header d-flex justify-content-between align-items-center">
        <span>Aktivitas Keamanan Terbaru (Accountability)</span>
        <a href="<?= e(BASE_URL) ?>/admin/logs.php" class="btn btn-sm btn-primary">Lihat Semua Log</a>
    </div>
    <div class="card-body p-0">
        <div class="table-responsive">
            <table class="table table-hover mb-0">
                <thead>
                    <tr>
                        <th>Waktu</th>
                        <th>Pengguna</th>
                        <th>Aksi</th>
                        <th>Deskripsi</th>
                        <th>IP</th>
                    </tr>
                </thead>
                <tbody>
                    <?php if ($log_terbaru && mysqli_num_rows($log_terbaru) > 0): ?>
                        <?php while ($lg = mysqli_fetch_assoc($log_terbaru)): ?>
                            <tr>
                                <td style="white-space:nowrap;font-size:0.86rem;"><?= e($lg['waktu']) ?></td>
                                <td><strong><?= e($lg['username']) ?></strong> <small class="text-muted">(<?= e($lg['role']) ?>)</small></td>
                                <td><span class="badge bg-secondary"><?= e($lg['aksi']) ?></span></td>
                                <td><?= e($lg['deskripsi']) ?></td>
                                <td><code><?= e($lg['ip_address']) ?></code></td>
                            </tr>
                        <?php endwhile; ?>
                    <?php endif; ?>
                </tbody>
            </table>
        </div>
    </div>
</div>

<?php require_once dirname(__DIR__) . '/includes/footer.php'; ?>
