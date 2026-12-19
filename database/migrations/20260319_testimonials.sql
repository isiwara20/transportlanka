-- Public homepage testimonials / reviews
USE `transportlanka`;

CREATE TABLE IF NOT EXISTS `testimonials` (
  `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `author_name` VARCHAR(120) NOT NULL,
  `author_location` VARCHAR(120) NULL,
  `rating` TINYINT UNSIGNED NOT NULL DEFAULT 5,
  `comment` VARCHAR(600) NOT NULL,
  `is_published` TINYINT(1) NOT NULL DEFAULT 1,
  `created_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  KEY `idx_tm_pub` (`is_published`, `created_at`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

INSERT INTO `testimonials` (`author_name`, `author_location`, `rating`, `comment`, `is_published`)
SELECT * FROM (
  SELECT 'Ruwan Silva' AS author_name, 'Colombo' AS author_location, 5 AS rating,
    'Booked a Toyota Axio Hybrid from Colombo Fort for 3 days. Pricing breakdown in LKR was exact and deposit refund was smooth.' AS comment,
    1 AS is_published
  UNION ALL
  SELECT 'Ceylon Voyages & Hotels', 'Colombo 07', 5,
    'Our boutique hotel outsources all BIA airport transfers through the Agency Marketplace. Suppliers are vetted and punctual.', 1
  UNION ALL
  SELECT 'Kavitha Rajendran', 'Jaffna', 5,
    'Reserved window seats on the Colombo–Kandy express shuttle in 60 seconds and boarded directly with the QR ticket.', 1
  UNION ALL
  SELECT 'Nimesha Perera', 'Kandy', 5,
    'Chauffeur tour to Sigiriya was perfectly timed. Transparent fuel and bata charges — no surprise add-ons.', 1
  UNION ALL
  SELECT 'Daniel Wright', 'United Kingdom', 5,
    'Airport pickup at BIA was waiting with my name board. Clean SUV and professional English-speaking driver.', 1
  UNION ALL
  SELECT 'Amaya Fernando', 'Galle', 4,
    'Self-drive to Mirissa for a weekend. Easy collection in Galle and clear excess-km rates.', 1
  UNION ALL
  SELECT 'Hotel Serendib South', 'Unawatuna', 5,
    'We push guest transfers through TransportLanka daily. Settlements are clear and partners show up on time.', 1
  UNION ALL
  SELECT 'Tharindu Jayasuriya', 'Negombo', 5,
    'Long-term hybrid hire for my office commute. Monthly package saved us compared with ad-hoc rentals.', 1
) AS seed
WHERE NOT EXISTS (SELECT 1 FROM `testimonials` LIMIT 1);
