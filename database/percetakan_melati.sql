-- phpMyAdmin SQL Dump
-- version 5.2.1
-- https://www.phpmyadmin.net/
--
-- Host: 127.0.0.1
-- Waktu pembuatan: 27 Nov 2026 pada 08.32
-- Versi server: 10.4.32-MariaDB
-- Versi PHP: 8.0.30

SET SQL_MODE = "NO_AUTO_VALUE_ON_ZERO";
START TRANSACTION;
SET time_zone = "+00:00";


/*!40101 SET @OLD_CHARACTER_SET_CLIENT=@@CHARACTER_SET_CLIENT */;
/*!40101 SET @OLD_CHARACTER_SET_RESULTS=@@CHARACTER_SET_RESULTS */;
/*!40101 SET @OLD_COLLATION_CONNECTION=@@COLLATION_CONNECTION */;
/*!40101 SET NAMES utf8mb4 */;

--
-- Database: `percetakan_melati`
--

-- --------------------------------------------------------

--
-- Struktur dari tabel `admin`
--

CREATE TABLE `admin` (
  `id_admin` int(11) NOT NULL,
  `username` varchar(50) NOT NULL,
  `nama_lengkap` varchar(100) NOT NULL,
  `email` varchar(100) NOT NULL,
  `password` varchar(255) NOT NULL,
  `telp_admin` varchar(20) DEFAULT NULL,
  `foto_profil` varchar(255) DEFAULT 'default-admin.png',
  `created_at` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data untuk tabel `admin`
--

INSERT INTO `admin` (`id_admin`, `username`, `nama_lengkap`, `email`, `password`, `telp_admin`, `foto_profil`, `created_at`) VALUES
(1, 'admin_melati', 'Taufik Ismail', 'admin@melati.com', '$2y$10$6cNfQmaxznwMXHEU8TW7eOghdoQgUlkU8XE0mJDYNljZW9sCX.XIW', '081234567890', 'admin-avatar.png', '2026-10-08 06:33:53');

-- --------------------------------------------------------

--
-- Struktur dari tabel `chat`
--

CREATE TABLE `chat` (
  `id_chat` int(11) NOT NULL,
  `id_pelanggan` int(11) NOT NULL,
  `id_admin` int(11) NOT NULL DEFAULT 1,
  `pengirim` enum('pelanggan','admin') NOT NULL,
  `isi_chat` text NOT NULL,
  `tanggal_chat` timestamp NOT NULL DEFAULT current_timestamp(),
  `is_read` tinyint(1) DEFAULT 0
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data untuk tabel `chat`
--

INSERT INTO `chat` (`id_chat`, `id_pelanggan`, `id_admin`, `pengirim`, `isi_chat`, `tanggal_chat`, `is_read`) VALUES
(1, 1, 1, 'admin', 'Halo! Selamat datang di Percetakan Melati.', '2026-10-06 03:00:00', 1);

-- --------------------------------------------------------

--
-- Struktur dari tabel `laporan`
--

CREATE TABLE `laporan` (
  `id_laporan` int(11) NOT NULL,
  `id_pesanan` int(11) NOT NULL,
  `id_pembayaran` int(11) NOT NULL,
  `tanggal` date NOT NULL,
  `total_omset` double NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- --------------------------------------------------------

--
-- Struktur dari tabel `password_resets`
--

CREATE TABLE `password_resets` (
  `id` int(11) NOT NULL,
  `email` varchar(150) NOT NULL,
  `role` enum('admin','pelanggan') NOT NULL,
  `token_hash` char(64) NOT NULL,
  `expires_at` datetime NOT NULL,
  `created_at` datetime NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data untuk tabel `password_resets`
--

INSERT INTO `password_resets` (`id`, `email`, `role`, `token_hash`, `expires_at`, `created_at`) VALUES
(1, 'vemmaersafa@gmail.com', 'pelanggan', 'f5e1cec5a840c7b2a50706314537dec3d28409a230130488e3d22c09da9b5bf3', '2026-11-26 11:32:39', '2026-11-26 11:02:39'),
(5, 'lavena6835@gmail.com', 'pelanggan', 'ee4f2d6d7cf732c8637e56c901c6d94206be2a0f28d9e2f02afe46d0e3c82a21', '2026-11-26 14:54:23', '2026-11-26 14:24:23');

-- --------------------------------------------------------

--
-- Struktur dari tabel `pelanggan`
--

CREATE TABLE `pelanggan` (
  `id_pelanggan` int(11) NOT NULL,
  `username` varchar(50) NOT NULL,
  `nama_lengkap` varchar(100) NOT NULL,
  `email` varchar(100) NOT NULL,
  `password` varchar(255) NOT NULL,
  `telp_pelanggan` varchar(20) DEFAULT NULL,
  `alamat` text DEFAULT NULL,
  `foto_profil` varchar(255) DEFAULT 'default-avatar.png',
  `created_at` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data untuk tabel `pelanggan`
--

INSERT INTO `pelanggan` (`id_pelanggan`, `username`, `nama_lengkap`, `email`, `password`, `telp_pelanggan`, `alamat`, `foto_profil`, `created_at`) VALUES
(1, 'budisantoso', 'Budi Santoso', 'budi@gmail.com', '$2y$10$5Dg7ARG5bERIu5ngU6YaPO4uv/lbufFWkTfdiOA5sReqriOyaJvdS', '081334543456', 'Jl. Melati Raya No. 12, Sukoharjo, Jawa Tengah', 'user-1.png', '2026-10-08 06:33:53'),
(9, 'lavena6835', 'lavena', 'lavena6835@gmail.com', '$2y$10$HRHvb85sbF3ZQCN3RJqTJurYn81FRTBctQWyTwkD8UgriV0Ry19Yq', '2147483647', 'Sumberan rt 2 rw 3, wonosobo barat, wonosobo', 'default-avatar.png', '2026-11-26 05:09:47');

-- --------------------------------------------------------

--
-- Struktur dari tabel `pembayaran`
--

CREATE TABLE `pembayaran` (
  `id_pembayaran` int(11) NOT NULL,
  `id_pesanan` int(11) NOT NULL,
  `tanggal_pembayaran` timestamp NOT NULL DEFAULT current_timestamp(),
  `metode_pembayaran` varchar(50) NOT NULL DEFAULT 'qris',
  `bank_tujuan` varchar(50) DEFAULT NULL,
  `total_harga` double NOT NULL,
  `total_bayar` double NOT NULL,
  `kembalian` double DEFAULT 0,
  `bukti_bayar` varchar(255) DEFAULT NULL,
  `status_bayar` enum('pending','dp','lunas','gagal') DEFAULT 'pending',
  `jenis_pembayaran` varchar(20) NOT NULL DEFAULT 'lunas',
  `jumlah_dp` double NOT NULL DEFAULT 0,
  `sisa_bayar` double NOT NULL DEFAULT 0,
  `metode_pelunasan` varchar(30) DEFAULT NULL,
  `tanggal_pelunasan` datetime DEFAULT NULL,
  `midtrans_order_id` varchar(100) DEFAULT NULL,
  `snap_token` varchar(255) DEFAULT NULL,
  `midtrans_transaction_id` varchar(100) DEFAULT NULL,
  `midtrans_pelunasan_order_id` varchar(100) DEFAULT NULL,
  `snap_token_pelunasan` varchar(255) DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data untuk tabel `pembayaran`
--

INSERT INTO `pembayaran` (`id_pembayaran`, `id_pesanan`, `tanggal_pembayaran`, `metode_pembayaran`, `bank_tujuan`, `total_harga`, `total_bayar`, `kembalian`, `bukti_bayar`, `status_bayar`, `jenis_pembayaran`, `jumlah_dp`, `sisa_bayar`, `metode_pelunasan`, `tanggal_pelunasan`, `midtrans_order_id`, `snap_token`, `midtrans_transaction_id`, `midtrans_pelunasan_order_id`, `snap_token_pelunasan`) VALUES
(15, 15, '2026-11-25 01:59:52', 'tunai', 'Bayar tunai di toko', 50000, 50000, 0, NULL, 'lunas', 'lunas', 0, 0, NULL, NULL, NULL, NULL, NULL, NULL, NULL),
(16, 16, '2026-11-25 02:54:33', 'tunai', 'Bayar tunai di toko', 140000, 140000, 0, NULL, 'lunas', 'lunas', 0, 0, NULL, NULL, NULL, NULL, NULL, NULL, NULL);

-- --------------------------------------------------------

--
-- Struktur dari tabel `pesanan`
--

CREATE TABLE `pesanan` (
  `id_pesanan` int(11) NOT NULL,
  `kode_pesanan` varchar(30) NOT NULL,
  `id_pelanggan` int(11) NOT NULL,
  `id_produk` int(11) NOT NULL,
  `id_admin` int(11) DEFAULT NULL,
  `jenis_pesanan` enum('by_request','terima_jadi') NOT NULL,
  `jumlah_pesanan` int(11) NOT NULL,
  `ukuran` varchar(100) DEFAULT NULL,
  `bahan` varchar(100) DEFAULT NULL,
  `finishing` varchar(100) DEFAULT NULL,
  `catatan_khusus` text DEFAULT NULL,
  `file_desain` varchar(255) DEFAULT NULL,
  `template_terpilih` varchar(100) DEFAULT NULL,
  `data_kustom_teks` text DEFAULT NULL,
  `metode_pengiriman` enum('ambil_sendiri','diantar') DEFAULT 'ambil_sendiri',
  `alamat_kirim` text DEFAULT NULL,
  `kota_tujuan` varchar(120) DEFAULT NULL,
  `jarak_km` double DEFAULT 0,
  `tanggal_pengambilan` date DEFAULT NULL,
  `subtotal` double NOT NULL,
  `ongkir` double DEFAULT 0,
  `total_bayar` double NOT NULL,
  `status_pesanan` enum('diterima','diproses','dicetak','selesai','ditolak') DEFAULT 'diterima',
  `tanggal_pesan` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data untuk tabel `pesanan`
--

INSERT INTO `pesanan` (`id_pesanan`, `kode_pesanan`, `id_pelanggan`, `id_produk`, `id_admin`, `jenis_pesanan`, `jumlah_pesanan`, `ukuran`, `bahan`, `finishing`, `catatan_khusus`, `file_desain`, `template_terpilih`, `data_kustom_teks`, `metode_pengiriman`, `alamat_kirim`, `kota_tujuan`, `jarak_km`, `tanggal_pengambilan`, `subtotal`, `ongkir`, `total_bayar`, `status_pesanan`, `tanggal_pesan`) VALUES
(15, 'PM-202611-683', 1, 11, 1, 'terima_jadi', 2, 'Standar Pabrikasi (9 x 5.5 cm)', 'Mug', 'Finishing Standar', '', '', 'Template 2: Wedding', 'budi', 'ambil_sendiri', 'Jl. Melati Raya No. 12, Sukoharjo, Jawa Tengah', NULL, 0, '2026-11-27', 50000, 0, 50000, 'selesai', '2026-11-25 01:59:52'),
(16, 'PM-202611-100', 1, 12, 1, 'by_request', 1, '2,5 x 2 meter', 'Flexi Standar 280g', 'Finishing Standar', '', 'new class diagram (1).png', '', '', 'diantar', 'Jl. Melati Raya No. 12, Sukoharjo, Jawa Tengah', NULL, 0, '2026-11-27', 125000, 15000, 140000, 'selesai', '2026-11-25 02:54:33');

-- --------------------------------------------------------

--
-- Struktur dari tabel `produk`
--

CREATE TABLE `produk` (
  `id_produk` int(11) NOT NULL,
  `kategori_produk` varchar(50) NOT NULL,
  `jenis_layanan` enum('by_request','terima_jadi') NOT NULL,
  `nama_produk` varchar(150) NOT NULL,
  `harga` double NOT NULL,
  `deskripsi` text DEFAULT NULL,
  `bahan_pilihan` text DEFAULT NULL,
  `template_json` text DEFAULT NULL,
  `gambar` varchar(255) DEFAULT NULL,
  `is_active` tinyint(1) DEFAULT 1,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data untuk tabel `produk`
--

INSERT INTO `produk` (`id_produk`, `kategori_produk`, `jenis_layanan`, `nama_produk`, `harga`, `deskripsi`, `bahan_pilihan`, `template_json`, `gambar`, `is_active`, `created_at`) VALUES
(11, 'Merchandise', 'terima_jadi', 'Mug Keramik', 25000, 'Mug yang dengan desain trendi yang cocok untuk souvenir, kado, ataupun penggunaan pribadi', 'Mug', '[{\"id\":\"tpl-1\",\"nama\":\"Template 1: Quotes\",\"preview\":\"tpl1_1795538979_cd7ab3.jpg\"},{\"id\":\"tpl-2\",\"nama\":\"Template 2: Wedding\",\"preview\":\"tpl2_1795538979_0c13c6.jpg\"},{\"id\":\"tpl-3\",\"nama\":\"Template 3: Wisuda\",\"preview\":\"tpl3_1795538979_ad7541.jpg\"},{\"id\":\"tpl-4\",\"nama\":\"Template 4: Logo Perusahaan\",\"preview\":\"tpl4_1795538979_92837c.jpg\"}]', 'jadi_1795538979_d1a435.jpg', 1, '2026-11-24 16:49:39'),
(12, 'Digital Printing', 'by_request', 'Banner/Spanduk', 25000, 'Banner  berkualitas tinggi yang mendukung kegiatan maupun bisnis kamu', 'Flexi', '[]', 'req_1795539890.jpg', 1, '2026-11-24 17:04:50'),
(13, 'Perlengkapan Acara', 'by_request', 'Undangan Pernikahan', 3500, 'Undangan untuk orang menikah', 'Art Paper, Ivory', '[]', 'req_1795571841.svg', 1, '2026-11-25 01:57:21');

-- --------------------------------------------------------

--
-- Struktur dari tabel `tarif_ongkir`
--

CREATE TABLE `tarif_ongkir` (
  `id_ongkir` int(11) NOT NULL,
  `nama_wilayah` varchar(150) NOT NULL,
  `jarak_min_km` int(11) NOT NULL DEFAULT 0,
  `jarak_max_km` int(11) NOT NULL DEFAULT 0,
  `tarif_ongkir` double NOT NULL DEFAULT 0,
  `tarif_per_km` double NOT NULL DEFAULT 0,
  `estimasi` varchar(100) DEFAULT '1-2 Hari',
  `is_active` tinyint(1) DEFAULT 1,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data untuk tabel `tarif_ongkir`
--

INSERT INTO `tarif_ongkir` (`id_ongkir`, `nama_wilayah`, `jarak_min_km`, `jarak_max_km`, `tarif_ongkir`, `tarif_per_km`, `estimasi`, `is_active`, `created_at`) VALUES
(1, 'Dalam Kota Wonosobo (Area Pusat)', 0, 10, 10000, 1500, 'Selesai Hari Ini / 1 Hari', 1, '2026-11-26 08:14:54'),
(2, 'Sekitar Wonosobo (Banjarnegara / Temanggung / Dieng)', 11, 40, 20000, 1500, '1-2 Hari', 1, '2026-11-26 08:14:55'),
(3, 'Luar Kota Dekat (Magelang / Purwokerto / Kebumen / Purworejo)', 41, 85, 35000, 1500, '2-3 Hari', 1, '2026-11-26 08:14:55'),
(4, 'Luar Kota Menengah (Yogyakarta / Semarang / Solo / Pekalongan)', 86, 160, 50000, 1500, '2-4 Hari', 1, '2026-11-26 08:14:55'),
(5, 'Luar Kota Jauh (Jabodetabek / Bandung / Surabaya / Luar Jateng)', 161, 600, 85000, 1500, '3-5 Hari', 1, '2026-11-26 08:14:55');

-- --------------------------------------------------------

--
-- Struktur dari tabel `ulasan`
--

CREATE TABLE `ulasan` (
  `id_ulasan` int(11) NOT NULL,
  `id_produk` int(11) NOT NULL,
  `id_pesanan` int(11) DEFAULT NULL,
  `id_pelanggan` int(11) NOT NULL,
  `id_admin` int(11) DEFAULT 1,
  `rating` int(11) NOT NULL DEFAULT 5,
  `isi_ulasan` text NOT NULL,
  `gambar_ulasan` varchar(255) DEFAULT NULL,
  `balasan_admin` text DEFAULT NULL,
  `tanggal_kirim` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Indexes for dumped tables
--

--
-- Indeks untuk tabel `admin`
--
ALTER TABLE `admin`
  ADD PRIMARY KEY (`id_admin`),
  ADD UNIQUE KEY `email` (`email`);

--
-- Indeks untuk tabel `chat`
--
ALTER TABLE `chat`
  ADD PRIMARY KEY (`id_chat`),
  ADD KEY `id_pelanggan` (`id_pelanggan`),
  ADD KEY `fk_chat_ref_admin` (`id_admin`);

--
-- Indeks untuk tabel `laporan`
--
ALTER TABLE `laporan`
  ADD PRIMARY KEY (`id_laporan`),
  ADD KEY `id_pesanan` (`id_pesanan`),
  ADD KEY `id_pembayaran` (`id_pembayaran`);

--
-- Indeks untuk tabel `password_resets`
--
ALTER TABLE `password_resets`
  ADD PRIMARY KEY (`id`),
  ADD KEY `idx_token` (`token_hash`),
  ADD KEY `idx_email_role` (`email`,`role`);

--
-- Indeks untuk tabel `pelanggan`
--
ALTER TABLE `pelanggan`
  ADD PRIMARY KEY (`id_pelanggan`),
  ADD UNIQUE KEY `email` (`email`);

--
-- Indeks untuk tabel `pembayaran`
--
ALTER TABLE `pembayaran`
  ADD PRIMARY KEY (`id_pembayaran`),
  ADD KEY `id_pesanan` (`id_pesanan`);

--
-- Indeks untuk tabel `pesanan`
--
ALTER TABLE `pesanan`
  ADD PRIMARY KEY (`id_pesanan`),
  ADD UNIQUE KEY `kode_pesanan` (`kode_pesanan`),
  ADD KEY `id_pelanggan` (`id_pelanggan`),
  ADD KEY `id_produk` (`id_produk`),
  ADD KEY `fk_pesanan_ref_admin` (`id_admin`);

--
-- Indeks untuk tabel `produk`
--
ALTER TABLE `produk`
  ADD PRIMARY KEY (`id_produk`);

--
-- Indeks untuk tabel `tarif_ongkir`
--
ALTER TABLE `tarif_ongkir`
  ADD PRIMARY KEY (`id_ongkir`);

--
-- Indeks untuk tabel `ulasan`
--
ALTER TABLE `ulasan`
  ADD PRIMARY KEY (`id_ulasan`),
  ADD KEY `id_produk` (`id_produk`),
  ADD KEY `id_pelanggan` (`id_pelanggan`);

--
-- AUTO_INCREMENT untuk tabel yang dibuang
--

--
-- AUTO_INCREMENT untuk tabel `admin`
--
ALTER TABLE `admin`
  MODIFY `id_admin` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=2;

--
-- AUTO_INCREMENT untuk tabel `chat`
--
ALTER TABLE `chat`
  MODIFY `id_chat` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=6;

--
-- AUTO_INCREMENT untuk tabel `laporan`
--
ALTER TABLE `laporan`
  MODIFY `id_laporan` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=6;

--
-- AUTO_INCREMENT untuk tabel `password_resets`
--
ALTER TABLE `password_resets`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=6;

--
-- AUTO_INCREMENT untuk tabel `pelanggan`
--
ALTER TABLE `pelanggan`
  MODIFY `id_pelanggan` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=10;

--
-- AUTO_INCREMENT untuk tabel `pembayaran`
--
ALTER TABLE `pembayaran`
  MODIFY `id_pembayaran` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=17;

--
-- AUTO_INCREMENT untuk tabel `pesanan`
--
ALTER TABLE `pesanan`
  MODIFY `id_pesanan` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=17;

--
-- AUTO_INCREMENT untuk tabel `produk`
--
ALTER TABLE `produk`
  MODIFY `id_produk` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=14;

--
-- AUTO_INCREMENT untuk tabel `tarif_ongkir`
--
ALTER TABLE `tarif_ongkir`
  MODIFY `id_ongkir` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=6;

--
-- AUTO_INCREMENT untuk tabel `ulasan`
--
ALTER TABLE `ulasan`
  MODIFY `id_ulasan` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=5;

--
-- Ketidakleluasaan untuk tabel pelimpahan (Dumped Tables)
--

--
-- Ketidakleluasaan untuk tabel `chat`
--
ALTER TABLE `chat`
  ADD CONSTRAINT `chat_ibfk_1` FOREIGN KEY (`id_pelanggan`) REFERENCES `pelanggan` (`id_pelanggan`) ON DELETE CASCADE,
  ADD CONSTRAINT `fk_chat_ref_admin` FOREIGN KEY (`id_admin`) REFERENCES `admin` (`id_admin`) ON UPDATE CASCADE;

--
-- Ketidakleluasaan untuk tabel `laporan`
--
ALTER TABLE `laporan`
  ADD CONSTRAINT `laporan_ibfk_1` FOREIGN KEY (`id_pesanan`) REFERENCES `pesanan` (`id_pesanan`) ON DELETE CASCADE,
  ADD CONSTRAINT `laporan_ibfk_2` FOREIGN KEY (`id_pembayaran`) REFERENCES `pembayaran` (`id_pembayaran`) ON DELETE CASCADE;

--
-- Ketidakleluasaan untuk tabel `pembayaran`
--
ALTER TABLE `pembayaran`
  ADD CONSTRAINT `pembayaran_ibfk_1` FOREIGN KEY (`id_pesanan`) REFERENCES `pesanan` (`id_pesanan`) ON DELETE CASCADE;

--
-- Ketidakleluasaan untuk tabel `pesanan`
--
ALTER TABLE `pesanan`
  ADD CONSTRAINT `fk_pesanan_admin` FOREIGN KEY (`id_admin`) REFERENCES `admin` (`id_admin`) ON DELETE SET NULL ON UPDATE CASCADE,
  ADD CONSTRAINT `fk_pesanan_ref_admin` FOREIGN KEY (`id_admin`) REFERENCES `admin` (`id_admin`) ON DELETE SET NULL ON UPDATE CASCADE,
  ADD CONSTRAINT `pesanan_ibfk_1` FOREIGN KEY (`id_pelanggan`) REFERENCES `pelanggan` (`id_pelanggan`) ON DELETE CASCADE,
  ADD CONSTRAINT `pesanan_ibfk_2` FOREIGN KEY (`id_produk`) REFERENCES `produk` (`id_produk`) ON DELETE CASCADE;

--
-- Ketidakleluasaan untuk tabel `ulasan`
--
ALTER TABLE `ulasan`
  ADD CONSTRAINT `ulasan_ibfk_1` FOREIGN KEY (`id_produk`) REFERENCES `produk` (`id_produk`) ON DELETE CASCADE,
  ADD CONSTRAINT `ulasan_ibfk_2` FOREIGN KEY (`id_pelanggan`) REFERENCES `pelanggan` (`id_pelanggan`) ON DELETE CASCADE;
COMMIT;

/*!40101 SET CHARACTER_SET_CLIENT=@OLD_CHARACTER_SET_CLIENT */;
/*!40101 SET CHARACTER_SET_RESULTS=@OLD_CHARACTER_SET_RESULTS */;
/*!40101 SET COLLATION_CONNECTION=@OLD_COLLATION_CONNECTION */;
