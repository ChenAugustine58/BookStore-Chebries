-- Cara pakai: buka phpMyAdmin -> menu Import -> pilih file ini -> Go
-- PERHATIAN: file ini menghapus & membuat ulang semua tabel (data lama hilang).
CREATE DATABASE IF NOT EXISTS chebries;
USE chebries;

-- Hapus tabel lama (urutan penting karena saling terhubung)
DROP TABLE IF EXISTS keluhan;
DROP TABLE IF EXISTS detail_pesanan;
DROP TABLE IF EXISTS pesanan;
DROP TABLE IF EXISTS buku;
DROP TABLE IF EXISTS kategori;
DROP TABLE IF EXISTS pengguna;
DROP TABLE IF EXISTS admin;

-- Tabel 1: akun admin (password disimpan dalam bentuk hash, bukan teks asli)
CREATE TABLE admin (
  id INT AUTO_INCREMENT PRIMARY KEY,
  username VARCHAR(50) NOT NULL UNIQUE,
  password VARCHAR(255) NOT NULL
);

-- Tabel 2: akun pelanggan
CREATE TABLE pengguna (
  id INT AUTO_INCREMENT PRIMARY KEY,
  nama VARCHAR(100) NOT NULL,
  email VARCHAR(100) NOT NULL UNIQUE,
  password VARCHAR(255) NOT NULL,
  tanggal TIMESTAMP DEFAULT CURRENT_TIMESTAMP
);

-- Tabel 3: kategori buku
CREATE TABLE kategori (
  id INT AUTO_INCREMENT PRIMARY KEY,
  nama VARCHAR(50) NOT NULL UNIQUE
);

-- Tabel 4: data buku
CREATE TABLE buku (
  id INT AUTO_INCREMENT PRIMARY KEY,
  judul VARCHAR(100) NOT NULL,
  penulis VARCHAR(100) NOT NULL,
  kategori VARCHAR(50) NOT NULL,
  harga INT NOT NULL,
  stok INT NOT NULL,
  warna VARCHAR(10) NOT NULL,        -- warna cover (dipakai kalau buku belum punya foto)
  deskripsi TEXT,
  rating DECIMAL(2,1) NOT NULL DEFAULT 0,   -- rating buku 0 - 5 (diisi admin)
  foto VARCHAR(255) DEFAULT NULL     -- nama file foto di folder foto/
);

-- Tabel 5: pesanan (1 baris = 1 kali checkout)
-- status: Menunggu -> Disetujui -> Dikirim -> Selesai   (atau Ditolak / Dibatalkan)
CREATE TABLE pesanan (
  id INT AUTO_INCREMENT PRIMARY KEY,
  pengguna_id INT NOT NULL,
  kode VARCHAR(30) NOT NULL,
  nama VARCHAR(100) NOT NULL,
  alamat VARCHAR(255) NOT NULL,
  telepon VARCHAR(20) NOT NULL DEFAULT '',
  pengiriman VARCHAR(80) NOT NULL DEFAULT '',   -- contoh: Express, 5 - 100 km
  pembayaran VARCHAR(50) NOT NULL,
  total INT NOT NULL,
  bukti VARCHAR(255) DEFAULT NULL,    -- nama file bukti transfer di folder bukti/
  status VARCHAR(20) NOT NULL DEFAULT 'Menunggu',
  resi VARCHAR(50) DEFAULT NULL,           -- nomor resi, diisi admin saat status jadi Dikirim
  alasan_batal VARCHAR(255) DEFAULT NULL,  -- alasan pembatalan dari pelanggan
  tanggal TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  FOREIGN KEY (pengguna_id) REFERENCES pengguna(id)
);

-- Tabel 6: isi pesanan (1 baris = 1 buku dalam 1 pesanan)
CREATE TABLE detail_pesanan (
  id INT AUTO_INCREMENT PRIMARY KEY,
  pesanan_id INT NOT NULL,
  buku_id INT NOT NULL,
  jumlah INT NOT NULL,
  harga INT NOT NULL,
  FOREIGN KEY (pesanan_id) REFERENCES pesanan(id),
  FOREIGN KEY (buku_id) REFERENCES buku(id)
);

-- Tabel 7: keluhan / pesan "Hubungi Admin" dari pelanggan
CREATE TABLE keluhan (
  id INT AUTO_INCREMENT PRIMARY KEY,
  pengguna_id INT NOT NULL,
  pesan TEXT NOT NULL,
  tanggal TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  FOREIGN KEY (pengguna_id) REFERENCES pengguna(id)
);

-- Data awal
-- Admin    : username admin          | password admin123
-- Pelanggan: user@chebries.com       | password user123   (akun contoh untuk mencoba)
INSERT INTO admin (username, password) VALUES
('admin', '$2y$10$N57Jb2KAuDQzjPi8yup2KuxBqK.weniuWJ8uNcmT9Ckt5sjzHMLAC');

INSERT INTO pengguna (nama, email, password) VALUES
('Pelanggan Contoh', 'user@chebries.com', '$2y$10$ZyGj361nCltR73.yUmjqIOZ38w1wJSFV6NDz9jLAAeYKsrvF9aQjK');

INSERT INTO kategori (nama) VALUES ('Fiksi'), ('Non-Fiksi');

INSERT INTO buku (judul, penulis, kategori, harga, stok, warna, deskripsi) VALUES
('Atomic Habits', 'James Clear', 'Non-Fiksi', 120000, 20, '#a9724a', 'Panduan praktis membangun kebiasaan baik secara bertahap.'),
('Laskar Pelangi', 'Andrea Hirata', 'Fiksi', 85000, 20, '#6e8d62', 'Kisah persahabatan, pendidikan, dan mimpi anak-anak Belitung.'),
('Bumi', 'Tere Liye', 'Fiksi', 75000, 18, '#4f6d8a', 'Petualangan Raib dan teman-temannya di dunia paralel.'),
('Sapiens', 'Yuval Noah Harari', 'Non-Fiksi', 150000, 10, '#8f5d32', 'Ringkasan perjalanan manusia dari masa lampau hingga modern.'),
('Rich Dad Poor Dad', 'Robert Kiyosaki', 'Non-Fiksi', 95000, 12, '#7a4b5a', 'Pengantar populer tentang cara berpikir soal uang dan aset.'),
('Berani Tidak Disukai', 'Ichiro Kishimi', 'Non-Fiksi', 90000, 14, '#5d5a7a', 'Percakapan tentang psikologi Adler dan keberanian menjalani hidup.'),
('Love Journal', 'CHEBRIES Studio', 'Fiksi', 307000, 10, '#c27a6a', 'Jurnal hangat untuk menyimpan cerita kecil dan momen berarti.');
