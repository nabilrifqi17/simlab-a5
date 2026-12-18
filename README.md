# SIMLAB — Sistem Informasi Inventaris & Peminjaman Alat Lab (Konsep Keamanan A5)

Aplikasi web berbasis **PHP Native (`mysqli` Prepared Statements) + MySQL + Bootstrap 5** yang dirancang khusus untuk memenuhi dan melampaui standar penilaian **5 Pilar Keamanan Informasi (A5)** serta mudah dipahami oleh seluruh anggota tim saat wawancara individu.

---

## 1. Cara Menjalankan di XAMPP (3 Langkah)

1. **Salin Folder Proyek ke XAMPP:**
   Salin seluruh folder `simlab` ini ke dalam folder `htdocs` XAMPP sehingga lokasinya menjadi:
   `C:\xampp\htdocs\simlab`
2. **Nyalakan Apache & MySQL:**
   Buka **XAMPP Control Panel**, lalu klik **Start** pada **Apache** dan **MySQL** hingga berwarna hijau.
3. **Import Database (Otomatis Buat Database):**
   - Buka browser ke `http://localhost/phpmyadmin`
   - Langsung klik menu **Import** di bagian atas
   - Klik **Choose File / Pilih File**, pilih file `C:\xampp\htdocs\simlab\database.sql`
   - Scroll ke bawah dan klik **Import / Go / Kirim** *(Database `simlab_a5` beserta 4 tabel dan data dummy langsung terbentuk otomatis)*.
4. **Buka Aplikasi:**
   Akses `http://localhost/simlab` di browser.

---

## 2. Akun Demo Siap Pakai

| Role / Jabatan | Username | Password | Status Awal | Kegunaan Demo |
| :--- | :--- | :--- | :--- | :--- |
| **Admin Lab** | `admin` | `admin123` | Aktif | Kelola User (Revoke), CRUD Alat Lab, Lihat Activity Log & `system_log.txt` |
| **Operator Lab** | `operator` | `operator123` | Aktif | Input Peminjaman & Pengembalian Alat, Demo *Denying Access* & Jam Kerja |
| **Kepala Lab** | `manajer` | `manajer123` | Aktif | Dashboard Grafik Statistik & Cetak Laporan (*Read-Only*) |
| **Eks Operator** | `staf_lama` | `staf123` | **Dicabut (0)** | Langsung coba login untuk membuktikan fitur **Revoking Access** |

---

## 3. Cheat Sheet Wawancara & Cara Demo 5 Pilar A5 di Depan Dosen

| Pilar A5 | Fitur Keamanan di SIMLAB | File Kunci (Tunjukkan ke Dosen) | Cara Demo Cepat Saat Ujian |
| :--- | :--- | :--- | :--- |
| **1. Authentication** | Hash Bcrypt (`password_hash` & `password_verify`) + Blokir salah password 3x tercatat di **Database** (`gagal_login` & `terkunci_sampai`) | `includes/auth.php`<br>`login.php`<br>`error/bloklogin.php` | 1. Tunjukkan tabel `users` di phpMyAdmin (kolom password `$2y$10$...`).<br>2. Salah ketik password `operator` 3x -> otomatis terblokir 60 detik di `bloklogin.php` & kolom `gagal_login` di phpMyAdmin berubah jadi `3`. |
| **2. Authorization** | Validasi Role Server-side (`cek_akses`), Proteksi akses file langsung (`AKSES_AMAN`), Blokir folder `Options -Indexes`, Custom `403.php` & `404.php` | `includes/access_control.php`<br>`.htaccess`<br>`error/403.php` & `404.php` | 1. Login sebagai `operator`, lalu ketik `http://localhost/simlab/admin/users.php` -> mental ke **Error 403**.<br>2. Buka `http://localhost/simlab/includes/auth.php` -> muncul **"Akses langsung tidak diizinkan!"**.<br>3. Buka `http://localhost/simlab/includes/` -> **403 Forbidden**.<br>4. Buka `http://localhost/simlab/ngawur` -> **Custom 404**. |
| **3. Access Control** | **Allowing**, **Denying** (stok 0 / kondisi rusak), **Limiting** (menu per role + jam kerja Operator), **Revoking** (cabut akses akun), **Lock Screen** (manual & auto-lock idle) | `config/security_config.php`<br>`operator/peminjaman.php`<br>`admin/users.php`<br>`lock.php`<br>`error/waktukerja.php` | 1. **Denying:** Login `operator`, coba pinjam `LAB-003` (Stok 0) atau `LAB-005` (Rusak) -> Ditolak!<br>2. **Revoking:** Login dengan `staf_lama` / `staf123` -> Ditolak karena akun dicabut.<br>3. **Lock:** Klik tombol **Kunci Layar**, atau ubah `IDLE_TIMEOUT_DETIK` di `config/security_config.php` jadi `15` detik.<br>4. **Jam Kerja:** Ubah `JAM_BUKA_OPERATOR` jadi `23` di `security_config.php` -> Operator langsung mental ke `waktukerja.php`. |
| **4. Accountability** | Dual Logging: Tabel `activity_logs` (*Read-Only* tanpa tombol hapus) + File teknis `logs/system_log.txt` (User, Waktu, IP, Referrer, URL, Browser) | `includes/logger.php`<br>`admin/logs.php`<br>`logs/system_log.txt` | Login `admin` -> buka menu **Activity Log**. Tunjukkan tabel database yang tidak bisa dihapus dan kotak isi `system_log.txt` di bagian bawah halaman. |
| **5. Auditing** | `mysqli_prepare` (Anti-SQL Injection) + fungsi `e()` / `htmlspecialchars` (Anti-XSS) + Uji SQLMap & Uji Manual | `config/db.php`<br>`detail_alat.php` | 1. **Uji SQLi Manual:** Ketik `' OR '1'='1` di form Login -> Gagal tembus!<br>2. **Uji XSS Manual:** Tambah alat bernama `<script>alert('XSS')</script>` -> Tampil aman sebagai teks biasa!<br>3. **Uji Otomatis SQLMap (Tanpa Cookie!):** Jalankan perintah di bawah. |

### Perintah Uji SQLMap (Tanpa Perlu Copy Cookie!)
```powershell
python sqlmap.py -u "http://localhost/simlab/detail_alat.php?id=1" --batch
```
Hasil akhir yang diharapkan untuk di-screenshot ke laporan:
`all tested parameters do not appear to be injectable.`
