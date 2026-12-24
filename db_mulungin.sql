CREATE DATABASE IF NOT EXISTS mulungin;
USE mulungin;

-- Tabel Akun / Users
CREATE TABLE IF NOT EXISTS users (
    id INT AUTO_INCREMENT PRIMARY KEY,
    name VARCHAR(100) NOT NULL,
    email VARCHAR(100) UNIQUE NOT NULL,
    password VARCHAR(255) NOT NULL,
    role ENUM('admin', 'user') DEFAULT 'user',
    is_active TINYINT(1) DEFAULT 1,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
);

-- Tabel Kategori Sampah
CREATE TABLE IF NOT EXISTS waste_categories (
    id INT AUTO_INCREMENT PRIMARY KEY,
    name VARCHAR(100) NOT NULL,
    price_per_kg INT NOT NULL DEFAULT 0,
    description TEXT,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
);

-- Tabel Batch Penjemputan
CREATE TABLE IF NOT EXISTS batches (
    id INT AUTO_INCREMENT PRIMARY KEY,
    name VARCHAR(100) NOT NULL,
    pickup_date DATE NOT NULL,
    status ENUM('open', 'closed', 'completed') DEFAULT 'open',
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
);

-- Tabel Booking / Pesanan
CREATE TABLE IF NOT EXISTS bookings (
    id INT AUTO_INCREMENT PRIMARY KEY,
    user_id INT,
    category_id INT,
    batch_id INT,
    weight_kg DECIMAL(5,2) NOT NULL DEFAULT 0,
    address TEXT NOT NULL,
    status ENUM('pending', 'confirmed', 'completed', 'cancelled') DEFAULT 'pending',
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE SET NULL,
    FOREIGN KEY (category_id) REFERENCES waste_categories(id) ON DELETE SET NULL,
    FOREIGN KEY (batch_id) REFERENCES batches(id) ON DELETE SET NULL
);

-- Data Awal (Admin: admin@mulungin.com | Pass: admin123)
INSERT INTO users (name, email, password, role, is_active) VALUES
('Admin Mulungin', 'admin@mulungin.com', 'admin123', 'admin', 1),
('Budi Santoso', 'budi@mail.com', 'user123', 'user', 1);

INSERT INTO waste_categories (name, price_per_kg, description) VALUES
('Plastik Botol (PET)', 3500, 'Botol air mineral bersih'),
('Kardus / Kertas', 2000, 'Kardus kering dan koran bekas'),
('Logam / Kaleng', 5000, 'Kaleng minuman dan besi ringan');

INSERT INTO batches (name, pickup_date, status) VALUES
('Batch Desember #1', '2026-12-15', 'open'),
('Batch Desember #2', '2026-12-22', 'open');

INSERT INTO bookings (user_id, category_id, batch_id, weight_kg, address, status) VALUES
(2, 1, 1, 5.50, 'Jl. Merdeka No. 10', 'pending');
