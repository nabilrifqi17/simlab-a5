<?php
define('AKSES_AMAN', true);
require_once dirname(__DIR__) . '/config/db.php';
require_once dirname(__DIR__) . '/includes/access_control.php';

// [PILAR 2: AUTHORIZATION] Hanya role 'admin' yang berhak menambah/mengubah/menghapus master alat lab
cek_akses($koneksi, ['admin']);

$pesan_sukses = '';
$pesan_error  = '';

// ============================================================================
// PROSES CRUD INVENTARIS ALAT LAB (Semua memakai mysqli_prepare - Anti SQLi)
// ============================================================================
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!verifikasi_csrf()) {
        $pesan_error = 'Token keamanan (CSRF) tidak valid. Silakan muat ulang halaman dan coba lagi.';
        $jenis_aksi  = '';
    } else {
        $jenis_aksi = $_POST['jenis_aksi'] ?? '';
    }

    if ($jenis_aksi === 'tambah' || $jenis_aksi === 'update') {
        $kode_aset  = trim($_POST['kode_aset'] ?? '');
        $nama_aset  = trim($_POST['nama_aset'] ?? '');
        $kategori   = trim($_POST['kategori'] ?? '');
        $stok       = (int)($_POST['stok'] ?? 0);
        $kondisi    = ($_POST['kondisi'] ?? 'Baik') === 'Rusak' ? 'Rusak' : 'Baik';
        $lokasi_rak = trim($_POST['lokasi_rak'] ?? '');

        if ($kode_aset === '' || $nama_aset === '' || $kategori === '' || $lokasi_rak === '') {
            $pesan_error = 'Seluruh kolom data alat wajib diisi!';
        } elseif ($stok < 0) {
            $pesan_error = 'Jumlah stok tidak boleh bernilai negatif!';
        } elseif ($jenis_aksi === 'tambah') {
            $stmt = mysqli_prepare($koneksi, "INSERT INTO aset (kode_aset, nama_aset, kategori, stok, kondisi, lokasi_rak) VALUES (?, ?, ?, ?, ?, ?)");
            mysqli_stmt_bind_param($stmt, "sssiss", $kode_aset, $nama_aset, $kategori, $stok, $kondisi, $lokasi_rak);
            if (mysqli_stmt_execute($stmt)) {
                catat_log_db($koneksi, 'TAMBAH_ASET', "Menambah alat lab baru: $kode_aset - $nama_aset (Stok: $stok)");
                $pesan_sukses = 'Data alat laboratorium berhasil ditambahkan.';
            } else {
                $pesan_error = "Gagal menyimpan! Kode aset '$kode_aset' kemungkinan sudah digunakan.";
            }
            mysqli_stmt_close($stmt);
        } else {
            $id_aset = (int)($_POST['id_aset'] ?? 0);
            $stmt = mysqli_prepare($koneksi, "UPDATE aset SET kode_aset = ?, nama_aset = ?, kategori = ?, stok = ?, kondisi = ?, lokasi_rak = ? WHERE id = ?");
            mysqli_stmt_bind_param($stmt, "sssissi", $kode_aset, $nama_aset, $kategori, $stok, $kondisi, $lokasi_rak, $id_aset);
            if (mysqli_stmt_execute($stmt)) {
                catat_log_db($koneksi, 'EDIT_ASET', "Memperbarui data alat ID #$id_aset ($kode_aset - $nama_aset, Stok: $stok, Kondisi: $kondisi)");
                $pesan_sukses = 'Data alat laboratorium berhasil diperbarui.';
            } else {
                $pesan_error = 'Gagal memperbarui data alat laboratorium.';
            }
            mysqli_stmt_close($stmt);
        }
    }

    // Hapus Aset (Tolak jika sudah pernah dipakai dalam riwayat peminjaman)
    elseif ($jenis_aksi === 'hapus') {
        $id_hapus = (int)($_POST['id_aset'] ?? 0);

        $stmt_cek = mysqli_prepare($koneksi, "SELECT COUNT(*) AS dipakai FROM peminjaman WHERE aset_id = ?");
        mysqli_stmt_bind_param($stmt_cek, "i", $id_hapus);
        mysqli_stmt_execute($stmt_cek);
        $dipakai = (int)mysqli_fetch_assoc(mysqli_stmt_get_result($stmt_cek))['dipakai'];
        mysqli_stmt_close($stmt_cek);

        if ($dipakai > 0) {
            catat_log_db($koneksi, 'DENY_HAPUS_ASET', "Penghapusan aset ID #$id_hapus ditolak karena memiliki riwayat peminjaman");
            $pesan_error = 'Penghapusan Ditolak (Denying Access): Alat ini sudah memiliki riwayat peminjaman sehingga tidak boleh dihapus demi keutuhan data audit.';
        } else {
            $stmt_del = mysqli_prepare($koneksi, "DELETE FROM aset WHERE id = ?");
            mysqli_stmt_bind_param($stmt_del, "i", $id_hapus);
            if (mysqli_stmt_execute($stmt_del) && mysqli_stmt_affected_rows($stmt_del) === 1) {
                catat_log_db($koneksi, 'HAPUS_ASET', "Menghapus data alat lab ID #$id_hapus");
                $pesan_sukses = 'Data alat laboratorium berhasil dihapus.';
            } else {
                $pesan_error = 'Data alat tidak ditemukan atau gagal dihapus.';
            }
            mysqli_stmt_close($stmt_del);
        }
    }
}

