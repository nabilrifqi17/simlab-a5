<?php
define('AKSES_AMAN', true);
require_once dirname(__DIR__) . '/config/db.php';
require_once dirname(__DIR__) . '/includes/access_control.php';

// [PILAR 2 & 3: AUTHORIZATION & LIMITING ACCESS (Read-Only Executive View)]
// Hanya boleh diakses oleh role 'manajer' (Kepala Lab)
cek_akses($koneksi, ['manajer']);

$total_unit_stok = (int)mysqli_fetch_assoc(mysqli_query($koneksi, "SELECT COALESCE(SUM(stok), 0) AS total FROM aset"))['total'];
$total_baik      = (int)mysqli_fetch_assoc(mysqli_query($koneksi, "SELECT COUNT(*) AS total FROM aset WHERE kondisi = 'Baik'"))['total'];
$total_rusak     = (int)mysqli_fetch_assoc(mysqli_query($koneksi, "SELECT COUNT(*) AS total FROM aset WHERE kondisi = 'Rusak'"))['total'];
$trx_aktif       = (int)mysqli_fetch_assoc(mysqli_query($koneksi, "SELECT COUNT(*) AS total FROM peminjaman WHERE status = 'Dipinjam'"))['total'];
$trx_selesai     = (int)mysqli_fetch_assoc(mysqli_query($koneksi, "SELECT COUNT(*) AS total FROM peminjaman WHERE status = 'Dikembalikan'"))['total'];

// Data grafik distribusi peminjaman per alat
$statistik_alat = mysqli_query($koneksi, "SELECT a.kode_aset, a.nama_aset, a.stok, a.kondisi, COALESCE(SUM(p.jumlah), 0) AS total_dipinjam
                                          FROM aset a
                                          LEFT JOIN peminjaman p ON a.id = p.aset_id
                                          GROUP BY a.id
                                          ORDER BY total_dipinjam DESC, a.stok DESC");

$rows_stat = [];
$max_bar   = 1;
while ($r = mysqli_fetch_assoc($statistik_alat)) {
    $rows_stat[] = $r;
    if ((int)$r['stok'] > $max_bar) {
        $max_bar = (int)$r['stok'];
    }
    if ((int)$r['total_dipinjam'] > $max_bar) {
        $max_bar = (int)$r['total_dipinjam'];
    }
}

$judul_halaman = 'Dashboard Kepala Lab (Manajer) - SIMLAB';
require_once dirname(__DIR__) . '/includes/header.php';
?>

<div class="alert alert-info d-flex justify-content-between align-items-center flex-wrap gap-2">
    <div>
        <strong>Selamat datang, <?= e($_SESSION['nama_lengkap']) ?>!</strong>
        Anda masuk sebagai <strong>Kepala Laboratorium</strong> (Akses Monitoring &amp; Laporan <em>Read-Only</em>).
    </div>
    <a href="<?= e(BASE_URL) ?>/manajer/laporan.php" class="btn btn-sm btn-primary">Buka Laporan Lengkap &amp; Cetak &rarr;</a>
</div>

<div class="row g-3 mb-4">
    <div class="col-md-3">
        <div class="card stat-card h-100">
            <div class="card-body">
                <div class="text-muted" style="font-size:0.85rem;">Total Stok Unit Tersedia</div>
                <h3 class="mt-1 mb-0"><?= $total_unit_stok ?> Unit</h3>
            </div>
        </div>
    </div>
    <div class="col-md-3">
        <div class="card stat-card h-100" style="border-left-color:#16a34a;">
            <div class="card-body">
                <div class="text-muted" style="font-size:0.85rem;">Kondisi Aset (Baik / Rusak)</div>
                <h3 class="mt-1 mb-0"><?= $total_baik ?> Baik / <?= $total_rusak ?> Rusak</h3>
            </div>
        </div>
    </div>
    <div class="col-md-3">
        <div class="card stat-card h-100" style="border-left-color:#d97706;">
            <div class="card-body">
                <div class="text-muted" style="font-size:0.85rem;">Sedang Dipinjam</div>
                <h3 class="mt-1 mb-0"><?= $trx_aktif ?> Transaksi</h3>
            </div>
        </div>
    </div>
    <div class="col-md-3">
        <div class="card stat-card h-100" style="border-left-color:#0284c7;">
            <div class="card-body">
                <div class="text-muted" style="font-size:0.85rem;">Sudah Dikembalikan</div>
                <h3 class="mt-1 mb-0"><?= $trx_selesai ?> Transaksi</h3>
            </div>
        </div>
    </div>
</div>

<!-- Diagram Statistik Digital (Sesuai konsep Laporan Digital di Contoh Dosen, 100% jalan walau offline) -->
<div class="card">
    <div class="card-header">Laporan Digital: Diagram Perbandingan Stok Tersedia vs Akumulasi Unit Dipinjam</div>
    <div class="card-body">
        <?php foreach ($rows_stat as $st): ?>
            <?php
            $persen_stok   = round(((int)$st['stok'] / $max_bar) * 100);
            $persen_pinjam = round(((int)$st['total_dipinjam'] / $max_bar) * 100);
            ?>
            <div class="mb-3 pb-2" style="border-bottom:1px dashed #e2e8f0;">
                <div class="d-flex justify-content-between mb-1">
                    <span>
                        <code><?= e($st['kode_aset']) ?></code> <strong><?= e($st['nama_aset']) ?></strong>
                        <span class="badge <?= $st['kondisi'] === 'Baik' ? 'bg-primary' : 'bg-warning' ?>"><?= e($st['kondisi']) ?></span>
                    </span>
                    <span style="font-size:0.86rem;">
                        Stok: <strong><?= (int)$st['stok'] ?></strong> | Total Dipinjam: <strong><?= (int)$st['total_dipinjam'] ?></strong>
                    </span>
                </div>
                <div style="background:#e2e8f0;border-radius:6px;height:10px;overflow:hidden;margin-bottom:4px;">
                    <div style="background:#16a34a;width:<?= $persen_stok ?>%;height:10px;" title="Stok Tersedia"></div>
                </div>
                <div style="background:#e2e8f0;border-radius:6px;height:10px;overflow:hidden;">
                    <div style="background:#2563eb;width:<?= $persen_pinjam ?>%;height:10px;" title="Total Unit Pernah Dipinjam"></div>
                </div>
            </div>
        <?php endforeach; ?>
        <div style="font-size:0.82rem;" class="text-muted mt-2">
            Keterangan Warna: <span class="badge bg-success">Hijau = Stok Tersedia Saat Ini</span> &nbsp; <span class="badge bg-primary">Biru = Total Unit Dipinjam</span>
        </div>
    </div>
</div>

<?php require_once dirname(__DIR__) . '/includes/footer.php'; ?>
