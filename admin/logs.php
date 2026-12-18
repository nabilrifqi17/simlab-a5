<?php
define('AKSES_AMAN', true);
require_once dirname(__DIR__) . '/config/db.php';
require_once dirname(__DIR__) . '/includes/access_control.php';

// [PILAR 2 & 4: AUTHORIZATION & ACCOUNTABILITY]
// Halaman Log bersifat READ-ONLY (tanpa fitur edit/hapus agar bukti audit tidak dapat dimanipulasi)
cek_akses($koneksi, ['admin']);

$filter = trim($_GET['q'] ?? '');
if ($filter !== '') {
    $kw   = '%' . $filter . '%';
    $stmt = mysqli_prepare($koneksi, "SELECT id, waktu, username, role, aksi, deskripsi, ip_address FROM activity_logs WHERE username LIKE ? OR aksi LIKE ? OR deskripsi LIKE ? ORDER BY id DESC LIMIT 100");
    mysqli_stmt_bind_param($stmt, "sss", $kw, $kw, $kw);
    mysqli_stmt_execute($stmt);
    $daftar_log = mysqli_stmt_get_result($stmt);
} else {
    $daftar_log = mysqli_query($koneksi, "SELECT id, waktu, username, role, aksi, deskripsi, ip_address FROM activity_logs ORDER BY id DESC LIMIT 100");
}

// Ambil 80 baris terakhir dari file logs/system_log.txt untuk ditampilkan di layar
$path_txt     = dirname(__DIR__) . '/logs/system_log.txt';
$isi_file_log = 'File system_log.txt belum tersedia.';
if (is_readable($path_txt)) {
    $baris_all    = file($path_txt, FILE_IGNORE_NEW_LINES);
    $potongan     = array_slice($baris_all, -80);
    $isi_file_log = implode(PHP_EOL, $potongan);
}

$judul_halaman = 'Activity Log & Audit Trail (Accountability) - SIMLAB';
require_once dirname(__DIR__) . '/includes/header.php';
?>

<div class="d-flex justify-content-between align-items-center flex-wrap gap-2 mb-3">
    <div>
        <h4 class="mb-0">Rekaman Jejak Aktivitas (Pilar 4: Accountability)</h4>
        <small class="text-muted">Seluruh catatan di bawah ini bersifat <strong>Read-Only</strong> (tanpa tombol hapus) untuk menjaga keaslian bukti audit.</small>
    </div>
    <form method="GET" action="" style="display:flex;gap:8px;">
        <input type="text" name="q" class="form-control" placeholder="Cari user / aksi / deskripsi..." value="<?= e($filter) ?>">
        <button type="submit" class="btn btn-primary">Filter</button>
        <?php if ($filter !== ''): ?>
            <a href="<?= e(BASE_URL) ?>/admin/logs.php" class="btn btn-secondary">Reset</a>
        <?php endif; ?>
    </form>
</div>

<!-- 4.1.1 Log Perubahan Database -->
<div class="card mb-4">
    <div class="card-header">4.1.1 Tabel Log Aktivitas Database (<code>activity_logs</code>)</div>
    <div class="card-body p-0">
        <div class="table-responsive">
            <table class="table table-hover mb-0">
                <thead>
                    <tr>
                        <th>ID</th>
                        <th>Waktu</th>
                        <th>Pengguna (Role)</th>
                        <th>Kode Aksi</th>
                        <th>Deskripsi Kejadian</th>
                        <th>IP Address</th>
                    </tr>
                </thead>
                <tbody>
                    <?php if ($daftar_log && mysqli_num_rows($daftar_log) > 0): ?>
                        <?php while ($lg = mysqli_fetch_assoc($daftar_log)): ?>
                            <?php
                            $aksi = $lg['aksi'];
                            $warna = 'bg-secondary';
                            if (in_array($aksi, ['GAGAL_LOGIN', 'BLOKIR_LOGIN', 'AKSES_TERLARANG', 'AKSES_DICABUT', 'DENY_PINJAM', 'DENY_HAPUS_ASET', 'LUAR_JAM_KERJA'], true)) {
                                $warna = 'bg-danger';
                            } elseif (in_array($aksi, ['LOGIN', 'PINJAM_ASET', 'KEMBALI_ASET', 'UNLOCK', 'AKTIFKAN_USER'], true)) {
                                $warna = 'bg-success';
                            } elseif (in_array($aksi, ['REVOKE_USER', 'MANUAL_LOCK', 'AUTO_LOCK', 'SESI_DICABUT'], true)) {
                                $warna = 'bg-warning';
                            }
                            ?>
                            <tr>
                                <td>#<?= (int)$lg['id'] ?></td>
                                <td style="white-space:nowrap;font-size:0.86rem;"><?= e($lg['waktu']) ?></td>
                                <td><strong><?= e($lg['username']) ?></strong> <small class="text-muted">(<?= e($lg['role']) ?>)</small></td>
                                <td><span class="badge <?= $warna ?>"><?= e($aksi) ?></span></td>
                                <td><?= e($lg['deskripsi']) ?></td>
                                <td><code><?= e($lg['ip_address']) ?></code></td>
                            </tr>
                        <?php endwhile; ?>
                    <?php else: ?>
                        <tr>
                            <td colspan="6" class="text-center py-3 text-muted">Tidak ada catatan aktivitas yang cocok.</td>
                        </tr>
                    <?php endif; ?>
                </tbody>
            </table>
        </div>
    </div>
</div>

<!-- 4.1.2 Log Kegiatan Penuh dari User (system_log.txt) -->
<div class="card">
    <div class="card-header">4.1.2 Log Kegiatan Penuh Teknis pada File (<code>logs/system_log.txt</code> &mdash; 80 Baris Terakhir)</div>
    <div class="card-body">
        <pre class="code-pre mb-0"><?= e($isi_file_log) ?></pre>
    </div>
</div>

<?php require_once dirname(__DIR__) . '/includes/footer.php'; ?>
