-- Public vehicle page reviews (guest-friendly; admin can delete)
CREATE TABLE IF NOT EXISTS `vehicle_reviews` (
  `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `vehicle_id` BIGINT UNSIGNED NOT NULL,
  `author_name` VARCHAR(120) NOT NULL,
  `author_location` VARCHAR(120) NULL,
  `rating` TINYINT UNSIGNED NOT NULL DEFAULT 5,
  `comment` VARCHAR(600) NOT NULL,
  `is_published` TINYINT(1) NOT NULL DEFAULT 1,
  `created_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  KEY `idx_vr_vehicle` (`vehicle_id`, `is_published`, `created_at`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
