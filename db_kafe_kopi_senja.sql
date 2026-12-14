-- ============================================================================
-- DATABASE : db_kafe_kopi_senja
-- APLIKASI : Sistem Informasi Kedai Kafe "Kopi Senja"
-- PENYUSUN : Rifal Sani Pirmansyah (NPM: 2553025002 - PTI 25B)
-- DBMS     : MariaDB / MySQL (InnoDB, UTF8MB4, Normalisasi 3NF)
-- ============================================================================

DROP DATABASE IF EXISTS db_kafe_kopi_senja;
CREATE DATABASE db_kafe_kopi_senja
  CHARACTER SET utf8mb4
  COLLATE utf8mb4_unicode_ci;

USE db_kafe_kopi_senja;

-- 1. Tabel kategori_menu
CREATE TABLE kategori_menu (
  id_kategori INT(11) NOT NULL AUTO_INCREMENT,
  nama_kategori VARCHAR(100) NOT NULL,
  deskripsi TEXT DEFAULT NULL,
  PRIMARY KEY (id_kategori),
  UNIQUE KEY uq_nama_kategori (nama_kategori)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- 2. Tabel menu
CREATE TABLE menu (
  id_menu INT(11) NOT NULL AUTO_INCREMENT,
  kode_menu VARCHAR(20) NOT NULL,
  nama_menu VARCHAR(150) NOT NULL,
  id_kategori INT(11) NOT NULL,
  harga DECIMAL(12,2) NOT NULL DEFAULT 0.00,
  stok_harian INT(11) NOT NULL DEFAULT 0,
  status_menu ENUM('Tersedia','Habis') NOT NULL DEFAULT 'Tersedia',
  PRIMARY KEY (id_menu),
  UNIQUE KEY uq_kode_menu (kode_menu),
  KEY idx_menu_kategori (id_kategori),
  CONSTRAINT fk_menu_kategori
    FOREIGN KEY (id_kategori) REFERENCES kategori_menu (id_kategori)
    ON UPDATE CASCADE ON DELETE RESTRICT
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- 3. Tabel pelanggan
CREATE TABLE pelanggan (
  id_pelanggan INT(11) NOT NULL AUTO_INCREMENT,
  kode_pelanggan VARCHAR(20) NOT NULL,
  nama_pelanggan VARCHAR(120) NOT NULL,
  no_hp VARCHAR(20) NOT NULL,
  email VARCHAR(120) DEFAULT NULL,
  poin_member INT(11) NOT NULL DEFAULT 0,
  tanggal_daftar DATE NOT NULL,
  PRIMARY KEY (id_pelanggan),
  UNIQUE KEY uq_kode_pelanggan (kode_pelanggan)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- 4. Tabel pegawai
CREATE TABLE pegawai (
  id_pegawai INT(11) NOT NULL AUTO_INCREMENT,
  nama_pegawai VARCHAR(120) NOT NULL,
  username VARCHAR(50) NOT NULL,
  password VARCHAR(255) NOT NULL,
  jabatan ENUM('Manajer','Barista','Kasir','Waiter') NOT NULL DEFAULT 'Kasir',
  PRIMARY KEY (id_pegawai),
  UNIQUE KEY uq_username_pegawai (username)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- 5. Tabel pesanan
CREATE TABLE pesanan (
  id_pesanan INT(11) NOT NULL AUTO_INCREMENT,
  no_nota VARCHAR(30) NOT NULL,
  waktu_pesan DATETIME NOT NULL,
  id_pelanggan INT(11) NOT NULL,
  id_pegawai INT(11) NOT NULL,
  tipe_pesanan ENUM('Dine In','Takeaway','Delivery') NOT NULL DEFAULT 'Dine In',
  no_meja VARCHAR(15) DEFAULT NULL,
  metode_bayar ENUM('Tunai','QRIS','Debit','E-Wallet') NOT NULL DEFAULT 'QRIS',
  status_pesanan ENUM('Menunggu','Diproses','Selesai','Dibatalkan') NOT NULL DEFAULT 'Menunggu',
  PRIMARY KEY (id_pesanan),
  UNIQUE KEY uq_no_nota (no_nota),
  KEY idx_pesanan_pelanggan (id_pelanggan),
  KEY idx_pesanan_pegawai (id_pegawai),
  CONSTRAINT fk_pesanan_pelanggan
    FOREIGN KEY (id_pelanggan) REFERENCES pelanggan (id_pelanggan)
    ON UPDATE CASCADE ON DELETE RESTRICT,
  CONSTRAINT fk_pesanan_pegawai
    FOREIGN KEY (id_pegawai) REFERENCES pegawai (id_pegawai)
    ON UPDATE CASCADE ON DELETE RESTRICT
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- 6. Tabel detail_pesanan
CREATE TABLE detail_pesanan (
  id_detail INT(11) NOT NULL AUTO_INCREMENT,
  id_pesanan INT(11) NOT NULL,
  id_menu INT(11) NOT NULL,
  jumlah INT(11) NOT NULL DEFAULT 1,
  harga_satuan DECIMAL(12,2) NOT NULL DEFAULT 0.00,
  subtotal DECIMAL(12,2) NOT NULL DEFAULT 0.00,
  PRIMARY KEY (id_detail),
  KEY idx_detail_pesanan (id_pesanan),
  KEY idx_detail_menu (id_menu),
  CONSTRAINT fk_detail_pesanan
    FOREIGN KEY (id_pesanan) REFERENCES pesanan (id_pesanan)
    ON UPDATE CASCADE ON DELETE CASCADE,
  CONSTRAINT fk_detail_menu
    FOREIGN KEY (id_menu) REFERENCES menu (id_menu)
    ON UPDATE CASCADE ON DELETE RESTRICT
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Contoh DDL ALTER TABLE (menambah kolom catatan & indeks waktu_pesan)
ALTER TABLE pesanan
  ADD COLUMN catatan VARCHAR(255) DEFAULT NULL AFTER status_pesanan,
  ADD INDEX idx_waktu_pesan (waktu_pesan);

-- ============================================================================
-- DATA AWAL (SEED DATA) - MINIMAL 10 DATA PER TABEL
-- ============================================================================

INSERT INTO kategori_menu (nama_kategori, deskripsi) VALUES
('Espresso Based', 'Minuman kopi berbasis ekstraksi espresso dengan susu atau air panas'),
('Manual Brew', 'Seduhan kopi single origin metode V60, Japanese Iced, dan AeroPress'),
('Non-Coffee Latte', 'Minuman berbasis matcha, cokelat, taro, dan red velvet'),
('Artisan Tea', 'Teh daun pilihan dan racikan teh buah segar'),
('Signature Mocktail', 'Minuman dingin khas Kopi Senja berbahan sirup botani dan soda'),
('Frappe & Blended', 'Minuman dingin bertekstur lembut dengan tambahan es krim atau krim kocok'),
('Pastry & Bakery', 'Croissant, danish, dan kue panggang harian'),
('Main Course', 'Hidangan utama hangat seperti rice bowl dan pasta'),
('Light Bites', 'Camilan ringan pendamping kopi seperti kentang goreng dan mix platter'),
('Seasonal Menu', 'Menu edisi terbatas musiman khas kedai');

INSERT INTO menu (kode_menu, nama_menu, id_kategori, harga, stok_harian, status_menu) VALUES
('MNU-001', 'Kopi Susu Gula Aren Senja', 1, 22000.00, 45, 'Tersedia'),
('MNU-002', 'Iced Caffe Latte', 1, 25000.00, 35, 'Tersedia'),
('MNU-003', 'Caramel Macchiato', 1, 28000.00, 25, 'Tersedia'),
('MNU-004', 'V60 Gayo Wine', 2, 26000.00, 18, 'Tersedia'),
('MNU-005', 'Matcha Ceremonial Latte', 3, 27000.00, 30, 'Tersedia'),
('MNU-006', 'Belgian Dark Chocolate', 3, 26000.00, 22, 'Tersedia'),
('MNU-007', 'Lychee Iced Tea', 4, 20000.00, 40, 'Tersedia'),
('MNU-008', 'Senja Citrus Espresso', 5, 29000.00, 15, 'Tersedia'),
('MNU-009', 'Butter Croissant', 7, 24000.00, 12, 'Tersedia'),
('MNU-010', 'Chicken Teriyaki Rice Bowl', 8, 36000.00, 16, 'Tersedia'),
('MNU-011', 'Truffle French Fries', 9, 23000.00, 20, 'Tersedia'),
('MNU-012', 'Cookies & Cream Frappe', 6, 30000.00, 4, 'Tersedia');

INSERT INTO pelanggan (kode_pelanggan, nama_pelanggan, no_hp, email, poin_member, tanggal_daftar) VALUES
('CST-001', 'Nadia Kusuma', '081271001101', 'nadia.kusuma@mail.com', 145, '2026-08-12'),
('CST-002', 'Rama Pratama', '081271001102', 'rama.pratama@mail.com', 120, '2026-08-25'),
('CST-003', 'Tiara Anggraini', '081271001103', 'tiara.anggraini@mail.com', 95, '2026-09-04'),
('CST-004', 'Bagas Saputra', '081271001104', 'bagas.saputra@mail.com', 110, '2026-09-18'),
('CST-005', 'Alya Rahmawati', '081271001105', 'alya.rahma@mail.com', 80, '2026-10-02'),
('CST-006', 'Kevin Setiawan', '081271001106', 'kevin.setiawan@mail.com', 65, '2026-10-15'),
('CST-007', 'Salsa Azzahra', '081271001107', 'salsa.azzahra@mail.com', 130, '2026-10-29'),
('CST-008', 'Dimas Mahendra', '081271001108', 'dimas.mahendra@mail.com', 55, '2026-11-05'),
('CST-009', 'Putri Wulandari', '081271001109', 'putri.wulan@mail.com', 90, '2026-11-12'),
('CST-010', 'Fajar Hidayat', '081271001110', 'fajar.hidayat@mail.com', 40, '2026-11-20');

INSERT INTO pegawai (nama_pegawai, username, password, jabatan) VALUES
('Rifal Sani', 'rifal.mgr', '$2y$10$dummyhashmanajer01', 'Manajer'),
('Dina Kartika', 'dina.kasir', '$2y$10$dummyhashkasir02', 'Kasir'),
('Arif Wibowo', 'arif.barista', '$2y$10$dummyhashbarista03', 'Barista'),
('Nisa Amalia', 'nisa.kasir', '$2y$10$dummyhashkasir04', 'Kasir'),
('Gilang Permana', 'gilang.barista', '$2y$10$dummyhashbarista05', 'Barista'),
('Larasati Dewi', 'laras.waiter', '$2y$10$dummyhashwaiter06', 'Waiter'),
('Rendi Kurniawan', 'rendi.barista', '$2y$10$dummyhashbarista07', 'Barista'),
('Mita Oktavia', 'mita.kasir', '$2y$10$dummyhashkasir08', 'Kasir'),
('Yoga Prasetyo', 'yoga.waiter', '$2y$10$dummyhashwaiter09', 'Waiter'),
('Bella Safitri', 'bella.waiter', '$2y$10$dummyhashwaiter10', 'Waiter');

INSERT INTO pesanan (no_nota, waktu_pesan, id_pelanggan, id_pegawai, tipe_pesanan, no_meja, metode_bayar, status_pesanan, catatan) VALUES
('KS-202611-001', '2026-11-18 09:30:00', 1, 2, 'Dine In', 'Meja 02', 'QRIS', 'Selesai', 'Less sugar untuk kopi susu'),
('KS-202611-002', '2026-11-21 14:15:00', 2, 4, 'Dine In', 'Meja 05', 'Debit', 'Selesai', 'Croissant dihangatkan'),
('KS-202611-003', '2026-11-24 16:40:00', 3, 2, 'Takeaway', NULL, 'QRIS', 'Selesai', 'Es dipisah'),
('KS-202611-004', '2026-11-27 19:05:00', 4, 8, 'Dine In', 'Meja 08', 'E-Wallet', 'Selesai', 'Tambahan saus sambal'),
('KS-202611-005', '2026-11-30 11:20:00', 5, 4, 'Delivery', NULL, 'QRIS', 'Selesai', 'Kirim ke gedung sebelah'),
('KS-202612-001', '2026-12-02 10:10:00', 1, 2, 'Dine In', 'Meja 01', 'QRIS', 'Selesai', 'Oat milk normal ice'),
('KS-202612-002', '2026-12-05 15:30:00', 6, 8, 'Takeaway', NULL, 'Tunai', 'Selesai', 'Tanpa sedotan plastik'),
('KS-202612-003', '2026-12-08 17:45:00', 7, 4, 'Dine In', 'Meja 04', 'Debit', 'Selesai', 'Extra shot untuk latte'),
('KS-202612-004', '2026-12-10 13:00:00', 2, 2, 'Dine In', 'Meja 03', 'QRIS', 'Selesai', 'Makan siang berdua'),
('KS-202612-005', '2026-12-12 16:20:00', 8, 8, 'Dine In', 'Meja 06', 'E-Wallet', 'Diproses', 'Sedang diseduh barista'),
('KS-202612-006', '2026-12-13 18:10:00', 9, 4, 'Takeaway', NULL, 'Tunai', 'Diproses', 'Menunggu croissant matang'),
('KS-202612-007', '2026-12-14 10:05:00', 10, 2, 'Dine In', 'Meja 07', 'QRIS', 'Menunggu', 'Baru masuk antrean bar');

INSERT INTO detail_pesanan (id_pesanan, id_menu, jumlah, harga_satuan, subtotal) VALUES
(1, 1, 2, 22000.00, 44000.00),
(1, 9, 1, 24000.00, 24000.00),
(2, 3, 2, 28000.00, 56000.00),
(2, 10, 1, 36000.00, 36000.00),
(3, 5, 2, 27000.00, 54000.00),
(3, 11, 1, 23000.00, 23000.00),
(4, 2, 2, 25000.00, 50000.00),
(4, 10, 2, 36000.00, 72000.00),
(5, 1, 3, 22000.00, 66000.00),
(5, 7, 1, 20000.00, 20000.00),
(6, 4, 2, 26000.00, 52000.00),
(6, 9, 2, 24000.00, 48000.00),
(7, 6, 2, 26000.00, 52000.00),
(7, 11, 1, 23000.00, 23000.00),
(8, 8, 2, 29000.00, 58000.00),
(8, 12, 2, 30000.00, 60000.00),
(9, 2, 2, 25000.00, 50000.00),
(9, 10, 1, 36000.00, 36000.00),
(10, 5, 1, 27000.00, 27000.00),
(10, 11, 2, 23000.00, 46000.00),
(11, 1, 2, 22000.00, 44000.00),
(11, 9, 1, 24000.00, 24000.00),
(12, 3, 1, 28000.00, 28000.00),
(12, 12, 1, 30000.00, 30000.00);