// Parameter GET ?edit=ID menggunakan Prepared Statement (Aman terhadap uji SQLMap ber-cookie)
$aset_edit = null;
if (isset($_GET['edit']) && ctype_digit((string)$_GET['edit'])) {
    $id_ed = (int)$_GET['edit'];
    $stmt  = mysqli_prepare($koneksi, "SELECT id, kode_aset, nama_aset, kategori, stok, kondisi, lokasi_rak FROM aset WHERE id = ? LIMIT 1");
    mysqli_stmt_bind_param($stmt, "i", $id_ed);
    mysqli_stmt_execute($stmt);
    $aset_edit = mysqli_fetch_assoc(mysqli_stmt_get_result($stmt));
    mysqli_stmt_close($stmt);
}

$daftar_aset = mysqli_query($koneksi, "SELECT id, kode_aset, nama_aset, kategori, stok, kondisi, lokasi_rak FROM aset ORDER BY id ASC");

$judul_halaman = 'Data Inventaris Alat Lab - SIMLAB';
require_once dirname(__DIR__) . '/includes/header.php';
?>

<h4 class="mb-3">Kelola Data Inventaris Alat Laboratorium</h4>

<?php if ($pesan_sukses !== ''): ?>
    <div class="alert alert-success"><?= e($pesan_sukses) ?></div>
<?php endif; ?>
<?php if ($pesan_error !== ''): ?>
    <div class="alert alert-danger"><?= e($pesan_error) ?></div>
<?php endif; ?>

