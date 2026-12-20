<?php
define('AKSES_AMAN', true);
require_once dirname(__DIR__) . '/config/db.php';
require_once dirname(__DIR__) . '/includes/access_control.php';

// [PILAR 2 & 3: AUTHORIZATION & PEMBATASAN JAM KERJA]
cek_akses($koneksi, ['operator']);

$pesan_sukses = '';
$pesan_error  = '';

// ============================================================================
// PROSES TRANSAKSI PEMINJAMAN & PENGEMBALIAN ALAT LAB
// Menampilkan penerapan nyata [PILAR 3: ACCESS CONTROL - 3.2 DENYING ACCESS]
// ============================================================================
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!verifikasi_csrf()) {
        $pesan_error = 'Token keamanan (CSRF) tidak valid. Silakan muat ulang halaman dan coba lagi.';
        $jenis_aksi  = '';
    } else {
        $jenis_aksi = $_POST['jenis_aksi'] ?? '';
    }

    // A. Input Peminjaman Alat Baru
    if ($jenis_aksi === 'pinjam') {
        $aset_id       = (int)($_POST['aset_id'] ?? 0);
        $nama_peminjam = trim($_POST['nama_peminjam'] ?? '');
        $nim_nip       = trim($_POST['nim_nip'] ?? '');
        $jumlah        = (int)($_POST['jumlah'] ?? 0);
        $keterangan    = trim($_POST['keterangan'] ?? '');

        // Ambil data stok & kondisi alat terkini dari database dengan Prepared Statement
        $stmt_cek = mysqli_prepare($koneksi, "SELECT id, kode_aset, nama_aset, stok, kondisi FROM aset WHERE id = ? LIMIT 1");
        mysqli_stmt_bind_param($stmt_cek, "i", $aset_id);
        mysqli_stmt_execute($stmt_cek);
        $alat = mysqli_fetch_assoc(mysqli_stmt_get_result($stmt_cek));
        mysqli_stmt_close($stmt_cek);

        if (!$alat || $nama_peminjam === '' || $nim_nip === '') {
            $pesan_error = 'Mohon lengkapi nama peminjam, NIM/NIP, dan pilihan alat!';
        }
        // === [PILAR 3: ACCESS CONTROL - 3.2 DENYING ACCESS (Kondisi 1: Jumlah <= 0)] ===
        elseif ($jumlah <= 0) {
            catat_log_db($koneksi, 'DENY_PINJAM', "Peminjaman ditolak: jumlah input tidak valid ($jumlah) untuk " . $alat['nama_aset']);
            $pesan_error = 'Denying Access (Akses Ditolak): Jumlah unit yang dipinjam minimal harus 1 unit!';
        }
        // === [PILAR 3: ACCESS CONTROL - 3.2 DENYING ACCESS (Kondisi 2: Alat Rusak)] ===
        elseif ($alat['kondisi'] !== 'Baik') {
            catat_log_db($koneksi, 'DENY_PINJAM', "Peminjaman ditolak: alat '" . $alat['nama_aset'] . "' berstatus RUSAK");
            $pesan_error = "Denying Access (Akses Ditolak): Alat '" . $alat['nama_aset'] . "' sedang dalam kondisi RUSAK sehingga tidak diizinkan untuk dipinjam!";
        }
        // === [PILAR 3: ACCESS CONTROL - 3.2 DENYING ACCESS (Kondisi 3: Stok Tidak Mencukupi)] ===
        elseif ((int)$alat['stok'] < $jumlah) {
            catat_log_db($koneksi, 'DENY_PINJAM', "Peminjaman ditolak: stok '" . $alat['nama_aset'] . "' tidak cukup (Tersedia: " . $alat['stok'] . ", Diminta: $jumlah)");
            $pesan_error = "Denying Access (Akses Ditolak): Stok '" . $alat['nama_aset'] . "' tidak mencukupi! (Stok tersedia: " . (int)$alat['stok'] . " unit, diminta: $jumlah unit).";
        }
        // === [PILAR 3: ACCESS CONTROL - 3.1 ALLOWING ACCESS (Semua Syarat Terpenuhi)] ===
        else {
            $operator_id = (int)$_SESSION['user_id'];
            mysqli_begin_transaction($koneksi);

            $stmt_ins = mysqli_prepare($koneksi, "INSERT INTO peminjaman (aset_id, operator_id, nama_peminjam, nim_nip, jumlah, status, keterangan) VALUES (?, ?, ?, ?, ?, 'Dipinjam', ?)");
            mysqli_stmt_bind_param($stmt_ins, "iissis", $aset_id, $operator_id, $nama_peminjam, $nim_nip, $jumlah, $keterangan);
            $ok1 = mysqli_stmt_execute($stmt_ins);
            mysqli_stmt_close($stmt_ins);

            $stmt_upd = mysqli_prepare($koneksi, "UPDATE aset SET stok = stok - ? WHERE id = ? AND stok >= ?");
            mysqli_stmt_bind_param($stmt_upd, "iii", $jumlah, $aset_id, $jumlah);
            $ok2 = mysqli_stmt_execute($stmt_upd) && (mysqli_stmt_affected_rows($stmt_upd) === 1);
            mysqli_stmt_close($stmt_upd);

            if ($ok1 && $ok2) {
                mysqli_commit($koneksi);
                catat_log_db($koneksi, 'PINJAM_ASET', "Mencatat peminjaman $jumlah unit " . $alat['nama_aset'] . " oleh $nama_peminjam ($nim_nip)");
                $pesan_sukses = "Peminjaman $jumlah unit '" . $alat['nama_aset'] . "' atas nama $nama_peminjam berhasil disimpan.";
            } else {
                mysqli_rollback($koneksi);
                $pesan_error = 'Gagal memproses transaksi peminjaman.';
            }
        }
    }

    // B. Proses Pengembalian Alat Lab
    elseif ($jenis_aksi === 'kembalikan') {
        $id_pinjam = (int)($_POST['id_pinjam'] ?? 0);

        $stmt_p = mysqli_prepare($koneksi, "SELECT p.id, p.aset_id, p.nama_peminjam, p.jumlah, p.status, a.nama_aset
                                            FROM peminjaman p
                                            JOIN aset a ON p.aset_id = a.id
                                            WHERE p.id = ? LIMIT 1");
        mysqli_stmt_bind_param($stmt_p, "i", $id_pinjam);
        mysqli_stmt_execute($stmt_p);
        $trx = mysqli_fetch_assoc(mysqli_stmt_get_result($stmt_p));
        mysqli_stmt_close($stmt_p);

        if (!$trx || $trx['status'] !== 'Dipinjam') {
            $pesan_error = 'Data peminjaman tidak ditemukan atau sudah pernah dikembalikan.';
        } else {
            mysqli_begin_transaction($koneksi);

            $stmt_u1 = mysqli_prepare($koneksi, "UPDATE peminjaman SET status = 'Dikembalikan', tgl_kembali = NOW() WHERE id = ? AND status = 'Dipinjam'");
            mysqli_stmt_bind_param($stmt_u1, "i", $id_pinjam);
            $ok1 = mysqli_stmt_execute($stmt_u1) && (mysqli_stmt_affected_rows($stmt_u1) === 1);
            mysqli_stmt_close($stmt_u1);

            if ($ok1) {
                $jml_kembali = (int)$trx['jumlah'];
                $id_aset_k   = (int)$trx['aset_id'];
                $stmt_u2     = mysqli_prepare($koneksi, "UPDATE aset SET stok = stok + ? WHERE id = ?");
                mysqli_stmt_bind_param($stmt_u2, "ii", $jml_kembali, $id_aset_k);
                $ok2 = mysqli_stmt_execute($stmt_u2) && (mysqli_stmt_affected_rows($stmt_u2) === 1);
                mysqli_stmt_close($stmt_u2);
            } else {
                $ok2 = false;
            }

            if ($ok1 && $ok2) {
                mysqli_commit($koneksi);
                catat_log_db($koneksi, 'KEMBALI_ASET', "Menerima pengembalian $jml_kembali unit " . $trx['nama_aset'] . " dari " . $trx['nama_peminjam']);
                $pesan_sukses = "Alat '" . $trx['nama_aset'] . "' dari " . $trx['nama_peminjam'] . " berhasil dikembalikan dan stok telah bertambah.";
            } else {
                mysqli_rollback($koneksi);
                $pesan_error = 'Gagal memproses pengembalian alat.';
            }
        }
    }
}

