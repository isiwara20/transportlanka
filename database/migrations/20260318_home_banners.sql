-- Home page cinematic banners (image + video), managed via Admin Dashboard
USE `transportlanka`;

CREATE TABLE IF NOT EXISTS `home_banners` (
  `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `sort_order` INT NOT NULL DEFAULT 0,
  `is_active` TINYINT(1) NOT NULL DEFAULT 1,
  `media_type` ENUM('image','video') NOT NULL DEFAULT 'image',
  `media_path` VARCHAR(255) NOT NULL,
  `poster_path` VARCHAR(255) NULL,
  `badge` VARCHAR(160) NULL,
  `title` VARCHAR(220) NOT NULL,
  `subtitle` VARCHAR(500) NULL,
  `cta_primary_label` VARCHAR(80) NULL,
  `cta_primary_url` VARCHAR(255) NULL,
  `cta_secondary_label` VARCHAR(80) NULL,
  `cta_secondary_url` VARCHAR(255) NULL,
  `created_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `updated_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  KEY `idx_hb_active_sort` (`is_active`, `sort_order`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

INSERT INTO `home_banners`
  (`sort_order`, `is_active`, `media_type`, `media_path`, `poster_path`, `badge`, `title`, `subtitle`,
   `cta_primary_label`, `cta_primary_url`, `cta_secondary_label`, `cta_secondary_url`)
SELECT * FROM (
  SELECT 1 AS sort_order, 1 AS is_active, 'image' AS media_type,
    'assets/images/banners/banner-coast.jpg' AS media_path, NULL AS poster_path,
    'One Island. Every Journey.' AS badge,
    'Rent, Ride & Explore Sri Lanka' AS title,
    'Self-drive, chauffeur tours, airport transfers and shared seats with clear LKR pricing.' AS subtitle,
    'Self Drive' AS cta_primary_label, 'self-drive.php' AS cta_primary_url,
    'Shared Routes' AS cta_secondary_label, 'shared-routes.php' AS cta_secondary_url
  UNION ALL
  SELECT 2, 1, 'image',
    'assets/images/banners/banner-hills.jpg', NULL,
    'Upcountry chauffeur tours',
    'Travel Kandy, Ella & Galle',
    'Verified chauffeurs, fuel-aware quotes and highway transfers with no hidden surcharges.',
    'With Driver', 'with-driver.php',
    'Airport Transfers', 'airport-transfers.php'
  UNION ALL
  SELECT 3, 1, 'image',
    'assets/images/banners/banner-city.jpg', NULL,
    'TransportLanka.com',
    'Luxury Saloons & Intercity Seats',
    'Book bridal fleets, agency hires or exact seats with instant QR boarding passes.',
    'Shared Routes', 'shared-routes.php',
    'Wedding & VIP', 'wedding-vip.php'
) AS seed
WHERE NOT EXISTS (SELECT 1 FROM `home_banners` LIMIT 1);
