-- ============================================================
-- Migrasi: tambah kolom jenis_kendaraan pada tabel sparepart
-- Jalankan sekali saja (lokal & hosting):
--   mysql -u <user> -p <database> < database/migrate_sparepart_jenis_kendaraan.sql
-- ============================================================

ALTER TABLE `sparepart`
  ADD COLUMN `jenis_kendaraan` ENUM('roda2','roda4','semua') NOT NULL DEFAULT 'semua'
  AFTER `nama`;
