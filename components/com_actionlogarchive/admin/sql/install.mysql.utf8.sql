CREATE TABLE IF NOT EXISTS `#__actionlogarchive_state` (
  `id` INT UNSIGNED NOT NULL DEFAULT 1,
  `last_exported_id` BIGINT UNSIGNED NOT NULL DEFAULT 0,
  `last_export_at` DATETIME NULL DEFAULT NULL,
  `last_export_count` INT UNSIGNED NOT NULL DEFAULT 0,
  `last_purged_count` INT UNSIGNED NOT NULL DEFAULT 0,
  PRIMARY KEY (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 DEFAULT COLLATE=utf8mb4_unicode_ci;

INSERT INTO `#__actionlogarchive_state` (`id`, `last_exported_id`, `last_export_at`, `last_export_count`, `last_purged_count`)
VALUES (1, 0, NULL, 0, 0)
ON DUPLICATE KEY UPDATE `id` = `id`;
