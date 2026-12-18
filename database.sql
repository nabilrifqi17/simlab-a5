-- ============================================================================
-- DATABASE: simlab_a5
-- Sistem Informasi Inventaris & Peminjaman Alat Laboratorium (Konsep A5)
-- Cara Pakai: Buka http://localhost/phpmyadmin -> Klik tab "Import" -> Pilih file ini -> Klik "Go/Kirim"
-- ============================================================================

CREATE DATABASE IF NOT EXISTS `simlab_a5` DEFAULT CHARACTER SET utf8mb4 COLLATE utf8mb4_general_ci;
USE `simlab_a5`;

-- ----------------------------------------------------------------------------
-- 1. TABEL USERS (Mendukung Pilar 1: Authentication, Pilar 2: Authorization, Pilar 3: Access Control)
--    - password      : Disimpan dalam bentuk Hash Bcrypt ($2y$10$...)
--    - role          : Pembagian wewenang ('admin', 'operator', 'manajer')
--    - is_active     : Fitur Revoking Access (1 = Aktif, 0 = Dicabut/Nonaktif)
--    - gagal_login   : Penghitung salah password di database (Anti Brute-Force)
--    - terkunci_sampai: Waktu berakhirnya blokir login setelah salah 3 kali
-- ----------------------------------------------------------------------------
DROP TABLE IF EXISTS `activity_logs`;
DROP TABLE IF EXISTS `peminjaman`;
DROP TABLE IF EXISTS `aset`;
DROP TABLE IF EXISTS `users`;

