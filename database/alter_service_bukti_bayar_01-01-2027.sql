-- ============================================================
-- ALTER TABLE - Tabel baru (01-01-2027)
-- Database: service (CodeIgniter 4 - Monitoring Service Kendaraan)
-- MySQL 5.7 / 8.x
--
-- Isi:
--   1. `service_bukti_bayar` : lampiran bukti pembayaran per service
--                              (foto transfer, struk, kuitansi PDF)
--
-- File ini AMAN dijalankan berulang kali (memakai pemeriksaan
-- information_schema sebelum membuat tabel).
--
-- Catatan: file fisik disimpan di `public/uploads/bukti_pembayaran/`
-- (folder dibuat otomatis saat upload pertama).
-- ============================================================
USE `service`;

-- ------------------------------------------------------------
-- 1. Tabel `service_bukti_bayar`
--    Satu catatan service boleh punya banyak bukti pembayaran.
--    `nama_file`  : nama file tersimpan di server (unik)
--    `nama_asli`  : nama file sesuai yang diunggah user
--    `mime_type`  : jenis file (image/jpeg, application/pdf, ...)
--    `ukuran`     : ukuran file dalam byte
-- ------------------------------------------------------------
SET @ada := (
    SELECT COUNT(*)
      FROM information_schema.TABLES
     WHERE TABLE_SCHEMA = DATABASE()
       AND TABLE_NAME   = 'service_bukti_bayar'
);

SET @sql = IF(@ada = 0,
    'CREATE TABLE `service_bukti_bayar` (
        `id`          INT UNSIGNED NOT NULL AUTO_INCREMENT,
        `service_id`  INT UNSIGNED NOT NULL,
        `user_id`     INT UNSIGNED NOT NULL,
        `nama_file`   VARCHAR(255) NOT NULL,
        `nama_asli`   VARCHAR(255) DEFAULT NULL,
        `mime_type`   VARCHAR(100) DEFAULT NULL,
        `ukuran`      INT UNSIGNED NOT NULL DEFAULT 0,
        `keterangan`  VARCHAR(255) DEFAULT NULL,
        `created_at`  DATETIME DEFAULT NULL,
        `updated_at`  DATETIME DEFAULT NULL,
        PRIMARY KEY (`id`),
        KEY `idx_service_bukti_service` (`service_id`),
        KEY `idx_service_bukti_user` (`user_id`),
        CONSTRAINT `fk_service_bukti_service` FOREIGN KEY (`service_id`)
            REFERENCES `service` (`id`) ON DELETE CASCADE ON UPDATE CASCADE,
        CONSTRAINT `fk_service_bukti_user` FOREIGN KEY (`user_id`)
            REFERENCES `users` (`id`) ON DELETE CASCADE ON UPDATE CASCADE
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci',
    'SELECT ''tabel service_bukti_bayar sudah ada'' AS info');
PREPARE stmt FROM @sql; EXECUTE stmt; DEALLOCATE PREPARE stmt;
