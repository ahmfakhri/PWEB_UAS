-- Database: db_mulungin
CREATE DATABASE IF NOT EXISTS `db_mulungin` DEFAULT CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
USE `db_mulungin`;

SET FOREIGN_KEY_CHECKS = 0;
DROP TABLE IF EXISTS `bookings`;
DROP TABLE IF EXISTS `batches`;
DROP TABLE IF EXISTS `waste_categories`;
DROP TABLE IF EXISTS `users`;
SET FOREIGN_KEY_CHECKS = 1;

-- 1. Tabel Akun Pengguna (Admin, Pelanggan, Pengepul)
CREATE TABLE `users` (
    `id` INT AUTO_INCREMENT PRIMARY KEY,
    `name` VARCHAR(100) NOT NULL,
    `email` VARCHAR(100) NOT NULL UNIQUE,
    `phone` VARCHAR(25) DEFAULT '-',
    `address` TEXT,
    `password` VARCHAR(255) NOT NULL,
    `role` ENUM('admin', 'customer', 'collector') NOT NULL DEFAULT 'customer',
    `is_active` TINYINT(1) NOT NULL DEFAULT 1,
    `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB;

-- 2. Tabel Katalog Harga / Kategori Sampah
CREATE TABLE `waste_categories` (
    `id` INT AUTO_INCREMENT PRIMARY KEY,
    `name` VARCHAR(100) NOT NULL,
    `price_per_kg` INT NOT NULL DEFAULT 0,
    `unit` VARCHAR(20) NOT NULL DEFAULT 'kg',
    `description` TEXT,
    `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB;

-- 3. Tabel Batch Penjemputan
CREATE TABLE `batches` (
    `id` INT AUTO_INCREMENT PRIMARY KEY,
    `batch_code` VARCHAR(40) NOT NULL UNIQUE,
    `name` VARCHAR(100) NOT NULL,
    `collector_id` INT DEFAULT NULL,
    `pickup_date` DATE NOT NULL,
    `status` ENUM('open', 'on_progress', 'completed') NOT NULL DEFAULT 'open',
    `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (`collector_id`) REFERENCES `users`(`id`) ON DELETE SET NULL
) ENGINE=InnoDB;

-- 4. Tabel Pemesanan / Booking
CREATE TABLE `bookings` (
    `id` INT AUTO_INCREMENT PRIMARY KEY,
    `booking_code` VARCHAR(40) NOT NULL UNIQUE,
    `user_id` INT DEFAULT NULL,
    `category_id` INT DEFAULT NULL,
    `batch_id` INT DEFAULT NULL,
    `estimated_weight` DECIMAL(6,2) NOT NULL DEFAULT 0.00,
    `actual_weight` DECIMAL(6,2) DEFAULT NULL,
    `final_price` INT DEFAULT NULL,
    `address` TEXT NOT NULL,
    `latitude` DECIMAL(10,7) NOT NULL,
    `longitude` DECIMAL(10,7) NOT NULL,
    `notes` TEXT,
    `status` ENUM('pending', 'assigned', 'completed', 'cancelled') NOT NULL DEFAULT 'pending',
    `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (`user_id`) REFERENCES `users`(`id`) ON DELETE SET NULL,
    FOREIGN KEY (`category_id`) REFERENCES `waste_categories`(`id`) ON DELETE SET NULL,
    FOREIGN KEY (`batch_id`) REFERENCES `batches`(`id`) ON DELETE SET NULL
) ENGINE=InnoDB;

-- ============================================================================
-- DATA DUMMY REALISTIS (Komplek Perumahan Sidanegara & Tritih, Cilacap Tengah)
-- ============================================================================

-- Login Admin -> Email: admin@mulungin.com | Password: admin123
INSERT INTO `users` (`id`, `name`, `email`, `phone`, `address`, `password`, `role`, `is_active`) VALUES
(1, 'Super Admin MULUNGIN', 'admin@mulungin.com', '081122334455', 'Kantor Operasional Mulungin, Cilacap Tengah', 'admin123', 'admin', 1),
(2, 'Ahmad (Customer)', 'ahmad.user@gmail.com', '089612345678', 'Jl. Flamboyan Blok A No. 4, Komplek Griya Sidanegara', 'user123', 'customer', 1),
(3, 'Siti Rahmawati', 'siti.rahma@gmail.com', '081234567891', 'Jl. Flamboyan Blok B No. 12, Komplek Griya Sidanegara', 'user123', 'customer', 1),
(4, 'Rudi Hartono', 'rudi.hartono@gmail.com', '085298765432', 'Jl. Mekar Wangi Blok C No. 8, Komplek Griya Sidanegara', 'user123', 'customer', 1),
(5, 'Dewi Lestari', 'dewi.lestari@gmail.com', '087711223344', 'Jl. Cempaka Blok D No. 15, Komplek Griya Sidanegara', 'user123', 'customer', 1),
(6, 'Hendra Wijaya', 'hendra.w@gmail.com', '081355667788', 'Jl. Gatot Subroto No. 45, Cilacap Tengah', 'user123', 'customer', 1),
(7, 'Pak Budi (Collector)', 'budi.collector@gmail.com', '085712345678', 'Pos Pengepul Cilacap Tengah', 'collector123', 'collector', 1),
(8, 'Pak Slamet (Collector)', 'collector@mulungin.com', '082212345678', 'Pos Pengepul Tritih Lor', 'collector123', 'collector', 1);

INSERT INTO `waste_categories` (`id`, `name`, `price_per_kg`, `unit`, `description`) VALUES
(1, 'Plastik PET (Botol Bening)', 3500, 'kg', 'Botol air mineral bersih, tanpa tutup dan label'),
(2, 'Kardus / Kertas Bekas', 2200, 'kg', 'Kardus kering, buku bekas, dan koran terikat rapi'),
(3, 'Besi & Logam', 5500, 'kg', 'Besi tua, kaleng minuman, dan aluminium ringan'),
(4, 'Elektronik Bekas (E-Waste)', 7500, 'kg', 'Kabel tembaga, charger rusak, perangkat kecil');

INSERT INTO `batches` (`id`, `batch_code`, `name`, `collector_id`, `pickup_date`, `status`) VALUES
(1, 'BATCH-20261212-001', 'Rute Komplek Griya Sidanegara (Putaran Pagi)', 7, '2026-12-12', 'on_progress'),
(2, 'BATCH-20261213-002', 'Rute Komplek Tritih Lor (Putaran Siang)', 8, '2026-12-13', 'open');

-- Batch 1: 5 titik memutar satu komplek perumahan (jarak ~180m - 260m antar titik)
INSERT INTO `bookings` (`booking_code`, `user_id`, `category_id`, `batch_id`, `estimated_weight`, `actual_weight`, `final_price`, `address`, `latitude`, `longitude`, `notes`, `status`, `created_at`) VALUES
('BK-20261212-A101', 2, 1, 1, 3.50, 3.60, 12600, 'Jl. Flamboyan Blok A No. 4 (Gerbang Utara Komplek)', -7.7168000, 109.0142000, '2 karung botol air mineral di teras depan', 'assigned', '2026-12-12 08:10:00'),
('BK-20261212-B204', 3, 2, 1, 5.00, NULL, NULL, 'Jl. Flamboyan Blok B No. 12 (Dekat Pos Ronda Timur)', -7.7164500, 109.0161000, 'Kardus paket sudah dilipat dan diikat', 'assigned', '2026-12-12 08:25:00'),
('BK-20261212-C309', 4, 3, 1, 2.50, NULL, NULL, 'Jl. Mekar Wangi Blok C No. 8 (Sebelah Masjid Komplek)', -7.7179000, 109.0166500, 'Besi bekas rak dan kaleng biskuit', 'assigned', '2026-12-12 08:40:00'),
('BK-20261212-D412', 5, 2, 1, 4.00, NULL, NULL, 'Jl. Cempaka Blok D No. 15 (Samping Taman Bermain)', -7.7191500, 109.0155000, 'Koran lama dan majalah 2 ikat', 'assigned', '2026-12-12 08:55:00'),
('BK-20261212-E518', 6, 1, 1, 3.00, NULL, NULL, 'Jl. Gatot Subroto No. 45 (Depan Gerbang Selatan)', -7.7185500, 109.0137000, 'Botol plastik bersih, titip di satpam jika keluar', 'assigned', '2026-12-12 09:15:00'),

-- Batch 2: 3 titik memutar satu blok di Komplek Tritih Lor
('BK-20261213-T101', 2, 3, 2, 4.50, NULL, NULL, 'Perum Tritih Asri Blok A No. 2, Tritih Lor', -7.6975000, 109.0252000, 'Kaleng bekas dan kawat jemuran', 'assigned', '2026-12-12 10:05:00'),
('BK-20261213-T202', 4, 4, 2, 1.50, NULL, NULL, 'Perum Tritih Asri Blok B No. 9, Tritih Lor', -7.6968500, 109.0267500, 'Kabel bekas dan kipas rusak', 'assigned', '2026-12-12 10:20:00'),
('BK-20261213-T303', 5, 2, 2, 6.00, NULL, NULL, 'Perum Tritih Asri Blok C No. 6, Tritih Lor', -7.6982000, 109.0272000, 'Kardus pindahan rumah', 'assigned', '2026-12-12 10:45:00'),

-- Booking Baru (Menunggu / belum masuk batch)
('BK-20261212-TMO9', 6, 1, NULL, 3.50, NULL, NULL, 'Jl. Gatot Subroto No. 48, Cilacap Tengah', -7.7189000, 109.0132000, 'Plastik botol campur gelas plastik', 'pending', '2026-12-12 11:30:00');
