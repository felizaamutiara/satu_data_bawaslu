-- phpMyAdmin SQL Dump
-- version 5.2.3
-- https://www.phpmyadmin.net/
--
-- Host: 127.0.0.1
-- Waktu pembuatan: 23 Des 2026 pada 08.47
-- Versi server: 10.11.19-MariaDB
-- Versi PHP: 8.3.37

SET SQL_MODE = "NO_AUTO_VALUE_ON_ZERO";
START TRANSACTION;
SET time_zone = "+00:00";


/*!40101 SET @OLD_CHARACTER_SET_CLIENT=@@CHARACTER_SET_CLIENT */;
/*!40101 SET @OLD_CHARACTER_SET_RESULTS=@@CHARACTER_SET_RESULTS */;
/*!40101 SET @OLD_COLLATION_CONNECTION=@@COLLATION_CONNECTION */;
/*!40101 SET NAMES utf8mb4 */;

--
-- Basis data: `satu_data_bawaslu`
--

-- --------------------------------------------------------

--
-- Struktur dari tabel `admins`
--

CREATE TABLE `admins` (
  `id` int(11) NOT NULL,
  `username` varchar(50) NOT NULL,
  `password` varchar(255) NOT NULL,
  `created_at` timestamp NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data untuk tabel `admins`
--

INSERT INTO `admins` (`id`, `username`, `password`, `created_at`) VALUES
(1, 'admin', '$2y$10$w1qQqFWlQxmwHn8hVO1IeO/YesFcf4BFDGAwmtUK3WSKRVdwKKOmC', '2026-12-23 03:43:16');

-- --------------------------------------------------------

--
-- Struktur dari tabel `datasets`
--

CREATE TABLE `datasets` (
  `id` int(11) NOT NULL,
  `nama_dataset` varchar(150) NOT NULL,
  `kategori` varchar(50) NOT NULL,
  `tahun` year(4) NOT NULL,
  `nama_file` varchar(255) DEFAULT NULL,
  `tanggal_upload` timestamp NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data untuk tabel `datasets`
--

INSERT INTO `datasets` (`id`, `nama_dataset`, `kategori`, `tahun`, `nama_file`, `tanggal_upload`) VALUES
(1, 'Data Penjualan Simulasi (Revisi)', 'data-informasi', '2023', '6b2b4293037dc.xlsx', '2026-12-23 03:40:03'),
(2, 'Data', 'parmas', '2023', '6b2b47f47c2b0.xlsx', '2026-12-23 04:03:00');

-- --------------------------------------------------------

--
-- Struktur dari tabel `kategori`
--

CREATE TABLE `kategori` (
  `id` int(11) NOT NULL,
  `nama_kategori` varchar(150) NOT NULL,
  `slug` varchar(150) NOT NULL,
  `google_folder_id` varchar(255) DEFAULT NULL,
  `tanggal_dibuat` timestamp NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data untuk tabel `kategori`
--

INSERT INTO `kategori` (`id`, `nama_kategori`, `slug`, `google_folder_id`, `tanggal_dibuat`) VALUES
(1, 'Data Komisioner Bawaslu', 'komisioner', NULL, '2026-12-23 07:31:50'),
(2, 'Data Sekretariat Bawaslu', 'sekretariat', NULL, '2026-12-23 07:31:50'),
(3, 'Pengawasan', 'pengawasan', NULL, '2026-12-23 07:31:50'),
(4, 'Partisipasi Masyarakat', 'parmas', NULL, '2026-12-23 07:31:50'),
(5, 'Hubungan Antar Lembaga', 'antar-lembaga', NULL, '2026-12-23 07:31:50'),
(6, 'Hukum', 'hukum', NULL, '2026-12-23 07:31:50'),
(7, 'Hubungan Masyarakat', 'humas', NULL, '2026-12-23 07:31:50'),
(8, 'Data dan Informasi', 'data-informasi', NULL, '2026-12-23 07:31:50'),
(9, 'Penanganan Pelanggaran', 'pelanggaran', NULL, '2026-12-23 07:31:50'),
(10, 'Penyelesaian Sengketa', 'sengketa', NULL, '2026-12-23 07:31:50');

--
-- Indeks untuk tabel yang dibuang
--

--
-- Indeks untuk tabel `admins`
--
ALTER TABLE `admins`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `username` (`username`);

--
-- Indeks untuk tabel `datasets`
--
ALTER TABLE `datasets`
  ADD PRIMARY KEY (`id`);

--
-- Indeks untuk tabel `kategori`
--
ALTER TABLE `kategori`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `slug` (`slug`);

--
-- AUTO_INCREMENT untuk tabel yang dibuang
--

--
-- AUTO_INCREMENT untuk tabel `admins`
--
ALTER TABLE `admins`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=3;

--
-- AUTO_INCREMENT untuk tabel `datasets`
--
ALTER TABLE `datasets`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=3;

--
-- AUTO_INCREMENT untuk tabel `kategori`
--
ALTER TABLE `kategori`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=11;
COMMIT;

/*!40101 SET CHARACTER_SET_CLIENT=@OLD_CHARACTER_SET_CLIENT */;
/*!40101 SET CHARACTER_SET_RESULTS=@OLD_CHARACTER_SET_RESULTS */;
/*!40101 SET COLLATION_CONNECTION=@OLD_COLLATION_CONNECTION */;
