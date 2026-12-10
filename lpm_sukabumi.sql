-- Database: `lpm_sukabumi`
-- Diperbarui untuk mendukung autentikasi, pengaduan, dan lampiran bukti

SET SQL_MODE = "NO_AUTO_VALUE_ON_ZERO";
START TRANSACTION;
SET time_zone = "+00:00";

/*!40101 SET @OLD_CHARACTER_SET_CLIENT=@@CHARACTER_SET_CLIENT */;
/*!40101 SET @OLD_CHARACTER_SET_RESULTS=@@CHARACTER_SET_RESULTS */;
/*!40101 SET @OLD_COLLATION_CONNECTION=@@COLLATION_CONNECTION */;
/*!40101 SET NAMES utf8mb4 */;

-- --------------------------------------------------------
-- Struktur tabel `users`
-- --------------------------------------------------------

CREATE TABLE IF NOT EXISTS `users` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `nama_lengkap` varchar(100) NOT NULL,
  `nomor_telepon` varchar(20) NOT NULL,
  `email` varchar(100) NOT NULL,
  `password` varchar(255) NOT NULL,
  `alamat` text DEFAULT NULL,
  `role` enum('user','admin') DEFAULT 'user',
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  PRIMARY KEY (`id`),
  UNIQUE KEY `email` (`email`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

INSERT INTO `users` (`id`, `nama_lengkap`, `nomor_telepon`, `email`, `password`, `alamat`, `role`, `created_at`) VALUES
(1, 'Admin Balai Kota', '081200000001', 'admin@sukabumikota.go.id', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 'Jl. R. Syamsudin, S.H. No. 25, Kota Sukabumi', 'admin', '2026-11-26 03:58:02'),
(2, 'James Bond', '08387387724', 'jamesbond@gmail.com', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 'Kp. Nyalindung', 'user', '2026-11-26 03:58:02'),
(3, 'Ferlin Zalukhu', '082144556789', 'ferlin35@gmail.com', '$2y$10$pzmNZGXSS6/44PTAa7wEpufC4cvQo1eBwLSKXCQrsvSDnZfbbEBtK', NULL, 'user', '2026-11-26 07:17:57');

-- --------------------------------------------------------
-- Struktur tabel `complaints`
-- --------------------------------------------------------

CREATE TABLE IF NOT EXISTS `complaints` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `user_id` int(11) NOT NULL,
  `kode_laporan` varchar(30) NOT NULL,
  `jenis_laporan` varchar(50) NOT NULL DEFAULT 'Pengaduan',
  `judul_laporan` varchar(200) NOT NULL,
  `isi_laporan` text NOT NULL,
  `kategori` varchar(100) NOT NULL,
  `instansi_tujuan` varchar(150) DEFAULT 'Teruskan otomatis',
  `tanggal_kejadian` date DEFAULT NULL,
  `kecamatan` varchar(100) DEFAULT NULL,
  `kelurahan` varchar(100) DEFAULT NULL,
  `alamat_lokasi` varchar(255) DEFAULT NULL,
  `is_anonim` tinyint(1) DEFAULT 0,
  `is_rahasia` tinyint(1) DEFAULT 0,
  `status` enum('Draf','Verifikasi','Diproses','Selesai','Ditolak') DEFAULT 'Verifikasi',
  `catatan_admin` text DEFAULT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  PRIMARY KEY (`id`),
  UNIQUE KEY `kode_laporan` (`kode_laporan`),
  KEY `user_id` (`user_id`),
  CONSTRAINT `complaints_ibfk_1` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------
-- Struktur tabel `complaint_attachments`
-- --------------------------------------------------------

CREATE TABLE IF NOT EXISTS `complaint_attachments` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `complaint_id` int(11) NOT NULL,
  `file_name` varchar(255) NOT NULL,
  `file_path` varchar(255) NOT NULL,
  `file_type` varchar(100) NOT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  PRIMARY KEY (`id`),
  KEY `complaint_id` (`complaint_id`),
  CONSTRAINT `complaint_attachments_ibfk_1` FOREIGN KEY (`complaint_id`) REFERENCES `complaints` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

COMMIT;

/*!40101 SET CHARACTER_SET_CLIENT=@OLD_CHARACTER_SET_CLIENT */;
/*!40101 SET CHARACTER_SET_RESULTS=@OLD_CHARACTER_SET_RESULTS */;
/*!40101 SET COLLATION_CONNECTION=@OLD_COLLATION_CONNECTION */;