<div class="row g-4">
    <!-- Form Input / Edit Aset -->
    <div class="col-md-4">
        <div class="card">
            <div class="card-header">
                <?= $aset_edit ? 'Edit Alat: ' . e($aset_edit['kode_aset']) : 'Tambah Alat Lab Baru' ?>
            </div>
            <div class="card-body">
                <form method="POST" action="<?= e(BASE_URL) ?>/admin/aset.php">
                    <?= csrf_field() ?>
                    <input type="hidden" name="jenis_aksi" value="<?= $aset_edit ? 'update' : 'tambah' ?>">
                    <?php if ($aset_edit): ?>
                        <input type="hidden" name="id_aset" value="<?= (int)$aset_edit['id'] ?>">
                    <?php endif; ?>

                    <div class="mb-2">
                        <label class="form-label">Kode Aset</label>
                        <input type="text" name="kode_aset" class="form-control" placeholder="Contoh: LAB-006" value="<?= e($aset_edit['kode_aset'] ?? '') ?>" required>
                    </div>
                    <div class="mb-2">
                        <label class="form-label">Nama Alat Lab</label>
                        <input type="text" name="nama_aset" class="form-control" placeholder="Nama alat" value="<?= e($aset_edit['nama_aset'] ?? '') ?>" required>
                    </div>
                    <div class="mb-2">
                        <label class="form-label">Kategori</label>
                        <input type="text" name="kategori" class="form-control" placeholder="Optik / Elektronika / Jaringan" value="<?= e($aset_edit['kategori'] ?? '') ?>" required>
                    </div>
                    <div class="row g-2 mb-2">
                        <div class="col-6">
                            <label class="form-label">Stok Unit</label>
                            <input type="number" name="stok" min="0" class="form-control" value="<?= (int)($aset_edit['stok'] ?? 1) ?>" required>
                        </div>
                        <div class="col-6">
                            <label class="form-label">Kondisi</label>
                            <?php $k_pilih = $aset_edit['kondisi'] ?? 'Baik'; ?>
                            <select name="kondisi" class="form-select">
                                <option value="Baik" <?= $k_pilih === 'Baik' ? 'selected' : '' ?>>Baik</option>
                                <option value="Rusak" <?= $k_pilih === 'Rusak' ? 'selected' : '' ?>>Rusak</option>
                            </select>
                        </div>
                    </div>
                    <div class="mb-3">
                        <label class="form-label">Lokasi Penyimpanan</label>
                        <input type="text" name="lokasi_rak" class="form-control" placeholder="Contoh: Rak B2" value="<?= e($aset_edit['lokasi_rak'] ?? '') ?>" required>
                    </div>

                    <div style="display:flex;gap:8px;">
                        <button type="submit" class="btn btn-primary"><?= $aset_edit ? 'Simpan Perubahan' : 'Tambah Alat' ?></button>
                        <?php if ($aset_edit): ?>
                            <a href="<?= e(BASE_URL) ?>/admin/aset.php" class="btn btn-secondary">Batal</a>
                        <?php endif; ?>
                    </div>
                </form>
            </div>
        </div>
    </div>

    <!-- Tabel Daftar Alat Lab -->
    <div class="col-md-8">
        <div class="card">
            <div class="card-header">Daftar Master Alat Laboratorium</div>
            <div class="card-body p-0">
                <div class="table-responsive">
                    <table class="table table-hover mb-0">
                        <thead>
                            <tr>
                                <th>Kode</th>
                                <th>Nama Alat</th>
                                <th>Kategori</th>
                                <th>Stok</th>
                                <th>Kondisi</th>
                                <th>Lokasi</th>
                                <th>Aksi</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php while ($a = mysqli_fetch_assoc($daftar_aset)): ?>
                                <tr>
                                    <td><code><?= e($a['kode_aset']) ?></code></td>
                                    <td><strong><?= e($a['nama_aset']) ?></strong></td>
                                    <td><?= e($a['kategori']) ?></td>
                                    <td>
                                        <span class="badge <?= (int)$a['stok'] > 0 ? 'bg-success' : 'bg-danger' ?>">
                                            <?= (int)$a['stok'] ?>
                                        </span>
                                    </td>
                                    <td>
                                        <span class="badge <?= $a['kondisi'] === 'Baik' ? 'bg-primary' : 'bg-warning' ?>">
                                            <?= e($a['kondisi']) ?>
                                        </span>
                                    </td>
                                    <td><?= e($a['lokasi_rak']) ?></td>
                                    <td>
                                        <div style="display:flex;gap:6px;">
                                            <a href="<?= e(BASE_URL) ?>/admin/aset.php?edit=<?= (int)$a['id'] ?>" class="btn btn-sm btn-secondary">Edit</a>
                                            <form method="POST" action="" style="display:inline;" data-confirm-msg="<?= e('Hapus alat ' . $a['nama_aset'] . '?') ?>">
                                                <?= csrf_field() ?>
                                                <input type="hidden" name="jenis_aksi" value="hapus">
                                                <input type="hidden" name="id_aset" value="<?= (int)$a['id'] ?>">
                                                <button type="submit" class="btn btn-sm btn-danger">Hapus</button>
                                            </form>
                                        </div>
                                    </td>
                                </tr>
                            <?php endwhile; ?>
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
    </div>
</div>

<?php require_once dirname(__DIR__) . '/includes/footer.php'; ?>
