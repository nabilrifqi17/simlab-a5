<?php
define('AKSES_AMAN', true);
require_once dirname(__DIR__) . '/config/db.php';
require_once dirname(__DIR__) . '/includes/access_control.php';

// [PILAR 2: AUTHORIZATION] Hanya role 'admin' yang berhak mengelola akun & mencabut hak akses
cek_akses($koneksi, ['admin']);

$pesan_sukses = '';
$pesan_error  = '';

// ============================================================================
// 1. PROSES POST: Tambah User, Edit User, Revoking Access, & Reset Blokir Login
// ============================================================================
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!verifikasi_csrf()) {
        $pesan_error = 'Token keamanan (CSRF) tidak valid. Silakan muat ulang halaman dan coba lagi.';
        $jenis_aksi  = '';
    } else {
        $jenis_aksi = $_POST['jenis_aksi'] ?? '';
    }

    // A. Tambah Pengguna Baru (Password di-hash menggunakan Bcrypt)
    if ($jenis_aksi === 'tambah') {
        $username     = trim($_POST['username'] ?? '');
        $nama_lengkap = trim($_POST['nama_lengkap'] ?? '');
        $password     = $_POST['password'] ?? '';
        $role         = $_POST['role'] ?? 'operator';

        if ($username === '' || $nama_lengkap === '' || $password === '') {
            $pesan_error = 'Semua kolom wajib diisi untuk menambah pengguna baru!';
        } elseif (!in_array($role, ['admin', 'operator', 'manajer'], true)) {
            $pesan_error = 'Pilihan role tidak valid!';
        } else {
            // [PILAR 1: AUTHENTICATION] Hash password dengan algoritma Bcrypt
            $hash_bcrypt = password_hash($password, PASSWORD_BCRYPT);

            $stmt = mysqli_prepare($koneksi, "INSERT INTO users (username, password, nama_lengkap, role, is_active) VALUES (?, ?, ?, ?, 1)");
            mysqli_stmt_bind_param($stmt, "ssss", $username, $hash_bcrypt, $nama_lengkap, $role);
            if (mysqli_stmt_execute($stmt)) {
                catat_log_db($koneksi, 'TAMBAH_USER', "Menambahkan akun baru: $username (Role: $role)");
                $pesan_sukses = "Pengguna '$username' berhasil ditambahkan dengan enkripsi hash Bcrypt.";
            } else {
                $pesan_error = "Gagal menambah pengguna! Username '$username' kemungkinan sudah terdaftar.";
            }
            mysqli_stmt_close($stmt);
        }
    }

    // B. Update / Edit Data Pengguna
    elseif ($jenis_aksi === 'update') {
        $id_edit      = (int)($_POST['id_user'] ?? 0);
        $nama_lengkap = trim($_POST['nama_lengkap'] ?? '');
        $role         = $_POST['role'] ?? 'operator';
        $password     = $_POST['password'] ?? '';

        if ($id_edit <= 0 || $nama_lengkap === '' || !in_array($role, ['admin', 'operator', 'manajer'], true)) {
            $pesan_error = 'Data perubahan pengguna tidak lengkap atau tidak valid!';
        } elseif ($id_edit === (int)$_SESSION['user_id'] && $role !== 'admin') {
            $pesan_error = 'Anda tidak dapat menurunkan role akun Admin yang sedang Anda gunakan sendiri!';
        } else {
            if ($password !== '') {
                $hash_baru = password_hash($password, PASSWORD_BCRYPT);
                $stmt = mysqli_prepare($koneksi, "UPDATE users SET nama_lengkap = ?, role = ?, password = ? WHERE id = ?");
                mysqli_stmt_bind_param($stmt, "sssi", $nama_lengkap, $role, $hash_baru, $id_edit);
            } else {
                $stmt = mysqli_prepare($koneksi, "UPDATE users SET nama_lengkap = ?, role = ? WHERE id = ?");
                mysqli_stmt_bind_param($stmt, "ssi", $nama_lengkap, $role, $id_edit);
            }

            if (mysqli_stmt_execute($stmt)) {
                catat_log_db($koneksi, 'EDIT_USER', "Memperbarui data pengguna ID #$id_edit ($nama_lengkap, Role: $role)");
                $pesan_sukses = 'Data pengguna berhasil diperbarui.';
            } else {
                $pesan_error = 'Terjadi kesalahan saat memperbarui data pengguna.';
            }
            mysqli_stmt_close($stmt);
        }
    }

    // C. [PILAR 3: ACCESS CONTROL - 3.4 REVOKING ACCESS] Cabut / Pulihkan Hak Akses User
    elseif ($jenis_aksi === 'toggle_akses') {
        $id_target   = (int)($_POST['id_user'] ?? 0);
        $status_baru = (int)($_POST['status_baru'] ?? 0) === 1 ? 1 : 0;

        if ($id_target === (int)$_SESSION['user_id']) {
            $pesan_error = 'Aksi Ditolak: Anda tidak dapat mencabut hak akses akun Anda sendiri yang sedang aktif!';
        } else {
            $stmt = mysqli_prepare($koneksi, "UPDATE users SET is_active = ? WHERE id = ?");
            mysqli_stmt_bind_param($stmt, "ii", $status_baru, $id_target);
            if (mysqli_stmt_execute($stmt) && mysqli_stmt_affected_rows($stmt) > 0) {
                $label_aksi = ($status_baru === 0) ? 'REVOKE_USER' : 'AKTIFKAN_USER';
                $ket_aksi   = ($status_baru === 0)
                    ? "Mencabut hak akses (menonaktifkan) akun pengguna ID #$id_target"
                    : "Mengaktifkan kembali hak akses akun pengguna ID #$id_target";
                catat_log_db($koneksi, $label_aksi, $ket_aksi);
                $pesan_sukses = ($status_baru === 0)
                    ? 'Hak akses pengguna berhasil dicabut (Revoking Access). Pengguna tersebut tidak dapat lagi mengakses sistem.'
                    : 'Hak akses pengguna berhasil diaktifkan kembali.';
            } else {
                $pesan_error = 'Tidak ada perubahan status (akun tidak ditemukan atau sudah berstatus sama).';
            }
            mysqli_stmt_close($stmt);
        }
    }

    // D. Buka Kunci Blokir Salah Password 3x
    elseif ($jenis_aksi === 'reset_blokir') {
        $id_target = (int)($_POST['id_user'] ?? 0);
        $stmt = mysqli_prepare($koneksi, "UPDATE users SET gagal_login = 0, terkunci_sampai = NULL WHERE id = ?");
        mysqli_stmt_bind_param($stmt, "i", $id_target);
        if (mysqli_stmt_execute($stmt) && mysqli_stmt_affected_rows($stmt) > 0) {
            catat_log_db($koneksi, 'RESET_BLOKIR', "Mereset status blokir gagal login pada user ID #$id_target");
            $pesan_sukses = 'Hitungan gagal login dan blokir akun berhasil direset.';
        } else {
            $pesan_error = 'Akun tidak ditemukan atau tidak sedang dalam kondisi terblokir.';
        }
        mysqli_stmt_close($stmt);
    }
}

