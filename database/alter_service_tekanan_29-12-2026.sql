-- ============================================================
-- ALTER TABLE - Penambahan kolom (29-12-2026)
-- Database: service (CodeIgniter 4 - Monitoring Service Kendaraan)
-- MySQL 5.7 / 8.x
--
-- Isi:
--   1. `service`        : deleted_at, deleted_by  (soft delete)
--   2. `tekanan_ban`    : tekanan_sebelumnya (+ per roda)
--                         (input manual, opsional)
--
-- File ini AMAN dijalankan berulang kali (memakai pemeriksaan
-- information_schema sebelum menambah kolom).
-- ============================================================
USE `service`;

-- ------------------------------------------------------------
-- 1. Soft delete pada tabel `service`
--    deleted_at : waktu data dihapus
--    deleted_by : ID user yang menghapus
--    Data aktif  = deleted_at IS NULL DAN deleted_by IS NULL
-- ------------------------------------------------------------
SET @ada := (
    SELECT COUNT(*)
      FROM information_schema.COLUMNS
     WHERE TABLE_SCHEMA = DATABASE()
       AND TABLE_NAME   = 'service'
       AND COLUMN_NAME  = 'deleted_at'
);

SET @sql = IF(@ada = 0,
    'ALTER TABLE `service`
        ADD COLUMN `deleted_at` DATETIME NULL DEFAULT NULL AFTER `updated_at`',
    'SELECT ''kolom service.deleted_at sudah ada'' AS info');
PREPARE stmt FROM @sql; EXECUTE stmt; DEALLOCATE PREPARE stmt;

SET @ada := (
    SELECT COUNT(*)
      FROM information_schema.COLUMNS
     WHERE TABLE_SCHEMA = DATABASE()
       AND TABLE_NAME   = 'service'
       AND COLUMN_NAME  = 'deleted_by'
);

SET @sql = IF(@ada = 0,
    'ALTER TABLE `service`
        ADD COLUMN `deleted_by` INT UNSIGNED NULL DEFAULT NULL AFTER `deleted_at`,
        ADD KEY `idx_service_deleted` (`deleted_at`, `deleted_by`)',
    'SELECT ''kolom service.deleted_by sudah ada'' AS info');
PREPARE stmt FROM @sql; EXECUTE stmt; DEALLOCATE PREPARE stmt;

-- ------------------------------------------------------------
-- 2. Tekanan sebelumnya pada tabel `tekanan_ban`
--    Diinput manual oleh user dan bersifat OPSIONAL (boleh kosong).
--    Disimpan PER RODA mengikuti jenis kendaraan:
--      roda 2 : tekanan_sebelumnya_depan, tekanan_sebelumnya_belakang
--      roda 4 : tekanan_sebelumnya_depan_kiri,  ..._depan_kanan,
--               tekanan_sebelumnya_belakang_kiri, ..._belakang_kanan
--    Kolom `tekanan_sebelumnya` tetap ada sebagai RATA-RATA
--    seluruh tekanan sebelumnya yang terisi.
-- ------------------------------------------------------------
SET @ada := (
    SELECT COUNT(*)
      FROM information_schema.COLUMNS
     WHERE TABLE_SCHEMA = DATABASE()
       AND TABLE_NAME   = 'tekanan_ban'
       AND COLUMN_NAME  = 'tekanan_sebelumnya'
);

SET @sql = IF(@ada = 0,
    'ALTER TABLE `tekanan_ban`
        ADD COLUMN `tekanan_sebelumnya` DECIMAL(5,1) NULL DEFAULT NULL AFTER `tekanan_belakang_kanan`',
    'SELECT ''kolom tekanan_ban.tekanan_sebelumnya sudah ada'' AS info');
PREPARE stmt FROM @sql; EXECUTE stmt; DEALLOCATE PREPARE stmt;

-- 2a. Tekanan sebelumnya per roda (6 kolom, semua NULLABLE)
SET @ada := (
    SELECT COUNT(*)
      FROM information_schema.COLUMNS
     WHERE TABLE_SCHEMA = DATABASE()
       AND TABLE_NAME   = 'tekanan_ban'
       AND COLUMN_NAME  = 'tekanan_sebelumnya_depan'
);

SET @sql = IF(@ada = 0,
    'ALTER TABLE `tekanan_ban`
        ADD COLUMN `tekanan_sebelumnya_depan`         DECIMAL(5,1) NULL DEFAULT NULL AFTER `tekanan_sebelumnya`,
        ADD COLUMN `tekanan_sebelumnya_belakang`      DECIMAL(5,1) NULL DEFAULT NULL AFTER `tekanan_sebelumnya_depan`,
        ADD COLUMN `tekanan_sebelumnya_depan_kiri`    DECIMAL(5,1) NULL DEFAULT NULL AFTER `tekanan_sebelumnya_belakang`,
        ADD COLUMN `tekanan_sebelumnya_depan_kanan`   DECIMAL(5,1) NULL DEFAULT NULL AFTER `tekanan_sebelumnya_depan_kiri`,
        ADD COLUMN `tekanan_sebelumnya_belakang_kiri` DECIMAL(5,1) NULL DEFAULT NULL AFTER `tekanan_sebelumnya_depan_kanan`,
        ADD COLUMN `tekanan_sebelumnya_belakang_kanan` DECIMAL(5,1) NULL DEFAULT NULL AFTER `tekanan_sebelumnya_belakang_kiri`',
    'SELECT ''kolom tekanan sebelumnya per roda sudah ada'' AS info');
PREPARE stmt FROM @sql; EXECUTE stmt; DEALLOCATE PREPARE stmt;
