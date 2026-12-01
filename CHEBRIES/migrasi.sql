-- Pakai file ini kalau database LAMA kamu mau dipertahankan (data tidak hilang).
-- phpMyAdmin -> pilih database chebries -> tab SQL -> tempel isi file ini -> Go
-- (XAMPP memakai MariaDB, jadi "IF NOT EXISTS" aman dipakai)
USE chebries;
ALTER TABLE pesanan ADD COLUMN IF NOT EXISTS telepon VARCHAR(20) NOT NULL DEFAULT '' AFTER alamat;
ALTER TABLE pesanan ADD COLUMN IF NOT EXISTS pengiriman VARCHAR(80) NOT NULL DEFAULT '' AFTER telepon;
ALTER TABLE pesanan ADD COLUMN IF NOT EXISTS resi VARCHAR(50) DEFAULT NULL;
ALTER TABLE pesanan ADD COLUMN IF NOT EXISTS alasan_batal VARCHAR(255) DEFAULT NULL;