// Ambil data jika sedang mode Edit (?edit=ID) dengan Prepared Statement
$user_edit = null;
if (isset($_GET['edit']) && ctype_digit((string)$_GET['edit'])) {
    $id_param = (int)$_GET['edit'];
    $stmt_ed  = mysqli_prepare($koneksi, "SELECT id, username, nama_lengkap, role FROM users WHERE id = ? LIMIT 1");
    mysqli_stmt_bind_param($stmt_ed, "i", $id_param);
    mysqli_stmt_execute($stmt_ed);
    $res_ed    = mysqli_stmt_get_result($stmt_ed);
    $user_edit = mysqli_fetch_assoc($res_ed);
    mysqli_stmt_close($stmt_ed);
}

$daftar_user = mysqli_query($koneksi, "SELECT id, username, nama_lengkap, role, is_active, gagal_login, terkunci_sampai FROM users ORDER BY id ASC");

$judul_halaman = 'Kelola Data Pengguna & Revoking Access - SIMLAB';
require_once dirname(__DIR__) . '/includes/header.php';
?>

<h4 class="mb-3">Kelola Data Pengguna &amp; Hak Akses (Revoking Access)</h4>

<?php if ($pesan_sukses !== ''): ?>
    <div class="alert alert-success"><?= e($pesan_sukses) ?></div>
<?php endif; ?>
<?php if ($pesan_error !== ''): ?>
    <div class="alert alert-danger"><?= e($pesan_error) ?></div>
<?php endif; ?>

