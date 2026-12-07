-- phpMyAdmin SQL Dump
-- version 5.2.3
-- https://www.phpmyadmin.net/
--
-- Host: localhost:3306
-- Generation Time: Dec 06, 2026 at 04:27 PM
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
-- Database: `absensi_upah`
--

-- --------------------------------------------------------

--
-- Table structure for table `absensi`
--

CREATE TABLE `absensi` (
  `id` int NOT NULL,
  `pekerja_id` int NOT NULL,
  `tanggal` date NOT NULL,
  `status` enum('hadir','izin','sakit','alpha') NOT NULL DEFAULT 'hadir',
  `jam_lembur` decimal(4,1) DEFAULT '0.0',
  `jam_masuk` time DEFAULT NULL,
  `ket` varchar(150) DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci;

-- --------------------------------------------------------

--
-- Table structure for table `kasbon`
--

CREATE TABLE `kasbon` (
  `id` int NOT NULL,
  `pekerja_id` int NOT NULL,
  `tanggal` date NOT NULL,
  `jumlah` int NOT NULL,
  `ket` varchar(150) DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci;

-- --------------------------------------------------------

--
-- Table structure for table `lembur_mingguan`
--

CREATE TABLE `lembur_mingguan` (
  `id` int NOT NULL,
  `pekerja_id` int NOT NULL,
  `minggu_mulai` date NOT NULL,
  `jam` decimal(5,1) NOT NULL DEFAULT '0.0'
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci;

-- --------------------------------------------------------

--
-- Table structure for table `pekerja`
--

CREATE TABLE `pekerja` (
  `id` int NOT NULL,
  `kode` varchar(20) NOT NULL,
  `nama` varchar(100) NOT NULL,
  `jabatan` varchar(60) DEFAULT NULL,
  `no_hp` varchar(20) DEFAULT NULL,
  `upah_harian` int NOT NULL DEFAULT '0',
  `upah_minggu` int NOT NULL DEFAULT '0',
  `upah_lembur` int NOT NULL DEFAULT '0',
  `status` enum('aktif','nonaktif') DEFAULT 'aktif'
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci;

--
-- Dumping data for table `pekerja`
--

INSERT INTO `pekerja` (`id`, `kode`, `nama`, `jabatan`, `no_hp`, `upah_harian`, `upah_minggu`, `upah_lembur`, `status`) VALUES
(1, 'SSI-1', 'Anjar', 'OB', '-', 100000, 150000, 15000, 'aktif'),
(2, 'SSI-2', 'Fathir', 'OP', '-', 100000, 150000, 15000, 'aktif'),
(3, 'SSI-3', 'Firman', 'OP', '-', 100000, 150000, 15000, 'aktif'),
(4, 'SSI-4', 'Heri', 'OP', '-', 100000, 150000, 15000, 'aktif'),
(5, 'SSI-5', 'Agus', 'OP', '-', 100000, 150000, 15000, 'aktif'),
(7, 'SSI-6', 'Dwi', 'OP', '-', 100000, 150000, 15000, 'aktif'),
(8, 'SSI-7', 'Darman', 'OP', '-', 100000, 150000, 15000, 'aktif');

-- --------------------------------------------------------

--
-- Table structure for table `users`
--

CREATE TABLE `users` (
  `id` int NOT NULL,
  `username` varchar(50) NOT NULL,
  `password` varchar(255) NOT NULL,
  `nama` varchar(100) NOT NULL,
  `role` varchar(10) NOT NULL DEFAULT 'admin',
  `pekerja_id` int DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci;

--
-- Dumping data for table `users`
--

INSERT INTO `users` (`id`, `username`, `password`, `nama`, `role`, `pekerja_id`) VALUES
(1, 'admin', '$2y$10$gT3APfxVA.Plv65fHYyY4OPugUsR4N1GRoHorsFtMKQ5rDn9z7f86', 'Administrator', 'admin', NULL),
(3, 'Anjar', '$2y$10$fWbOvUiWrJYTnaVEa/St1uQYt36cw7S1R4Q1Fr/peGHONBRLQBRke', 'Anjar', 'karyawan', 1),
(4, 'Fathir', '$2y$10$ZntXBNLIIHEXk51Q1Obcx.XOez3SQTbDWyvdUEASy6G5HAO6G2VlS', 'Fathir', 'karyawan', 2);

--
-- Indexes for dumped tables
--

--
-- Indexes for table `absensi`
--
ALTER TABLE `absensi`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `uq` (`pekerja_id`,`tanggal`);

--
-- Indexes for table `kasbon`
--
ALTER TABLE `kasbon`
  ADD PRIMARY KEY (`id`),
  ADD KEY `pekerja_id` (`pekerja_id`);

--
-- Indexes for table `lembur_mingguan`
--
ALTER TABLE `lembur_mingguan`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `uq` (`pekerja_id`,`minggu_mulai`);

--
-- Indexes for table `pekerja`
--
ALTER TABLE `pekerja`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `kode` (`kode`);

--
-- Indexes for table `users`
--
ALTER TABLE `users`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `username` (`username`);

--
-- AUTO_INCREMENT for dumped tables
--

--
-- AUTO_INCREMENT for table `absensi`
--
ALTER TABLE `absensi`
  MODIFY `id` int NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=39;

--
-- AUTO_INCREMENT for table `kasbon`
--
ALTER TABLE `kasbon`
  MODIFY `id` int NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT for table `lembur_mingguan`
--
ALTER TABLE `lembur_mingguan`
  MODIFY `id` int NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=15;

--
-- AUTO_INCREMENT for table `pekerja`
--
ALTER TABLE `pekerja`
  MODIFY `id` int NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=9;

--
-- AUTO_INCREMENT for table `users`
--
ALTER TABLE `users`
  MODIFY `id` int NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=5;

--
-- Constraints for dumped tables
--

--
-- Constraints for table `absensi`
--
ALTER TABLE `absensi`
  ADD CONSTRAINT `absensi_ibfk_1` FOREIGN KEY (`pekerja_id`) REFERENCES `pekerja` (`id`) ON DELETE CASCADE;

--
-- Constraints for table `kasbon`
--
ALTER TABLE `kasbon`
  ADD CONSTRAINT `kasbon_ibfk_1` FOREIGN KEY (`pekerja_id`) REFERENCES `pekerja` (`id`) ON DELETE CASCADE;

--
-- Constraints for table `lembur_mingguan`
--
ALTER TABLE `lembur_mingguan`
  ADD CONSTRAINT `lembur_mingguan_ibfk_1` FOREIGN KEY (`pekerja_id`) REFERENCES `pekerja` (`id`) ON DELETE CASCADE;
COMMIT;

/*!40101 SET CHARACTER_SET_CLIENT=@OLD_CHARACTER_SET_CLIENT */;
/*!40101 SET CHARACTER_SET_RESULTS=@OLD_CHARACTER_SET_RESULTS */;
/*!40101 SET COLLATION_CONNECTION=@OLD_COLLATION_CONNECTION */;
