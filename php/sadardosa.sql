-- phpMyAdmin SQL Dump
-- version 5.2.2
-- https://www.phpmyadmin.net/
--
-- Host: db
-- Generation Time: Jul 25, 2025 at 05:51 AM
-- Server version: 5.5.62
-- PHP Version: 8.2.27

SET SQL_MODE = "NO_AUTO_VALUE_ON_ZERO";
START TRANSACTION;
SET time_zone = "+00:00";


/*!40101 SET @OLD_CHARACTER_SET_CLIENT=@@CHARACTER_SET_CLIENT */;
/*!40101 SET @OLD_CHARACTER_SET_RESULTS=@@CHARACTER_SET_RESULTS */;
/*!40101 SET @OLD_COLLATION_CONNECTION=@@COLLATION_CONNECTION */;
/*!40101 SET NAMES utf8mb4 */;

--
-- Database: `sadardosa`
--

-- --------------------------------------------------------

--
-- Table structure for table `jenis_sampah`
--

CREATE TABLE `jenis_sampah` (
  `id` int(11) NOT NULL,
  `nama_jenis` varchar(50) NOT NULL,
  `harga_per_kg` decimal(10,2) DEFAULT '0.00',
  `urutan` int(11) DEFAULT '0',
  `created_at` timestamp NULL DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

--
-- Dumping data for table `jenis_sampah`
--

INSERT INTO `jenis_sampah` (`id`, `nama_jenis`, `harga_per_kg`, `urutan`, `created_at`) VALUES
(1, 'Botol Plastik', 2000.00, 1, '2025-07-16 09:36:31'),
(2, 'Kardus', 1500.00, 2, '2025-07-16 09:36:31'),
(3, 'Kertas', 1000.00, 3, '2025-07-16 09:36:31'),
(4, 'Besi', 5000.00, 4, '2025-07-16 09:36:31'),
(5, 'Botol Infus', 3000.00, 5, '2025-07-16 09:36:31'),
(6, 'Lain-lain', 500.00, 6, '2025-07-16 09:36:31');

-- --------------------------------------------------------

--
-- Table structure for table `kategori_user`
--

CREATE TABLE `kategori_user` (
  `id` int(11) NOT NULL,
  `nama_kategori` varchar(50) NOT NULL,
  `keterangan` text,
  `created_at` timestamp NULL DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

--
-- Dumping data for table `kategori_user`
--

INSERT INTO `kategori_user` (`id`, `nama_kategori`, `keterangan`, `created_at`) VALUES
(1, 'Pegawai/Perawat', 'Pegawai dan perawat RSUD dengan unit kerja spesifik', '2025-07-24 08:36:49'),
(2, 'Umum', 'Pengunjung umum atau non-pegawai', '2025-07-24 08:36:49');

-- --------------------------------------------------------

--
-- Table structure for table `kategori_user_backup`
--

CREATE TABLE `kategori_user_backup` (
  `id` int(11) NOT NULL DEFAULT '0',
  `nama_kategori` varchar(50) CHARACTER SET utf8mb4 NOT NULL,
  `keterangan` text CHARACTER SET utf8mb4,
  `created_at` timestamp NULL DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=latin1;

--
-- Dumping data for table `kategori_user_backup`
--

INSERT INTO `kategori_user_backup` (`id`, `nama_kategori`, `keterangan`, `created_at`) VALUES
(1, 'Pegawai/Perawat', 'Pegawai dan perawat RSUD dengan unit kerja spesifik', '2025-07-24 08:36:49'),
(2, 'Umum', 'Pengunjung umum atau non-pegawai', '2025-07-24 08:36:49'),
(3, 'Pegawai/Perawat', 'Pegawai dan perawat RSUD dengan unit kerja spesifik', '2025-07-24 08:40:21'),
(4, 'Umum', 'Pengunjung umum atau non-pegawai', '2025-07-24 08:40:21'),
(5, 'Pegawai/Perawat', 'Pegawai dan perawat RSUD dengan unit kerja spesifik', '2025-07-24 08:40:55'),
(6, 'Umum', 'Pengunjung umum atau non-pegawai', '2025-07-24 08:40:55'),
(7, 'Pegawai/Perawat', 'Pegawai dan perawat RSUD dengan unit kerja spesifik', '2025-07-24 08:41:39'),
(8, 'Umum', 'Pengunjung umum atau non-pegawai', '2025-07-24 08:41:39');

-- --------------------------------------------------------

--
-- Table structure for table `transaksi`
--

CREATE TABLE `transaksi` (
  `id` int(11) NOT NULL,
  `nasabah_id` int(11) NOT NULL,
  `admin_id` int(11) NOT NULL,
  `tanggal` date NOT NULL,
  `keterangan` text,
  `total_nilai` decimal(12,2) DEFAULT '0.00',
  `created_at` timestamp NULL DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

--
-- Dumping data for table `transaksi`
--

INSERT INTO `transaksi` (`id`, `nasabah_id`, `admin_id`, `tanggal`, `keterangan`, `total_nilai`, `created_at`) VALUES
(1, 2, 1, '2024-07-01', 'Setoran sampah dari ruang IGD', 6800.00, '2025-07-16 09:36:31'),
(2, 3, 1, '2024-07-02', 'Setoran sampah dari Tata Usaha', 1550.00, '2025-07-16 09:36:31'),
(3, 4, 1, '2024-07-05', 'Setoran sampah bulanan', 900.00, '2025-07-16 09:36:31'),
(4, 2, 1, '2025-07-16', '', 31000.00, '2025-07-16 09:40:33'),
(5, 9, 1, '2025-07-17', NULL, 43500.00, '2025-07-17 08:38:31'),
(6, 9, 1, '2025-07-17', NULL, 16000.00, '2025-07-17 08:44:15'),
(7, 9, 1, '2025-07-17', NULL, 13500.00, '2025-07-17 08:44:32'),
(8, 9, 1, '2025-07-17', NULL, 101500.00, '2025-07-17 08:44:53'),
(9, 9, 1, '2025-07-17', NULL, 101500.00, '2025-07-17 08:47:04'),
(10, 9, 1, '2025-07-18', NULL, 26000.00, '2025-07-18 08:50:51'),
(11, 8, 1, '2025-07-18', NULL, 74000.00, '2025-07-18 08:51:04');

-- --------------------------------------------------------

--
-- Table structure for table `transaksi_detail`
--

CREATE TABLE `transaksi_detail` (
  `id` int(11) NOT NULL,
  `transaksi_id` int(11) NOT NULL,
  `jenis_sampah_id` int(11) NOT NULL,
  `berat` decimal(8,2) NOT NULL,
  `nilai_uang` decimal(12,2) DEFAULT '0.00',
  `created_at` timestamp NULL DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

--
-- Dumping data for table `transaksi_detail`
--

INSERT INTO `transaksi_detail` (`id`, `transaksi_id`, `jenis_sampah_id`, `berat`, `nilai_uang`, `created_at`) VALUES
(1, 1, 1, 2.50, 5000.00, '2025-07-16 09:36:31'),
(2, 1, 2, 1.20, 1800.00, '2025-07-16 09:36:31'),
(3, 2, 3, 0.80, 800.00, '2025-07-16 09:36:31'),
(4, 2, 2, 0.50, 750.00, '2025-07-16 09:36:31'),
(5, 3, 5, 0.30, 900.00, '2025-07-16 09:36:31'),
(6, 4, 1, 5.00, 10000.00, '2025-07-16 09:40:33'),
(7, 4, 2, 2.00, 3000.00, '2025-07-16 09:40:33'),
(8, 4, 3, 3.00, 3000.00, '2025-07-16 09:40:33'),
(9, 4, 4, 1.00, 5000.00, '2025-07-16 09:40:33'),
(10, 4, 5, 2.00, 6000.00, '2025-07-16 09:40:33'),
(11, 4, 6, 8.00, 4000.00, '2025-07-16 09:40:33'),
(12, 5, 1, 6.00, 12000.00, '2025-07-17 08:38:31'),
(13, 5, 2, 15.00, 22500.00, '2025-07-17 08:38:31'),
(14, 5, 3, 4.00, 4000.00, '2025-07-17 08:38:31'),
(15, 5, 4, 1.00, 5000.00, '2025-07-17 08:38:31'),
(16, 6, 5, 5.00, 15000.00, '2025-07-17 08:44:15'),
(17, 6, 6, 2.00, 1000.00, '2025-07-17 08:44:15'),
(18, 7, 2, 2.00, 3000.00, '2025-07-17 08:44:32'),
(19, 7, 3, 5.00, 5000.00, '2025-07-17 08:44:32'),
(20, 7, 5, 1.00, 3000.00, '2025-07-17 08:44:32'),
(21, 7, 6, 5.00, 2500.00, '2025-07-17 08:44:32'),
(22, 8, 1, 3.00, 6000.00, '2025-07-17 08:44:53'),
(23, 8, 2, 1.00, 1500.00, '2025-07-17 08:44:53'),
(24, 8, 3, 2.00, 2000.00, '2025-07-17 08:44:53'),
(25, 8, 4, 16.00, 80000.00, '2025-07-17 08:44:53'),
(26, 8, 5, 4.00, 12000.00, '2025-07-17 08:44:53'),
(27, 9, 1, 3.00, 6000.00, '2025-07-17 08:47:04'),
(28, 9, 2, 1.00, 1500.00, '2025-07-17 08:47:04'),
(29, 9, 3, 2.00, 2000.00, '2025-07-17 08:47:04'),
(30, 9, 4, 16.00, 80000.00, '2025-07-17 08:47:04'),
(31, 9, 5, 4.00, 12000.00, '2025-07-17 08:47:04'),
(32, 10, 1, 3.00, 6000.00, '2025-07-18 08:50:51'),
(33, 10, 2, 5.00, 7500.00, '2025-07-18 08:50:51'),
(34, 10, 3, 2.00, 2000.00, '2025-07-18 08:50:51'),
(35, 10, 4, 1.00, 5000.00, '2025-07-18 08:50:51'),
(36, 10, 5, 1.00, 3000.00, '2025-07-18 08:50:51'),
(37, 10, 6, 5.00, 2500.00, '2025-07-18 08:50:51'),
(38, 11, 1, 6.00, 12000.00, '2025-07-18 08:51:04'),
(39, 11, 2, 6.00, 9000.00, '2025-07-18 08:51:04'),
(40, 11, 3, 2.00, 2000.00, '2025-07-18 08:51:04'),
(41, 11, 4, 7.00, 35000.00, '2025-07-18 08:51:04'),
(42, 11, 5, 5.00, 15000.00, '2025-07-18 08:51:04'),
(43, 11, 6, 2.00, 1000.00, '2025-07-18 08:51:04');

-- --------------------------------------------------------

--
-- Table structure for table `unit_kerja`
--

CREATE TABLE `unit_kerja` (
  `id` int(11) NOT NULL,
  `nama_unit` varchar(100) NOT NULL,
  `kategori_id` int(11) NOT NULL,
  `aktif` tinyint(1) DEFAULT '1',
  `urutan` int(11) DEFAULT '0',
  `created_at` timestamp NULL DEFAULT CURRENT_TIMESTAMP,
  `updated_at` datetime DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

--
-- Dumping data for table `unit_kerja`
--

INSERT INTO `unit_kerja` (`id`, `nama_unit`, `kategori_id`, `aktif`, `urutan`, `created_at`, `updated_at`) VALUES
(1, 'Direktur', 1, 1, 1, '2025-07-24 08:41:39', NULL),
(2, 'Wakil Direktur', 1, 1, 2, '2025-07-24 08:41:39', NULL),
(3, 'IGD (Instalasi Gawat Darurat)', 1, 1, 3, '2025-07-24 08:41:39', NULL),
(4, 'Rawat Inap', 1, 1, 4, '2025-07-24 08:41:39', NULL),
(5, 'Rawat Jalan', 1, 1, 5, '2025-07-24 08:41:39', NULL),
(6, 'Laboratorium', 1, 1, 6, '2025-07-24 08:41:39', NULL),
(7, 'Radiologi', 1, 1, 7, '2025-07-24 08:41:39', NULL),
(8, 'Farmasi', 1, 1, 7, '2025-07-24 08:41:39', NULL),
(9, 'Kamar Bedah', 1, 1, 9, '2025-07-24 08:41:39', NULL),
(10, 'ICU', 1, 1, 10, '2025-07-24 08:41:39', NULL),
(11, 'Hemodialisa', 1, 1, 11, '2025-07-24 08:41:39', NULL),
(12, 'Kebidanan', 1, 1, 12, '2025-07-24 08:41:39', NULL),
(13, 'Anak', 1, 1, 13, '2025-07-24 08:41:39', NULL),
(14, 'Bedah', 1, 1, 14, '2025-07-24 08:41:39', NULL),
(15, 'Penyakit Dalam', 1, 1, 15, '2025-07-24 08:41:39', NULL),
(16, 'Tata Usaha', 1, 1, 16, '2025-07-24 08:41:39', NULL),
(17, 'Keuangan', 1, 1, 17, '2025-07-24 08:41:39', NULL),
(18, 'SDM', 1, 1, 18, '2025-07-24 08:41:39', NULL),
(19, 'IT', 1, 1, 19, '2025-07-24 08:41:39', NULL),
(20, 'Maintenance', 1, 1, 20, '2025-07-24 08:41:39', NULL),
(21, 'Keamanan', 1, 1, 21, '2025-07-24 08:41:39', NULL),
(22, 'Cleaning Service', 1, 1, 22, '2025-07-24 08:41:39', NULL),
(23, 'Gizi', 1, 1, 23, '2025-07-24 08:41:39', NULL),
(24, 'Laundry', 1, 1, 24, '2025-07-24 08:41:39', NULL),
(25, 'Sanitasi', 1, 1, 25, '2025-07-24 08:41:39', NULL),
(26, 'Umum', 2, 1, 1, '2025-07-24 08:41:39', NULL);

-- --------------------------------------------------------

--
-- Table structure for table `users`
--

CREATE TABLE `users` (
  `id` int(11) NOT NULL,
  `username` varchar(50) NOT NULL,
  `password` varchar(255) NOT NULL,
  `nama_lengkap` varchar(100) NOT NULL,
  `role` enum('admin','nasabah') NOT NULL,
  `unit_kerja` varchar(100) DEFAULT NULL,
  `kategori_id` int(11) DEFAULT '1',
  `unit_kerja_id` int(11) DEFAULT NULL,
  `foto_profil` varchar(255) DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT CURRENT_TIMESTAMP,
  `updated_at` timestamp NULL DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

--
-- Dumping data for table `users`
--

INSERT INTO `users` (`id`, `username`, `password`, `nama_lengkap`, `role`, `unit_kerja`, `kategori_id`, `unit_kerja_id`, `foto_profil`, `created_at`, `updated_at`) VALUES
(1, 'admin', '$2y$10$T3E4DAnkNu5uOb84Cg8KKeUi62MCFGtvxNMVVeprfVO0GVSGviMPa', 'Administrator Bank Sampah', 'admin', 'IT', 1, 19, 'admin_1_1752752392.png', '2025-07-16 09:36:31', '2025-07-18 08:59:00'),
(2, 'dr.elvi', '$2Ub/u0UUnSUc', 'dr. Elvi Fitraneti, Sp.PD. FINASIM', 'nasabah', 'Direktur', 1, 1, NULL, '2025-07-16 09:36:31', '2025-07-17 08:32:45'),
(3, 'perawat1', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 'Siti Nurhaliza', 'nasabah', 'IGD', 1, NULL, NULL, '2025-07-16 09:36:31', '2025-07-16 09:36:31'),
(4, 'admin_tu', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 'Ahmad Fauzi', 'nasabah', 'Tata Usaha', 1, 16, NULL, '2025-07-16 09:36:31', '2025-07-16 09:36:31'),
(5, 'izan', '$2Ub/u0UUnSUc', 'Maizan Insani Akbar', 'admin', 'IT', 1, 19, NULL, '2025-07-17 07:41:11', '2025-07-17 07:43:08'),
(8, 'maizan', '$2SXu7evaw9i.', 'Maizan', 'nasabah', 'Lain-lain', 1, NULL, NULL, '2025-07-17 08:13:37', '2025-07-17 08:14:12'),
(9, 'rosi', '$2y$10$T3E4DAnkNu5uOb84Cg8KKeUi62MCFGtvxNMVVeprfVO0GVSGviMPa', 'Kak Rosi', 'nasabah', 'Sanitasi', 1, 25, NULL, '2025-07-17 08:26:52', '2025-07-17 08:26:52'),
(10, 'test', '$2y$10$T3E4DAnkNu5uOb84Cg8KKeUi62MCFGtvxNMVVeprfVO0GVSGviMPa', 'Testing', 'nasabah', 'Lain-lain', 1, NULL, NULL, '2025-07-23 01:34:00', NULL);

-- --------------------------------------------------------

--
-- Table structure for table `users_backup`
--

CREATE TABLE `users_backup` (
  `id` int(11) NOT NULL DEFAULT '0',
  `username` varchar(50) CHARACTER SET utf8mb4 NOT NULL,
  `password` varchar(255) CHARACTER SET utf8mb4 NOT NULL,
  `nama_lengkap` varchar(100) CHARACTER SET utf8mb4 NOT NULL,
  `role` enum('admin','nasabah') CHARACTER SET utf8mb4 NOT NULL,
  `unit_kerja` varchar(100) CHARACTER SET utf8mb4 DEFAULT NULL,
  `kategori_id` int(11) DEFAULT '1',
  `unit_kerja_id` int(11) DEFAULT NULL,
  `foto_profil` varchar(255) CHARACTER SET utf8mb4 DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=latin1;

--
-- Dumping data for table `users_backup`
--

INSERT INTO `users_backup` (`id`, `username`, `password`, `nama_lengkap`, `role`, `unit_kerja`, `kategori_id`, `unit_kerja_id`, `foto_profil`, `created_at`, `updated_at`) VALUES
(1, 'admin', '$2y$10$T3E4DAnkNu5uOb84Cg8KKeUi62MCFGtvxNMVVeprfVO0GVSGviMPa', 'Administrator Bank Sampah', 'admin', 'IT', 1, 19, 'admin_1_1752752392.png', '2025-07-16 09:36:31', '2025-07-18 08:59:00'),
(2, 'dr.elvi', '$2Ub/u0UUnSUc', 'dr. Elvi Fitraneti, Sp.PD. FINASIM', 'nasabah', 'Direktur', 1, 1, NULL, '2025-07-16 09:36:31', '2025-07-17 08:32:45'),
(3, 'perawat1', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 'Siti Nurhaliza', 'nasabah', 'IGD', 1, NULL, NULL, '2025-07-16 09:36:31', '2025-07-16 09:36:31'),
(4, 'admin_tu', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 'Ahmad Fauzi', 'nasabah', 'Tata Usaha', 1, 16, NULL, '2025-07-16 09:36:31', '2025-07-16 09:36:31'),
(5, 'izan', '$2Ub/u0UUnSUc', 'Maizan Insani Akbar', 'admin', 'IT', 1, 19, NULL, '2025-07-17 07:41:11', '2025-07-17 07:43:08'),
(8, 'maizan', '$2SXu7evaw9i.', 'Maizan', 'nasabah', 'Lainnya', 1, NULL, NULL, '2025-07-17 08:13:37', '2025-07-17 08:14:12'),
(9, 'rosi', '$2y$10$T3E4DAnkNu5uOb84Cg8KKeUi62MCFGtvxNMVVeprfVO0GVSGviMPa', 'Kak Rosi', 'nasabah', 'Sanitasi', 1, 25, NULL, '2025-07-17 08:26:52', '2025-07-17 08:26:52'),
(10, 'test', '$2y$10$T3E4DAnkNu5uOb84Cg8KKeUi62MCFGtvxNMVVeprfVO0GVSGviMPa', 'Testing', 'nasabah', 'Lain-lain', 1, NULL, NULL, '2025-07-23 01:34:00', NULL);

--
-- Indexes for dumped tables
--

--
-- Indexes for table `jenis_sampah`
--
ALTER TABLE `jenis_sampah`
  ADD PRIMARY KEY (`id`);

--
-- Indexes for table `kategori_user`
--
ALTER TABLE `kategori_user`
  ADD PRIMARY KEY (`id`);

--
-- Indexes for table `transaksi`
--
ALTER TABLE `transaksi`
  ADD PRIMARY KEY (`id`),
  ADD KEY `nasabah_id` (`nasabah_id`),
  ADD KEY `admin_id` (`admin_id`);

--
-- Indexes for table `transaksi_detail`
--
ALTER TABLE `transaksi_detail`
  ADD PRIMARY KEY (`id`),
  ADD KEY `transaksi_id` (`transaksi_id`),
  ADD KEY `jenis_sampah_id` (`jenis_sampah_id`);

--
-- Indexes for table `unit_kerja`
--
ALTER TABLE `unit_kerja`
  ADD PRIMARY KEY (`id`),
  ADD KEY `kategori_id` (`kategori_id`);

--
-- Indexes for table `users`
--
ALTER TABLE `users`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `username` (`username`),
  ADD KEY `fk_users_kategori` (`kategori_id`),
  ADD KEY `fk_users_unit_kerja` (`unit_kerja_id`);

--
-- AUTO_INCREMENT for dumped tables
--

--
-- AUTO_INCREMENT for table `jenis_sampah`
--
ALTER TABLE `jenis_sampah`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=7;

--
-- AUTO_INCREMENT for table `kategori_user`
--
ALTER TABLE `kategori_user`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=3;

--
-- AUTO_INCREMENT for table `transaksi`
--
ALTER TABLE `transaksi`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=12;

--
-- AUTO_INCREMENT for table `transaksi_detail`
--
ALTER TABLE `transaksi_detail`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=44;

--
-- AUTO_INCREMENT for table `unit_kerja`
--
ALTER TABLE `unit_kerja`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=27;

--
-- AUTO_INCREMENT for table `users`
--
ALTER TABLE `users`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=11;

--
-- Constraints for dumped tables
--

--
-- Constraints for table `transaksi`
--
ALTER TABLE `transaksi`
  ADD CONSTRAINT `transaksi_ibfk_1` FOREIGN KEY (`nasabah_id`) REFERENCES `users` (`id`),
  ADD CONSTRAINT `transaksi_ibfk_2` FOREIGN KEY (`admin_id`) REFERENCES `users` (`id`);

--
-- Constraints for table `transaksi_detail`
--
ALTER TABLE `transaksi_detail`
  ADD CONSTRAINT `transaksi_detail_ibfk_1` FOREIGN KEY (`transaksi_id`) REFERENCES `transaksi` (`id`) ON DELETE CASCADE,
  ADD CONSTRAINT `transaksi_detail_ibfk_2` FOREIGN KEY (`jenis_sampah_id`) REFERENCES `jenis_sampah` (`id`);

--
-- Constraints for table `unit_kerja`
--
ALTER TABLE `unit_kerja`
  ADD CONSTRAINT `unit_kerja_ibfk_1` FOREIGN KEY (`kategori_id`) REFERENCES `kategori_user` (`id`) ON DELETE CASCADE;

--
-- Constraints for table `users`
--
ALTER TABLE `users`
  ADD CONSTRAINT `fk_users_kategori` FOREIGN KEY (`kategori_id`) REFERENCES `kategori_user` (`id`),
  ADD CONSTRAINT `fk_users_unit_kerja` FOREIGN KEY (`unit_kerja_id`) REFERENCES `unit_kerja` (`id`);
COMMIT;

/*!40101 SET CHARACTER_SET_CLIENT=@OLD_CHARACTER_SET_CLIENT */;
/*!40101 SET CHARACTER_SET_RESULTS=@OLD_CHARACTER_SET_RESULTS */;
/*!40101 SET COLLATION_CONNECTION=@OLD_COLLATION_CONNECTION */;
