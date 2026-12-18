<?php
define('AKSES_AMAN', true);
require_once dirname(__DIR__) . '/config/db.php';
require_once dirname(__DIR__) . '/includes/access_control.php';

// [PILAR 2 & 3: AUTHORIZATION & LIMITING ACCESS]
// Kepala Lab hanya diberi hak akses membaca laporan (Read-Only) tanpa akses ubah/hapus data
cek_akses($koneksi, ['manajer']);

$status_filter = $_GET['status'] ?? 'semua';

if (in_array($status_filter, ['Dipinjam', 'Dikembalikan'], true)) {
    $stmt = mysqli_prepare($koneksi, "SELECT p.id, p.nama_peminjam, p.nim_nip, p.jumlah, p.tgl_pinjam, p.tgl_kembali, p.status, p.keterangan,
                                             a.kode_aset, a.nama_aset, u.nama_lengkap AS nama_operator
                                      FROM peminjaman p
                                      JOIN aset a ON p.aset_id = a.id
                                      JOIN users u ON p.operator_id = u.id
                                      WHERE p.status = ?
                                      ORDER BY p.id DESC");
    mysqli_stmt_bind_param($stmt, "s", $status_filter);
    mysqli_stmt_execute($stmt);
    $data_laporan = mysqli_stmt_get_result($stmt);
} else {
    $data_laporan = mysqli_query($koneksi, "SELECT p.id, p.nama_peminjam, p.nim_nip, p.jumlah, p.tgl_pinjam, p.tgl_kembali, p.status, p.keterangan,
                                                   a.kode_aset, a.nama_aset, u.nama_lengkap AS nama_operator
                                            FROM peminjaman p
                                            JOIN aset a ON p.aset_id = a.id
                                            JOIN users u ON p.operator_id = u.id
                                            ORDER BY p.id DESC");
}

$data_aset = mysqli_query($koneksi, "SELECT kode_aset, nama_aset, kategori, stok, kondisi, lokasi_rak, updated_at FROM aset ORDER BY kode_aset ASC");

$judul_halaman = 'Laporan Inventaris & Peminjaman Lab - SIMLAB';
require_once dirname(__DIR__) . '/includes/header.php';
?>

<div class="d-flex justify-content-between align-items-center flex-wrap gap-2 mb-3">
    <div>
        <h4 class="mb-0">Laporan Peminjaman &amp; Status Aset Laboratorium</h4>
        <small class="text-muted">Dicetak pada: <?= e(date('d-m-Y H:i:s')) ?> WIB &bull; Mode Akses: <strong>Read-Only (Kepala Lab)</strong></small>
    </div>
    <div class="no-print" style="display:flex;gap:8px;align-items:center;">
        <form method="GET" action="" style="display:flex;gap:6px;">
            <select name="status" class="form-select form-select-sm">
                <option value="semua" <?= $status_filter === 'semua' ? 'selected' : '' ?>>Semua Status Pinjam</option>
                <option value="Dipinjam" <?= $status_filter === 'Dipinjam' ? 'selected' : '' ?>>Sedang Dipinjam</option>
                <option value="Dikembalikan" <?= $status_filter === 'Dikembalikan' ? 'selected' : '' ?>>Sudah Dikembalikan</option>
            </select>
            <button type="submit" class="btn btn-sm btn-primary">Terapkan</button>
        </form>
        <button type="button" onclick="window.print();" class="btn btn-sm btn-success">Cetak Laporan</button>
    </div>
</div>

<!-- Tabel 1: Laporan Riwayat Peminjaman -->
<div class="card mb-4">
    <div class="card-header">1. Laporan Riwayat Transaksi Peminjaman &amp; Pengembalian</div>
    <div class="card-body p-0">
        <div class="table-responsive">
            <table class="table table-hover mb-0">
                <thead>
                    <tr>
                        <th>No</th>
                        <th>Peminjam (NIM/NIP)</th>
                        <th>Alat Lab</th>
                        <th>Jumlah</th>
                        <th>Tgl Pinjam</th>
                        <th>Tgl Kembali</th>
                        <th>Petugas Operator</th>
                        <th>Status</th>
                    </tr>
                </thead>
                <tbody>
                    <?php if ($data_laporan && mysqli_num_rows($data_laporan) > 0): ?>
                        <?php $no = 1; while ($row = mysqli_fetch_assoc($data_laporan)): ?>
                            <tr>
                                <td><?= $no++ ?></td>
                                <td><strong><?= e($row['nama_peminjam']) ?></strong><br><small><?= e($row['nim_nip']) ?></small></td>
                                <td><code><?= e($row['kode_aset']) ?></code> &mdash; <?= e($row['nama_aset']) ?></td>
                                <td><?= (int)$row['jumlah'] ?> Unit</td>
                                <td><?= e($row['tgl_pinjam']) ?></td>
                                <td><?= $row['tgl_kembali'] ? e($row['tgl_kembali']) : '-' ?></td>
                                <td><?= e($row['nama_operator']) ?></td>
                                <td>
                                    <span class="badge <?= $row['status'] === 'Dipinjam' ? 'bg-warning' : 'bg-success' ?>">
                                        <?= e($row['status']) ?>
                                    </span>
                                </td>
                            </tr>
                        <?php endwhile; ?>
                    <?php else: ?>
                        <tr>
                            <td colspan="8" class="text-center py-3 text-muted">Belum ada data transaksi peminjaman.</td>
                        </tr>
                    <?php endif; ?>
                </tbody>
            </table>
        </div>
    </div>
</div>

<!-- Tabel 2: Laporan Kondisi & Stok Aset -->
<div class="card">
    <div class="card-header">2. Laporan Rekapitulasi Stok &amp; Kondisi Aset Laboratorium</div>
    <div class="card-body p-0">
        <div class="table-responsive">
            <table class="table table-hover mb-0">
                <thead>
                    <tr>
                        <th>Kode Aset</th>
                        <th>Nama Alat</th>
                        <th>Kategori</th>
                        <th>Lokasi Rak</th>
                        <th>Stok Saat Ini</th>
                        <th>Kondisi</th>
                        <th>Update Terakhir</th>
                    </tr>
                </thead>
                <tbody>
                    <?php while ($a = mysqli_fetch_assoc($data_aset)): ?>
                        <tr>
                            <td><code><?= e($a['kode_aset']) ?></code></td>
                            <td><strong><?= e($a['nama_aset']) ?></strong></td>
                            <td><?= e($a['kategori']) ?></td>
                            <td><?= e($a['lokasi_rak']) ?></td>
                            <td><?= (int)$a['stok'] ?> Unit</td>
                            <td>
                                <span class="badge <?= $a['kondisi'] === 'Baik' ? 'bg-primary' : 'bg-warning' ?>">
                                    <?= e($a['kondisi']) ?>
                                </span>
                            </td>
                            <td><?= e($a['updated_at']) ?></td>
                        </tr>
                    <?php endwhile; ?>
                </tbody>
            </table>
        </div>
    </div>
</div>

<?php require_once dirname(__DIR__) . '/includes/footer.php'; ?>
