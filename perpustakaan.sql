-- phpMyAdmin SQL Dump
-- version 5.2.2
-- https://www.phpmyadmin.net/
--
-- Host: localhost:3306
-- Generation Time: May 19, 2026 at 03:36 AM
-- Server version: 5.7.39
-- PHP Version: 8.1.10

SET SQL_MODE = "NO_AUTO_VALUE_ON_ZERO";
START TRANSACTION;
SET time_zone = "+00:00";


/*!40101 SET @OLD_CHARACTER_SET_CLIENT=@@CHARACTER_SET_CLIENT */;
/*!40101 SET @OLD_CHARACTER_SET_RESULTS=@@CHARACTER_SET_RESULTS */;
/*!40101 SET @OLD_COLLATION_CONNECTION=@@COLLATION_CONNECTION */;
/*!40101 SET NAMES utf8mb4 */;

--
-- Database: `perpustakaan`
--

-- --------------------------------------------------------

--
-- Table structure for table `buku`
--

CREATE TABLE `buku` (
  `id_buku` int(11) NOT NULL,
  `id_kategori` int(11) NOT NULL,
  `judul_buku` varchar(255) NOT NULL,
  `penulis` varchar(255) NOT NULL,
  `tahun_terbit` varchar(255) NOT NULL,
  `deskripsi` text NOT NULL,
  `stok` int(11) NOT NULL,
  `gambar` varchar(255) DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=latin1;

--
-- Dumping data for table `buku`
--

INSERT INTO `buku` (`id_buku`, `id_kategori`, `judul_buku`, `penulis`, `tahun_terbit`, `deskripsi`, `stok`, `gambar`) VALUES
(41, 1, 'Laskar Pelangi', 'Andrea Hirata', '2005', 'Novel tentang semangat anak-anak Belitung', 10, '1775007723_laskar pelangi.jpeg'),
(42, 1, 'Laut Bercerita', 'Leila S. Chudori', '2017', 'Novel sejarah tentang aktivis 1998', 10, '1775007704_laut bercerita.jpeg'),
(43, 1, 'Bumi Manusia', 'Pramoedya Ananta Toer', '1980', 'Novel sejarah era kolonial Belanda', 10, '1775007689_bumi manusia.jpeg'),
(44, 1, 'Perahu Kertas', 'Dewi Lestari', '2009', 'Novel tentang mimpi dan cinta', 10, '1775006576_Perahu_Kertas_Sampul.jpg'),
(46, 1, 'Negeri 5 Menara', 'Ahmad Fuadi', '2009', 'Novel tentang pelajar pesantren', 10, '1774942027_5 menara.jpg'),
(47, 1, 'Dilan 1990', 'Pidi Baiq', '2014', 'Novel romantis remaja Bandung', 10, '1774941960_dolan.jpg'),
(48, 1, 'Cantik Itu Luka', 'Eka Kurniawan', '2002', 'Novel sastra Indonesia modern', 10, '1774941180_Cantik Itu Luka.jpg'),
(49, 1, 'Rumah Untuk Alie', 'Lenn Liu', '2024', 'Novel ini mengisahkan perjalanan emosional seorang gadis bernama Alie Ishala Samantha, yang berjuang mencari penerimaan dalam keluarganya setelah dituduh sebagai penyebab kematian ibunya.', 10, '1775110873_Rumah Untuk Alie.jpg');

-- --------------------------------------------------------

--
-- Table structure for table `denda`
--

CREATE TABLE `denda` (
  `id_denda` int(11) NOT NULL,
  `id_peminjaman` int(11) NOT NULL,
  `id_user` int(11) NOT NULL,
  `jumlah_denda` int(11) NOT NULL DEFAULT '0',
  `hari_terlambat` int(11) NOT NULL DEFAULT '0',
  `status_denda` enum('belum_lunas','lunas') NOT NULL DEFAULT 'belum_lunas',
  `tanggal_denda` date DEFAULT NULL,
  `tanggal_lunas` date DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

--
-- Dumping data for table `denda`
--

INSERT INTO `denda` (`id_denda`, `id_peminjaman`, `id_user`, `jumlah_denda`, `hari_terlambat`, `status_denda`, `tanggal_denda`, `tanggal_lunas`) VALUES
(2, 3, 4, 1000, 1, 'lunas', '2026-03-02', '2026-03-02'),
(3, 1, 4, 5000, 5, 'lunas', '2026-03-09', '2026-05-03'),
(5, 6, 6, 11000, 11, 'lunas', '2026-03-30', '2026-05-03'),
(6, 7, 6, 11000, 11, 'belum_lunas', '2026-03-30', NULL),
(7, 7, 6, 11000, 11, 'belum_lunas', '2026-03-30', NULL),
(8, 6, 6, 11000, 11, 'belum_lunas', '2026-03-30', NULL),
(11, 1, 4, 26000, 26, 'belum_lunas', '2026-03-30', NULL),
(12, 10, 4, 24000, 24, 'belum_lunas', '2026-05-03', NULL);

-- --------------------------------------------------------

--
-- Table structure for table `kategori`
--

CREATE TABLE `kategori` (
  `id_kategori` int(11) NOT NULL,
  `nama_kategori` varchar(255) NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=latin1;

--
-- Dumping data for table `kategori`
--

INSERT INTO `kategori` (`id_kategori`, `nama_kategori`) VALUES
(1, 'Fiksi'),
(2, 'Non-Fiksi'),
(3, 'Ilmu Pengetahuan'),
(6, 'Sejarah'),
(7, 'biografi');

-- --------------------------------------------------------

--
-- Table structure for table `peminjaman`
--

CREATE TABLE `peminjaman` (
  `id_peminjaman` int(11) NOT NULL,
  `id_user` int(11) NOT NULL,
  `id_buku` int(11) NOT NULL,
  `tanggal_peminjaman` date NOT NULL,
  `tanggal_pengembalian` date NOT NULL,
  `status_peminjaman` enum('dipinjam','dikembalikan') NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=latin1;

--
-- Dumping data for table `peminjaman`
--

INSERT INTO `peminjaman` (`id_peminjaman`, `id_user`, `id_buku`, `tanggal_peminjaman`, `tanggal_pengembalian`, `status_peminjaman`) VALUES
(1, 4, 43, '2026-03-02', '2026-03-30', 'dikembalikan'),
(3, 4, 48, '2026-02-20', '2026-03-02', 'dikembalikan'),
(5, 6, 46, '2026-03-02', '2026-03-02', 'dikembalikan'),
(6, 6, 47, '2026-03-12', '2026-03-30', 'dikembalikan'),
(7, 6, 48, '2026-03-12', '2026-03-30', 'dikembalikan'),
(8, 4, 44, '2026-04-01', '2026-04-02', 'dikembalikan'),
(9, 4, 47, '2026-04-02', '2026-04-02', 'dikembalikan'),
(10, 4, 42, '2026-04-02', '2026-05-03', 'dikembalikan'),
(13, 8, 42, '2026-05-03', '2026-05-10', 'dipinjam');

-- --------------------------------------------------------

--
-- Table structure for table `permintaan_peminjaman`
--

CREATE TABLE `permintaan_peminjaman` (
  `id_permintaan` int(11) NOT NULL,
  `id_user` int(11) NOT NULL,
  `id_buku` int(11) NOT NULL,
  `tanggal_permintaan` date NOT NULL,
  `tanggal_pinjam` date NOT NULL,
  `tanggal_kembali` date NOT NULL,
  `catatan` text,
  `status` enum('menunggu','disetujui','ditolak') NOT NULL DEFAULT 'menunggu',
  `catatan_admin` text,
  `tanggal_diproses` datetime DEFAULT NULL,
  `id_peminjaman` int(11) DEFAULT NULL COMMENT 'Diisi otomatis saat disetujui'
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- --------------------------------------------------------

--
-- Table structure for table `user`
--

CREATE TABLE `user` (
  `id_user` int(11) NOT NULL,
  `nama_lengkap` varchar(255) NOT NULL,
  `username` varchar(255) NOT NULL,
  `password` varchar(100) NOT NULL,
  `no_handphone` varchar(15) NOT NULL,
  `email` varchar(25) NOT NULL,
  `alamat` varchar(255) NOT NULL,
  `level` enum('admin','anggota') NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=latin1;

--
-- Dumping data for table `user`
--

INSERT INTO `user` (`id_user`, `nama_lengkap`, `username`, `password`, `no_handphone`, `email`, `alamat`, `level`) VALUES
(1, 'Nheyna Az-Zahra Ramadhani Nirawan', 'nheyna911', 'nh3yn4z4hr4', '', 'nheynaa@gmail.com', '', 'admin'),
(4, 'Muhammad Subkha', 'ska', '123', '082249612676', 'ska@gmail.com', 'Jl. H bawah', 'anggota'),
(5, 'zaskia herliana', 'kiaa', '123456', '085161136984', 'kiaa33@gmail.com', 'Jl. Pisangan lama', 'anggota'),
(6, 'Nazwa Sakeyla', 'sakeyla13', 'sakeyla13', '082113666879', 'nazwasakeyla13@gmail.com', 'Jl. Kayumanis 8', 'anggota'),
(8, 'Nheyma Vannisya', 'nemanemo', 'nheyma28', '082117487880', 'nheymaaja@gmail.com', 'Perumahan Pesona Indah Dramaga', 'anggota');

--
-- Indexes for dumped tables
--

--
-- Indexes for table `buku`
--
ALTER TABLE `buku`
  ADD PRIMARY KEY (`id_buku`),
  ADD KEY `id_kategori` (`id_kategori`);

--
-- Indexes for table `denda`
--
ALTER TABLE `denda`
  ADD PRIMARY KEY (`id_denda`),
  ADD KEY `id_peminjaman` (`id_peminjaman`),
  ADD KEY `id_user` (`id_user`);

--
-- Indexes for table `kategori`
--
ALTER TABLE `kategori`
  ADD PRIMARY KEY (`id_kategori`),
  ADD KEY `id_kategori` (`id_kategori`);

--
-- Indexes for table `peminjaman`
--
ALTER TABLE `peminjaman`
  ADD PRIMARY KEY (`id_peminjaman`),
  ADD KEY `id_peminjaman` (`id_peminjaman`,`id_user`,`id_buku`),
  ADD KEY `peminjaman_ibfk_2` (`id_buku`),
  ADD KEY `peminjaman_ibfk_1` (`id_user`);

--
-- Indexes for table `permintaan_peminjaman`
--
ALTER TABLE `permintaan_peminjaman`
  ADD PRIMARY KEY (`id_permintaan`),
  ADD KEY `id_user` (`id_user`),
  ADD KEY `id_buku` (`id_buku`);

--
-- Indexes for table `user`
--
ALTER TABLE `user`
  ADD PRIMARY KEY (`id_user`),
  ADD UNIQUE KEY `NIS` (`id_user`);

--
-- AUTO_INCREMENT for dumped tables
--

--
-- AUTO_INCREMENT for table `buku`
--
ALTER TABLE `buku`
  MODIFY `id_buku` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=50;

--
-- AUTO_INCREMENT for table `denda`
--
ALTER TABLE `denda`
  MODIFY `id_denda` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=13;

--
-- AUTO_INCREMENT for table `kategori`
--
ALTER TABLE `kategori`
  MODIFY `id_kategori` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=8;

--
-- AUTO_INCREMENT for table `peminjaman`
--
ALTER TABLE `peminjaman`
  MODIFY `id_peminjaman` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=14;

--
-- AUTO_INCREMENT for table `permintaan_peminjaman`
--
ALTER TABLE `permintaan_peminjaman`
  MODIFY `id_permintaan` int(11) NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT for table `user`
--
ALTER TABLE `user`
  MODIFY `id_user` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=9;

--
-- Constraints for dumped tables
--

--
-- Constraints for table `buku`
--
ALTER TABLE `buku`
  ADD CONSTRAINT `buku_ibfk_1` FOREIGN KEY (`id_kategori`) REFERENCES `kategori` (`id_kategori`);

--
-- Constraints for table `denda`
--
ALTER TABLE `denda`
  ADD CONSTRAINT `denda_ibfk_1` FOREIGN KEY (`id_peminjaman`) REFERENCES `peminjaman` (`id_peminjaman`) ON DELETE CASCADE,
  ADD CONSTRAINT `denda_ibfk_2` FOREIGN KEY (`id_user`) REFERENCES `user` (`id_user`) ON DELETE CASCADE;

--
-- Constraints for table `peminjaman`
--
ALTER TABLE `peminjaman`
  ADD CONSTRAINT `peminjaman_ibfk_1` FOREIGN KEY (`id_user`) REFERENCES `user` (`id_user`) ON DELETE CASCADE,
  ADD CONSTRAINT `peminjaman_ibfk_2` FOREIGN KEY (`id_buku`) REFERENCES `buku` (`id_buku`) ON DELETE CASCADE;
COMMIT;

/*!40101 SET CHARACTER_SET_CLIENT=@OLD_CHARACTER_SET_CLIENT */;
/*!40101 SET CHARACTER_SET_RESULTS=@OLD_CHARACTER_SET_RESULTS */;
/*!40101 SET COLLATION_CONNECTION=@OLD_COLLATION_CONNECTION */;