<div class="row g-4">
    <!-- Form Tambah / Edit Pengguna -->
    <div class="col-md-4">
        <div class="card">
            <div class="card-header">
                <?= $user_edit ? 'Edit Pengguna: ' . e($user_edit['username']) : 'Tambah Pengguna Baru' ?>
            </div>
            <div class="card-body">
                <form method="POST" action="<?= e(BASE_URL) ?>/admin/users.php">
                    <?= csrf_field() ?>
                    <?php if ($user_edit): ?>
                        <input type="hidden" name="jenis_aksi" value="update">
                        <input type="hidden" name="id_user" value="<?= (int)$user_edit['id'] ?>">
                        <div class="mb-3">
                            <label class="form-label">Username</label>
                            <input type="text" class="form-control" value="<?= e($user_edit['username']) ?>" disabled>
                        </div>
                    <?php else: ?>
                        <input type="hidden" name="jenis_aksi" value="tambah">
                        <div class="mb-3">
                            <label class="form-label">Username</label>
                            <input type="text" name="username" class="form-control" placeholder="Contoh: operator2" required>
                        </div>
                    <?php endif; ?>

                    <div class="mb-3">
                        <label class="form-label">Nama Lengkap</label>
                        <input type="text" name="nama_lengkap" class="form-control" value="<?= e($user_edit['nama_lengkap'] ?? '') ?>" placeholder="Nama lengkap staf" required>
                    </div>

                    <div class="mb-3">
                        <label class="form-label">Jabatan / Role (Authorization)</label>
                        <?php $r_pilih = $user_edit['role'] ?? 'operator'; ?>
                        <select name="role" class="form-select" required>
                            <option value="admin" <?= $r_pilih === 'admin' ? 'selected' : '' ?>>Admin Lab</option>
                            <option value="operator" <?= $r_pilih === 'operator' ? 'selected' : '' ?>>Operator Lab</option>
                            <option value="manajer" <?= $r_pilih === 'manajer' ? 'selected' : '' ?>>Kepala Lab (Manajer)</option>
                        </select>
                    </div>

                    <div class="mb-3">
                        <label class="form-label">
                            Password <?= $user_edit ? '<small class="text-muted">(Kosongkan jika tidak diubah)</small>' : '<small class="text-muted">(Otomatis Bcrypt)</small>' ?>
                        </label>
                        <input type="password" name="password" class="form-control" placeholder="Masukkan password" <?= $user_edit ? '' : 'required' ?>>
                    </div>

                    <div style="display:flex;gap:8px;">
                        <button type="submit" class="btn btn-primary"><?= $user_edit ? 'Simpan Perubahan' : 'Simpan Pengguna' ?></button>
                        <?php if ($user_edit): ?>
                            <a href="<?= e(BASE_URL) ?>/admin/users.php" class="btn btn-secondary">Batal</a>
                        <?php endif; ?>
                    </div>
                </form>
            </div>
        </div>
    </div>

    <!-- Tabel Daftar Pengguna -->
    <div class="col-md-8">
        <div class="card">
            <div class="card-header">Daftar Akun Pengguna Sistem</div>
            <div class="card-body p-0">
                <div class="table-responsive">
                    <table class="table table-hover mb-0">
                        <thead>
                            <tr>
                                <th>Username</th>
                                <th>Nama Lengkap</th>
                                <th>Role</th>
                                <th>Status Akses</th>
                                <th>Gagal Login</th>
                                <th>Aksi &amp; Revoke</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php while ($u = mysqli_fetch_assoc($daftar_user)): ?>
                                <?php
                                $sedang_terkunci = !empty($u['terkunci_sampai']) && strtotime($u['terkunci_sampai']) > time();
                                ?>
                                <tr>
                                    <td><strong><?= e($u['username']) ?></strong></td>
                                    <td><?= e($u['nama_lengkap']) ?></td>
                                    <td><span class="badge bg-primary"><?= e(strtoupper($u['role'])) ?></span></td>
                                    <td>
                                        <?php if ((int)$u['is_active'] === 1): ?>
                                            <span class="badge bg-success">Aktif</span>
                                        <?php else: ?>
                                            <span class="badge bg-danger">Dicabut (Nonaktif)</span>
                                        <?php endif; ?>
                                    </td>
                                    <td>
                                        <?= (int)$u['gagal_login'] ?> / <?= (int)MAX_GAGAL_LOGIN ?>
                                        <?php if ($sedang_terkunci): ?>
                                            <span class="badge bg-warning">Terkunci</span>
                                        <?php endif; ?>
                                    </td>
                                    <td>
                                        <div style="display:flex;gap:6px;flex-wrap:wrap;">
                                            <a href="<?= e(BASE_URL) ?>/admin/users.php?edit=<?= (int)$u['id'] ?>" class="btn btn-sm btn-secondary">Edit</a>

                                            <?php if ((int)$u['id'] !== (int)$_SESSION['user_id']): ?>
                                                <?php if ((int)$u['is_active'] === 1): ?>
                                                    <form method="POST" action="" style="display:inline;" data-confirm-msg="<?= e('Cabut hak akses (nonaktifkan) akun ' . $u['username'] . '?') ?>">
                                                        <?= csrf_field() ?>
                                                        <input type="hidden" name="jenis_aksi" value="toggle_akses">
                                                        <input type="hidden" name="id_user" value="<?= (int)$u['id'] ?>">
                                                        <input type="hidden" name="status_baru" value="0">
                                                        <button type="submit" class="btn btn-sm btn-danger">
                                                            Cabut Akses
                                                        </button>
                                                    </form>
                                                <?php else: ?>
                                                    <form method="POST" action="" style="display:inline;">
                                                        <?= csrf_field() ?>
                                                        <input type="hidden" name="jenis_aksi" value="toggle_akses">
                                                        <input type="hidden" name="id_user" value="<?= (int)$u['id'] ?>">
                                                        <input type="hidden" name="status_baru" value="1">
                                                        <button type="submit" class="btn btn-sm btn-success">
                                                            Aktifkan
                                                        </button>
                                                    </form>
                                                <?php endif; ?>
                                            <?php endif; ?>

                                            <?php if ((int)$u['gagal_login'] > 0 || $sedang_terkunci): ?>
                                                <form method="POST" action="" style="display:inline;">
                                                    <?= csrf_field() ?>
                                                    <input type="hidden" name="jenis_aksi" value="reset_blokir">
                                                    <input type="hidden" name="id_user" value="<?= (int)$u['id'] ?>">
                                                    <button type="submit" class="btn btn-sm btn-warning">Reset Blokir</button>
                                                </form>
                                            <?php endif; ?>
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
