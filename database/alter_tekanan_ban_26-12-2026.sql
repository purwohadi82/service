DROP TABLE IF EXISTS `tekanan_ban`;

CREATE TABLE `tekanan_ban` (
  `id`           INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `user_id`      INT UNSIGNED NOT NULL,
  `kendaraan_id` INT UNSIGNED NOT NULL,
  `tanggal`      DATE NOT NULL,
  `tekanan`      DECIMAL(5,1) NOT NULL DEFAULT 0,
  `tekanan_depan`         DECIMAL(5,1) DEFAULT NULL,
  `tekanan_belakang`      DECIMAL(5,1) DEFAULT NULL,
  `tekanan_depan_kiri`    DECIMAL(5,1) DEFAULT NULL,
  `tekanan_depan_kanan`   DECIMAL(5,1) DEFAULT NULL,
  `tekanan_belakang_kiri` DECIMAL(5,1) DEFAULT NULL,
  `tekanan_belakang_kanan` DECIMAL(5,1) DEFAULT NULL,
  `keterangan`   TEXT,
  `created_at`   DATETIME DEFAULT NULL,
  `updated_at`   DATETIME DEFAULT NULL,
  PRIMARY KEY (`id`),
  KEY `idx_tekanan_ban_user` (`user_id`),
  KEY `idx_tekanan_ban_kendaraan` (`kendaraan_id`),
  CONSTRAINT `fk_tekanan_ban_user` FOREIGN KEY (`user_id`)
    REFERENCES `users` (`id`) ON DELETE CASCADE ON UPDATE CASCADE,
  CONSTRAINT `fk_tekanan_ban_kendaraan` FOREIGN KEY (`kendaraan_id`)
    REFERENCES `kendaraan` (`id`) ON DELETE CASCADE ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;