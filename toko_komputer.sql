-- phpMyAdmin SQL Dump
-- version 5.2.1
-- https://www.phpmyadmin.net/
--
-- Host: 127.0.0.1
-- Generation Time: Jul 22, 2026 at 04:58 PM
-- Server version: 10.4.32-MariaDB
-- PHP Version: 8.2.12

SET SQL_MODE = "NO_AUTO_VALUE_ON_ZERO";
START TRANSACTION;
SET time_zone = "+00:00";


/*!40101 SET @OLD_CHARACTER_SET_CLIENT=@@CHARACTER_SET_CLIENT */;
/*!40101 SET @OLD_CHARACTER_SET_RESULTS=@@CHARACTER_SET_RESULTS */;
/*!40101 SET @OLD_COLLATION_CONNECTION=@@COLLATION_CONNECTION */;
/*!40101 SET NAMES utf8mb4 */;

--
-- Database: `toko_komputer`
--

-- --------------------------------------------------------

--
-- Table structure for table `notifications`
--

CREATE TABLE `notifications` (
  `id_notification` int(11) NOT NULL,
  `id_user` int(11) DEFAULT NULL,
  `target_role` enum('Pelanggan','Teknisi','Admin','Semua') NOT NULL,
  `judul` varchar(100) NOT NULL,
  `pesan` text NOT NULL,
  `link` varchar(255) DEFAULT NULL,
  `is_read` tinyint(1) NOT NULL DEFAULT 0,
  `created_at` datetime DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- --------------------------------------------------------

--
-- Table structure for table `orders`
--

CREATE TABLE `orders` (
  `id_order` int(11) NOT NULL,
  `nota_transaksi` varchar(50) NOT NULL,
  `id_user` int(11) DEFAULT NULL,
  `pakai_teknisi` tinyint(1) NOT NULL DEFAULT 0,
  `tipe_penjualan` enum('Online','Offline') NOT NULL,
  `metode_pembayaran` varchar(20) DEFAULT 'Transfer Bank',
  `total_bayar` int(11) NOT NULL,
  `biaya_teknisi` int(11) NOT NULL DEFAULT 0,
  `diskon` int(11) NOT NULL DEFAULT 0,
  `pajak` int(11) NOT NULL DEFAULT 0,
  `status_pesanan` enum('Menunggu Harga Teknisi','Verifikasi Pembayaran','Diproses','Merakit (Teknisi)','Dikirim','Diterima','Selesai','Dibatalkan') NOT NULL,
  `bukti_transfer` varchar(255) DEFAULT NULL,
  `bukti_kirim` varchar(255) DEFAULT NULL,
  `komplain_pelanggan` text DEFAULT NULL,
  `jawaban_admin` text DEFAULT NULL,
  `tanggal_transaksi` timestamp NOT NULL DEFAULT current_timestamp(),
  `tanggal_diterima` timestamp NULL DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `orders`
--

INSERT INTO `orders` (`id_order`, `nota_transaksi`, `id_user`, `pakai_teknisi`, `tipe_penjualan`, `metode_pembayaran`, `total_bayar`, `biaya_teknisi`, `diskon`, `pajak`, `status_pesanan`, `bukti_transfer`, `bukti_kirim`, `komplain_pelanggan`, `jawaban_admin`, `tanggal_transaksi`, `tanggal_diterima`) VALUES
(1, 'OFF-2026071108121333', 1, 0, 'Offline', 'Transfer Bank', 7714500, 0, 0, 764500, 'Selesai', NULL, NULL, NULL, NULL, '2026-07-11 06:12:13', NULL),
(2, 'OFF-2026071119195631', 1, 0, 'Offline', 'Transfer Bank', 2553000, 0, 0, 253000, 'Selesai', NULL, NULL, NULL, NULL, '2026-07-11 17:19:56', NULL),
(3, 'OFF-2026071119200793', 1, 0, 'Offline', 'Transfer Bank', 2553000, 0, 0, 253000, 'Selesai', NULL, NULL, NULL, NULL, '2026-07-11 17:20:07', NULL),
(4, 'OFF-2026071119205653', 1, 0, 'Offline', 'Transfer Bank', 4440000, 0, 0, 440000, 'Selesai', NULL, NULL, NULL, NULL, '2026-07-11 17:20:56', NULL),
(5, 'OFF-2026071119222296', 1, 0, 'Offline', 'Transfer Bank', 2331000, 0, 0, 231000, 'Selesai', NULL, NULL, NULL, NULL, '2026-07-11 17:22:22', NULL),
(6, 'OFF-2026071119233194', 1, 0, 'Offline', 'Transfer Bank', 3330000, 0, 0, 330000, 'Selesai', NULL, NULL, NULL, NULL, '2026-07-11 17:23:31', NULL),
(7, 'OFF-2026071119295096', 1, 0, 'Offline', 'Transfer Bank', 39460509, 0, 0, 3910501, 'Selesai', NULL, NULL, NULL, NULL, '2026-07-11 17:29:50', NULL),
(8, 'OFF-2026071119351842', 1, 0, 'Offline', 'Transfer Bank', 12876000, 0, 0, 1276000, 'Selesai', NULL, NULL, NULL, NULL, '2026-07-11 17:35:18', NULL),
(9, 'ON-2026071416093722', 4, 0, 'Online', 'Transfer Bank', 250000, 0, 0, 0, 'Dikirim', 'STRUK_9_1784042667.jpg', 'RES_KIRIM_9_1784532932.jpg', NULL, NULL, '2026-07-14 14:09:37', NULL),
(10, 'ON-2026071416463874', 4, 0, 'Online', 'Transfer Bank', 700000, 0, 0, 0, 'Dibatalkan', NULL, NULL, NULL, NULL, '2026-07-14 14:46:38', NULL),
(11, 'ON-2026071416582168', 4, 0, 'Online', 'Transfer Bank', 2100000, 0, 0, 0, 'Dibatalkan', NULL, NULL, NULL, NULL, '2026-07-14 14:58:21', NULL),
(12, 'ON-2026071508175126', 4, 0, 'Online', 'Transfer Bank', 220000, 0, 0, 0, 'Verifikasi Pembayaran', NULL, NULL, NULL, NULL, '2026-07-15 06:17:51', NULL),
(13, 'ON-2026071508303433', 4, 0, 'Online', 'Transfer Bank', 800000, 0, 0, 0, 'Verifikasi Pembayaran', NULL, NULL, NULL, NULL, '2026-07-15 06:30:34', NULL),
(14, 'ON-2026072113255916', 4, 1, 'Online', 'Transfer Bank', 14500000, 0, 0, 0, 'Menunggu Harga Teknisi', NULL, NULL, NULL, NULL, '2026-07-21 11:25:59', NULL);

-- --------------------------------------------------------

--
-- Table structure for table `order_details`
--

CREATE TABLE `order_details` (
  `id_detail` int(11) NOT NULL,
  `id_order` int(11) NOT NULL,
  `id_produk` int(11) NOT NULL,
  `jumlah` int(11) NOT NULL,
  `harga_satuan` int(11) NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `order_details`
--

INSERT INTO `order_details` (`id_detail`, `id_order`, `id_produk`, `jumlah`, `harga_satuan`) VALUES
(1, 1, 2, 1, 3100000),
(2, 1, 3, 1, 2100000),
(3, 1, 5, 1, 1750000),
(4, 2, 4, 1, 2300000),
(5, 3, 4, 1, 2300000),
(6, 4, 2, 1, 4000000),
(7, 5, 3, 1, 2100000),
(8, 6, 1, 1, 3000000),
(9, 7, 1, 1, 2800000),
(10, 7, 2, 1, 31000008),
(11, 7, 5, 1, 1750000),
(12, 8, 1, 1, 2800000),
(13, 8, 2, 1, 3100000),
(14, 8, 3, 1, 2100000),
(15, 8, 4, 1, 1850000),
(16, 8, 5, 1, 1750000),
(17, 9, 10, 1, 250000),
(18, 10, 10, 1, 250000),
(19, 10, 8, 1, 450000),
(20, 11, 3, 1, 2100000),
(21, 12, 13, 1, 220000),
(22, 13, 8, 1, 450000),
(23, 13, 11, 1, 350000),
(24, 14, 8, 1, 450000),
(25, 14, 11, 1, 350000),
(26, 14, 3, 1, 2100000),
(27, 14, 7, 1, 550000),
(28, 14, 1, 1, 2800000),
(29, 14, 5, 1, 1750000),
(30, 14, 6, 1, 650000),
(31, 14, 10, 1, 250000),
(32, 14, 13, 1, 220000),
(33, 14, 14, 1, 580000),
(34, 14, 9, 1, 4800000);

-- --------------------------------------------------------

--
-- Table structure for table `products`
--

CREATE TABLE `products` (
  `id_produk` int(11) NOT NULL,
  `nama_produk` varchar(100) NOT NULL,
  `kategori` varchar(50) NOT NULL,
  `is_wajib` tinyint(1) NOT NULL DEFAULT 0,
  `harga_beli` int(11) NOT NULL DEFAULT 0,
  `harga_jual` int(11) NOT NULL,
  `stok` int(11) NOT NULL DEFAULT 0,
  `gambar` varchar(255) DEFAULT 'default.png',
  `deskripsi` text DEFAULT NULL,
  `socket_cpu` varchar(20) DEFAULT NULL,
  `tipe_ram` varchar(10) DEFAULT NULL,
  `wattage` int(11) DEFAULT NULL,
  `form_factor` varchar(20) DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `products`
--

INSERT INTO `products` (`id_produk`, `nama_produk`, `kategori`, `is_wajib`, `harga_beli`, `harga_jual`, `stok`, `gambar`, `deskripsi`, `socket_cpu`, `tipe_ram`, `wattage`, `form_factor`) VALUES
(1, 'AMD Ryzen 5 7500F', 'Prosesor', 1, 2500000, 2800000, 12, '1783730519_AMDRyzen57500F.png', 'Generasi terbaru dengan arsitektur Zen 4, fabrikasi 5nm, sangat hemat daya.', 'AM5', NULL, NULL, NULL),
(2, 'Intel Core i5-13400F', 'Prosesor', 1, 2900000, 3100000, 6, '1783730603_IntelCorei513400F.jpg', 'Prosesor pintar dengan 10 Core (6 Performance, 4 Efficient) untuk multitasking berat.', 'LGA1700', NULL, NULL, NULL),
(3, 'ASRock B650M HDV/M.2', 'Motherboard', 1, 2000000, 2100000, 6, '1783730671_ASRockB650MHDVM2.jpg', 'Motherboard AM5 tangguh dengan dukungan penuh DDR5 dan slot M.2 PCIe Gen4.', 'AM5', 'DDR5', NULL, 'Micro-ATX'),
(4, 'ASUS Prime B760M-K', 'Motherboard', 1, 1800000, 1850000, 6, '1783703113_ASUSPrimeB760MK.png', 'Opsi andalan rakitan Intel LGA1700 ringkas dengan kestabilan VRM optimal.', 'LGA1700', 'DDR4', NULL, 'Micro-ATX'),
(5, 'Corsair Vengeance DDR5 32GB (2x16GB)', 'RAM', 1, 1500000, 1750000, 9, '1783702796_CorsairVengeanceDDR532GB2x16GB.jpg', 'RAM DDR5 ultra-cepat dengan profil Intel XMP / AMD EXPO untuk performa ekstrem.', NULL, 'DDR5', NULL, NULL),
(6, 'Kingston NV2 NVMe SSD 500GB', 'Storage', 1, 600000, 650000, 20, '1783998439_KingstonNV2NVMeSSD500GB.jpg', '', NULL, NULL, NULL, NULL),
(7, 'Deepcool PF500 500W 80 Plus', 'Power Supply', 1, 500000, 550000, 10, '1783998352_DeepcoolPF500500W80Plus.jpg', '', NULL, NULL, NULL, NULL),
(8, 'Paradox Gaming Ghost Case', 'Casing', 1, 400000, 450000, 8, '1783998296_ParadoxGamingGhostCase.jpg', '', NULL, NULL, NULL, NULL),
(9, 'ASUS Dual RTX 4060 8GB OC', 'VGA / Kartu Grafis', 0, 4500000, 4800000, 5, '1783998175_ASUSDualRTX40608GBOC.jpg', '', NULL, NULL, NULL, NULL),
(10, 'Logitech G102 Lightsync Mouse', 'Aksesoris', 0, 150000, 250000, 15, '1783998084_LogitechG102LightsyncMouse.jpg', '', NULL, NULL, NULL, NULL),
(11, 'Deepcool AK400 Air Cooler - Black', 'Cooler', 1, 280000, 350000, 10, '1784010056_DeepcoolAK400AirCoolerBlack.jpg', 'Pendingin udara CPU berperforma tinggi dengan kipas FDB sunyi.', 'AM5', NULL, NULL, NULL),
(12, 'Liquid Cooler Thermalright Frozen Prism 240 RGB - White', 'Cooler', 1, 620000, 750000, 5, '1784009979_LiquidCoolerThermalrightFrozenPrism240RGBWhite.jpg', 'Water cooling AIO 240mm dengan ARGB yang sangat dingin.', 'LGA1700', NULL, NULL, NULL),
(13, 'Tecware Flex Sleeve Cable White', 'Sleeve Cable', 0, 150000, 220000, 15, '1784009879_TecwareFlexSleeveCableWhite.jpg', 'Kabel ekstensi braided premium untuk estetika rakitan PC rapi.', NULL, NULL, NULL, NULL),
(14, 'Creative Sound Blaster Audigy FX', 'Sound Card', 0, 480000, 580000, 4, '1784009789_CreativeSoundBlasterAudigyFX.jpg', 'Kartu suara PCIe internal dengan kualitas audio bioskop 5.1.', NULL, NULL, NULL, NULL);

-- --------------------------------------------------------

--
-- Table structure for table `suppliers`
--

CREATE TABLE `suppliers` (
  `id_supplier` int(11) NOT NULL,
  `nama_supplier` varchar(100) NOT NULL,
  `kontak_person` varchar(50) DEFAULT NULL,
  `telepon` varchar(15) DEFAULT NULL,
  `alamat` text DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `suppliers`
--

INSERT INTO `suppliers` (`id_supplier`, `nama_supplier`, `kontak_person`, `telepon`, `alamat`) VALUES
(1, 'PT. Nusantara Komputindo', 'Bapak Andi', '08123456789', 'Mangga Dua Mall, Jakarta');

-- --------------------------------------------------------

--
-- Table structure for table `supply_orders`
--

CREATE TABLE `supply_orders` (
  `id_supply` int(11) NOT NULL,
  `nota_pembelian` varchar(50) NOT NULL,
  `id_supplier` int(11) NOT NULL,
  `total_bayar` int(11) NOT NULL,
  `biaya_kirim` int(11) NOT NULL DEFAULT 0,
  `biaya_lainnya` int(11) NOT NULL DEFAULT 0,
  `tanggal` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `supply_orders`
--

INSERT INTO `supply_orders` (`id_supply`, `nota_pembelian`, `id_supplier`, `total_bayar`, `biaya_kirim`, `biaya_lainnya`, `tanggal`) VALUES
(1, 'SUP-2026071309565415', 1, 5800000, 2000000, 0, '2026-07-13 07:56:54'),
(2, 'SUP-2026071309593694', 1, 6400000, 1000000, 0, '2026-07-13 07:59:36'),
(3, 'SUP-2026071310263668', 1, 2500000, 500000, 0, '2026-07-13 08:26:36');

-- --------------------------------------------------------

--
-- Table structure for table `supply_purchase_details`
--

CREATE TABLE `supply_purchase_details` (
  `id_detail` int(11) NOT NULL,
  `id_supply` int(11) NOT NULL,
  `id_produk` int(11) NOT NULL,
  `jumlah` int(11) NOT NULL,
  `harga_beli` int(11) NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `supply_purchase_details`
--

INSERT INTO `supply_purchase_details` (`id_detail`, `id_supply`, `id_produk`, `jumlah`, `harga_beli`) VALUES
(1, 1, 3, 1, 2000000),
(2, 1, 4, 1, 1800000),
(3, 2, 4, 3, 1800000),
(4, 3, 3, 1, 2000000);

-- --------------------------------------------------------

--
-- Table structure for table `users`
--

CREATE TABLE `users` (
  `id_user` int(11) NOT NULL,
  `username` varchar(50) NOT NULL,
  `email` varchar(100) DEFAULT NULL,
  `password` varchar(255) NOT NULL,
  `role` enum('Admin','Teknisi','Pelanggan') NOT NULL DEFAULT 'Pelanggan',
  `nama_lengkap` varchar(100) NOT NULL,
  `telepon` varchar(15) DEFAULT NULL,
  `alamat` text DEFAULT NULL,
  `foto_profil` varchar(255) DEFAULT 'default_avatar.jpg',
  `reset_token` varchar(64) DEFAULT NULL,
  `reset_token_expiry` datetime DEFAULT NULL,
  `verification_token` varchar(64) DEFAULT NULL,
  `is_verified` tinyint(1) NOT NULL DEFAULT 1,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `users`
--

INSERT INTO `users` (`id_user`, `username`, `email`, `password`, `role`, `nama_lengkap`, `telepon`, `alamat`, `foto_profil`, `created_at`) VALUES
(1, 'admin', 'admin@gmail.com', '$2y$10$jc/GUdCH3DnWo40XY/QBYuafbVxeT9.yFEooi1XdPpQXVBCnJmoP6', 'Admin', 'Chief Admin Core', NULL, NULL, 'default_avatar.jpg', '2026-06-29 15:01:19'),
(2, 'teknisi', 'teknisi@gmail.com', '$2y$10$8bArgzD0vJI66msLi6sVTeVBLAHJGE81B1lz7Xl8YtgGWk93X/yFi', 'Teknisi', 'Alex Rig Builder', NULL, NULL, 'default_avatar.jpg', '2026-06-29 15:01:19'),
(3, 'pembeli', 'pembeli@gmail.com', '$2y$10$w9rR.0JF3RswD4lMJqr29.LmdMh4Rf1dEOhISPA9giHLfx1nr0Bxe', 'Pelanggan', 'Budi Hartono', NULL, NULL, 'default_avatar.jpg', '2026-06-29 15:01:19'),
(4, 'syabila', 'syabilarahmawaty@gmail.com', '$2y$10$mqPBPhYfuA0wfEy1ozqbKOb4n2KpVqQu5szgN.hupvK3SgYg9pWUy', 'Pelanggan', 'Syabila Nurfitriana Rahmawaty', '082154541644', 'jl.Bunga Andong Timur no.23', 'PROFIL_4_1784045641.jpg', '2026-07-08 19:26:39'),
(5, 'imam', 'Imam@gmail.com', '$2y$10$aStNi/tRPojQjlV2V6Egy.ZlUBdlaEcBR5ec5r79ifQIg7cUr5v8S', 'Pelanggan', 'Imam Taufiqurrachman', '081232809306', 'solo', 'default_avatar.jpg', '2026-07-09 06:36:43'),
(6, 'dimas', 'Dimas@gmail.com', '$2y$10$RXZXKSr5/el3X8DO0oy3jODix6mnIWFyz1ZFL4hNkMxIe0.HGS.6a', 'Pelanggan', 'Dimas Aulia Rachman', '081232457299', 'Cikarang', 'default_avatar.jpg', '2026-07-09 06:40:48');

--
-- Indexes for dumped tables
--

--
-- Indexes for table `notifications`
--
ALTER TABLE `notifications`
  ADD PRIMARY KEY (`id_notification`),
  ADD KEY `id_user` (`id_user`);

--
-- Indexes for table `orders`
--
ALTER TABLE `orders`
  ADD PRIMARY KEY (`id_order`),
  ADD UNIQUE KEY `nota_transaksi` (`nota_transaksi`),
  ADD KEY `id_user` (`id_user`),
  ADD KEY `idx_tipe_penjualan` (`tipe_penjualan`),
  ADD KEY `idx_tanggal_transaksi` (`tanggal_transaksi`);

--
-- Indexes for table `order_details`
--
ALTER TABLE `order_details`
  ADD PRIMARY KEY (`id_detail`),
  ADD KEY `id_order` (`id_order`),
  ADD KEY `id_produk` (`id_produk`);

--
-- Indexes for table `products`
--
ALTER TABLE `products`
  ADD PRIMARY KEY (`id_produk`),
  ADD KEY `idx_kategori` (`kategori`);

--
-- Indexes for table `suppliers`
--
ALTER TABLE `suppliers`
  ADD PRIMARY KEY (`id_supplier`);

--
-- Indexes for table `supply_orders`
--
ALTER TABLE `supply_orders`
  ADD PRIMARY KEY (`id_supply`),
  ADD UNIQUE KEY `nota_pembelian` (`nota_pembelian`),
  ADD KEY `id_supplier` (`id_supplier`);

--
-- Indexes for table `supply_purchase_details`
--
ALTER TABLE `supply_purchase_details`
  ADD PRIMARY KEY (`id_detail`),
  ADD KEY `id_supply` (`id_supply`),
  ADD KEY `id_produk` (`id_produk`);

--
-- Indexes for table `users`
--
ALTER TABLE `users`
  ADD PRIMARY KEY (`id_user`),
  ADD UNIQUE KEY `username` (`username`);

--
-- AUTO_INCREMENT for dumped tables
--

--
-- AUTO_INCREMENT for table `notifications`
--
ALTER TABLE `notifications`
  MODIFY `id_notification` int(11) NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT for table `orders`
--
ALTER TABLE `orders`
  MODIFY `id_order` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=15;

--
-- AUTO_INCREMENT for table `order_details`
--
ALTER TABLE `order_details`
  MODIFY `id_detail` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=35;

--
-- AUTO_INCREMENT for table `products`
--
ALTER TABLE `products`
  MODIFY `id_produk` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=15;

--
-- AUTO_INCREMENT for table `suppliers`
--
ALTER TABLE `suppliers`
  MODIFY `id_supplier` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=2;

--
-- AUTO_INCREMENT for table `supply_orders`
--
ALTER TABLE `supply_orders`
  MODIFY `id_supply` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=4;

--
-- AUTO_INCREMENT for table `supply_purchase_details`
--
ALTER TABLE `supply_purchase_details`
  MODIFY `id_detail` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=5;

--
-- AUTO_INCREMENT for table `users`
--
ALTER TABLE `users`
  MODIFY `id_user` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=7;

--
-- Constraints for dumped tables
--

--
-- Constraints for table `notifications`
--
ALTER TABLE `notifications`
  ADD CONSTRAINT `notifications_ibfk_1` FOREIGN KEY (`id_user`) REFERENCES `users` (`id_user`) ON DELETE CASCADE;

--
-- Constraints for table `orders`
--
ALTER TABLE `orders`
  ADD CONSTRAINT `orders_ibfk_1` FOREIGN KEY (`id_user`) REFERENCES `users` (`id_user`) ON DELETE SET NULL;

--
-- Constraints for table `order_details`
--
ALTER TABLE `order_details`
  ADD CONSTRAINT `order_details_ibfk_1` FOREIGN KEY (`id_order`) REFERENCES `orders` (`id_order`) ON DELETE CASCADE,
  ADD CONSTRAINT `order_details_ibfk_2` FOREIGN KEY (`id_produk`) REFERENCES `products` (`id_produk`);

--
-- Constraints for table `supply_orders`
--
ALTER TABLE `supply_orders`
  ADD CONSTRAINT `supply_orders_ibfk_1` FOREIGN KEY (`id_supplier`) REFERENCES `suppliers` (`id_supplier`) ON DELETE CASCADE;

--
-- Constraints for table `supply_purchase_details`
--
ALTER TABLE `supply_purchase_details`
  ADD CONSTRAINT `supply_details_ibfk_1` FOREIGN KEY (`id_supply`) REFERENCES `supply_orders` (`id_supply`) ON DELETE CASCADE,
  ADD CONSTRAINT `supply_details_ibfk_2` FOREIGN KEY (`id_produk`) REFERENCES `products` (`id_produk`) ON DELETE CASCADE;
COMMIT;

/*!40101 SET CHARACTER_SET_CLIENT=@OLD_CHARACTER_SET_CLIENT */;
/*!40101 SET CHARACTER_SET_RESULTS=@OLD_CHARACTER_SET_RESULTS */;
/*!40101 SET COLLATION_CONNECTION=@OLD_COLLATION_CONNECTION */;
