-- phpMyAdmin SQL Dump
-- version 5.2.0
-- https://www.phpmyadmin.net/
--
-- Host: localhost:3306
-- Generation Time: Jun 14, 2026 at 11:38 AM
-- Server version: 8.0.30
-- PHP Version: 8.1.10

SET SQL_MODE = "NO_AUTO_VALUE_ON_ZERO";
START TRANSACTION;
SET time_zone = "+00:00";


/*!40101 SET @OLD_CHARACTER_SET_CLIENT=@@CHARACTER_SET_CLIENT */;
/*!40101 SET @OLD_CHARACTER_SET_RESULTS=@@CHARACTER_SET_RESULTS */;
/*!40101 SET @OLD_COLLATION_CONNECTION=@@COLLATION_CONNECTION */;
/*!40101 SET NAMES utf8mb4 */;

--
-- Database: `smart_planning_system`
--

-- --------------------------------------------------------

--
-- Table structure for table `aktivitas`
--

CREATE TABLE `aktivitas` (
  `id_aktivitas` int NOT NULL,
  `id_user` int NOT NULL,
  `id_kategori` int DEFAULT NULL,
  `judul` varchar(200) NOT NULL,
  `deskripsi` text,
  `tanggal_mulai` date NOT NULL,
  `tanggal_selesai` date DEFAULT NULL,
  `waktu_mulai` time DEFAULT NULL,
  `waktu_selesai` time DEFAULT NULL,
  `status` enum('belum_selesai','selesai') DEFAULT 'belum_selesai',
  `prioritas` enum('rendah','sedang','tinggi') DEFAULT 'sedang',
  `created_at` datetime DEFAULT CURRENT_TIMESTAMP,
  `updated_at` datetime DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci;

--
-- Dumping data for table `aktivitas`
--

INSERT INTO `aktivitas` (`id_aktivitas`, `id_user`, `id_kategori`, `judul`, `deskripsi`, `tanggal_mulai`, `tanggal_selesai`, `waktu_mulai`, `waktu_selesai`, `status`, `prioritas`, `created_at`, `updated_at`) VALUES
(1, 1, 4, 'olagraga pagi', 'pagi giat', '2026-03-08', NULL, '07:00:00', NULL, 'selesai', 'sedang', '2026-03-07 11:09:29', '2026-03-08 08:00:35'),
(2, 1, 3, 'bukber', 'buka bersama', '2026-03-07', NULL, '18:00:00', NULL, 'selesai', 'sedang', '2026-03-07 11:11:28', '2026-03-07 11:17:22'),
(3, 1, 3, 'mengerhakan tugas kelas', '', '2026-04-08', NULL, '00:00:00', NULL, 'selesai', 'sedang', '2026-04-06 21:35:16', '2026-04-06 22:16:46'),
(4, 1, 3, 'tidur', '', '2026-04-06', NULL, '00:00:00', NULL, 'selesai', 'sedang', '2026-04-06 21:36:15', '2026-04-06 21:36:43'),
(5, 1, 3, 'tidur', '', '2026-04-06', NULL, '00:00:00', NULL, 'selesai', 'sedang', '2026-04-06 21:36:19', '2026-04-06 21:58:43'),
(6, 1, 4, 'lari pagi', '', '2026-04-07', NULL, '00:00:00', NULL, 'selesai', 'sedang', '2026-04-06 22:04:09', '2026-04-06 22:16:42'),
(7, 1, 4, 'jogging', 'pagi hari', '2026-04-13', NULL, '08:18:00', NULL, 'selesai', 'sedang', '2026-04-13 08:14:26', '2026-04-13 08:43:04'),
(8, 1, 2, 'kerja', 'kerja dipagi hari', '2026-04-13', NULL, '00:00:00', NULL, 'selesai', 'tinggi', '2026-04-13 08:15:49', '2026-04-13 08:15:53'),
(9, 2, 3, 'kerkom', 'matkul psdm', '2026-06-16', NULL, '00:00:00', NULL, 'belum_selesai', 'tinggi', '2026-06-11 11:36:21', '2026-06-11 11:36:21');

-- --------------------------------------------------------

--
-- Table structure for table `kategori_aktivitas`
--

CREATE TABLE `kategori_aktivitas` (
  `id_kategori` int NOT NULL,
  `nama_kategori` varchar(50) NOT NULL,
  `warna_kode` varchar(7) DEFAULT '#6366f1'
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci;

--
-- Dumping data for table `kategori_aktivitas`
--

INSERT INTO `kategori_aktivitas` (`id_kategori`, `nama_kategori`, `warna_kode`) VALUES
(1, 'Semua', '#6366f1'),
(2, 'Kerja', '#3b82f6'),
(3, 'Pribadi', '#10b981'),
(4, 'Olahraga', '#f59e0b'),
(5, 'Hari Ulang Tahun', '#ec4899');

-- --------------------------------------------------------

--
-- Table structure for table `laporan_waktu`
--

CREATE TABLE `laporan_waktu` (
  `id_laporan` int NOT NULL,
  `id_user` int NOT NULL,
  `total_aktivitas_selesai` int DEFAULT '0',
  `total_aktivitas_tertunda` int DEFAULT '0',
  `periode_laporan` date NOT NULL,
  `created_at` datetime DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci;

-- --------------------------------------------------------

--
-- Table structure for table `reminder`
--

CREATE TABLE `reminder` (
  `id_reminder` int NOT NULL,
  `id_aktivitas` int NOT NULL,
  `waktu_reminder` datetime NOT NULL,
  `tipe_notifikasi` enum('popup','email') DEFAULT 'popup',
  `status_terkirim` enum('belum','terkirim') DEFAULT 'belum'
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci;

-- --------------------------------------------------------

--
-- Table structure for table `users`
--

CREATE TABLE `users` (
  `id_user` int NOT NULL,
  `nama` varchar(100) NOT NULL,
  `email` varchar(100) NOT NULL,
  `username` varchar(50) NOT NULL,
  `password` varchar(255) NOT NULL,
  `foto_profil` varchar(255) DEFAULT 'default.png',
  `tanggal_registrasi` datetime DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci;

--
-- Dumping data for table `users`
--

INSERT INTO `users` (`id_user`, `nama`, `email`, `username`, `password`, `foto_profil`, `tanggal_registrasi`) VALUES
(1, 'josa', 'josaanassya@gmail.com', 'josa', '$2y$10$Wd.cPHRnclkitrU.jILAPO6Dw2k7q2eOr07GtaWPXURLusCPMvNHu', 'user_1_1775491129.jpeg', '2026-03-07 10:36:46'),
(2, 'rizqita martha amalia', 'rizqitamartha@gmail.com', 'rizqitamartha@gmail.com', '$2y$10$Yl8sTG9gNzVokAYKExR82eZGWrZpHZQ3oHl7NV2zETZSUy0aN8Y12', 'user_2_1781152800.jpg', '2026-06-11 11:33:21');

--
-- Indexes for dumped tables
--

--
-- Indexes for table `aktivitas`
--
ALTER TABLE `aktivitas`
  ADD PRIMARY KEY (`id_aktivitas`),
  ADD KEY `id_user` (`id_user`),
  ADD KEY `id_kategori` (`id_kategori`);

--
-- Indexes for table `kategori_aktivitas`
--
ALTER TABLE `kategori_aktivitas`
  ADD PRIMARY KEY (`id_kategori`);

--
-- Indexes for table `laporan_waktu`
--
ALTER TABLE `laporan_waktu`
  ADD PRIMARY KEY (`id_laporan`),
  ADD KEY `id_user` (`id_user`);

--
-- Indexes for table `reminder`
--
ALTER TABLE `reminder`
  ADD PRIMARY KEY (`id_reminder`),
  ADD KEY `id_aktivitas` (`id_aktivitas`);

--
-- Indexes for table `users`
--
ALTER TABLE `users`
  ADD PRIMARY KEY (`id_user`),
  ADD UNIQUE KEY `email` (`email`),
  ADD UNIQUE KEY `username` (`username`);

--
-- AUTO_INCREMENT for dumped tables
--

--
-- AUTO_INCREMENT for table `aktivitas`
--
ALTER TABLE `aktivitas`
  MODIFY `id_aktivitas` int NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=10;

--
-- AUTO_INCREMENT for table `kategori_aktivitas`
--
ALTER TABLE `kategori_aktivitas`
  MODIFY `id_kategori` int NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=6;

--
-- AUTO_INCREMENT for table `laporan_waktu`
--
ALTER TABLE `laporan_waktu`
  MODIFY `id_laporan` int NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT for table `reminder`
--
ALTER TABLE `reminder`
  MODIFY `id_reminder` int NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT for table `users`
--
ALTER TABLE `users`
  MODIFY `id_user` int NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=3;

--
-- Constraints for dumped tables
--

--
-- Constraints for table `aktivitas`
--
ALTER TABLE `aktivitas`
  ADD CONSTRAINT `aktivitas_ibfk_1` FOREIGN KEY (`id_user`) REFERENCES `users` (`id_user`) ON DELETE CASCADE,
  ADD CONSTRAINT `aktivitas_ibfk_2` FOREIGN KEY (`id_kategori`) REFERENCES `kategori_aktivitas` (`id_kategori`);

--
-- Constraints for table `laporan_waktu`
--
ALTER TABLE `laporan_waktu`
  ADD CONSTRAINT `laporan_waktu_ibfk_1` FOREIGN KEY (`id_user`) REFERENCES `users` (`id_user`) ON DELETE CASCADE;

--
-- Constraints for table `reminder`
--
ALTER TABLE `reminder`
  ADD CONSTRAINT `reminder_ibfk_1` FOREIGN KEY (`id_aktivitas`) REFERENCES `aktivitas` (`id_aktivitas`) ON DELETE CASCADE;
COMMIT;

/*!40101 SET CHARACTER_SET_CLIENT=@OLD_CHARACTER_SET_CLIENT */;
/*!40101 SET CHARACTER_SET_RESULTS=@OLD_CHARACTER_SET_RESULTS */;
/*!40101 SET COLLATION_CONNECTION=@OLD_COLLATION_CONNECTION */;
