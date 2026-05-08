-- Database Pantera Complete Schema
-- Version 1.0

DROP DATABASE IF EXISTS pantera;
CREATE DATABASE pantera;
USE pantera;

-- ==================== TABEL USER ====================
CREATE TABLE user (
    id_user INT PRIMARY KEY AUTO_INCREMENT,
    nama_user VARCHAR(100) NOT NULL,
    email VARCHAR(100) UNIQUE NOT NULL,
    password VARCHAR(255) NOT NULL,
    no_hp VARCHAR(15),
    alamat TEXT,
    role ENUM('customer', 'admin', 'owner') NOT NULL,
    status ENUM('aktif', 'nonaktif') DEFAULT 'aktif',
    tanggal_daftar TIMESTAMP DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- ==================== TABEL PRODUK ====================
CREATE TABLE produk (
    id_produk INT PRIMARY KEY AUTO_INCREMENT,
    nama_produk VARCHAR(100) NOT NULL,
    deskripsi TEXT,
    harga DECIMAL(10, 2) NOT NULL,
    stok INT NOT NULL,
    kategori VARCHAR(50),
    gambar VARCHAR(255),
    status ENUM('aktif', 'nonaktif') DEFAULT 'aktif',
    tanggal_dibuat TIMESTAMP DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- ==================== TABEL PESANAN ====================
CREATE TABLE pesanan (
    id_pesanan INT PRIMARY KEY AUTO_INCREMENT,
    id_user INT NOT NULL,
    tanggal_pesanan TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    total_harga DECIMAL(10, 2) NOT NULL,
    status_pesanan ENUM('pending', 'diproses', 'dikirim', 'selesai', 'dibatalkan') DEFAULT 'pending',
    alamat_pengiriman TEXT NOT NULL,
    no_resi VARCHAR(50),
    FOREIGN KEY (id_user) REFERENCES user(id_user) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- ==================== TABEL DETAIL PESANAN ====================
CREATE TABLE detail_pesanan (
    id_detail INT PRIMARY KEY AUTO_INCREMENT,
    id_pesanan INT NOT NULL,
    id_produk INT NOT NULL,
    jumlah INT NOT NULL,
    harga_satuan DECIMAL(10, 2) NOT NULL,
    subtotal DECIMAL(10, 2) NOT NULL,
    FOREIGN KEY (id_pesanan) REFERENCES pesanan(id_pesanan) ON DELETE CASCADE,
    FOREIGN KEY (id_produk) REFERENCES produk(id_produk) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- ==================== TABEL PENJUALAN ====================
CREATE TABLE penjualan (
    id_penjualan INT PRIMARY KEY AUTO_INCREMENT,
    id_pesanan INT NOT NULL,
    tanggal_penjualan TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    total_penjualan DECIMAL(10, 2) NOT NULL,
    status_penjualan ENUM('menunggu', 'dikonfirmasi', 'selesai') DEFAULT 'menunggu',
    FOREIGN KEY (id_pesanan) REFERENCES pesanan(id_pesanan) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- ==================== TABEL PEMBAYARAN ====================
CREATE TABLE pembayaran (
    id_pembayaran INT PRIMARY KEY AUTO_INCREMENT,
    id_pesanan INT NOT NULL,
    tanggal_pembayaran TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    jumlah_bayar DECIMAL(10, 2) NOT NULL,
    metode_pembayaran ENUM('transfer', 'kartu_kredit', 'e_wallet', 'cod') NOT NULL,
    status_pembayaran ENUM('pending', 'berhasil', 'gagal') DEFAULT 'pending',
    bukti_pembayaran VARCHAR(255),
    FOREIGN KEY (id_pesanan) REFERENCES pesanan(id_pesanan) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- ==================== TABEL TRANSAKSI ====================
CREATE TABLE transaksi (
    id_transaksi INT PRIMARY KEY AUTO_INCREMENT,
    id_pembayaran INT NOT NULL,
    tanggal_transaksi TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    tipe_transaksi ENUM('pemasukan', 'pengeluaran') NOT NULL,
    jumlah DECIMAL(10, 2) NOT NULL,
    deskripsi TEXT,
    FOREIGN KEY (id_pembayaran) REFERENCES pembayaran(id_pembayaran) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- ==================== TABEL ULASAN ====================
CREATE TABLE ulasan (
    id_ulasan INT PRIMARY KEY AUTO_INCREMENT,
    id_pesanan INT NOT NULL,
    id_user INT NOT NULL,
    id_produk INT NOT NULL,
    rating INT CHECK (rating >= 1 AND rating <= 5),
    komentar TEXT,
    tanggal_ulasan TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (id_pesanan) REFERENCES pesanan(id_pesanan) ON DELETE CASCADE,
    FOREIGN KEY (id_user) REFERENCES user(id_user) ON DELETE CASCADE,
    FOREIGN KEY (id_produk) REFERENCES produk(id_produk) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- ==================== INDEX ====================
CREATE INDEX idx_user_email ON user(email);
CREATE INDEX idx_pesanan_user ON pesanan(id_user);
CREATE INDEX idx_detail_pesanan ON detail_pesanan(id_pesanan);
CREATE INDEX idx_ulasan_user ON ulasan(id_user);
CREATE INDEX idx_produk_status ON produk(status);
CREATE INDEX idx_pesanan_status ON pesanan(status_pesanan);

-- ==================== DATA SAMPLE ====================
-- Admin
INSERT INTO user (nama_user, email, password, no_hp, alamat, role, status) 
VALUES ('Admin Pantera', 'admin@pantera.com', '$2y$10$YourHashedPasswordHere', '081234567890', 'Jakarta', 'admin', 'aktif');

-- Owner
INSERT INTO user (nama_user, email, password, no_hp, alamat, role, status) 
VALUES ('Owner Pantera', 'owner@pantera.com', '$2y$10$YourHashedPasswordHere', '081234567891', 'Jakarta', 'owner', 'aktif');

-- Customer Sample
INSERT INTO user (nama_user, email, password, no_hp, alamat, role, status) 
VALUES ('John Doe', 'john@example.com', '$2y$10$YourHashedPasswordHere', '081234567892', 'Bandung', 'customer', 'aktif'),
       ('Jane Doe', 'jane@example.com', '$2y$10$YourHashedPasswordHere', '081234567893', 'Surabaya', 'customer', 'aktif');

-- Produk Sample
INSERT INTO produk (nama_produk, deskripsi, harga, stok, kategori, gambar, status) 
VALUES 
('Laptop Dell XPS 13', 'Laptop ultrabook dengan performa tinggi', 15000000, 5, 'Elektronik', 'laptop.jpg', 'aktif'),
('Mouse Logitech MX Master', 'Mouse wireless dengan presisi tinggi', 750000, 20, 'Aksesori', 'mouse.jpg', 'aktif'),
('Keyboard Mechanical RGB', 'Keyboard gaming dengan RGB lighting', 1200000, 15, 'Aksesori', 'keyboard.jpg', 'aktif'),
('Monitor LG 27 inch', 'Monitor 4K dengan color accuracy', 3500000, 8, 'Elektronik', 'monitor.jpg', 'aktif'),
('USB-C Hub 7 Port', 'Hub multifungsi dengan 7 port', 450000, 30, 'Aksesori', 'hub.jpg', 'aktif');

-- Pesanan Sample
INSERT INTO pesanan (id_user, total_harga, status_pesanan, alamat_pengiriman) 
VALUES 
(3, 16200000, 'selesai', 'Jl. Merdeka No. 1, Bandung'),
(4, 2400000, 'dikirim', 'Jl. Ahmad Yani No. 2, Surabaya');

-- Detail Pesanan Sample
INSERT INTO detail_pesanan (id_pesanan, id_produk, jumlah, harga_satuan, subtotal) 
VALUES 
(1, 1, 1, 15000000, 15000000),
(1, 2, 1, 750000, 750000),
(1, 5, 2, 450000, 900000),
(2, 3, 2, 1200000, 2400000);

-- Penjualan Sample
INSERT INTO penjualan (id_pesanan, total_penjualan, status_penjualan) 
VALUES 
(1, 16200000, 'selesai'),
(2, 2400000, 'dikonfirmasi');

-- Pembayaran Sample
INSERT INTO pembayaran (id_pesanan, jumlah_bayar, metode_pembayaran, status_pembayaran) 
VALUES 
(1, 16200000, 'transfer', 'berhasil'),
(2, 2400000, 'e_wallet', 'pending');

-- Transaksi Sample
INSERT INTO transaksi (id_pembayaran, tipe_transaksi, jumlah, deskripsi) 
VALUES 
(1, 'pemasukan', 16200000, 'Pembayaran pesanan #1 dari John Doe'),
(2, 'pemasukan', 2400000, 'Pembayaran pesanan #2 dari Jane Doe');

-- Ulasan Sample
INSERT INTO ulasan (id_pesanan, id_user, id_produk, rating, komentar) 
VALUES 
(1, 3, 1, 5, 'Laptop bagus, sesuai ekspektasi!'),
(1, 3, 2, 4, 'Mouse nyaman digunakan'),
(2, 4, 3, 5, 'Keyboard mantap, RGB-nya keren!');