-- phpMyAdmin SQL Dump
-- version 5.2.3
-- https://www.phpmyadmin.net/
--
-- Host: localhost:3306
-- Generation Time: Dec 01, 2026 at 07:43 PM
-- Server version: 8.4.3
-- PHP Version: 8.4.27

SET SQL_MODE = "NO_AUTO_VALUE_ON_ZERO";
START TRANSACTION;
SET time_zone = "+00:00";


/*!40101 SET @OLD_CHARACTER_SET_CLIENT=@@CHARACTER_SET_CLIENT */;
/*!40101 SET @OLD_CHARACTER_SET_RESULTS=@@CHARACTER_SET_RESULTS */;
/*!40101 SET @OLD_COLLATION_CONNECTION=@@COLLATION_CONNECTION */;
/*!40101 SET NAMES utf8mb4 */;

--
-- Database: `sistem_informasi_praktik_dokter_v2`
--

-- --------------------------------------------------------

--
-- Table structure for table `cache`
--

CREATE TABLE `cache` (
  `key` varchar(255) COLLATE utf8mb4_unicode_ci NOT NULL,
  `value` mediumtext COLLATE utf8mb4_unicode_ci NOT NULL,
  `expiration` bigint NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------

--
-- Table structure for table `cache_locks`
--

CREATE TABLE `cache_locks` (
  `key` varchar(255) COLLATE utf8mb4_unicode_ci NOT NULL,
  `owner` varchar(255) COLLATE utf8mb4_unicode_ci NOT NULL,
  `expiration` bigint NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------

--
-- Table structure for table `catatan_aktivitas`
--

CREATE TABLE `catatan_aktivitas` (
  `id_log_aktivitas` bigint UNSIGNED NOT NULL,
  `id_pengguna` bigint UNSIGNED DEFAULT NULL,
  `jenis_aktivitas` varchar(40) COLLATE utf8mb4_unicode_ci NOT NULL,
  `nama_entitas` varchar(60) COLLATE utf8mb4_unicode_ci NOT NULL,
  `id_data_terkait` bigint UNSIGNED DEFAULT NULL,
  `deskripsi_aktivitas` varchar(255) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `ringkasan_perubahan` json DEFAULT NULL,
  `alamat_ip` varchar(45) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `perangkat` varchar(255) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `dibuat_pada` timestamp NULL DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `catatan_aktivitas`
--

INSERT INTO `catatan_aktivitas` (`id_log_aktivitas`, `id_pengguna`, `jenis_aktivitas`, `nama_entitas`, `id_data_terkait`, `deskripsi_aktivitas`, `ringkasan_perubahan`, `alamat_ip`, `perangkat`, `dibuat_pada`) VALUES
(1, 1, 'perbarui', 'pengguna', 1, NULL, '{\"bagian\": \"akun\", \"konteks\": \"profil\"}', '127.0.0.1', NULL, '2026-11-22 07:22:43'),
(2, 2, 'perbarui', 'pengguna', 2, NULL, '{\"bagian\": \"akun\", \"konteks\": \"profil\"}', '127.0.0.1', NULL, '2026-11-22 07:23:00'),
(3, 1, 'buat', 'pasien', 1, NULL, '{\"nama_lengkap\": \"Akmal Dwi Saputra\"}', '127.0.0.1', NULL, '2026-11-22 07:27:20'),
(4, 1, 'buat', 'kunjungan', 1, NULL, '{\"nomor_antrean\": 1}', '127.0.0.1', NULL, '2026-11-22 08:23:58'),
(5, 1, 'status', 'kunjungan', 1, NULL, '{\"ke\": \"dipanggil\", \"dari\": \"menunggu\"}', '127.0.0.1', NULL, '2026-11-22 09:07:19'),
(6, 1, 'status', 'kunjungan', 1, NULL, '{\"aksi\": \"panggil_ulang\"}', '127.0.0.1', NULL, '2026-11-22 09:08:13'),
(7, 1, 'buat', 'pasien', 2, NULL, '{\"nama_lengkap\": \"Fauzan Eldianzah\"}', '127.0.0.1', NULL, '2026-11-22 09:20:22'),
(8, 1, 'buat', 'kunjungan', 2, NULL, '{\"nomor_antrean\": 2}', '127.0.0.1', NULL, '2026-11-22 09:20:51'),
(9, 2, 'buat', 'pasien', 3, NULL, '{\"nama_lengkap\": \"Daffa Anugerah Purnama\"}', '127.0.0.1', NULL, '2026-11-22 13:00:07'),
(10, 2, 'buat', 'pasien', 4, NULL, '{\"nama_lengkap\": \"Abid Ghaiyyas Prabaswara\"}', '127.0.0.1', NULL, '2026-11-22 13:01:31'),
(11, 1, 'status', 'kunjungan', 1, NULL, '{\"ke\": \"sedang_konsultasi\", \"dari\": \"dipanggil\"}', '127.0.0.1', NULL, '2026-11-22 13:07:28'),
(12, 1, 'buat', 'rekam_medis', 1, NULL, '[]', '127.0.0.1', NULL, '2026-11-22 13:18:22'),
(13, 1, 'buat', 'obat', 55, NULL, '{\"nama_obat\": \"Parasetamol 500 mg\"}', '127.0.0.1', NULL, '2026-11-22 13:19:40'),
(14, 1, 'buat', 'resep', 1, NULL, '{\"nomor_resep\": \"R-20261122-EONC\"}', '127.0.0.1', NULL, '2026-11-22 13:28:05'),
(15, 1, 'buat', 'surat_keterangan_sakit', 1, NULL, '{\"nomor_surat\": \"SKS-20261122-TFXL\"}', '127.0.0.1', NULL, '2026-11-22 13:29:32'),
(16, 1, 'finalisasi', 'resep', 1, NULL, '{\"nomor_resep\": \"R-20261122-EONC\"}', '127.0.0.1', NULL, '2026-11-22 13:36:30'),
(17, 1, 'finalisasi', 'rekam_medis', 1, NULL, '[]', '127.0.0.1', NULL, '2026-11-22 13:36:51'),
(18, 1, 'status', 'kunjungan', 1, NULL, '{\"ke\": \"selesai\", \"dari\": \"sedang_konsultasi\"}', '127.0.0.1', NULL, '2026-11-22 13:46:56'),
(19, 2, 'status', 'pemenuhan_resep', 1, NULL, '{\"ke\": \"dirujuk_ke_apotek_luar\"}', '127.0.0.1', NULL, '2026-11-22 13:48:26'),
(20, 1, 'status', 'kunjungan', 2, NULL, '{\"ke\": \"dipanggil\", \"dari\": \"menunggu\"}', '127.0.0.1', NULL, '2026-11-22 13:57:59'),
(21, 1, 'status', 'kunjungan', 2, NULL, '{\"ke\": \"sedang_konsultasi\", \"dari\": \"dipanggil\"}', '127.0.0.1', NULL, '2026-11-22 13:58:19'),
(22, 1, 'buat', 'rekam_medis', 2, NULL, '[]', '127.0.0.1', NULL, '2026-11-22 14:04:24'),
(23, 1, 'buat', 'resep', 2, NULL, '{\"nomor_resep\": \"R-20261122-IVDT\"}', '127.0.0.1', NULL, '2026-11-22 14:05:56'),
(24, 1, 'finalisasi', 'rekam_medis', 2, NULL, '[]', '127.0.0.1', NULL, '2026-11-22 14:06:12'),
(25, 1, 'finalisasi', 'resep', 2, NULL, '{\"nomor_resep\": \"R-20261122-IVDT\"}', '127.0.0.1', NULL, '2026-11-22 14:06:16'),
(26, 1, 'status', 'pemenuhan_resep', 2, NULL, '{\"ke\": \"sedang_diproses\"}', '127.0.0.1', NULL, '2026-11-22 14:06:45'),
(27, 1, 'status', 'kunjungan', 2, NULL, '{\"ke\": \"selesai\", \"dari\": \"sedang_konsultasi\"}', '127.0.0.1', NULL, '2026-11-22 14:06:53'),
(28, 2, 'status', 'pemenuhan_resep', 2, NULL, '{\"ke\": \"siap_diserahkan\"}', '127.0.0.1', NULL, '2026-11-22 14:07:56'),
(29, 2, 'status', 'pemenuhan_resep', 2, NULL, '{\"ke\": \"penyerahan\"}', '127.0.0.1', NULL, '2026-11-22 14:08:04'),
(30, 1, 'buat', 'kunjungan', 3, NULL, '{\"nomor_antrean\": 3}', '127.0.0.1', NULL, '2026-11-22 14:13:55'),
(31, 2, 'buat', 'kunjungan', 4, NULL, '{\"nomor_antrean\": 1}', '127.0.0.1', NULL, '2026-11-23 19:44:29'),
(32, 1, 'perbarui', 'pengaturan_sistem', 0, NULL, '[]', '127.0.0.1', NULL, '2026-11-24 13:29:15'),
(33, 1, 'status', 'kunjungan', 4, NULL, '{\"ke\": \"dipanggil\", \"dari\": \"menunggu\"}', '127.0.0.1', NULL, '2026-11-24 13:31:10'),
(34, 1, 'status', 'kunjungan', 4, NULL, '{\"ke\": \"sedang_konsultasi\", \"dari\": \"dipanggil\"}', '127.0.0.1', NULL, '2026-11-24 13:31:42'),
(35, 1, 'buat', 'kunjungan', 5, NULL, '{\"nomor_antrean\": 2}', '127.0.0.1', NULL, '2026-11-24 14:26:46'),
(36, 1, 'status', 'kunjungan', 5, NULL, '{\"ke\": \"dipanggil\", \"dari\": \"menunggu\"}', '127.0.0.1', NULL, '2026-11-24 14:26:58'),
(37, 1, 'perbarui', 'pengaturan_sistem', 0, NULL, '[]', '127.0.0.1', NULL, '2026-11-24 14:34:39'),
(38, NULL, 'pembatalan', 'kunjungan', 3, NULL, '{\"ke\": \"dibatalkan\", \"dari\": \"menunggu\", \"alasan\": \"Dibatalkan otomatis oleh sistem karena melewati tanggal kunjungan.\", \"otomatis\": true, \"tanggal_kunjungan\": \"2026-11-22\"}', '127.0.0.1', NULL, '2026-11-24 14:36:59'),
(39, 1, 'hapus', 'obat', 55, NULL, '[]', '127.0.0.1', NULL, '2026-11-24 14:47:58'),
(40, 1, 'buat', 'rekam_medis', 3, NULL, '[]', '127.0.0.1', NULL, '2026-11-24 15:06:27'),
(41, 1, 'perbarui', 'rekam_medis', 3, NULL, '[]', '127.0.0.1', NULL, '2026-11-24 15:07:16'),
(42, 1, 'buat', 'resep', 3, NULL, '{\"nomor_resep\": \"R-20261124-EMPL\"}', '127.0.0.1', NULL, '2026-11-24 15:39:31'),
(43, 1, 'finalisasi', 'rekam_medis', 3, NULL, '[]', '127.0.0.1', NULL, '2026-11-24 15:44:08'),
(44, 1, 'finalisasi', 'resep', 3, NULL, '{\"nomor_resep\": \"R-20261124-EMPL\"}', '127.0.0.1', NULL, '2026-11-24 15:44:14'),
(45, 1, 'status', 'kunjungan', 4, NULL, '{\"ke\": \"selesai\", \"dari\": \"sedang_konsultasi\"}', '127.0.0.1', NULL, '2026-11-24 15:44:26'),
(46, 1, 'status', 'kunjungan', 5, NULL, '{\"ke\": \"sedang_konsultasi\", \"dari\": \"dipanggil\"}', '127.0.0.1', NULL, '2026-11-24 15:44:36'),
(47, 2, 'status', 'stok_obat', 1, NULL, '{\"habis\": 0, \"jumlah\": 18}', '127.0.0.1', NULL, '2026-11-24 16:38:42'),
(48, 2, 'status', 'pemenuhan_resep', 3, NULL, '{\"ke\": \"sedang_diproses\"}', '127.0.0.1', NULL, '2026-11-24 16:39:30'),
(49, 2, 'status', 'pemenuhan_resep', 3, NULL, '{\"ke\": \"siap_diserahkan\"}', '127.0.0.1', NULL, '2026-11-24 16:40:12'),
(50, 2, 'status', 'pemenuhan_resep', 3, NULL, '{\"ke\": \"penyerahan\"}', '127.0.0.1', NULL, '2026-11-24 16:40:54'),
(51, 1, 'buat', 'rekam_medis', 4, NULL, '[]', '127.0.0.1', NULL, '2026-11-24 16:43:38'),
(52, 1, 'buat', 'resep', 4, NULL, '{\"nomor_resep\": \"R-20261124-V4MF\"}', '127.0.0.1', NULL, '2026-11-24 16:44:35'),
(53, 1, 'finalisasi', 'resep', 4, NULL, '{\"nomor_resep\": \"R-20261124-V4MF\"}', '127.0.0.1', NULL, '2026-11-24 16:44:39'),
(54, 1, 'finalisasi', 'rekam_medis', 4, NULL, '[]', '127.0.0.1', NULL, '2026-11-24 16:45:01'),
(55, 2, 'status', 'pemenuhan_resep', 4, NULL, '{\"ke\": \"sedang_diproses\"}', '127.0.0.1', NULL, '2026-11-24 16:46:16'),
(56, 2, 'status', 'pemenuhan_resep', 4, NULL, '{\"ke\": \"siap_diserahkan\"}', '127.0.0.1', NULL, '2026-11-24 16:46:29'),
(57, 2, 'status', 'pemenuhan_resep', 4, NULL, '{\"ke\": \"penyerahan\"}', '127.0.0.1', NULL, '2026-11-24 16:46:41'),
(58, 1, 'perbarui', 'obat', 40, NULL, '[]', '127.0.0.1', NULL, '2026-11-24 17:08:16'),
(59, 1, 'perbarui', 'obat', 17, NULL, '[]', '127.0.0.1', NULL, '2026-11-24 17:08:22'),
(60, 1, 'perbarui', 'obat', 19, NULL, '[]', '127.0.0.1', NULL, '2026-11-24 17:20:18'),
(61, 1, 'perbarui', 'obat', 7, NULL, '[]', '127.0.0.1', NULL, '2026-11-24 17:20:28'),
(62, 1, 'perbarui', 'obat', 37, NULL, '[]', '127.0.0.1', NULL, '2026-11-24 17:20:37'),
(63, 1, 'perbarui', 'obat', 31, NULL, '[]', '127.0.0.1', NULL, '2026-11-24 17:24:18'),
(64, 1, 'perbarui', 'obat', 13, NULL, '[]', '127.0.0.1', NULL, '2026-11-24 17:24:26'),
(65, 1, 'perbarui', 'obat', 49, NULL, '[]', '127.0.0.1', NULL, '2026-11-24 17:24:36'),
(66, 1, 'perbarui', 'obat', 25, NULL, '[]', '127.0.0.1', NULL, '2026-11-24 17:24:43'),
(67, 1, 'perbarui', 'obat', 1, NULL, '[]', '127.0.0.1', NULL, '2026-11-24 17:24:50'),
(68, 1, 'perbarui', 'obat', 43, NULL, '[]', '127.0.0.1', NULL, '2026-11-24 17:24:56'),
(69, 1, 'perbarui', 'obat', 7, NULL, '[]', '127.0.0.1', NULL, '2026-11-24 17:28:05'),
(70, 1, 'perbarui', 'obat', 2, NULL, '[]', '127.0.0.1', NULL, '2026-11-24 17:28:33'),
(71, 2, 'status', 'stok_obat', 2, NULL, '{\"habis\": 0, \"jumlah\": 9}', '127.0.0.1', NULL, '2026-11-24 17:39:50'),
(72, 1, 'perbarui', 'obat', 26, NULL, '[]', '127.0.0.1', NULL, '2026-11-24 17:54:32'),
(73, 1, 'perbarui', 'obat', 26, NULL, '[]', '127.0.0.1', NULL, '2026-11-24 17:54:44'),
(74, 2, 'status', 'stok_obat', 32, NULL, '{\"habis\": 0, \"jumlah\": 9}', '127.0.0.1', NULL, '2026-11-24 18:05:40'),
(75, 1, 'status', 'kunjungan', 5, NULL, '{\"ke\": \"selesai\", \"dari\": \"sedang_konsultasi\"}', '127.0.0.1', NULL, '2026-11-24 18:56:57'),
(76, 2, 'keluar', 'autentikasi', 2, 'Siti Aminah', '{\"subjek\": \"Siti Aminah\"}', '127.0.0.1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64; rv:160.0) Gecko/20100101 Firefox/160.0', '2026-11-24 20:18:24'),
(77, 3, 'masuk', 'autentikasi', 3, 'Admin Praktik', '{\"subjek\": \"Admin Praktik\"}', '127.0.0.1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) HeadlessChrome/158.0.0.0 Safari/537.36 Edg/158.0.0.0', '2026-11-24 20:18:51'),
(78, 2, 'masuk', 'autentikasi', 2, 'Siti Aminah', '{\"subjek\": \"Siti Aminah\"}', '127.0.0.1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) HeadlessChrome/158.0.0.0 Safari/537.36 Edg/158.0.0.0', '2026-11-24 20:18:55'),
(79, 3, 'masuk', 'autentikasi', 3, 'Admin Praktik', '{\"subjek\": \"Admin Praktik\"}', '127.0.0.1', 'node', '2026-11-24 20:21:00'),
(80, 2, 'masuk', 'autentikasi', 2, 'Siti Aminah', '{\"subjek\": \"Siti Aminah\"}', '127.0.0.1', 'node', '2026-11-24 20:21:08'),
(81, 2, 'keluar', 'autentikasi', 2, 'Siti Aminah', '{\"subjek\": \"Siti Aminah\"}', '127.0.0.1', 'node', '2026-11-24 20:21:10'),
(82, 3, 'masuk', 'autentikasi', 3, 'Admin Praktik', '{\"subjek\": \"Admin Praktik\"}', '127.0.0.1', 'node', '2026-11-24 20:21:59'),
(83, 2, 'masuk', 'autentikasi', 2, 'Siti Aminah', '{\"subjek\": \"Siti Aminah\"}', '127.0.0.1', 'node', '2026-11-24 20:22:02'),
(84, 2, 'keluar', 'autentikasi', 2, 'Siti Aminah', '{\"subjek\": \"Siti Aminah\"}', '127.0.0.1', 'node', '2026-11-24 20:22:25'),
(85, 3, 'masuk', 'autentikasi', 3, 'Admin Praktik', '{\"subjek\": \"Admin Praktik\"}', '127.0.0.1', 'node', '2026-11-24 20:22:42'),
(86, 2, 'masuk', 'autentikasi', 2, 'Siti Aminah', '{\"subjek\": \"Siti Aminah\"}', '127.0.0.1', 'node', '2026-11-24 20:22:46'),
(87, 2, 'keluar', 'autentikasi', 2, 'Siti Aminah', '{\"subjek\": \"Siti Aminah\"}', '127.0.0.1', 'node', '2026-11-24 20:22:50'),
(88, 3, 'masuk', 'autentikasi', 3, 'Admin Praktik', '{\"subjek\": \"Admin Praktik\"}', '127.0.0.1', 'node', '2026-11-24 20:23:16'),
(89, 2, 'masuk', 'autentikasi', 2, 'Siti Aminah', '{\"subjek\": \"Siti Aminah\"}', '127.0.0.1', 'node', '2026-11-24 20:23:25'),
(90, 2, 'keluar', 'autentikasi', 2, 'Siti Aminah', '{\"subjek\": \"Siti Aminah\"}', '127.0.0.1', 'node', '2026-11-24 20:23:41'),
(91, 3, 'masuk', 'autentikasi', 3, 'Admin Praktik', '{\"subjek\": \"Admin Praktik\"}', '127.0.0.1', 'node', '2026-11-24 20:24:17'),
(92, 2, 'masuk', 'autentikasi', 2, 'Siti Aminah', '{\"subjek\": \"Siti Aminah\"}', '127.0.0.1', 'node', '2026-11-24 20:24:22'),
(93, 2, 'keluar', 'autentikasi', 2, 'Siti Aminah', '{\"subjek\": \"Siti Aminah\"}', '127.0.0.1', 'node', '2026-11-24 20:24:25'),
(94, 3, 'masuk', 'autentikasi', 3, 'Admin Praktik', '{\"subjek\": \"Admin Praktik\"}', '127.0.0.1', 'Mozilla/5.0 (Windows NT; Windows NT 10.0; en-US) WindowsPowerShell/5.1.26100.9818', '2026-11-24 20:25:19'),
(95, 3, 'masuk', 'autentikasi', 3, 'Admin Praktik', '{\"subjek\": \"Admin Praktik\"}', '127.0.0.1', 'Mozilla/5.0 (Windows NT; Windows NT 10.0; en-US) WindowsPowerShell/5.1.26100.9818', '2026-11-24 20:25:23'),
(96, 3, 'masuk', 'autentikasi', 3, 'Admin Praktik', '{\"subjek\": \"Admin Praktik\"}', '127.0.0.1', 'Mozilla/5.0 (Windows NT; Windows NT 10.0; en-US) WindowsPowerShell/5.1.26100.9818', '2026-11-24 20:25:27'),
(97, 3, 'masuk', 'autentikasi', 3, 'Admin Praktik', '{\"subjek\": \"Admin Praktik\"}', '127.0.0.1', 'Mozilla/5.0 (Windows NT; Windows NT 10.0; en-US) WindowsPowerShell/5.1.26100.9818', '2026-11-24 20:25:35'),
(98, 3, 'masuk', 'autentikasi', 3, 'Admin Praktik', '{\"subjek\": \"Admin Praktik\"}', '127.0.0.1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64; rv:160.0) Gecko/20100101 Firefox/160.0', '2026-11-24 20:25:39'),
(99, 3, 'masuk', 'autentikasi', 3, 'Admin Praktik', '{\"subjek\": \"Admin Praktik\"}', '127.0.0.1', 'node', '2026-11-24 20:25:41'),
(100, 2, 'masuk', 'autentikasi', 2, 'Siti Aminah', '{\"subjek\": \"Siti Aminah\"}', '127.0.0.1', 'node', '2026-11-24 20:25:46'),
(101, 2, 'keluar', 'autentikasi', 2, 'Siti Aminah', '{\"subjek\": \"Siti Aminah\"}', '127.0.0.1', 'node', '2026-11-24 20:25:50'),
(102, 3, 'masuk', 'autentikasi', 3, 'Admin Praktik', '{\"subjek\": \"Admin Praktik\"}', '127.0.0.1', 'node', '2026-11-24 20:26:53'),
(103, 2, 'masuk', 'autentikasi', 2, 'Siti Aminah', '{\"subjek\": \"Siti Aminah\"}', '127.0.0.1', 'node', '2026-11-24 20:26:57'),
(104, 2, 'keluar', 'autentikasi', 2, 'Siti Aminah', '{\"subjek\": \"Siti Aminah\"}', '127.0.0.1', 'node', '2026-11-24 20:27:01'),
(105, 3, 'keluar', 'autentikasi', 3, 'Admin Praktik', '{\"subjek\": \"Admin Praktik\"}', '127.0.0.1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64; rv:160.0) Gecko/20100101 Firefox/160.0', '2026-11-24 20:28:39'),
(106, 1, 'keluar', 'autentikasi', 1, 'dr. Sumarwanto', '{\"subjek\": \"dr. Sumarwanto\"}', '127.0.0.1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/158.0.0.0 Safari/537.36', '2026-11-26 08:39:58'),
(107, 1, 'masuk', 'autentikasi', 1, 'dr. Sumarwanto', '{\"subjek\": \"dr. Sumarwanto\"}', '127.0.0.1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/158.0.0.0 Safari/537.36', '2026-11-26 08:40:24'),
(108, 1, 'masuk', 'autentikasi', 1, 'dr. Sumarwanto', '{\"subjek\": \"dr. Sumarwanto\"}', '127.0.0.1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/158.0.0.0 Safari/537.36', '2026-11-27 05:20:10'),
(109, 1, 'masuk', 'autentikasi', 1, 'dr. Sumarwanto', '{\"subjek\": \"dr. Sumarwanto\"}', '127.0.0.1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64; rv:160.0) Gecko/20100101 Firefox/160.0', '2026-11-27 06:39:39'),
(110, 1, 'perbarui', 'pengaturan_sistem', 0, 'Konfigurasi Praktik', '{\"subjek\": \"Konfigurasi Praktik\", \"sebelum\": {\"logo_ikon\": \"heart-pulse\"}, \"sesudah\": {\"logo_ikon\": \"activity\"}}', '127.0.0.1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64; rv:160.0) Gecko/20100101 Firefox/160.0', '2026-11-27 06:41:35'),
(111, 1, 'masuk', 'autentikasi', 1, 'dr. Sumarwanto', '{\"subjek\": \"dr. Sumarwanto\"}', '127.0.0.1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/158.0.0.0 Safari/537.36', '2026-11-28 01:24:01'),
(112, 1, 'keluar', 'autentikasi', 1, 'dr. Sumarwanto', '{\"subjek\": \"dr. Sumarwanto\"}', '127.0.0.1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/158.0.0.0 Safari/537.36', '2026-11-28 01:24:10'),
(113, 2, 'masuk', 'autentikasi', 2, 'Siti Aminah', '{\"subjek\": \"Siti Aminah\"}', '127.0.0.1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64; rv:160.0) Gecko/20100101 Firefox/160.0', '2026-11-28 01:24:34'),
(114, 2, 'masuk', 'autentikasi', 2, 'Siti Aminah', '{\"subjek\": \"Siti Aminah\"}', '127.0.0.1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/158.0.0.0 Safari/537.36', '2026-11-28 01:24:42'),
(115, 2, 'buat', 'kunjungan', 6, NULL, '{\"nomor_antrean\": 1}', '127.0.0.1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64; rv:160.0) Gecko/20100101 Firefox/160.0', '2026-11-28 01:27:52'),
(116, 2, 'buat', 'kunjungan', 7, NULL, '{\"nomor_antrean\": 2}', '127.0.0.1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64; rv:160.0) Gecko/20100101 Firefox/160.0', '2026-11-28 01:27:53'),
(117, 2, 'buat', 'kunjungan', 8, NULL, '{\"nomor_antrean\": 3}', '127.0.0.1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64; rv:160.0) Gecko/20100101 Firefox/160.0', '2026-11-28 01:28:41'),
(118, 2, 'pembatalan', 'kunjungan', 6, NULL, '{\"ke\": \"dibatalkan\", \"dari\": \"menunggu\", \"alasan\": \"Dibatalkan oleh petugas.\"}', '127.0.0.1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64; rv:160.0) Gecko/20100101 Firefox/160.0', '2026-11-28 01:28:51'),
(119, 2, 'pembatalan', 'kunjungan', 7, NULL, '{\"ke\": \"dibatalkan\", \"dari\": \"menunggu\", \"alasan\": \"Dibatalkan oleh petugas.\"}', '127.0.0.1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64; rv:160.0) Gecko/20100101 Firefox/160.0', '2026-11-28 01:28:57'),
(120, 2, 'pembatalan', 'kunjungan', 8, NULL, '{\"ke\": \"dibatalkan\", \"dari\": \"menunggu\", \"alasan\": \"Dibatalkan oleh petugas.\"}', '127.0.0.1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64; rv:160.0) Gecko/20100101 Firefox/160.0', '2026-11-28 01:28:59'),
(121, 2, 'buat', 'kunjungan', 9, NULL, '{\"nomor_antrean\": 4}', '127.0.0.1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64; rv:160.0) Gecko/20100101 Firefox/160.0', '2026-11-28 01:29:16'),
(122, 2, 'keluar', 'autentikasi', 2, 'Siti Aminah', '{\"subjek\": \"Siti Aminah\"}', '127.0.0.1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/158.0.0.0 Safari/537.36', '2026-11-28 01:50:37'),
(123, 1, 'masuk', 'autentikasi', 1, 'dr. Sumarwanto', '{\"subjek\": \"dr. Sumarwanto\"}', '127.0.0.1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/158.0.0.0 Safari/537.36', '2026-11-28 01:50:40'),
(124, 1, 'keluar', 'autentikasi', 1, 'dr. Sumarwanto', '{\"subjek\": \"dr. Sumarwanto\"}', '127.0.0.1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/158.0.0.0 Safari/537.36', '2026-11-28 01:50:46'),
(125, 1, 'masuk', 'autentikasi', 1, 'dr. Sumarwanto', '{\"subjek\": \"dr. Sumarwanto\"}', '127.0.0.1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/158.0.0.0 Safari/537.36', '2026-11-28 01:50:51'),
(126, 1, 'pembatalan', 'kunjungan', 9, NULL, '{\"ke\": \"dibatalkan\", \"dari\": \"menunggu\", \"alasan\": \"Dibatalkan oleh petugas.\"}', '127.0.0.1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/158.0.0.0 Safari/537.36', '2026-11-28 02:51:59'),
(127, 1, 'masuk', 'autentikasi', 1, 'dr. Sumarwanto', '{\"subjek\": \"dr. Sumarwanto\"}', '127.0.0.1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/158.0.0.0 Safari/537.36', '2026-11-30 16:22:08'),
(128, 1, 'keluar', 'autentikasi', 1, 'dr. Sumarwanto', '{\"subjek\": \"dr. Sumarwanto\"}', '127.0.0.1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/158.0.0.0 Safari/537.36', '2026-11-30 17:31:29'),
(129, 1, 'masuk', 'autentikasi', 1, 'dr. Sumarwanto', '{\"subjek\": \"dr. Sumarwanto\"}', '127.0.0.1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/158.0.0.0 Safari/537.36', '2026-12-01 15:53:36'),
(130, 1, 'keluar', 'autentikasi', 1, 'dr. Sumarwanto', '{\"subjek\": \"dr. Sumarwanto\"}', '127.0.0.1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/158.0.0.0 Safari/537.36', '2026-12-01 17:44:30'),
(131, 2, 'masuk', 'autentikasi', 2, 'Siti Aminah', '{\"subjek\": \"Siti Aminah\"}', '127.0.0.1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/158.0.0.0 Safari/537.36', '2026-12-01 17:44:36'),
(132, 2, 'keluar', 'autentikasi', 2, 'Siti Aminah', '{\"subjek\": \"Siti Aminah\"}', '127.0.0.1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/158.0.0.0 Safari/537.36', '2026-12-01 17:48:10'),
(133, 1, 'masuk', 'autentikasi', 1, 'dr. Sumarwanto', '{\"subjek\": \"dr. Sumarwanto\"}', '127.0.0.1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/158.0.0.0 Safari/537.36', '2026-12-01 17:48:16'),
(134, 1, 'perbarui', 'pengaturan_sistem', 0, 'Konfigurasi Praktik', '{\"subjek\": \"Konfigurasi Praktik\", \"sebelum\": {\"logo_ikon\": \"activity\"}, \"sesudah\": {\"logo_ikon\": \"stethoscope\"}}', '127.0.0.1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/158.0.0.0 Safari/537.36', '2026-12-01 17:48:32'),
(135, 1, 'perbarui', 'pengaturan_sistem', 0, 'Konfigurasi Praktik', '{\"subjek\": \"Konfigurasi Praktik\", \"sebelum\": {\"logo_ikon\": \"stethoscope\"}, \"sesudah\": {\"logo_ikon\": \"heart-pulse\"}}', '127.0.0.1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/158.0.0.0 Safari/537.36', '2026-12-01 17:48:41'),
(136, 1, 'keluar', 'autentikasi', 1, 'dr. Sumarwanto', '{\"subjek\": \"dr. Sumarwanto\"}', '127.0.0.1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/158.0.0.0 Safari/537.36', '2026-12-01 19:17:47'),
(137, 2, 'masuk', 'autentikasi', 2, 'Siti Aminah', '{\"subjek\": \"Siti Aminah\"}', '127.0.0.1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/158.0.0.0 Safari/537.36', '2026-12-01 19:18:11');

-- --------------------------------------------------------

--
-- Table structure for table `diagnosa`
--

CREATE TABLE `diagnosa` (
  `id_diagnosa` bigint UNSIGNED NOT NULL,
  `id_rekam_medis` bigint UNSIGNED NOT NULL,
  `kode_diagnosa` varchar(20) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `nama_diagnosa` varchar(255) COLLATE utf8mb4_unicode_ci NOT NULL,
  `jenis_diagnosa` varchar(20) COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'utama',
  `catatan_diagnosa` text COLLATE utf8mb4_unicode_ci,
  `dibuat_pada` timestamp NULL DEFAULT NULL,
  `diperbarui_pada` timestamp NULL DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `diagnosa`
--

INSERT INTO `diagnosa` (`id_diagnosa`, `id_rekam_medis`, `kode_diagnosa`, `nama_diagnosa`, `jenis_diagnosa`, `catatan_diagnosa`, `dibuat_pada`, `diperbarui_pada`) VALUES
(1, 1, 'R50.9', 'Febris (Demam)', 'utama', 'Demam selama 3 hari, penyebab belum diketahui dan memerlukan evaluasi lebih lanjut.', '2026-11-22 13:18:22', '2026-11-22 13:18:22'),
(2, 2, 'R19.7', 'Diare akut, penyebab belum diketahui', 'utama', 'Peningkatan frekuensi BAB dengan konsistensi tinja cair sejak 2 hari terakhir, disertai nyeri perut ringan.', '2026-11-22 14:04:24', '2026-11-22 14:04:24'),
(4, 3, 'J06.9', 'ISPA', 'utama', 'Keluhan utama berupa batuk dan pilek selama 8 hari.', '2026-11-24 15:07:16', '2026-11-24 15:07:16'),
(5, 4, 'L08.9', 'Luka dengan tanda infeksi lokal berupa kemerahan, nyeri, dan bengkak disertai cairan dari area luka.', 'utama', 'Luka dengan tanda infeksi lokal berupa kemerahan, nyeri, dan bengkak disertai cairan dari area luka.', '2026-11-24 16:43:38', '2026-11-24 16:43:38');

-- --------------------------------------------------------

--
-- Table structure for table `dokter`
--

CREATE TABLE `dokter` (
  `id_dokter` bigint UNSIGNED NOT NULL,
  `id_pengguna` bigint UNSIGNED NOT NULL,
  `nomor_sip` varchar(50) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `nomor_telepon_profesional` varchar(30) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `status_aktif` tinyint(1) NOT NULL DEFAULT '1',
  `dibuat_pada` timestamp NULL DEFAULT NULL,
  `diperbarui_pada` timestamp NULL DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `dokter`
--

INSERT INTO `dokter` (`id_dokter`, `id_pengguna`, `nomor_sip`, `nomor_telepon_profesional`, `status_aktif`, `dibuat_pada`, `diperbarui_pada`) VALUES
(1, 1, 'SIP-001/2026', '081200000001', 1, '2026-11-22 07:22:28', '2026-11-22 07:22:28');

-- --------------------------------------------------------

--
-- Table structure for table `failed_jobs`
--

CREATE TABLE `failed_jobs` (
  `id` bigint UNSIGNED NOT NULL,
  `uuid` varchar(255) COLLATE utf8mb4_unicode_ci NOT NULL,
  `connection` varchar(255) COLLATE utf8mb4_unicode_ci NOT NULL,
  `queue` varchar(255) COLLATE utf8mb4_unicode_ci NOT NULL,
  `payload` longtext COLLATE utf8mb4_unicode_ci NOT NULL,
  `exception` longtext COLLATE utf8mb4_unicode_ci NOT NULL,
  `failed_at` timestamp NOT NULL DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------

--
-- Table structure for table `jobs`
--

CREATE TABLE `jobs` (
  `id` bigint UNSIGNED NOT NULL,
  `queue` varchar(255) COLLATE utf8mb4_unicode_ci NOT NULL,
  `payload` longtext COLLATE utf8mb4_unicode_ci NOT NULL,
  `attempts` smallint UNSIGNED NOT NULL,
  `reserved_at` int UNSIGNED DEFAULT NULL,
  `available_at` int UNSIGNED NOT NULL,
  `created_at` int UNSIGNED NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------

--
-- Table structure for table `job_batches`
--

CREATE TABLE `job_batches` (
  `id` varchar(255) COLLATE utf8mb4_unicode_ci NOT NULL,
  `name` varchar(255) COLLATE utf8mb4_unicode_ci NOT NULL,
  `total_jobs` int NOT NULL,
  `pending_jobs` int NOT NULL,
  `failed_jobs` int NOT NULL,
  `failed_job_ids` longtext COLLATE utf8mb4_unicode_ci NOT NULL,
  `options` mediumtext COLLATE utf8mb4_unicode_ci,
  `cancelled_at` int DEFAULT NULL,
  `created_at` int NOT NULL,
  `finished_at` int DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------

--
-- Table structure for table `kunjungan`
--

CREATE TABLE `kunjungan` (
  `id_kunjungan` bigint UNSIGNED NOT NULL,
  `id_pasien` bigint UNSIGNED NOT NULL,
  `id_dokter` bigint UNSIGNED DEFAULT NULL,
  `tanggal_kunjungan` date NOT NULL,
  `nomor_antrean` int UNSIGNED NOT NULL,
  `keluhan_awal` text COLLATE utf8mb4_unicode_ci,
  `status_kunjungan` varchar(30) COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'menunggu',
  `dipanggil_pada` timestamp NULL DEFAULT NULL,
  `mulai_konsultasi_pada` timestamp NULL DEFAULT NULL,
  `selesai_pada` timestamp NULL DEFAULT NULL,
  `id_pengguna_pendaftar` bigint UNSIGNED DEFAULT NULL,
  `catatan_administratif` text COLLATE utf8mb4_unicode_ci,
  `dibuat_pada` timestamp NULL DEFAULT NULL,
  `diperbarui_pada` timestamp NULL DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `kunjungan`
--

INSERT INTO `kunjungan` (`id_kunjungan`, `id_pasien`, `id_dokter`, `tanggal_kunjungan`, `nomor_antrean`, `keluhan_awal`, `status_kunjungan`, `dipanggil_pada`, `mulai_konsultasi_pada`, `selesai_pada`, `id_pengguna_pendaftar`, `catatan_administratif`, `dibuat_pada`, `diperbarui_pada`) VALUES
(1, 1, NULL, '2026-11-22', 1, 'Demam 3 hari', 'selesai', '2026-11-22 09:08:13', '2026-11-22 13:07:28', '2026-11-22 13:46:56', 1, NULL, '2026-11-22 08:23:58', '2026-11-22 13:46:56'),
(2, 2, NULL, '2026-11-22', 2, 'Diare', 'selesai', '2026-11-22 13:57:59', '2026-11-22 13:58:19', '2026-11-22 14:06:53', 1, NULL, '2026-11-22 09:20:51', '2026-11-22 14:06:53'),
(3, 4, 1, '2026-11-22', 3, 'Alergi Eksim', 'dibatalkan', NULL, NULL, NULL, 1, 'Dibatalkan otomatis oleh sistem karena melewati tanggal kunjungan.', '2026-11-22 14:13:55', '2026-11-24 14:36:59'),
(4, 1, 1, '2026-11-24', 1, 'batuk pilek 8 hari', 'selesai', '2026-11-24 13:31:10', '2026-11-24 13:31:42', '2026-11-24 15:44:26', 2, NULL, '2026-11-23 19:44:29', '2026-11-24 15:44:26'),
(5, 3, 1, '2026-11-24', 2, 'luka infeksi', 'selesai', '2026-11-24 14:26:58', '2026-11-24 15:44:36', '2026-11-24 18:56:57', 1, NULL, '2026-11-24 14:26:46', '2026-11-24 18:56:57'),
(6, 3, 1, '2026-11-28', 1, NULL, 'dibatalkan', NULL, NULL, NULL, 2, 'Dibatalkan oleh petugas.', '2026-11-28 01:27:52', '2026-11-28 01:28:51'),
(7, 3, 1, '2026-11-28', 2, NULL, 'dibatalkan', NULL, NULL, NULL, 2, 'Dibatalkan oleh petugas.', '2026-11-28 01:27:53', '2026-11-28 01:28:57'),
(8, 2, 1, '2026-11-28', 3, NULL, 'dibatalkan', NULL, NULL, NULL, 2, 'Dibatalkan oleh petugas.', '2026-11-28 01:28:41', '2026-11-28 01:28:59'),
(9, 2, 1, '2026-11-28', 4, NULL, 'dibatalkan', NULL, NULL, NULL, 2, 'Dibatalkan oleh petugas.', '2026-11-28 01:29:16', '2026-11-28 02:51:59');

-- --------------------------------------------------------

--
-- Table structure for table `migrations`
--

CREATE TABLE `migrations` (
  `id` int UNSIGNED NOT NULL,
  `migration` varchar(255) COLLATE utf8mb4_unicode_ci NOT NULL,
  `batch` int NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `migrations`
--

INSERT INTO `migrations` (`id`, `migration`, `batch`) VALUES
(1, '0001_01_01_000000_create_infrastruktur_aplikasi', 1),
(2, '0001_01_01_000000_create_skema_pengguna', 1),
(3, '0001_01_01_000000_create_users_table', 1),
(4, '0001_01_01_000001_create_cache_table', 1),
(5, '0001_01_01_000002_create_jobs_table', 1),
(6, '2026_11_13_000001_create_pasien_table', 1),
(7, '2026_11_13_000002_create_dokter_table', 1),
(8, '2026_11_13_000003_create_kunjungan_table', 1),
(9, '2026_11_13_000004_create_rekam_medis_table', 1),
(10, '2026_11_13_000005_create_diagnosa_table', 1),
(11, '2026_11_13_000006_create_tindakan_medis_table', 1),
(12, '2026_11_13_000007_create_obat_table', 1),
(13, '2026_11_13_000008_create_resep_table', 1),
(14, '2026_11_13_000009_create_rincian_resep_table', 1),
(15, '2026_11_13_000010_create_pemenuhan_resep_table', 1),
(16, '2026_11_13_000011_create_rincian_penyerahan_obat_table', 1),
(17, '2026_11_13_000012_create_notifikasi_table', 1),
(18, '2026_11_13_000013_create_catatan_aktivitas_table', 1),
(19, '2026_11_13_000014_create_pengaturan_sistem_table', 1),
(20, '2026_11_13_000015_create_surat_keterangan_sakit_table', 1),
(21, '2026_11_15_080854_add_rencana_terapi_to_rekam_medis_table', 1),
(22, '2026_11_19_001436_add_waktu_panggilan_to_kunjungan_table', 1),
(23, '2026_11_19_004639_add_selesai_pada_to_kunjungan_table', 1),
(24, '2026_11_22_014050_add_foto_profil_to_pengguna_table', 1),
(25, '2026_11_22_034440_add_stok_to_obat_table', 1),
(26, '2026_11_22_141550_bersihkan_foto_profil_demo_pengguna', 1),
(27, '2026_11_25_003415_ubah_satuan_obat_sirup_ke_botol', 2),
(28, '2026_11_25_023042_add_deskripsi_dan_perangkat_to_catatan_aktivitas_table', 3),
(29, '2026_11_25_031439_add_terakhir_aktif_pada_to_pengguna_table', 4);

-- --------------------------------------------------------

--
-- Table structure for table `notifikasi`
--

CREATE TABLE `notifikasi` (
  `id_notifikasi` char(36) COLLATE utf8mb4_unicode_ci NOT NULL,
  `id_pengguna_penerima` bigint UNSIGNED NOT NULL,
  `jenis_notifikasi` varchar(40) COLLATE utf8mb4_unicode_ci NOT NULL,
  `judul_notifikasi` varchar(190) COLLATE utf8mb4_unicode_ci NOT NULL,
  `pesan_notifikasi` text COLLATE utf8mb4_unicode_ci NOT NULL,
  `data_tambahan` json DEFAULT NULL,
  `dibaca_pada` timestamp NULL DEFAULT NULL,
  `dibuat_pada` timestamp NULL DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `notifikasi`
--

INSERT INTO `notifikasi` (`id_notifikasi`, `id_pengguna_penerima`, `jenis_notifikasi`, `judul_notifikasi`, `pesan_notifikasi`, `data_tambahan`, `dibaca_pada`, `dibuat_pada`) VALUES
('01a2025a-da06-718e-b7a2-61cc8146558f', 1, 'kunjungan_baru', 'Kunjungan baru terdaftar', 'Pasien Akmal Dwi Saputra masuk antrean dengan nomor A-001.', '{\"id_kunjungan\": 1}', '2026-11-24 18:04:16', '2026-11-22 08:23:58'),
('01a20282-8c81-73cc-8361-daa05ae09e9e', 2, 'status_antrean', 'Pasien dipanggil', 'Antrean A-001 telah dipanggil.', NULL, '2026-11-22 14:12:51', '2026-11-22 09:07:19'),
('01a2028e-f04e-71f1-8a9b-a81bba077cd8', 1, 'kunjungan_baru', 'Kunjungan baru terdaftar', 'Pasien Fauzan Eldianzah masuk antrean dengan nomor A-002.', '{\"id_kunjungan\": 2}', '2026-11-24 18:04:16', '2026-11-22 09:20:51'),
('01a2035e-6a0a-71b6-a44c-ebf8643bd122', 2, 'status_antrean', 'Konsultasi dimulai', 'Konsultasi untuk antrean A-001 dimulai.', NULL, '2026-11-22 14:12:51', '2026-11-22 13:07:28'),
('01a20378-fe16-735f-9f94-b8cb815d04f5', 2, 'resep_difinalisasi', 'Resep selesai - perlu tindak lanjut', 'Resep untuk antrean A-001 telah difinalisasi. Silakan periksa tugas tindak lanjut obat.', '{\"id_resep\": 1, \"id_kunjungan\": 1}', '2026-11-22 13:48:20', '2026-11-22 13:36:30'),
('01a20382-89fd-7240-8927-462c8683948b', 2, 'status_antrean', 'Kunjungan selesai', 'Kunjungan antrean A-001 telah diselesaikan.', NULL, '2026-11-22 14:12:51', '2026-11-22 13:46:56'),
('01a2038c-a668-7338-9b3e-69f8e7b5292f', 2, 'status_antrean', 'Pasien dipanggil', 'Antrean A-002 telah dipanggil.', NULL, '2026-11-22 14:12:51', '2026-11-22 13:57:59'),
('01a2038c-f493-7379-99dc-c15dc045a9be', 2, 'status_antrean', 'Konsultasi dimulai', 'Konsultasi untuk antrean A-002 dimulai.', NULL, '2026-11-22 14:12:51', '2026-11-22 13:58:19'),
('01a20394-3bee-71de-876a-14922376e4cc', 2, 'resep_difinalisasi', 'Resep selesai - perlu tindak lanjut', 'Resep untuk antrean A-002 telah difinalisasi. Silakan periksa tugas tindak lanjut obat.', '{\"id_resep\": 2, \"id_kunjungan\": 2}', '2026-11-22 14:12:51', '2026-11-22 14:06:16'),
('01a20394-cf2f-7217-a809-8d38d1cfc880', 2, 'status_antrean', 'Kunjungan selesai', 'Kunjungan antrean A-002 telah diselesaikan.', NULL, '2026-11-22 14:12:51', '2026-11-22 14:06:53'),
('01a20395-e539-72da-aeec-5dc3b5910b9d', 1, 'penyerahan_obat', 'Penyerahan obat tercatat', 'Obat untuk resep R-20261122-IVDT telah dicatat penyerahannya.', '{\"id_resep\": 2}', '2026-11-24 18:04:16', '2026-11-22 14:08:04'),
('01a2039b-4077-70a8-b222-3b630f2929c1', 1, 'kunjungan_baru', 'Kunjungan baru terdaftar', 'Pasien Abid Ghaiyyas Prabaswara masuk antrean dengan nomor A-003.', '{\"id_kunjungan\": 3}', '2026-11-24 18:04:16', '2026-11-22 14:13:55'),
('01a209f0-40e8-71a1-aa68-46f76faa7ccc', 1, 'kunjungan_baru', 'Kunjungan baru terdaftar', 'Pasien Akmal Dwi Saputra masuk antrean dengan nomor A-001.', '{\"id_kunjungan\": 4}', '2026-11-24 18:04:16', '2026-11-23 19:44:29'),
('01a20dc0-d3cd-70cb-a0cc-38f8fa0c9f3f', 2, 'status_antrean', 'Pasien dipanggil', 'Antrean A-001 telah dipanggil.', NULL, NULL, '2026-11-24 13:31:10'),
('01a20dc1-4efd-70e6-9327-33028a561caa', 2, 'status_antrean', 'Konsultasi dimulai', 'Konsultasi untuk antrean A-001 dimulai.', NULL, NULL, '2026-11-24 13:31:42'),
('01a20df3-bbaf-72b3-97f1-53efc68fbcfd', 1, 'kunjungan_baru', 'Kunjungan baru terdaftar', 'Pasien Daffa Anugerah Purnama masuk antrean dengan nomor A-002.', '{\"id_kunjungan\": 5}', '2026-11-24 18:04:16', '2026-11-24 14:26:46'),
('01a20df3-eb31-7168-96c7-5a03a6adcf43', 2, 'status_antrean', 'Pasien dipanggil', 'Antrean A-002 telah dipanggil.', NULL, NULL, '2026-11-24 14:26:58'),
('01a20e3a-a540-7301-bba9-3035c68c3fe7', 2, 'resep_difinalisasi', 'Resep selesai - perlu tindak lanjut', 'Resep untuk antrean A-001 telah difinalisasi. Silakan periksa tugas tindak lanjut obat.', '{\"id_resep\": 3, \"id_kunjungan\": 4}', NULL, '2026-11-24 15:44:14'),
('01a20e3a-d61a-70d2-9f84-564bda300a32', 2, 'status_antrean', 'Kunjungan selesai', 'Kunjungan antrean A-001 telah diselesaikan.', NULL, NULL, '2026-11-24 15:44:26'),
('01a20e3a-fd2e-71df-a950-8c8c5cbf81f4', 2, 'status_antrean', 'Konsultasi dimulai', 'Konsultasi untuk antrean A-002 dimulai.', NULL, NULL, '2026-11-24 15:44:36'),
('01a20e6c-83c6-73fe-bb8e-18520a8323f0', 1, 'stok_obat_menipis', 'Stok obat perlu dipantau', 'Resepsionis melaporkan 18 jenis obat menipis. Periksa katalog obat.', '{\"habis\": 0, \"daftar\": [\"Paracetamol 500 mg Tablet\", \"Lansoprazole 30 mg Kapsul\", \"Amoxicillin 125 mg/5 ml Sirup kering\", \"Cetirizine 10 mg Tablet\", \"Salbutamol 2 mg Tablet\"], \"jumlah\": 18}', '2026-11-24 18:04:16', '2026-11-24 16:38:42'),
('01a20e6c-83cb-7390-87e9-a40478d913a4', 3, 'stok_obat_menipis', 'Stok obat perlu dipantau', 'Resepsionis melaporkan 18 jenis obat menipis. Periksa katalog obat.', '{\"habis\": 0, \"daftar\": [\"Paracetamol 500 mg Tablet\", \"Lansoprazole 30 mg Kapsul\", \"Amoxicillin 125 mg/5 ml Sirup kering\", \"Cetirizine 10 mg Tablet\", \"Salbutamol 2 mg Tablet\"], \"jumlah\": 18}', NULL, '2026-11-24 16:38:42'),
('01a20e6e-8699-7311-806f-c281f04660eb', 1, 'penyerahan_obat', 'Penyerahan obat tercatat', 'Obat untuk resep R-20261124-EMPL telah dicatat penyerahannya.', '{\"id_resep\": 3}', '2026-11-24 18:04:16', '2026-11-24 16:40:54'),
('01a20e71-f678-7131-8f75-574c5a949db0', 2, 'resep_difinalisasi', 'Resep selesai - perlu tindak lanjut', 'Resep untuk antrean A-002 telah difinalisasi. Silakan periksa tugas tindak lanjut obat.', '{\"id_resep\": 4, \"id_kunjungan\": 5}', NULL, '2026-11-24 16:44:39'),
('01a20e73-d2a1-704b-9134-7e1650cbaf50', 1, 'penyerahan_obat', 'Penyerahan obat tercatat', 'Obat untuk resep R-20261124-V4MF telah dicatat penyerahannya.', '{\"id_resep\": 4}', '2026-11-24 18:04:16', '2026-11-24 16:46:41'),
('01a20ea4-7aa1-73c2-8b68-827f5a269749', 1, 'stok_obat_menipis', 'Stok obat perlu dipantau', 'Resepsionis melaporkan 9 jenis obat menipis. Periksa katalog obat.', '{\"habis\": 0, \"daftar\": [\"Paracetamol 120 mg/5 ml Sirup\", \"Azitromisin 500 mg Tablet\", \"Loratadine 10 mg Tablet\", \"Salbutamol 100 mcg Inhaler\", \"Antasida DOEN 200 mg Tablet kunyah\"], \"jumlah\": 9}', '2026-11-24 18:04:16', '2026-11-24 17:39:50'),
('01a20ea4-7aa5-7372-aa62-88dadd93bc31', 3, 'stok_obat_menipis', 'Stok obat perlu dipantau', 'Resepsionis melaporkan 9 jenis obat menipis. Periksa katalog obat.', '{\"habis\": 0, \"daftar\": [\"Paracetamol 120 mg/5 ml Sirup\", \"Azitromisin 500 mg Tablet\", \"Loratadine 10 mg Tablet\", \"Salbutamol 100 mcg Inhaler\", \"Antasida DOEN 200 mg Tablet kunyah\"], \"jumlah\": 9}', NULL, '2026-11-24 17:39:50'),
('01a20ebc-23c2-7387-bf86-cccc68912a1a', 1, 'stok_obat_menipis', 'Stok obat perlu dipantau', 'Resepsionis melaporkan 9 jenis obat menipis. Periksa katalog obat.', '{\"habis\": 0, \"daftar\": [\"Amlodipine 5 mg Tablet\", \"Antasida DOEN 200 mg Tablet kunyah\", \"Azitromisin 500 mg Tablet\", \"Betametason 0.1% Krim\", \"Loratadine 10 mg Tablet\"], \"jumlah\": 9}', NULL, '2026-11-24 18:05:40'),
('01a20ebc-23c7-7152-adcf-00c6c7d85875', 3, 'stok_obat_menipis', 'Stok obat perlu dipantau', 'Resepsionis melaporkan 9 jenis obat menipis. Periksa katalog obat.', '{\"habis\": 0, \"daftar\": [\"Amlodipine 5 mg Tablet\", \"Antasida DOEN 200 mg Tablet kunyah\", \"Azitromisin 500 mg Tablet\", \"Betametason 0.1% Krim\", \"Loratadine 10 mg Tablet\"], \"jumlah\": 9}', NULL, '2026-11-24 18:05:40'),
('01a20eeb-1573-7097-807c-57e295c90b6e', 2, 'status_antrean', 'Kunjungan selesai', 'Kunjungan antrean A-002 telah diselesaikan.', NULL, NULL, '2026-11-24 18:56:57'),
('01a21fc4-1377-7244-8bb8-bb7b163b5603', 1, 'kunjungan_baru', 'Kunjungan baru terdaftar', 'Pasien Daffa Anugerah Purnama masuk antrean dengan nomor A-001.', '{\"id_kunjungan\": 6}', NULL, '2026-11-28 01:27:53'),
('01a21fc4-149b-7068-8860-7a789d726673', 1, 'kunjungan_baru', 'Kunjungan baru terdaftar', 'Pasien Daffa Anugerah Purnama masuk antrean dengan nomor A-002.', '{\"id_kunjungan\": 7}', NULL, '2026-11-28 01:27:53'),
('01a21fc4-d0d3-72f9-9a43-ee18899133d2', 1, 'kunjungan_baru', 'Kunjungan baru terdaftar', 'Pasien Fauzan Eldianzah masuk antrean dengan nomor A-003.', '{\"id_kunjungan\": 8}', NULL, '2026-11-28 01:28:41'),
('01a21fc4-f4a9-7045-9ada-f73bd04ac320', 2, 'status_antrean', 'Pendaftaran dibatalkan', 'Kunjungan antrean A-001 telah dibatalkan.', NULL, NULL, '2026-11-28 01:28:51'),
('01a21fc5-0cd1-7001-b63f-9ea58747b2d8', 2, 'status_antrean', 'Pendaftaran dibatalkan', 'Kunjungan antrean A-002 telah dibatalkan.', NULL, NULL, '2026-11-28 01:28:57'),
('01a21fc5-14cb-7108-8f7c-a0d4b1f5aa01', 2, 'status_antrean', 'Pendaftaran dibatalkan', 'Kunjungan antrean A-003 telah dibatalkan.', NULL, NULL, '2026-11-28 01:28:59'),
('01a21fc5-58fb-708e-9cd1-b048288cb1eb', 1, 'kunjungan_baru', 'Kunjungan baru terdaftar', 'Pasien Fauzan Eldianzah masuk antrean dengan nomor A-004.', '{\"id_kunjungan\": 9}', NULL, '2026-11-28 01:29:16'),
('01a22011-12e4-7185-8970-77131d236f1a', 2, 'status_antrean', 'Pendaftaran dibatalkan', 'Kunjungan antrean A-004 telah dibatalkan.', NULL, NULL, '2026-11-28 02:51:59');

-- --------------------------------------------------------

--
-- Table structure for table `obat`
--

CREATE TABLE `obat` (
  `id_obat` bigint UNSIGNED NOT NULL,
  `nama_obat` varchar(190) COLLATE utf8mb4_unicode_ci NOT NULL,
  `kekuatan_obat` varchar(60) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `bentuk_sediaan` varchar(60) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `satuan_obat` varchar(30) COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'tablet',
  `stok` int UNSIGNED NOT NULL DEFAULT '0',
  `stok_minimum` int UNSIGNED NOT NULL DEFAULT '10',
  `status_aktif` tinyint(1) NOT NULL DEFAULT '1',
  `dibuat_pada` timestamp NULL DEFAULT NULL,
  `diperbarui_pada` timestamp NULL DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `obat`
--

INSERT INTO `obat` (`id_obat`, `nama_obat`, `kekuatan_obat`, `bentuk_sediaan`, `satuan_obat`, `stok`, `stok_minimum`, `status_aktif`, `dibuat_pada`, `diperbarui_pada`) VALUES
(1, 'Paracetamol', '500 mg', 'Tablet', 'tablet', 342, 10, 1, '2026-11-22 07:22:28', '2026-11-24 17:24:50'),
(2, 'Paracetamol', '120 mg/5 ml', 'Sirup', 'botol', 12, 10, 1, '2026-11-22 07:22:28', '2026-11-24 17:28:33'),
(3, 'Ibuprofen', '400 mg', 'Tablet', 'tablet', 16, 10, 1, '2026-11-22 07:22:28', '2026-11-22 07:22:28'),
(4, 'Asam Mefenamat', '500 mg', 'Tablet', 'tablet', 20, 10, 1, '2026-11-22 07:22:28', '2026-11-22 07:22:28'),
(5, 'Natrium Diklofenak', '50 mg', 'Tablet', 'tablet', 24, 10, 1, '2026-11-22 07:22:28', '2026-11-22 07:22:28'),
(6, 'Amoxicillin', '500 mg', 'Kapsul', 'kapsul', 28, 10, 1, '2026-11-22 07:22:28', '2026-11-22 07:22:28'),
(7, 'Amoxicillin', '125 mg/5 ml', 'Sirup kering', 'botol', 799, 10, 1, '2026-11-22 07:22:28', '2026-11-24 17:28:05'),
(8, 'Azitromisin', '500 mg', 'Tablet', 'tablet', 12, 10, 1, '2026-11-22 07:22:28', '2026-11-22 07:22:28'),
(9, 'Cefadroxil', '500 mg', 'Kapsul', 'kapsul', 16, 10, 1, '2026-11-22 07:22:28', '2026-11-22 07:22:28'),
(10, 'Ciprofloxacin', '500 mg', 'Tablet', 'tablet', 20, 10, 1, '2026-11-22 07:22:28', '2026-11-22 07:22:28'),
(11, 'Metronidazol', '500 mg', 'Tablet', 'tablet', 24, 10, 1, '2026-11-22 07:22:28', '2026-11-22 07:22:28'),
(12, 'Kotrimoksazol', '480 mg', 'Tablet', 'tablet', 28, 10, 1, '2026-11-22 07:22:28', '2026-11-22 07:22:28'),
(13, 'Cetirizine', '10 mg', 'Tablet', 'tablet', 200, 10, 1, '2026-11-22 07:22:28', '2026-11-24 17:24:26'),
(14, 'Loratadine', '10 mg', 'Tablet', 'tablet', 12, 10, 1, '2026-11-22 07:22:28', '2026-11-22 07:22:28'),
(15, 'Chlorpheniramine', '4 mg', 'Tablet', 'tablet', 16, 10, 1, '2026-11-22 07:22:28', '2026-11-22 07:22:28'),
(16, 'Dexamethasone', '0.5 mg', 'Tablet', 'tablet', 20, 10, 1, '2026-11-22 07:22:28', '2026-11-22 07:22:28'),
(17, 'Ambroxol', '30 mg', 'Tablet', 'tablet', 224, 10, 1, '2026-11-22 07:22:28', '2026-11-24 17:08:22'),
(18, 'Ambroxol', '15 mg/5 ml', 'Sirup', 'botol', 28, 10, 1, '2026-11-22 07:22:28', '2026-11-24 17:35:46'),
(19, 'Salbutamol', '2 mg', 'Tablet', 'tablet', 800, 10, 1, '2026-11-22 07:22:28', '2026-11-24 17:20:18'),
(20, 'Salbutamol', '100 mcg', 'Inhaler', 'inhaler', 12, 10, 1, '2026-11-22 07:22:28', '2026-11-22 07:22:28'),
(21, 'Dextromethorphan', '15 mg/5 ml', 'Sirup', 'botol', 16, 10, 1, '2026-11-22 07:22:28', '2026-11-24 17:35:46'),
(22, 'Guaifenesin', '100 mg/5 ml', 'Sirup', 'botol', 20, 10, 1, '2026-11-22 07:22:28', '2026-11-24 17:35:46'),
(23, 'Prednison', '5 mg', 'Tablet', 'tablet', 24, 10, 1, '2026-11-22 07:22:28', '2026-11-22 07:22:28'),
(24, 'Omeprazole', '20 mg', 'Kapsul', 'kapsul', 28, 10, 1, '2026-11-22 07:22:28', '2026-11-22 07:22:28'),
(25, 'Lansoprazole', '30 mg', 'Kapsul', 'kapsul', 90, 10, 1, '2026-11-22 07:22:28', '2026-11-24 17:24:43'),
(26, 'Antasida DOEN', '200 mg', 'Tablet kunyah', 'tablet', 12, 10, 1, '2026-11-22 07:22:28', '2026-11-24 17:54:44'),
(27, 'Domperidone', '10 mg', 'Tablet', 'tablet', 16, 10, 1, '2026-11-22 07:22:28', '2026-11-22 07:22:28'),
(28, 'Ondansetron', '4 mg', 'Tablet', 'tablet', 20, 10, 1, '2026-11-22 07:22:28', '2026-11-22 07:22:28'),
(29, 'Oralit', '200 ml', 'Serbuk', 'sachet', 24, 10, 1, '2026-11-22 07:22:28', '2026-11-22 07:22:28'),
(30, 'Loperamide', '2 mg', 'Tablet', 'tablet', 28, 10, 1, '2026-11-22 07:22:28', '2026-11-22 07:22:28'),
(31, 'Bisacodyl', '5 mg', 'Tablet', 'tablet', 800, 10, 1, '2026-11-22 07:22:28', '2026-11-24 17:24:18'),
(32, 'Amlodipine', '5 mg', 'Tablet', 'tablet', 12, 10, 1, '2026-11-22 07:22:28', '2026-11-22 07:22:28'),
(33, 'Captopril', '25 mg', 'Tablet', 'tablet', 16, 10, 1, '2026-11-22 07:22:28', '2026-11-22 07:22:28'),
(34, 'Bisoprolol', '5 mg', 'Tablet', 'tablet', 20, 10, 1, '2026-11-22 07:22:28', '2026-11-22 07:22:28'),
(35, 'Simvastatin', '20 mg', 'Tablet', 'tablet', 24, 10, 1, '2026-11-22 07:22:28', '2026-11-22 07:22:28'),
(36, 'Furosemide', '40 mg', 'Tablet', 'tablet', 28, 10, 1, '2026-11-22 07:22:28', '2026-11-22 07:22:28'),
(37, 'Aspirin', '80 mg', 'Tablet', 'tablet', 897, 10, 1, '2026-11-22 07:22:28', '2026-11-24 17:20:37'),
(38, 'Metformin', '500 mg', 'Tablet', 'tablet', 12, 10, 1, '2026-11-22 07:22:28', '2026-11-22 07:22:28'),
(39, 'Glimepiride', '2 mg', 'Tablet', 'tablet', 16, 10, 1, '2026-11-22 07:22:28', '2026-11-22 07:22:28'),
(40, 'Allopurinol', '100 mg', 'Tablet', 'tablet', 120, 10, 1, '2026-11-22 07:22:28', '2026-11-24 17:08:15'),
(41, 'Vitamin C', '500 mg', 'Tablet', 'tablet', 24, 10, 1, '2026-11-22 07:22:28', '2026-11-22 07:22:28'),
(42, 'Vitamin B Complex', '100 mg', 'Tablet', 'tablet', 28, 10, 1, '2026-11-22 07:22:28', '2026-11-22 07:22:28'),
(43, 'Vitamin D3', '1000 IU', 'Tablet', 'tablet', 900, 10, 1, '2026-11-22 07:22:28', '2026-11-24 17:24:56'),
(44, 'Zinc', '20 mg', 'Tablet', 'tablet', 12, 10, 1, '2026-11-22 07:22:28', '2026-11-22 07:22:28'),
(45, 'Ferosulfat', '200 mg', 'Tablet', 'tablet', 16, 10, 1, '2026-11-22 07:22:28', '2026-11-22 07:22:28'),
(46, 'Kalsium Laktat', '500 mg', 'Tablet', 'tablet', 20, 10, 1, '2026-11-22 07:22:28', '2026-11-22 07:22:28'),
(47, 'Hidrokortison', '1%', 'Krim', 'tube', 24, 10, 1, '2026-11-22 07:22:28', '2026-11-22 07:22:28'),
(48, 'Ketoconazole', '2%', 'Krim', 'tube', 28, 10, 1, '2026-11-22 07:22:28', '2026-11-22 07:22:28'),
(49, 'Gentamicin', '0.1%', 'Salep', 'tube', 120, 10, 1, '2026-11-22 07:22:28', '2026-11-24 17:24:36'),
(50, 'Betametason', '0.1%', 'Krim', 'tube', 12, 10, 1, '2026-11-22 07:22:28', '2026-11-22 07:22:28'),
(51, 'Povidone Iodine', '10%', 'Larutan', 'botol', 16, 10, 1, '2026-11-22 07:22:28', '2026-11-22 07:22:28'),
(52, 'Chloramphenicol', '0.5%', 'Salep mata', 'tube', 20, 10, 1, '2026-11-22 07:22:28', '2026-11-22 07:22:28'),
(53, 'Ketoprofen', '2.5%', 'Gel', 'tube', 24, 10, 1, '2026-11-22 07:22:28', '2026-11-22 07:22:28'),
(54, 'OBH Combi', '100 ml', 'Sirup', 'botol', 28, 10, 1, '2026-11-22 07:22:28', '2026-11-22 07:22:28');

-- --------------------------------------------------------

--
-- Table structure for table `pasien`
--

CREATE TABLE `pasien` (
  `id_pasien` bigint UNSIGNED NOT NULL,
  `nomor_rekam_medis` varchar(30) COLLATE utf8mb4_unicode_ci NOT NULL,
  `nama_lengkap` varchar(120) COLLATE utf8mb4_unicode_ci NOT NULL,
  `nomor_identitas` varchar(40) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `tanggal_lahir` date DEFAULT NULL,
  `jenis_kelamin` varchar(20) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `alamat` varchar(255) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `nomor_telepon` varchar(30) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `alamat_email` varchar(190) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `catatan_administratif` text COLLATE utf8mb4_unicode_ci,
  `dibuat_pada` timestamp NULL DEFAULT NULL,
  `diperbarui_pada` timestamp NULL DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `pasien`
--

INSERT INTO `pasien` (`id_pasien`, `nomor_rekam_medis`, `nama_lengkap`, `nomor_identitas`, `tanggal_lahir`, `jenis_kelamin`, `alamat`, `nomor_telepon`, `alamat_email`, `catatan_administratif`, `dibuat_pada`, `diperbarui_pada`) VALUES
(1, 'RM-202600001', 'Akmal Dwi Saputra', '3174011205980001', '2003-04-02', 'laki_laki', 'Jalan Gg. Noble Blok J4 no.05 RT 13/RW 02', '089576893421', 'akmal@gmail.com', NULL, '2026-11-22 07:27:20', '2026-11-22 07:27:20'),
(2, 'RM-202600002', 'Fauzan Eldianzah', '3174011205980002', '2004-09-13', 'laki_laki', 'Perumahan Bukit Waringin Blok H4 No. 10 RT 08/RW 014', '081234567890', 'fauzan@gmail.com', NULL, '2026-11-22 09:20:22', '2026-11-22 09:20:22'),
(3, 'RM-202600003', 'Daffa Anugerah Purnama', '3174011205980003', '2004-04-14', 'laki_laki', 'Villa Bogor Indah 6 Blok N6 no.12 Kecamatan Sukaraja, Kabupaten Bogor', '089578907654', 'daffa@gmail.com', NULL, '2026-11-22 13:00:07', '2026-11-22 13:00:07'),
(4, 'RM-202600004', 'Abid Ghaiyyas Prabaswara', '3174011205980004', '2002-07-09', 'laki_laki', 'BDB Blok G7 no.18 RT 07/RW 13, Kecamatan Cibinong, Kabupaten Bogor', '081290327082', 'abid@gmail.com', NULL, '2026-11-22 13:01:31', '2026-11-22 13:01:31');

-- --------------------------------------------------------

--
-- Table structure for table `password_reset_tokens`
--

CREATE TABLE `password_reset_tokens` (
  `email` varchar(255) COLLATE utf8mb4_unicode_ci NOT NULL,
  `token` varchar(255) COLLATE utf8mb4_unicode_ci NOT NULL,
  `created_at` timestamp NULL DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------

--
-- Table structure for table `pemenuhan_resep`
--

CREATE TABLE `pemenuhan_resep` (
  `id_pemenuhan_resep` bigint UNSIGNED NOT NULL,
  `id_resep` bigint UNSIGNED NOT NULL,
  `status_pemenuhan` varchar(30) COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'menunggu',
  `id_pengguna_penanggung_jawab` bigint UNSIGNED DEFAULT NULL,
  `catatan_pemenuhan` text COLLATE utf8mb4_unicode_ci,
  `mulai_diproses_pada` timestamp NULL DEFAULT NULL,
  `selesai_diproses_pada` timestamp NULL DEFAULT NULL,
  `dibuat_pada` timestamp NULL DEFAULT NULL,
  `diperbarui_pada` timestamp NULL DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `pemenuhan_resep`
--

INSERT INTO `pemenuhan_resep` (`id_pemenuhan_resep`, `id_resep`, `status_pemenuhan`, `id_pengguna_penanggung_jawab`, `catatan_pemenuhan`, `mulai_diproses_pada`, `selesai_diproses_pada`, `dibuat_pada`, `diperbarui_pada`) VALUES
(1, 1, 'dirujuk_ke_apotek_luar', 2, NULL, NULL, NULL, '2026-11-22 13:36:30', '2026-11-22 13:48:26'),
(2, 2, 'selesai_diserahkan', 2, NULL, '2026-11-22 14:06:45', '2026-11-22 14:08:04', '2026-11-22 14:06:16', '2026-11-22 14:08:04'),
(3, 3, 'selesai_diserahkan', 2, NULL, '2026-11-24 16:39:30', '2026-11-24 16:40:54', '2026-11-24 15:44:14', '2026-11-24 16:40:54'),
(4, 4, 'selesai_diserahkan', 2, NULL, '2026-11-24 16:46:16', '2026-11-24 16:46:41', '2026-11-24 16:44:39', '2026-11-24 16:46:41');

-- --------------------------------------------------------

--
-- Table structure for table `pengaturan_sistem`
--

CREATE TABLE `pengaturan_sistem` (
  `id_pengaturan` bigint UNSIGNED NOT NULL,
  `nama_pengaturan` varchar(120) COLLATE utf8mb4_unicode_ci NOT NULL,
  `nilai_pengaturan` text COLLATE utf8mb4_unicode_ci,
  `id_pengguna_pengubah` bigint UNSIGNED DEFAULT NULL,
  `dibuat_pada` timestamp NULL DEFAULT NULL,
  `diperbarui_pada` timestamp NULL DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `pengaturan_sistem`
--

INSERT INTO `pengaturan_sistem` (`id_pengaturan`, `nama_pengaturan`, `nilai_pengaturan`, `id_pengguna_pengubah`, `dibuat_pada`, `diperbarui_pada`) VALUES
(1, 'nama_praktik', 'Praktik Dokter Umum dr. Sumarwanto', 1, '2026-11-24 13:29:15', '2026-11-24 13:29:15'),
(2, 'alamat_praktik', 'Jl. Kesehatan No. 10, Yogyakarta', 1, '2026-11-24 13:29:15', '2026-11-24 13:29:15'),
(3, 'nomor_telepon', '(0274) 123456', 1, '2026-11-24 13:29:15', '2026-11-24 13:29:15'),
(4, 'jam_operasional', 'Senin-Sabtu, 08.00-21.00 WIB', 1, '2026-11-24 13:29:15', '2026-11-24 13:29:15'),
(5, 'logo_ikon', 'heart-pulse', 1, '2026-11-24 13:29:15', '2026-12-01 17:48:41'),
(6, 'logo_nama', 'Praktik Dokter', 1, '2026-11-24 13:29:15', '2026-11-24 13:29:15'),
(7, 'logo_subjudul', 'dr. Sumarwanto', 1, '2026-11-24 13:29:15', '2026-11-24 13:29:15');

-- --------------------------------------------------------

--
-- Table structure for table `pengguna`
--

CREATE TABLE `pengguna` (
  `id_pengguna` bigint UNSIGNED NOT NULL,
  `nama_lengkap` varchar(120) COLLATE utf8mb4_unicode_ci NOT NULL,
  `alamat_email` varchar(190) COLLATE utf8mb4_unicode_ci NOT NULL,
  `foto_profil` varchar(255) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `kata_sandi` varchar(255) COLLATE utf8mb4_unicode_ci NOT NULL,
  `status_aktif` tinyint(1) NOT NULL DEFAULT '1',
  `terakhir_masuk_pada` timestamp NULL DEFAULT NULL,
  `terakhir_aktif_pada` timestamp NULL DEFAULT NULL,
  `token_ingatan` varchar(100) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `dibuat_pada` timestamp NULL DEFAULT NULL,
  `diperbarui_pada` timestamp NULL DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `pengguna`
--

INSERT INTO `pengguna` (`id_pengguna`, `nama_lengkap`, `alamat_email`, `foto_profil`, `kata_sandi`, `status_aktif`, `terakhir_masuk_pada`, `terakhir_aktif_pada`, `token_ingatan`, `dibuat_pada`, `diperbarui_pada`) VALUES
(1, 'dr. Sumarwanto', 'dokter@praktik.test', 'foto-profil/cAFqUjH8M66AlUifUpgSmub8nFwj26MaeYZtIN3y.png', '$2y$12$bqB9Il/jABRReQN/BzPTpevSdWmWYkxUOGh7.Bud6CNwVGuIUoY/e', 1, '2026-12-01 17:48:16', '2026-12-01 19:17:47', 'j4nZwbTXsNfXVBq9dXlY35Pk74rYDrVQwh8iK6j0Z040bl8G8Lk0LLmOtjss', '2026-11-22 07:22:28', '2026-12-01 17:48:16'),
(2, 'Siti Aminah', 'resepsionis@praktik.test', 'foto-profil/5c8cCm4xNFOVHXvWfZZ3T1OnTtZqnohF4fFdUib8.png', '$2y$12$ICKtYxGB4kYuJtB1pqDMBeFyKw8/RSMG.d0nmyusyYAACxAZiQRR.', 1, '2026-12-01 19:18:11', '2026-12-01 19:41:24', NULL, '2026-11-22 07:22:28', '2026-12-01 19:18:11'),
(3, 'Admin Praktik', 'admin@praktik.test', NULL, '$2y$12$X.OssM2D77lIBg8ORIP2guYeOq1Njo9lkZcBtpUEe4C6GxJzx9lpu', 1, '2026-11-24 20:26:53', '2026-11-24 20:28:39', 'eKyURe6h8GkATVhZGcvHICoarui3pKeArPgwVDr06NxM2XtPK7RhqFfJwFtv', '2026-11-22 07:22:28', '2026-11-24 20:26:53');

-- --------------------------------------------------------

--
-- Table structure for table `pengguna_peran`
--

CREATE TABLE `pengguna_peran` (
  `id_pengguna` bigint UNSIGNED NOT NULL,
  `id_peran` bigint UNSIGNED NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `pengguna_peran`
--

INSERT INTO `pengguna_peran` (`id_pengguna`, `id_peran`) VALUES
(1, 1),
(2, 2),
(1, 3),
(3, 3);

-- --------------------------------------------------------

--
-- Table structure for table `peran`
--

CREATE TABLE `peran` (
  `id_peran` bigint UNSIGNED NOT NULL,
  `nama_peran` varchar(30) COLLATE utf8mb4_unicode_ci NOT NULL,
  `keterangan_peran` varchar(160) COLLATE utf8mb4_unicode_ci NOT NULL,
  `dibuat_pada` timestamp NULL DEFAULT NULL,
  `diperbarui_pada` timestamp NULL DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `peran`
--

INSERT INTO `peran` (`id_peran`, `nama_peran`, `keterangan_peran`, `dibuat_pada`, `diperbarui_pada`) VALUES
(1, 'dokter', 'Mengakses antrean dan dokumentasi pemeriksaan klinis.', '2026-11-22 07:22:28', '2026-11-22 07:22:28'),
(2, 'resepsionis', 'Mengelola administrasi pasien dan pendaftaran kunjungan.', '2026-11-22 07:22:28', '2026-11-22 07:22:28'),
(3, 'administrator', 'Mengelola konfigurasi dan akses administratif sistem.', '2026-11-22 07:22:28', '2026-11-22 07:22:28');

-- --------------------------------------------------------

--
-- Table structure for table `rekam_medis`
--

CREATE TABLE `rekam_medis` (
  `id_rekam_medis` bigint UNSIGNED NOT NULL,
  `id_kunjungan` bigint UNSIGNED NOT NULL,
  `id_dokter` bigint UNSIGNED DEFAULT NULL,
  `hasil_pemeriksaan` text COLLATE utf8mb4_unicode_ci,
  `tanda_vital` json DEFAULT NULL,
  `catatan_klinis` text COLLATE utf8mb4_unicode_ci,
  `rencana_terapi` text COLLATE utf8mb4_unicode_ci,
  `status_rekam_medis` varchar(20) COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'draf',
  `difinalisasi_pada` timestamp NULL DEFAULT NULL,
  `dibuat_pada` timestamp NULL DEFAULT NULL,
  `diperbarui_pada` timestamp NULL DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `rekam_medis`
--

INSERT INTO `rekam_medis` (`id_rekam_medis`, `id_kunjungan`, `id_dokter`, `hasil_pemeriksaan`, `tanda_vital`, `catatan_klinis`, `rencana_terapi`, `status_rekam_medis`, `difinalisasi_pada`, `dibuat_pada`, `diperbarui_pada`) VALUES
(1, 1, 1, 'Pasien dalam keadaan sadar penuh dan kooperatif. Keadaan umum cukup baik. Pemeriksaan tanda vital menunjukkan tekanan darah 120/80 mmHg, suhu 36,5°C, denyut nadi 80 kali/menit, frekuensi pernapasan 20 kali/menit, dan saturasi oksigen 98%. Perlu evaluasi lebih lanjut untuk mengetahui penyebab demam yang dialami selama 3 hari.', '{\"nadi\": \"80\", \"suhu\": \"36.5\", \"saturasi\": \"98\", \"pernapasan\": \"20\", \"berat_badan\": \"60\", \"tinggi_badan\": \"165\", \"tekanan_darah\": \"120/80\"}', NULL, 'Melakukan pemantauan kondisi umum dan suhu tubuh pasien. Menganjurkan istirahat yang cukup, memenuhi kebutuhan cairan, serta mengonsumsi makanan bergizi. Terapi obat simptomatik dipertimbangkan sesuai hasil pemeriksaan dan kondisi pasien. Evaluasi lanjutan dilakukan apabila keluhan tidak membaik.', 'difinalisasi', '2026-11-22 13:36:51', '2026-11-22 13:18:22', '2026-11-22 13:36:51'),
(2, 2, 1, 'Pasien mengeluhkan buang air besar lebih sering dari biasanya sejak 2 hari terakhir, dengan konsistensi tinja cair sekitar 4-5 kali sehari. Keluhan disertai nyeri perut ringan dan perut terasa mulas. Pasien tidak mengeluhkan BAB berdarah. Nafsu makan sedikit menurun. Pasien sadar penuh dan kooperatif. Keadaan umum cukup baik. Pemeriksaan tanda vital dalam batas normal. Pasien mengeluhkan nyeri perut ringan dan peningkatan frekuensi BAB dengan konsistensi cair. Perlu evaluasi status hidrasi dan pemeriksaan abdomen untuk menilai kondisi pasien.', '{\"nadi\": \"82\", \"suhu\": \"34.8\", \"saturasi\": \"98\", \"pernapasan\": \"20\", \"berat_badan\": \"67\", \"tinggi_badan\": \"167\", \"tekanan_darah\": \"120/80 mmHg\"}', NULL, 'Menganjurkan pasien untuk memenuhi kebutuhan cairan dengan oralit, memperbanyak konsumsi air putih, mengonsumsi makanan yang mudah dicerna, serta menjaga kebersihan makanan dan minuman. Melakukan pemantauan frekuensi BAB dan kondisi hidrasi pasien.', 'difinalisasi', '2026-11-22 14:06:12', '2026-11-22 14:04:24', '2026-11-22 14:06:12'),
(3, 4, 1, 'Pasien mengeluhkan batuk dan pilek sejak 8 hari yang lalu. Batuk disertai keluhan hidung berair/tersumbat. Keluhan dirasakan sejak 8 hari terakhir. Tidak terdapat data keluhan lain yang dilaporkan.', '{\"suhu\": \"36.8\", \"berat_badan\": \"60\", \"tinggi_badan\": \"168\", \"tekanan_darah\": \"120/80\"}', 'Pasien datang dengan keluhan batuk dan pilek sejak 8 hari. Data pemeriksaan dan keluhan tambahan dicatat sesuai hasil anamnesis dan pemeriksaan langsung.', 'Terapi simptomatik sesuai kondisi pasien, anjuran istirahat cukup, konsumsi cairan yang cukup, dan menjaga pola makan. Edukasi pasien untuk melakukan kontrol kembali apabila keluhan tidak membaik atau muncul keluhan yang lebih berat.', 'difinalisasi', '2026-11-24 15:44:08', '2026-11-24 15:06:27', '2026-11-24 15:44:08'),
(4, 5, 1, 'Pasien mengeluhkan luka pada kulit yang tampak kemerahan dan terasa nyeri. Keluhan disertai bengkak ringan dan keluar cairan dari area luka. Luka tampak mengalami tanda-tanda infeksi lokal. Tidak ditemukan keluhan lain yang dilaporkan.', '{\"suhu\": \"37.8\", \"berat_badan\": \"56\", \"tinggi_badan\": \"162\", \"tekanan_darah\": \"120/80\"}', 'Pasien datang dengan keluhan luka yang mengalami kemerahan, nyeri, dan bengkak ringan. Area luka diperiksa dan dilakukan perawatan sesuai kondisi klinis pasien.', 'Perawatan luka secara berkala, menjaga area luka tetap bersih dan kering, serta edukasi pasien untuk memantau perkembangan luka. Kontrol kembali apabila keluhan memburuk atau muncul demam.', 'difinalisasi', '2026-11-24 16:45:01', '2026-11-24 16:43:38', '2026-11-24 16:45:01');

-- --------------------------------------------------------

--
-- Table structure for table `resep`
--

CREATE TABLE `resep` (
  `id_resep` bigint UNSIGNED NOT NULL,
  `id_kunjungan` bigint UNSIGNED NOT NULL,
  `id_rekam_medis` bigint UNSIGNED DEFAULT NULL,
  `id_dokter` bigint UNSIGNED DEFAULT NULL,
  `nomor_resep` varchar(40) COLLATE utf8mb4_unicode_ci NOT NULL,
  `status_resep` varchar(20) COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'draf',
  `catatan_resep` text COLLATE utf8mb4_unicode_ci,
  `difinalisasi_pada` timestamp NULL DEFAULT NULL,
  `dibatalkan_pada` timestamp NULL DEFAULT NULL,
  `alasan_pembatalan` text COLLATE utf8mb4_unicode_ci,
  `dibuat_pada` timestamp NULL DEFAULT NULL,
  `diperbarui_pada` timestamp NULL DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `resep`
--

INSERT INTO `resep` (`id_resep`, `id_kunjungan`, `id_rekam_medis`, `id_dokter`, `nomor_resep`, `status_resep`, `catatan_resep`, `difinalisasi_pada`, `dibatalkan_pada`, `alasan_pembatalan`, `dibuat_pada`, `diperbarui_pada`) VALUES
(1, 1, 1, 1, 'R-20261122-EONC', 'difinalisasi', 'Terapi simptomatik untuk meredakan demam. Evaluasi kondisi pasien apabila demam tidak membaik. Perhatikan riwayat alergi dan kondisi fungsi hati.', '2026-11-22 13:36:30', NULL, NULL, '2026-11-22 13:28:05', '2026-11-22 13:36:30'),
(2, 2, 2, 1, 'R-20261122-IVDT', 'difinalisasi', NULL, '2026-11-22 14:06:16', NULL, NULL, '2026-11-22 14:05:56', '2026-11-22 14:06:16'),
(3, 4, 3, 1, 'R-20261124-EMPL', 'difinalisasi', NULL, '2026-11-24 15:44:14', NULL, NULL, '2026-11-24 15:39:31', '2026-11-24 15:44:14'),
(4, 5, 4, 1, 'R-20261124-V4MF', 'difinalisasi', NULL, '2026-11-24 16:44:39', NULL, NULL, '2026-11-24 16:44:35', '2026-11-24 16:44:39');

-- --------------------------------------------------------

--
-- Table structure for table `rincian_penyerahan_obat`
--

CREATE TABLE `rincian_penyerahan_obat` (
  `id_rincian_penyerahan_obat` bigint UNSIGNED NOT NULL,
  `id_pemenuhan_resep` bigint UNSIGNED NOT NULL,
  `id_rincian_resep` bigint UNSIGNED NOT NULL,
  `jumlah_diserahkan` int UNSIGNED NOT NULL DEFAULT '0',
  `id_pengguna_penyerah` bigint UNSIGNED DEFAULT NULL,
  `diserahkan_pada` timestamp NULL DEFAULT NULL,
  `catatan_penyerahan` text COLLATE utf8mb4_unicode_ci
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `rincian_penyerahan_obat`
--

INSERT INTO `rincian_penyerahan_obat` (`id_rincian_penyerahan_obat`, `id_pemenuhan_resep`, `id_rincian_resep`, `jumlah_diserahkan`, `id_pengguna_penyerah`, `diserahkan_pada`, `catatan_penyerahan`) VALUES
(1, 2, 2, 10, 2, '2026-11-22 14:08:04', NULL),
(2, 3, 3, 12, 2, '2026-11-24 16:40:54', NULL),
(3, 4, 4, 15, 2, '2026-11-24 16:46:41', NULL),
(4, 4, 5, 9, 2, '2026-11-24 16:46:41', NULL);

-- --------------------------------------------------------

--
-- Table structure for table `rincian_resep`
--

CREATE TABLE `rincian_resep` (
  `id_rincian_resep` bigint UNSIGNED NOT NULL,
  `id_resep` bigint UNSIGNED NOT NULL,
  `id_obat` bigint UNSIGNED DEFAULT NULL,
  `nama_obat_saat_diresepkan` varchar(190) COLLATE utf8mb4_unicode_ci NOT NULL,
  `kekuatan_saat_diresepkan` varchar(60) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `bentuk_sediaan_saat_diresepkan` varchar(60) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `dosis` varchar(80) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `frekuensi_pemberian` varchar(120) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `cara_pemberian` varchar(120) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `lama_penggunaan_hari` int UNSIGNED DEFAULT NULL,
  `jumlah_diresepkan` int UNSIGNED NOT NULL DEFAULT '0',
  `satuan_jumlah` varchar(30) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `petunjuk_penggunaan` text COLLATE utf8mb4_unicode_ci,
  `dibuat_pada` timestamp NULL DEFAULT NULL,
  `diperbarui_pada` timestamp NULL DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `rincian_resep`
--

INSERT INTO `rincian_resep` (`id_rincian_resep`, `id_resep`, `id_obat`, `nama_obat_saat_diresepkan`, `kekuatan_saat_diresepkan`, `bentuk_sediaan_saat_diresepkan`, `dosis`, `frekuensi_pemberian`, `cara_pemberian`, `lama_penggunaan_hari`, `jumlah_diresepkan`, `satuan_jumlah`, `petunjuk_penggunaan`, `dibuat_pada`, `diperbarui_pada`) VALUES
(1, 1, 1, 'Paracetamol', '500 mg', 'Tablet', '1 x 500 mg', '3x sehari', 'diminum', 3, 9, 'tablet', 'Diminum setelah makan sesuai instruksi dokter', '2026-11-22 13:28:05', '2026-11-22 13:28:05'),
(2, 2, 29, 'Oralit', '200 ml', 'Serbuk', '1 sachet', 'Setiap selesai BAB cair', 'diminum', 2, 10, 'sachet', 'Larutkan 1 sachet Oralit sesuai volume air matang yang tertera pada kemasan. Minum sedikit demi sedikit setiap selesai BAB cair. Jangan mencampurkan dengan gula atau bahan tambahan lainnya.', '2026-11-22 14:05:56', '2026-11-22 14:05:56'),
(3, 3, 1, 'Paracetamol', '500 mg', 'Tablet', '1 × 500 mg', '3x sehari', 'diminum', 5, 12, 'tablet', NULL, '2026-11-24 15:39:31', '2026-11-24 15:39:31'),
(4, 4, 6, 'Amoxicillin', '500 mg', 'Kapsul', '1 x 500 mg', '3x sehari', 'diminum', 5, 15, 'kapsul', 'Diminum setelah makan sesuai instruksi dokter', '2026-11-24 16:44:35', '2026-11-24 16:44:35'),
(5, 4, 1, 'Paracetamol', '500 mg', 'Tablet', '1 x 500 mg', '3x sehari', 'diminum', 3, 9, 'tablet', 'Diminum setelah makan bila nyeri atau demam', '2026-11-24 16:44:35', '2026-11-24 16:44:35');

-- --------------------------------------------------------

--
-- Table structure for table `sessions`
--

CREATE TABLE `sessions` (
  `id` varchar(255) COLLATE utf8mb4_unicode_ci NOT NULL,
  `user_id` bigint UNSIGNED DEFAULT NULL,
  `ip_address` varchar(45) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `user_agent` text COLLATE utf8mb4_unicode_ci,
  `payload` longtext COLLATE utf8mb4_unicode_ci NOT NULL,
  `last_activity` int NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------

--
-- Table structure for table `surat_keterangan_sakit`
--

CREATE TABLE `surat_keterangan_sakit` (
  `id_surat_keterangan_sakit` bigint UNSIGNED NOT NULL,
  `id_kunjungan` bigint UNSIGNED NOT NULL,
  `id_dokter` bigint UNSIGNED DEFAULT NULL,
  `nomor_surat` varchar(40) COLLATE utf8mb4_unicode_ci NOT NULL,
  `tanggal_mulai` date NOT NULL,
  `tanggal_selesai` date NOT NULL,
  `diagnosa_ringkas` varchar(255) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `keterangan` text COLLATE utf8mb4_unicode_ci,
  `dibuat_pada` timestamp NULL DEFAULT NULL,
  `diperbarui_pada` timestamp NULL DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `surat_keterangan_sakit`
--

INSERT INTO `surat_keterangan_sakit` (`id_surat_keterangan_sakit`, `id_kunjungan`, `id_dokter`, `nomor_surat`, `tanggal_mulai`, `tanggal_selesai`, `diagnosa_ringkas`, `keterangan`, `dibuat_pada`, `diperbarui_pada`) VALUES
(1, 1, 1, 'SKS-20261122-TFXL', '2026-11-22', '2026-11-24', 'Febris (Demam), penyebab belum diketahui.', 'Berdasarkan hasil pemeriksaan dokter, pasien mengalami keluhan demam dan memerlukan waktu istirahat serta pemantauan kondisi kesehatan. Pasien dianjurkan beristirahat di rumah selama 3 hari, mulai tanggal 22 November 2026 sampai dengan 24 November 2026.', '2026-11-22 13:29:32', '2026-11-22 13:29:32');

-- --------------------------------------------------------

--
-- Table structure for table `tindakan_medis`
--

CREATE TABLE `tindakan_medis` (
  `id_tindakan_medis` bigint UNSIGNED NOT NULL,
  `id_rekam_medis` bigint UNSIGNED NOT NULL,
  `nama_tindakan` varchar(255) COLLATE utf8mb4_unicode_ci NOT NULL,
  `catatan_tindakan` text COLLATE utf8mb4_unicode_ci,
  `dibuat_pada` timestamp NULL DEFAULT NULL,
  `diperbarui_pada` timestamp NULL DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `tindakan_medis`
--

INSERT INTO `tindakan_medis` (`id_tindakan_medis`, `id_rekam_medis`, `nama_tindakan`, `catatan_tindakan`, `dibuat_pada`, `diperbarui_pada`) VALUES
(1, 1, 'Pemeriksaan fisik umum dan evaluasi tanda vital', 'Melakukan pemeriksaan kondisi umum pasien, pengukuran tanda vital, serta evaluasi keluhan demam. Memberikan edukasi mengenai istirahat, pemenuhan cairan, dan pemantauan kondisi kesehatan.', '2026-11-22 13:18:22', '2026-11-22 13:18:22'),
(2, 2, 'Evaluasi kondisi umum, pemeriksaan abdomen, dan penilaian status hidrasi.', 'Melakukan pemeriksaan tanda vital, evaluasi keluhan diare, pemeriksaan abdomen, serta penilaian tanda dehidrasi. Memberikan edukasi mengenai pemenuhan cairan dan kebersihan makanan.', '2026-11-22 14:04:24', '2026-11-22 14:04:24'),
(3, 3, 'Pemeriksaan fisik', NULL, '2026-11-24 15:07:16', '2026-11-24 15:07:16'),
(4, 4, 'Dilakukan pembersihan dan perawatan area luka serta evaluasi kondisi luka.', NULL, '2026-11-24 16:43:38', '2026-11-24 16:43:38');

--
-- Indexes for dumped tables
--

--
-- Indexes for table `cache`
--
ALTER TABLE `cache`
  ADD PRIMARY KEY (`key`),
  ADD KEY `cache_expiration_index` (`expiration`);

--
-- Indexes for table `cache_locks`
--
ALTER TABLE `cache_locks`
  ADD PRIMARY KEY (`key`),
  ADD KEY `cache_locks_expiration_index` (`expiration`);

--
-- Indexes for table `catatan_aktivitas`
--
ALTER TABLE `catatan_aktivitas`
  ADD PRIMARY KEY (`id_log_aktivitas`),
  ADD KEY `catatan_aktivitas_id_pengguna_foreign` (`id_pengguna`),
  ADD KEY `catatan_aktivitas_jenis_aktivitas_index` (`jenis_aktivitas`),
  ADD KEY `catatan_aktivitas_nama_entitas_index` (`nama_entitas`);

--
-- Indexes for table `diagnosa`
--
ALTER TABLE `diagnosa`
  ADD PRIMARY KEY (`id_diagnosa`),
  ADD KEY `diagnosa_id_rekam_medis_foreign` (`id_rekam_medis`);

--
-- Indexes for table `dokter`
--
ALTER TABLE `dokter`
  ADD PRIMARY KEY (`id_dokter`),
  ADD UNIQUE KEY `dokter_id_pengguna_unique` (`id_pengguna`);

--
-- Indexes for table `failed_jobs`
--
ALTER TABLE `failed_jobs`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `failed_jobs_uuid_unique` (`uuid`),
  ADD KEY `failed_jobs_connection_queue_failed_at_index` (`connection`,`queue`,`failed_at`);

--
-- Indexes for table `jobs`
--
ALTER TABLE `jobs`
  ADD PRIMARY KEY (`id`),
  ADD KEY `jobs_queue_index` (`queue`);

--
-- Indexes for table `job_batches`
--
ALTER TABLE `job_batches`
  ADD PRIMARY KEY (`id`);

--
-- Indexes for table `kunjungan`
--
ALTER TABLE `kunjungan`
  ADD PRIMARY KEY (`id_kunjungan`),
  ADD UNIQUE KEY `kunjungan_tanggal_kunjungan_nomor_antrean_unique` (`tanggal_kunjungan`,`nomor_antrean`),
  ADD KEY `kunjungan_id_pasien_foreign` (`id_pasien`),
  ADD KEY `kunjungan_id_dokter_foreign` (`id_dokter`),
  ADD KEY `kunjungan_id_pengguna_pendaftar_foreign` (`id_pengguna_pendaftar`),
  ADD KEY `kunjungan_tanggal_kunjungan_status_kunjungan_index` (`tanggal_kunjungan`,`status_kunjungan`),
  ADD KEY `kunjungan_status_kunjungan_index` (`status_kunjungan`);

--
-- Indexes for table `migrations`
--
ALTER TABLE `migrations`
  ADD PRIMARY KEY (`id`);

--
-- Indexes for table `notifikasi`
--
ALTER TABLE `notifikasi`
  ADD PRIMARY KEY (`id_notifikasi`),
  ADD KEY `notifikasi_id_pengguna_penerima_dibaca_pada_index` (`id_pengguna_penerima`,`dibaca_pada`),
  ADD KEY `notifikasi_jenis_notifikasi_index` (`jenis_notifikasi`);

--
-- Indexes for table `obat`
--
ALTER TABLE `obat`
  ADD PRIMARY KEY (`id_obat`),
  ADD UNIQUE KEY `obat_nama_obat_kekuatan_obat_bentuk_sediaan_unique` (`nama_obat`,`kekuatan_obat`,`bentuk_sediaan`),
  ADD KEY `obat_status_aktif_index` (`status_aktif`);

--
-- Indexes for table `pasien`
--
ALTER TABLE `pasien`
  ADD PRIMARY KEY (`id_pasien`),
  ADD UNIQUE KEY `pasien_nomor_rekam_medis_unique` (`nomor_rekam_medis`),
  ADD KEY `pasien_nama_lengkap_index` (`nama_lengkap`);

--
-- Indexes for table `password_reset_tokens`
--
ALTER TABLE `password_reset_tokens`
  ADD PRIMARY KEY (`email`);

--
-- Indexes for table `pemenuhan_resep`
--
ALTER TABLE `pemenuhan_resep`
  ADD PRIMARY KEY (`id_pemenuhan_resep`),
  ADD UNIQUE KEY `pemenuhan_resep_id_resep_unique` (`id_resep`),
  ADD KEY `pemenuhan_resep_id_pengguna_penanggung_jawab_foreign` (`id_pengguna_penanggung_jawab`),
  ADD KEY `pemenuhan_resep_status_pemenuhan_index` (`status_pemenuhan`);

--
-- Indexes for table `pengaturan_sistem`
--
ALTER TABLE `pengaturan_sistem`
  ADD PRIMARY KEY (`id_pengaturan`),
  ADD UNIQUE KEY `pengaturan_sistem_nama_pengaturan_unique` (`nama_pengaturan`),
  ADD KEY `pengaturan_sistem_id_pengguna_pengubah_foreign` (`id_pengguna_pengubah`);

--
-- Indexes for table `pengguna`
--
ALTER TABLE `pengguna`
  ADD PRIMARY KEY (`id_pengguna`),
  ADD UNIQUE KEY `pengguna_alamat_email_unique` (`alamat_email`),
  ADD KEY `pengguna_status_aktif_index` (`status_aktif`);

--
-- Indexes for table `pengguna_peran`
--
ALTER TABLE `pengguna_peran`
  ADD PRIMARY KEY (`id_pengguna`,`id_peran`),
  ADD KEY `pengguna_peran_id_peran_foreign` (`id_peran`);

--
-- Indexes for table `peran`
--
ALTER TABLE `peran`
  ADD PRIMARY KEY (`id_peran`),
  ADD UNIQUE KEY `peran_nama_peran_unique` (`nama_peran`);

--
-- Indexes for table `rekam_medis`
--
ALTER TABLE `rekam_medis`
  ADD PRIMARY KEY (`id_rekam_medis`),
  ADD UNIQUE KEY `rekam_medis_id_kunjungan_unique` (`id_kunjungan`),
  ADD KEY `rekam_medis_id_dokter_foreign` (`id_dokter`);

--
-- Indexes for table `resep`
--
ALTER TABLE `resep`
  ADD PRIMARY KEY (`id_resep`),
  ADD UNIQUE KEY `resep_nomor_resep_unique` (`nomor_resep`),
  ADD KEY `resep_id_kunjungan_foreign` (`id_kunjungan`),
  ADD KEY `resep_id_rekam_medis_foreign` (`id_rekam_medis`),
  ADD KEY `resep_id_dokter_foreign` (`id_dokter`),
  ADD KEY `resep_status_resep_index` (`status_resep`);

--
-- Indexes for table `rincian_penyerahan_obat`
--
ALTER TABLE `rincian_penyerahan_obat`
  ADD PRIMARY KEY (`id_rincian_penyerahan_obat`),
  ADD KEY `rincian_penyerahan_obat_id_pemenuhan_resep_foreign` (`id_pemenuhan_resep`),
  ADD KEY `rincian_penyerahan_obat_id_rincian_resep_foreign` (`id_rincian_resep`),
  ADD KEY `rincian_penyerahan_obat_id_pengguna_penyerah_foreign` (`id_pengguna_penyerah`);

--
-- Indexes for table `rincian_resep`
--
ALTER TABLE `rincian_resep`
  ADD PRIMARY KEY (`id_rincian_resep`),
  ADD KEY `rincian_resep_id_resep_foreign` (`id_resep`),
  ADD KEY `rincian_resep_id_obat_foreign` (`id_obat`);

--
-- Indexes for table `sessions`
--
ALTER TABLE `sessions`
  ADD PRIMARY KEY (`id`),
  ADD KEY `sessions_user_id_index` (`user_id`),
  ADD KEY `sessions_last_activity_index` (`last_activity`);

--
-- Indexes for table `surat_keterangan_sakit`
--
ALTER TABLE `surat_keterangan_sakit`
  ADD PRIMARY KEY (`id_surat_keterangan_sakit`),
  ADD UNIQUE KEY `surat_keterangan_sakit_nomor_surat_unique` (`nomor_surat`),
  ADD KEY `surat_keterangan_sakit_id_dokter_foreign` (`id_dokter`),
  ADD KEY `surat_keterangan_sakit_id_kunjungan_tanggal_mulai_index` (`id_kunjungan`,`tanggal_mulai`);

--
-- Indexes for table `tindakan_medis`
--
ALTER TABLE `tindakan_medis`
  ADD PRIMARY KEY (`id_tindakan_medis`),
  ADD KEY `tindakan_medis_id_rekam_medis_foreign` (`id_rekam_medis`);

--
-- AUTO_INCREMENT for dumped tables
--

--
-- AUTO_INCREMENT for table `catatan_aktivitas`
--
ALTER TABLE `catatan_aktivitas`
  MODIFY `id_log_aktivitas` bigint UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=138;

--
-- AUTO_INCREMENT for table `diagnosa`
--
ALTER TABLE `diagnosa`
  MODIFY `id_diagnosa` bigint UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=6;

--
-- AUTO_INCREMENT for table `dokter`
--
ALTER TABLE `dokter`
  MODIFY `id_dokter` bigint UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=2;

--
-- AUTO_INCREMENT for table `failed_jobs`
--
ALTER TABLE `failed_jobs`
  MODIFY `id` bigint UNSIGNED NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT for table `jobs`
--
ALTER TABLE `jobs`
  MODIFY `id` bigint UNSIGNED NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT for table `kunjungan`
--
ALTER TABLE `kunjungan`
  MODIFY `id_kunjungan` bigint UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=10;

--
-- AUTO_INCREMENT for table `migrations`
--
ALTER TABLE `migrations`
  MODIFY `id` int UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=30;

--
-- AUTO_INCREMENT for table `obat`
--
ALTER TABLE `obat`
  MODIFY `id_obat` bigint UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=57;

--
-- AUTO_INCREMENT for table `pasien`
--
ALTER TABLE `pasien`
  MODIFY `id_pasien` bigint UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=5;

--
-- AUTO_INCREMENT for table `pemenuhan_resep`
--
ALTER TABLE `pemenuhan_resep`
  MODIFY `id_pemenuhan_resep` bigint UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=5;

--
-- AUTO_INCREMENT for table `pengaturan_sistem`
--
ALTER TABLE `pengaturan_sistem`
  MODIFY `id_pengaturan` bigint UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=8;

--
-- AUTO_INCREMENT for table `pengguna`
--
ALTER TABLE `pengguna`
  MODIFY `id_pengguna` bigint UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=4;

--
-- AUTO_INCREMENT for table `peran`
--
ALTER TABLE `peran`
  MODIFY `id_peran` bigint UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=4;

--
-- AUTO_INCREMENT for table `rekam_medis`
--
ALTER TABLE `rekam_medis`
  MODIFY `id_rekam_medis` bigint UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=5;

--
-- AUTO_INCREMENT for table `resep`
--
ALTER TABLE `resep`
  MODIFY `id_resep` bigint UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=5;

--
-- AUTO_INCREMENT for table `rincian_penyerahan_obat`
--
ALTER TABLE `rincian_penyerahan_obat`
  MODIFY `id_rincian_penyerahan_obat` bigint UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=5;

--
-- AUTO_INCREMENT for table `rincian_resep`
--
ALTER TABLE `rincian_resep`
  MODIFY `id_rincian_resep` bigint UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=6;

--
-- AUTO_INCREMENT for table `surat_keterangan_sakit`
--
ALTER TABLE `surat_keterangan_sakit`
  MODIFY `id_surat_keterangan_sakit` bigint UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=2;

--
-- AUTO_INCREMENT for table `tindakan_medis`
--
ALTER TABLE `tindakan_medis`
  MODIFY `id_tindakan_medis` bigint UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=5;

--
-- Constraints for dumped tables
--

--
-- Constraints for table `catatan_aktivitas`
--
ALTER TABLE `catatan_aktivitas`
  ADD CONSTRAINT `catatan_aktivitas_id_pengguna_foreign` FOREIGN KEY (`id_pengguna`) REFERENCES `pengguna` (`id_pengguna`) ON DELETE SET NULL;

--
-- Constraints for table `diagnosa`
--
ALTER TABLE `diagnosa`
  ADD CONSTRAINT `diagnosa_id_rekam_medis_foreign` FOREIGN KEY (`id_rekam_medis`) REFERENCES `rekam_medis` (`id_rekam_medis`) ON DELETE CASCADE;

--
-- Constraints for table `dokter`
--
ALTER TABLE `dokter`
  ADD CONSTRAINT `dokter_id_pengguna_foreign` FOREIGN KEY (`id_pengguna`) REFERENCES `pengguna` (`id_pengguna`) ON DELETE CASCADE;

--
-- Constraints for table `kunjungan`
--
ALTER TABLE `kunjungan`
  ADD CONSTRAINT `kunjungan_id_dokter_foreign` FOREIGN KEY (`id_dokter`) REFERENCES `dokter` (`id_dokter`) ON DELETE SET NULL,
  ADD CONSTRAINT `kunjungan_id_pasien_foreign` FOREIGN KEY (`id_pasien`) REFERENCES `pasien` (`id_pasien`) ON DELETE CASCADE,
  ADD CONSTRAINT `kunjungan_id_pengguna_pendaftar_foreign` FOREIGN KEY (`id_pengguna_pendaftar`) REFERENCES `pengguna` (`id_pengguna`) ON DELETE SET NULL;

--
-- Constraints for table `notifikasi`
--
ALTER TABLE `notifikasi`
  ADD CONSTRAINT `notifikasi_id_pengguna_penerima_foreign` FOREIGN KEY (`id_pengguna_penerima`) REFERENCES `pengguna` (`id_pengguna`) ON DELETE CASCADE;

--
-- Constraints for table `pemenuhan_resep`
--
ALTER TABLE `pemenuhan_resep`
  ADD CONSTRAINT `pemenuhan_resep_id_pengguna_penanggung_jawab_foreign` FOREIGN KEY (`id_pengguna_penanggung_jawab`) REFERENCES `pengguna` (`id_pengguna`) ON DELETE SET NULL,
  ADD CONSTRAINT `pemenuhan_resep_id_resep_foreign` FOREIGN KEY (`id_resep`) REFERENCES `resep` (`id_resep`) ON DELETE CASCADE;

--
-- Constraints for table `pengaturan_sistem`
--
ALTER TABLE `pengaturan_sistem`
  ADD CONSTRAINT `pengaturan_sistem_id_pengguna_pengubah_foreign` FOREIGN KEY (`id_pengguna_pengubah`) REFERENCES `pengguna` (`id_pengguna`) ON DELETE SET NULL;

--
-- Constraints for table `pengguna_peran`
--
ALTER TABLE `pengguna_peran`
  ADD CONSTRAINT `pengguna_peran_id_pengguna_foreign` FOREIGN KEY (`id_pengguna`) REFERENCES `pengguna` (`id_pengguna`) ON DELETE CASCADE,
  ADD CONSTRAINT `pengguna_peran_id_peran_foreign` FOREIGN KEY (`id_peran`) REFERENCES `peran` (`id_peran`) ON DELETE CASCADE;

--
-- Constraints for table `rekam_medis`
--
ALTER TABLE `rekam_medis`
  ADD CONSTRAINT `rekam_medis_id_dokter_foreign` FOREIGN KEY (`id_dokter`) REFERENCES `dokter` (`id_dokter`) ON DELETE SET NULL,
  ADD CONSTRAINT `rekam_medis_id_kunjungan_foreign` FOREIGN KEY (`id_kunjungan`) REFERENCES `kunjungan` (`id_kunjungan`) ON DELETE CASCADE;

--
-- Constraints for table `resep`
--
ALTER TABLE `resep`
  ADD CONSTRAINT `resep_id_dokter_foreign` FOREIGN KEY (`id_dokter`) REFERENCES `dokter` (`id_dokter`) ON DELETE SET NULL,
  ADD CONSTRAINT `resep_id_kunjungan_foreign` FOREIGN KEY (`id_kunjungan`) REFERENCES `kunjungan` (`id_kunjungan`) ON DELETE CASCADE,
  ADD CONSTRAINT `resep_id_rekam_medis_foreign` FOREIGN KEY (`id_rekam_medis`) REFERENCES `rekam_medis` (`id_rekam_medis`) ON DELETE SET NULL;

--
-- Constraints for table `rincian_penyerahan_obat`
--
ALTER TABLE `rincian_penyerahan_obat`
  ADD CONSTRAINT `rincian_penyerahan_obat_id_pemenuhan_resep_foreign` FOREIGN KEY (`id_pemenuhan_resep`) REFERENCES `pemenuhan_resep` (`id_pemenuhan_resep`) ON DELETE CASCADE,
  ADD CONSTRAINT `rincian_penyerahan_obat_id_pengguna_penyerah_foreign` FOREIGN KEY (`id_pengguna_penyerah`) REFERENCES `pengguna` (`id_pengguna`) ON DELETE SET NULL,
  ADD CONSTRAINT `rincian_penyerahan_obat_id_rincian_resep_foreign` FOREIGN KEY (`id_rincian_resep`) REFERENCES `rincian_resep` (`id_rincian_resep`) ON DELETE CASCADE;

--
-- Constraints for table `rincian_resep`
--
ALTER TABLE `rincian_resep`
  ADD CONSTRAINT `rincian_resep_id_obat_foreign` FOREIGN KEY (`id_obat`) REFERENCES `obat` (`id_obat`) ON DELETE SET NULL,
  ADD CONSTRAINT `rincian_resep_id_resep_foreign` FOREIGN KEY (`id_resep`) REFERENCES `resep` (`id_resep`) ON DELETE CASCADE;

--
-- Constraints for table `surat_keterangan_sakit`
--
ALTER TABLE `surat_keterangan_sakit`
  ADD CONSTRAINT `surat_keterangan_sakit_id_dokter_foreign` FOREIGN KEY (`id_dokter`) REFERENCES `dokter` (`id_dokter`) ON DELETE SET NULL,
  ADD CONSTRAINT `surat_keterangan_sakit_id_kunjungan_foreign` FOREIGN KEY (`id_kunjungan`) REFERENCES `kunjungan` (`id_kunjungan`) ON DELETE CASCADE;

--
-- Constraints for table `tindakan_medis`
--
ALTER TABLE `tindakan_medis`
  ADD CONSTRAINT `tindakan_medis_id_rekam_medis_foreign` FOREIGN KEY (`id_rekam_medis`) REFERENCES `rekam_medis` (`id_rekam_medis`) ON DELETE CASCADE;
COMMIT;

/*!40101 SET CHARACTER_SET_CLIENT=@OLD_CHARACTER_SET_CLIENT */;
/*!40101 SET CHARACTER_SET_RESULTS=@OLD_CHARACTER_SET_RESULTS */;
/*!40101 SET COLLATION_CONNECTION=@OLD_COLLATION_CONNECTION */;
