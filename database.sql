-- =========================================================
-- Skema Database - Panel Admin & Member (HDSN Login System)
-- =========================================================
SET SQL_MODE = "NO_AUTO_VALUE_ON_ZERO";
SET time_zone = "+00:00";
SET NAMES utf8mb4;

-- -------------------------------------------------
-- Tabel: admin  (login menggunakan username & password)
-- -------------------------------------------------
CREATE TABLE IF NOT EXISTS `admin` (
  `id` INT(11) NOT NULL AUTO_INCREMENT,
  `username` VARCHAR(50) NOT NULL,
  `password` VARCHAR(255) NOT NULL,   -- disimpan dengan password_hash()
  `nama` VARCHAR(100) NOT NULL,
  `level` ENUM('SuperAdmin','Admin') NOT NULL DEFAULT 'Admin',
  `saldo` BIGINT(20) NOT NULL DEFAULT 0,
  `status` ENUM('aktif','nonaktif') NOT NULL DEFAULT 'aktif',
  `created_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  UNIQUE KEY `username` (`username`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- Akun default: username "admin" / password "admin123"
-- !! WAJIB langsung diganti setelah login pertama kali !!
INSERT INTO `admin` (`username`, `password`, `nama`, `level`, `saldo`, `status`) VALUES
('admin', '$2y$10$jMdOEEDdAaIrlH2RWXUOVualZ37552JFKPMkbqlYqa/uxYGiD.ZWO', 'Super Administrator', 'SuperAdmin', 0, 'aktif');
-- hash di atas = "admin123" (bcrypt)

-- -------------------------------------------------
-- Tabel: member  (login menggunakan kode HDSN)
-- -------------------------------------------------
CREATE TABLE IF NOT EXISTS `member` (
  `id` INT(11) NOT NULL AUTO_INCREMENT,
  `nama` VARCHAR(100) NOT NULL,
  `reseller` VARCHAR(100) NOT NULL DEFAULT '-',
  `hdsn` VARCHAR(50) NOT NULL,          -- kode login unik, digenerate admin
  `hwid` VARCHAR(150) DEFAULT NULL,     -- device id, bisa diubah sendiri oleh member
  `roblox_user_id` BIGINT UNSIGNED DEFAULT NULL,
  `roblox_username` VARCHAR(100) DEFAULT NULL,
  `roblox_bound_at` DATETIME DEFAULT NULL,
  `paket` VARCHAR(100) NOT NULL DEFAULT 'Regular',
  `expired` DATETIME NOT NULL,
  `status` ENUM('aktif','nonaktif') NOT NULL DEFAULT 'aktif',
  `created_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `updated_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  UNIQUE KEY `hdsn` (`hdsn`),
  UNIQUE KEY `uq_member_roblox_user_id` (`roblox_user_id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

INSERT INTO `member` (`nama`, `reseller`, `hdsn`, `hwid`, `paket`, `expired`, `status`) VALUES
('Member Contoh', 'Super Administrator', 'RLBX-DEMO1-XXXXX', NULL, 'Regular', DATE_ADD(NOW(), INTERVAL 30 DAY), 'aktif');

-- -------------------------------------------------
-- Tabel: voucher  (dibuat admin, dipakai untuk perpanjang masa aktif member)
-- -------------------------------------------------
CREATE TABLE IF NOT EXISTS `voucher` (
  `id` INT(11) NOT NULL AUTO_INCREMENT,
  `kode` VARCHAR(100) NOT NULL,
  `durasi_hari` INT(11) NOT NULL DEFAULT 30,
  `status` ENUM('aktif','terpakai') NOT NULL DEFAULT 'aktif',
  `dibuat_oleh` VARCHAR(100) NOT NULL,
  `digunakan_oleh` VARCHAR(100) DEFAULT NULL,
  `created_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `used_at` TIMESTAMP NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `kode` (`kode`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- -------------------------------------------------
-- Tabel: history  (log aktivitas admin & member)
-- -------------------------------------------------
CREATE TABLE IF NOT EXISTS `history` (
  `id` INT(11) NOT NULL AUTO_INCREMENT,
  `aktor` VARCHAR(100) NOT NULL,
  `role` ENUM('admin','member','system') NOT NULL,
  `aksi` VARCHAR(150) NOT NULL,
  `keterangan` TEXT,
  `ip_address` VARCHAR(45) DEFAULT NULL,
  `waktu` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;