$semua_aset = mysqli_query($koneksi, "SELECT id, kode_aset, nama_aset, stok, kondisi FROM aset ORDER BY id ASC");
$riwayat    = mysqli_query($koneksi, "SELECT p.id, p.nama_peminjam, p.nim_nip, p.jumlah, p.tgl_pinjam, p.tgl_kembali, p.status, p.keterangan, a.kode_aset, a.nama_aset
                                      FROM peminjaman p
                                      JOIN aset a ON p.aset_id = a.id
                                      ORDER BY p.status ASC, p.id DESC");

$judul_halaman = 'Transaksi Peminjaman & Pengembalian Alat - SIMLAB';
require_once dirname(__DIR__) . '/includes/header.php';
?>

<h4 class="mb-3">Transaksi Peminjaman &amp; Pengembalian Alat Lab</h4>

<?php if ($pesan_sukses !== ''): ?>
    <div class="alert alert-success"><?= e($pesan_sukses) ?></div>
<?php endif; ?>
<?php if ($pesan_error !== ''): ?>
    <div class="alert alert-danger"><strong><?= e($pesan_error) ?></strong></div>
<?php endif; ?>

<div class="row g-4">
    <!-- Form Input Peminjaman -->
    <div class="col-md-4">
        <div class="card">
            <div class="card-header">Form Peminjaman Alat Baru</div>
            <div class="card-body">
                <form method="POST" action="">
                    <?= csrf_field() ?>
                    <input type="hidden" name="jenis_aksi" value="pinjam">

                    <div class="mb-3">
                        <label class="form-label">Pilih Alat Laboratorium</label>
                        <select name="aset_id" class="form-select" required>
                            <option value="">-- Pilih Alat --</option>
                            <?php while ($a = mysqli_fetch_assoc($semua_aset)): ?>
                                <option value="<?= (int)$a['id'] ?>">
                                    <?= e($a['kode_aset']) ?> - <?= e($a['nama_aset']) ?> (Stok: <?= (int)$a['stok'] ?> | <?= e($a['kondisi']) ?>)
                                </option>
                            <?php endwhile; ?>
                        </select>
                        <small class="text-muted" style="font-size:0.78rem;">
                            *Alat stok 0 atau rusak tetap ditampilkan agar dapat diuji fitur <strong>Denying Access</strong>.
                        </small>
                    </div>

                    <div class="mb-2">
                        <label class="form-label">Nama Peminjam (Mahasiswa/Dosen)</label>
                        <input type="text" name="nama_peminjam" class="form-control" placeholder="Nama lengkap peminjam" required>
                    </div>

                    <div class="mb-2">
                        <label class="form-label">NIM / NIP</label>
                        <input type="text" name="nim_nip" class="form-control" placeholder="Nomor induk" required>
                    </div>

                    <div class="mb-2">
                        <label class="form-label">Jumlah Pinjam (Unit)</label>
                        <input type="number" name="jumlah" class="form-control" value="1" required>
                    </div>

                    <div class="mb-3">
                        <label class="form-label">Keperluan Praktikum / Riset</label>
                        <input type="text" name="keterangan" class="form-control" placeholder="Contoh: Praktikum Jaringan Komputer">
                    </div>

                    <button type="submit" class="btn btn-primary w-100" style="width:100%;">Proses Peminjaman</button>
                </form>
            </div>
        </div>
    </div>

    <!-- Daftar Transaksi Peminjaman -->
    <div class="col-md-8">
        <div class="card">
            <div class="card-header">Daftar Transaksi Peminjaman &amp; Pengembalian</div>
            <div class="card-body p-0">
                <div class="table-responsive">
                    <table class="table table-hover mb-0">
                        <thead>
                            <tr>
                                <th>Peminjam</th>
                                <th>Alat Lab</th>
                                <th>Jml</th>
                                <th>Waktu Pinjam / Kembali</th>
                                <th>Status</th>
                                <th>Aksi</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php if ($riwayat && mysqli_num_rows($riwayat) > 0): ?>
                                <?php while ($r = mysqli_fetch_assoc($riwayat)): ?>
                                    <tr>
                                        <td>
                                            <strong><?= e($r['nama_peminjam']) ?></strong><br>
                                            <small class="text-muted"><?= e($r['nim_nip']) ?></small>
                                        </td>
                                        <td>
                                            <code><?= e($r['kode_aset']) ?></code><br>
                                            <?= e($r['nama_aset']) ?>
                                            <?php if (!empty($r['keterangan'])): ?>
                                                <br><small class="text-muted">Ket: <?= e($r['keterangan']) ?></small>
                                            <?php endif; ?>
                                        </td>
                                        <td><?= (int)$r['jumlah'] ?></td>
                                        <td style="font-size:0.84rem;">
                                            Pinjam: <?= e($r['tgl_pinjam']) ?><br>
                                            Kembali: <?= $r['tgl_kembali'] ? e($r['tgl_kembali']) : '-' ?>
                                        </td>
                                        <td>
                                            <?php if ($r['status'] === 'Dipinjam'): ?>
                                                <span class="badge bg-warning">Dipinjam</span>
                                            <?php else: ?>
                                                <span class="badge bg-success">Dikembalikan</span>
                                            <?php endif; ?>
                                        </td>
                                        <td>
                                            <?php if ($r['status'] === 'Dipinjam'): ?>
                                                <form method="POST" action="" data-confirm-msg="Konfirmasi pengembalian alat ini?">
                                                    <?= csrf_field() ?>
                                                    <input type="hidden" name="jenis_aksi" value="kembalikan">
                                                    <input type="hidden" name="id_pinjam" value="<?= (int)$r['id'] ?>">
                                                    <button type="submit" class="btn btn-sm btn-success">
                                                        Kembalikan
                                                    </button>
                                                </form>
                                            <?php else: ?>
                                                <span class="text-muted" style="font-size:0.82rem;">Selesai</span>
                                            <?php endif; ?>
                                        </td>
                                    </tr>
                                <?php endwhile; ?>
                            <?php endif; ?>
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
    </div>
</div>

<?php require_once dirname(__DIR__) . '/includes/footer.php'; ?>
