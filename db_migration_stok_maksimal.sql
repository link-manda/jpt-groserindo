-- Migration: Tambah kapasitas maksimal stok per barang (default 999)
ALTER TABLE barang ADD COLUMN stok_maksimal INT NOT NULL DEFAULT 999 AFTER stok;