CREATE TABLE `users` (
  `id` INT(11) NOT NULL AUTO_INCREMENT,
  `username` VARCHAR(50) NOT NULL UNIQUE,
  `password` VARCHAR(255) NOT NULL,
  `nama_lengkap` VARCHAR(100) NOT NULL,
  `role` ENUM('admin', 'operator', 'manajer') NOT NULL,
  `is_active` TINYINT(1) NOT NULL DEFAULT 1,
  `gagal_login` INT(11) NOT NULL DEFAULT 0,
  `terkunci_sampai` DATETIME DEFAULT NULL,
  `created_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- Akun Dummy Siap Demo:
-- 1. admin     / admin123    (Role: Admin Lab - Aktif)
-- 2. operator  / operator123 (Role: Operator Lab - Aktif)
-- 3. manajer   / manajer123  (Role: Kepala Lab / Manajer - Aktif)
-- 4. staf_lama / staf123     (Role: Operator Lab - Nonaktif / Contoh Revoking Access)
INSERT INTO `users` (`username`, `password`, `nama_lengkap`, `role`, `is_active`, `gagal_login`, `terkunci_sampai`) VALUES
('admin', '$2y$10$A6n.VR/NcdIYR0WEAnM39O6bhS2Dlm6MJ0ukWw4/VBVGOmD8vt0VC', 'Budi Santoso (Admin Lab)', 'admin', 1, 0, NULL),
('operator', '$2y$10$xyG7HBBEwZ7yNs1VxhHSD.02TjMWPuWSSpXCdEWFFv5PVwy.2kykK', 'Siti Rahma (Operator Lab)', 'operator', 1, 0, NULL),
('manajer', '$2y$10$1kAmu5JhSoNKWBTxatqmEOY0ID2rHCU8v8xGP6CNbJ69MO1LvoNha', 'Dr. Hendra Wijaya (Kepala Lab)', 'manajer', 1, 0, NULL),
('staf_lama', '$2y$10$vzuylpbkkMR3kjuYTkSq1Okk8We1j9nEfD45BzN6CbJM6L4hmtGQa', 'Andi Pratama (Eks Operator)', 'operator', 0, 0, NULL);

-- ----------------------------------------------------------------------------
-- 2. TABEL ASET (Data Inventaris Alat Laboratorium)
--    - stok    : Mendukung Pilar 3 Denying Access (tolak pinjam jika stok = 0 / kurang)
--    - kondisi : Mendukung Pilar 3 Denying Access (tolak pinjam jika kondisi 'Rusak')
-- ----------------------------------------------------------------------------
CREATE TABLE `aset` (
  `id` INT(11) NOT NULL AUTO_INCREMENT,
  `kode_aset` VARCHAR(20) NOT NULL UNIQUE,
  `nama_aset` VARCHAR(120) NOT NULL,
  `kategori` VARCHAR(60) NOT NULL,
  `stok` INT(11) NOT NULL DEFAULT 0,
  `kondisi` ENUM('Baik', 'Rusak') NOT NULL DEFAULT 'Baik',
  `lokasi_rak` VARCHAR(50) NOT NULL DEFAULT 'Rak A1',
  `updated_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

INSERT INTO `aset` (`kode_aset`, `nama_aset`, `kategori`, `stok`, `kondisi`, `lokasi_rak`) VALUES
('LAB-001', 'Mikroskop Binokuler Olympus CX23', 'Optik', 5, 'Baik', 'Lemari Optik A1'),
('LAB-002', 'Osiloskop Digital Rigol 100MHz', 'Elektronika', 3, 'Baik', 'Rak Instrumen B2'),
('LAB-003', 'Router Cisco Catalyst Lab Kit', 'Jaringan', 0, 'Baik', 'Rak Server C1'),
('LAB-004', 'Multimeter Digital Fluke 117', 'Elektronika', 8, 'Baik', 'Laci Alat B1'),
('LAB-005', 'Power Supply DC Programmable', 'Elektronika', 2, 'Rusak', 'Gudang Perbaikan D1');

-- ----------------------------------------------------------------------------
-- 3. TABEL PEMINJAMAN (Transaksi Peminjaman & Pengembalian Alat oleh Operator)
-- ----------------------------------------------------------------------------
CREATE TABLE `peminjaman` (
  `id` INT(11) NOT NULL AUTO_INCREMENT,
  `aset_id` INT(11) NOT NULL,
  `operator_id` INT(11) NOT NULL,
  `nama_peminjam` VARCHAR(100) NOT NULL,
  `nim_nip` VARCHAR(30) NOT NULL,
  `jumlah` INT(11) NOT NULL,
  `tgl_pinjam` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `tgl_kembali` DATETIME DEFAULT NULL,
  `status` ENUM('Dipinjam', 'Dikembalikan') NOT NULL DEFAULT 'Dipinjam',
  `keterangan` VARCHAR(255) DEFAULT NULL,
  PRIMARY KEY (`id`),
  CONSTRAINT `fk_peminjaman_aset` FOREIGN KEY (`aset_id`) REFERENCES `aset` (`id`) ON DELETE RESTRICT,
  CONSTRAINT `fk_peminjaman_operator` FOREIGN KEY (`operator_id`) REFERENCES `users` (`id`) ON DELETE RESTRICT
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

INSERT INTO `peminjaman` (`aset_id`, `operator_id`, `nama_peminjam`, `nim_nip`, `jumlah`, `tgl_pinjam`, `tgl_kembali`, `status`, `keterangan`) VALUES
(1, 2, 'Rizky Maulana', '2201010045', 2, DATE_SUB(NOW(), INTERVAL 2 DAY), DATE_SUB(NOW(), INTERVAL 1 DAY), 'Dikembalikan', 'Praktikum Biologi Dasar'),
(2, 2, 'Nadia Putri', '2201010088', 1, DATE_SUB(NOW(), INTERVAL 3 HOUR), NULL, 'Dipinjam', 'Pengujian sinyal tugas akhir');

-- ----------------------------------------------------------------------------
-- 4. TABEL ACTIVITY_LOGS (Mendukung Pilar 4: Accountability - Read Only di Aplikasi)
-- ----------------------------------------------------------------------------
CREATE TABLE `activity_logs` (
  `id` INT(11) NOT NULL AUTO_INCREMENT,
  `waktu` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `user_id` INT(11) DEFAULT NULL,
  `username` VARCHAR(50) NOT NULL,
  `role` VARCHAR(30) NOT NULL,
  `aksi` VARCHAR(50) NOT NULL,
  `deskripsi` TEXT NOT NULL,
  `ip_address` VARCHAR(45) NOT NULL,
  PRIMARY KEY (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

INSERT INTO `activity_logs` (`waktu`, `user_id`, `username`, `role`, `aksi`, `deskripsi`, `ip_address`) VALUES
(DATE_SUB(NOW(), INTERVAL 3 HOUR), 2, 'operator', 'operator', 'LOGIN', 'Berhasil login ke dalam sistem SIMLAB', '127.0.0.1'),
(DATE_SUB(NOW(), INTERVAL 3 HOUR), 2, 'operator', 'operator', 'PINJAM_ASET', 'Mencatat peminjaman 1 unit Osiloskop Digital Rigol 100MHz oleh Nadia Putri', '127.0.0.1');
