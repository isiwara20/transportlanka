-- ============================================================================
-- TransportLanka.com - Complete MySQL / MariaDB Schema & Seed Data
-- Tagline: One Island. Every Journey.
-- Timezone: Asia/Colombo (+05:30) | Default Currency: LKR
-- Compatible with MySQL 8.0+ / MariaDB 10.4+ (XAMPP / phpMyAdmin)
-- ============================================================================

SET SQL_MODE = "NO_AUTO_VALUE_ON_ZERO";
SET time_zone = "+05:30";
SET NAMES utf8mb4;
SET FOREIGN_KEY_CHECKS = 0;

CREATE DATABASE IF NOT EXISTS `transportlanka`
  CHARACTER SET utf8mb4
  COLLATE utf8mb4_unicode_ci;
USE `transportlanka`;

-- ============================================================================
-- MODULE 1: IDENTITY, AUTHENTICATION & RBAC
-- ============================================================================

DROP TABLE IF EXISTS `rate_limits`;
DROP TABLE IF EXISTS `loyalty_transactions`;
DROP TABLE IF EXISTS `support_messages`;
DROP TABLE IF EXISTS `support_tickets`;
DROP TABLE IF EXISTS `notifications`;
DROP TABLE IF EXISTS `audit_events`;
DROP TABLE IF EXISTS `home_banners`;
DROP TABLE IF EXISTS `cms_pages`;
DROP TABLE IF EXISTS `translations`;
DROP TABLE IF EXISTS `system_settings`;

DROP TABLE IF EXISTS `disputes`;
DROP TABLE IF EXISTS `payouts`;
DROP TABLE IF EXISTS `refunds`;
DROP TABLE IF EXISTS `credit_notes`;
DROP TABLE IF EXISTS `receipts`;
DROP TABLE IF EXISTS `invoices`;
DROP TABLE IF EXISTS `ledger_entries`;
DROP TABLE IF EXISTS `ledger_accounts`;
DROP TABLE IF EXISTS `payment_events`;
DROP TABLE IF EXISTS `payment_intents`;

DROP TABLE IF EXISTS `boarding_events`;
DROP TABLE IF EXISTS `tickets`;
DROP TABLE IF EXISTS `passenger_bookings`;
DROP TABLE IF EXISTS `seat_inventory`;
DROP TABLE IF EXISTS `route_stops`;
DROP TABLE IF EXISTS `route_trips`;
DROP TABLE IF EXISTS `commission_versions`;
DROP TABLE IF EXISTS `job_claims`;
DROP TABLE IF EXISTS `agency_jobs`;

DROP TABLE IF EXISTS `reviews`;
DROP TABLE IF EXISTS `replacements`;
DROP TABLE IF EXISTS `incidents`;
DROP TABLE IF EXISTS `handovers`;
DROP TABLE IF EXISTS `rental_agreements`;
DROP TABLE IF EXISTS `assignments`;
DROP TABLE IF EXISTS `bookings`;
DROP TABLE IF EXISTS `quote_versions`;
DROP TABLE IF EXISTS `inquiries`;
DROP TABLE IF EXISTS `inventory_holds`;
DROP TABLE IF EXISTS `search_requests`;

DROP TABLE IF EXISTS `promotions`;
DROP TABLE IF EXISTS `extras`;
DROP TABLE IF EXISTS `package_rules`;
DROP TABLE IF EXISTS `rate_versions`;
DROP TABLE IF EXISTS `salary_rules`;
DROP TABLE IF EXISTS `fuel_prices`;
DROP TABLE IF EXISTS `driver_shifts`;
DROP TABLE IF EXISTS `availability_blocks`;
DROP TABLE IF EXISTS `vehicle_documents`;
DROP TABLE IF EXISTS `vehicle_features`;
DROP TABLE IF EXISTS `vehicles`;
DROP TABLE IF EXISTS `vehicle_categories`;

DROP TABLE IF EXISTS `bank_accounts`;
DROP TABLE IF EXISTS `consent_records`;
DROP TABLE IF EXISTS `verification_cases`;
DROP TABLE IF EXISTS `documents`;
DROP TABLE IF EXISTS `organization_members`;
DROP TABLE IF EXISTS `corporate_profiles`;
DROP TABLE IF EXISTS `driver_profiles`;
DROP TABLE IF EXISTS `agency_profiles`;
DROP TABLE IF EXISTS `supplier_profiles`;
DROP TABLE IF EXISTS `customer_profiles`;
DROP TABLE IF EXISTS `user_roles`;
DROP TABLE IF EXISTS `role_permissions`;
DROP TABLE IF EXISTS `permissions`;
DROP TABLE IF EXISTS `roles`;
DROP TABLE IF EXISTS `users`;

CREATE TABLE `users` (
  `id` BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
  `uuid` CHAR(36) NOT NULL,
  `full_name` VARCHAR(150) NOT NULL,
  `email` VARCHAR(190) NOT NULL,
  `phone` VARCHAR(30) NOT NULL,
  `password_hash` VARCHAR(255) NOT NULL,
  `preferred_lang` ENUM('en','si','ta') NOT NULL DEFAULT 'en',
  `email_verified_at` DATETIME NULL,
  `phone_verified_at` DATETIME NULL,
  `otp_code_hash` VARCHAR(255) NULL,
  `otp_expires_at` DATETIME NULL,
  `mfa_enabled` TINYINT(1) NOT NULL DEFAULT 0,
  `mfa_secret` VARCHAR(64) NULL,
  `status` ENUM('pending','active','suspended','banned') NOT NULL DEFAULT 'active',
  `avatar_path` VARCHAR(255) NULL,
  `last_login_at` DATETIME NULL,
  `last_login_ip` VARCHAR(45) NULL,
  `created_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `updated_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uk_users_uuid` (`uuid`),
  UNIQUE KEY `uk_users_email` (`email`),
  KEY `idx_users_phone` (`phone`),
  KEY `idx_users_status` (`status`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE `roles` (
  `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `slug` VARCHAR(60) NOT NULL,
  `name` VARCHAR(100) NOT NULL,
  `category` ENUM('public','partner','internal') NOT NULL DEFAULT 'public',
  `description` VARCHAR(255) NULL,
  `created_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uk_roles_slug` (`slug`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE `permissions` (
  `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `slug` VARCHAR(100) NOT NULL,
  `name` VARCHAR(150) NOT NULL,
  `module` VARCHAR(60) NOT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uk_permissions_slug` (`slug`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE `role_permissions` (
  `role_id` INT UNSIGNED NOT NULL,
  `permission_id` INT UNSIGNED NOT NULL,
  PRIMARY KEY (`role_id`,`permission_id`),
  CONSTRAINT `fk_rp_role` FOREIGN KEY (`role_id`) REFERENCES `roles` (`id`) ON DELETE CASCADE,
  CONSTRAINT `fk_rp_perm` FOREIGN KEY (`permission_id`) REFERENCES `permissions` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE `user_roles` (
  `user_id` BIGINT UNSIGNED NOT NULL,
  `role_id` INT UNSIGNED NOT NULL,
  `assigned_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`user_id`,`role_id`),
  CONSTRAINT `fk_ur_user` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE CASCADE,
  CONSTRAINT `fk_ur_role` FOREIGN KEY (`role_id`) REFERENCES `roles` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE `customer_profiles` (
  `id` BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
  `user_id` BIGINT UNSIGNED NOT NULL,
  `nic_or_passport` VARCHAR(40) NULL,
  `driving_licence_no` VARCHAR(40) NULL,
  `licence_expiry` DATE NULL,
  `nationality` VARCHAR(80) NOT NULL DEFAULT 'Sri Lankan',
  `address_line` VARCHAR(255) NULL,
  `city` VARCHAR(100) NULL,
  `district` VARCHAR(80) NULL,
  `emergency_contact` VARCHAR(100) NULL,
  `kyc_status` ENUM('unverified','pending','verified','rejected') NOT NULL DEFAULT 'unverified',
  `loyalty_points` INT NOT NULL DEFAULT 0,
  `created_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `updated_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uk_cust_user` (`user_id`),
  CONSTRAINT `fk_cust_user` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE `supplier_profiles` (
  `id` BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
  `user_id` BIGINT UNSIGNED NOT NULL,
  `business_name` VARCHAR(180) NOT NULL,
  `business_reg_no` VARCHAR(80) NULL,
  `nic_no` VARCHAR(40) NULL,
  `base_city` VARCHAR(100) NOT NULL DEFAULT 'Colombo',
  `district` VARCHAR(80) NOT NULL DEFAULT 'Colombo',
  `address` VARCHAR(255) NULL,
  `service_radius_km` INT NOT NULL DEFAULT 100,
  `kyc_status` ENUM('pending','verified','rejected') NOT NULL DEFAULT 'pending',
  `bank_verified` TINYINT(1) NOT NULL DEFAULT 0,
  `rating_avg` DECIMAL(3,2) NOT NULL DEFAULT 5.00,
  `total_completed_jobs` INT NOT NULL DEFAULT 0,
  `commission_tier` VARCHAR(40) NOT NULL DEFAULT 'standard',
  `is_recommended` TINYINT(1) NOT NULL DEFAULT 0,
  `created_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `updated_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uk_sup_user` (`user_id`),
  KEY `idx_sup_city` (`base_city`),
  CONSTRAINT `fk_sup_user` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE `agency_profiles` (
  `id` BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
  `user_id` BIGINT UNSIGNED NOT NULL,
  `organization_name` VARCHAR(180) NOT NULL,
  `organization_type` ENUM('travel_agency','hotel','tour_operator','dmc') NOT NULL DEFAULT 'travel_agency',
  `sltda_reg_no` VARCHAR(80) NULL,
  `business_reg_no` VARCHAR(80) NULL,
  `city` VARCHAR(100) NOT NULL DEFAULT 'Colombo',
  `address` VARCHAR(255) NULL,
  `default_agency_commission_pct` DECIMAL(5,2) NOT NULL DEFAULT 5.00,
  `kyc_status` ENUM('pending','verified','rejected') NOT NULL DEFAULT 'pending',
  `created_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `updated_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uk_agency_user` (`user_id`),
  CONSTRAINT `fk_agency_user` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE `driver_profiles` (
  `id` BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
  `user_id` BIGINT UNSIGNED NOT NULL,
  `supplier_id` BIGINT UNSIGNED NULL,
  `nic_no` VARCHAR(40) NOT NULL,
  `licence_no` VARCHAR(40) NOT NULL,
  `licence_classes` VARCHAR(80) NOT NULL DEFAULT 'B,B1',
  `licence_expiry` DATE NOT NULL,
  `languages_spoken` VARCHAR(120) NOT NULL DEFAULT 'English,Sinhala',
  `experience_years` INT NOT NULL DEFAULT 3,
  `base_city` VARCHAR(100) NOT NULL DEFAULT 'Colombo',
  `kyc_status` ENUM('pending','verified','rejected') NOT NULL DEFAULT 'pending',
  `availability_status` ENUM('available','on_trip','off_duty') NOT NULL DEFAULT 'available',
  `rating_avg` DECIMAL(3,2) NOT NULL DEFAULT 4.90,
  `created_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `updated_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uk_drv_user` (`user_id`),
  KEY `idx_drv_sup` (`supplier_id`),
  CONSTRAINT `fk_drv_user` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE CASCADE,
  CONSTRAINT `fk_drv_sup` FOREIGN KEY (`supplier_id`) REFERENCES `supplier_profiles` (`id`) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE `corporate_profiles` (
  `id` BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
  `user_id` BIGINT UNSIGNED NOT NULL,
  `company_name` VARCHAR(180) NOT NULL,
  `business_reg_no` VARCHAR(80) NULL,
  `tax_vat_no` VARCHAR(80) NULL,
  `industry` VARCHAR(100) NULL,
  `city` VARCHAR(100) NOT NULL DEFAULT 'Colombo',
  `address` VARCHAR(255) NULL,
  `monthly_credit_limit` DECIMAL(12,2) NOT NULL DEFAULT 500000.00,
  `negotiated_discount_pct` DECIMAL(5,2) NOT NULL DEFAULT 10.00,
  `billing_cycle` ENUM('monthly','biweekly','per_booking') NOT NULL DEFAULT 'monthly',
  `kyc_status` ENUM('pending','verified','rejected') NOT NULL DEFAULT 'pending',
  `created_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `updated_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uk_corp_user` (`user_id`),
  CONSTRAINT `fk_corp_user` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE `organization_members` (
  `id` BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
  `corporate_id` BIGINT UNSIGNED NOT NULL,
  `user_id` BIGINT UNSIGNED NULL,
  `employee_name` VARCHAR(150) NOT NULL,
  `employee_email` VARCHAR(190) NOT NULL,
  `department` VARCHAR(100) NOT NULL,
  `cost_center` VARCHAR(60) NOT NULL,
  `member_role` ENUM('admin','manager','employee') NOT NULL DEFAULT 'employee',
  `monthly_limit` DECIMAL(12,2) NOT NULL DEFAULT 100000.00,
  `status` ENUM('active','inactive') NOT NULL DEFAULT 'active',
  `created_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  KEY `idx_org_corp` (`corporate_id`),
  CONSTRAINT `fk_org_corp` FOREIGN KEY (`corporate_id`) REFERENCES `corporate_profiles` (`id`) ON DELETE CASCADE,
  CONSTRAINT `fk_org_user` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE `documents` (
  `id` BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
  `user_id` BIGINT UNSIGNED NOT NULL,
  `entity_type` ENUM('user','customer','supplier','agency','driver','corporate','vehicle') NOT NULL,
  `entity_id` BIGINT UNSIGNED NOT NULL,
  `doc_type` ENUM('nic','passport','driving_licence','business_reg','insurance','revenue_licence','vehicle_reg','bank_proof','consent_form','other') NOT NULL,
  `original_filename` VARCHAR(255) NOT NULL,
  `stored_path` VARCHAR(255) NOT NULL,
  `mime_type` VARCHAR(100) NOT NULL,
  `file_size` INT UNSIGNED NOT NULL,
  `doc_number` VARCHAR(80) NULL,
  `expiry_date` DATE NULL,
  `ai_extracted_json` JSON NULL,
  `ai_confidence` DECIMAL(5,2) NULL,
  `ai_quality_flag` ENUM('good','blurry','expired_warning','mismatch','unchecked') NOT NULL DEFAULT 'unchecked',
  `review_status` ENUM('pending','approved','rejected') NOT NULL DEFAULT 'pending',
  `rejection_reason` VARCHAR(255) NULL,
  `reviewed_by` BIGINT UNSIGNED NULL,
  `reviewed_at` DATETIME NULL,
  `created_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  KEY `idx_doc_user` (`user_id`),
  KEY `idx_doc_entity` (`entity_type`,`entity_id`),
  KEY `idx_doc_status` (`review_status`),
  CONSTRAINT `fk_doc_user` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE `verification_cases` (
  `id` BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
  `user_id` BIGINT UNSIGNED NOT NULL,
  `case_type` ENUM('customer_kyc','supplier_kyc','agency_kyc','driver_kyc','corporate_kyc','vehicle_inspection') NOT NULL,
  `entity_id` BIGINT UNSIGNED NOT NULL,
  `status` ENUM('pending','in_review','approved','rejected','resubmit_required') NOT NULL DEFAULT 'pending',
  `assigned_reviewer_id` BIGINT UNSIGNED NULL,
  `reviewer_notes` TEXT NULL,
  `ai_summary` TEXT NULL,
  `created_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `updated_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  KEY `idx_vc_status` (`status`),
  CONSTRAINT `fk_vc_user` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE `consent_records` (
  `id` BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
  `user_id` BIGINT UNSIGNED NULL,
  `subject_name` VARCHAR(150) NOT NULL,
  `subject_phone` VARCHAR(30) NOT NULL,
  `consent_type` ENUM('rental_terms','agency_customer_sharing','privacy_policy','marketing') NOT NULL,
  `consent_given` TINYINT(1) NOT NULL DEFAULT 1,
  `ip_address` VARCHAR(45) NULL,
  `recorded_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE `bank_accounts` (
  `id` BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
  `user_id` BIGINT UNSIGNED NOT NULL,
  `account_holder` VARCHAR(150) NOT NULL,
  `bank_name` VARCHAR(120) NOT NULL,
  `branch_name` VARCHAR(120) NOT NULL,
  `account_number_masked` VARCHAR(40) NOT NULL,
  `account_number_enc` TEXT NOT NULL,
  `is_primary` TINYINT(1) NOT NULL DEFAULT 1,
  `is_verified` TINYINT(1) NOT NULL DEFAULT 0,
  `created_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  KEY `idx_bank_user` (`user_id`),
  CONSTRAINT `fk_bank_user` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ============================================================================
-- MODULE 2: FLEET & PRICING ENGINE
-- ============================================================================

CREATE TABLE `vehicle_categories` (
  `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `slug` VARCHAR(60) NOT NULL,
  `name` VARCHAR(100) NOT NULL,
  `name_si` VARCHAR(150) NULL,
  `name_ta` VARCHAR(150) NULL,
  `description` VARCHAR(255) NULL,
  `icon_class` VARCHAR(80) NOT NULL DEFAULT 'fa-car',
  `base_daily_rate` DECIMAL(10,2) NOT NULL DEFAULT 8500.00,
  `is_active` TINYINT(1) NOT NULL DEFAULT 1,
  `sort_order` INT NOT NULL DEFAULT 0,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uk_vcat_slug` (`slug`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE `vehicles` (
  `id` BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
  `supplier_id` BIGINT UNSIGNED NOT NULL,
  `category_id` INT UNSIGNED NOT NULL,
  `title` VARCHAR(160) NOT NULL,
  `make` VARCHAR(80) NOT NULL,
  `model` VARCHAR(80) NOT NULL,
  `manufacture_year` SMALLINT UNSIGNED NOT NULL,
  `registration_no` VARCHAR(30) NOT NULL,
  `fuel_type` ENUM('petrol','diesel','hybrid','electric') NOT NULL DEFAULT 'petrol',
  `transmission` ENUM('automatic','manual') NOT NULL DEFAULT 'automatic',
  `fuel_efficiency_km_l` DECIMAL(5,2) NOT NULL DEFAULT 14.00,
  `passenger_capacity` TINYINT UNSIGNED NOT NULL DEFAULT 4,
  `luggage_capacity` TINYINT UNSIGNED NOT NULL DEFAULT 2,
  `has_ac` TINYINT(1) NOT NULL DEFAULT 1,
  `accessibility_features` VARCHAR(255) NULL,
  `self_drive_allowed` TINYINT(1) NOT NULL DEFAULT 1,
  `with_driver_allowed` TINYINT(1) NOT NULL DEFAULT 1,
  `base_location` VARCHAR(100) NOT NULL DEFAULT 'Colombo',
  `district` VARCHAR(80) NOT NULL DEFAULT 'Colombo',
  `daily_rate_override` DECIMAL(10,2) NULL,
  `security_deposit` DECIMAL(10,2) NOT NULL DEFAULT 25000.00,
  `included_km_per_day` INT NOT NULL DEFAULT 100,
  `excess_km_rate` DECIMAL(8,2) NOT NULL DEFAULT 95.00,
  `primary_image` VARCHAR(255) NOT NULL DEFAULT 'assets/images/vehicles/sedan-default.jpg',
  `gallery_json` JSON NULL,
  `insurance_expiry` DATE NULL,
  `revenue_licence_expiry` DATE NULL,
  `inspection_status` ENUM('pending','passed','failed','due') NOT NULL DEFAULT 'pending',
  `availability_status` ENUM('available','booked','maintenance','inactive') NOT NULL DEFAULT 'available',
  `admin_approved` TINYINT(1) NOT NULL DEFAULT 0,
  `is_featured` TINYINT(1) NOT NULL DEFAULT 0,
  `rating_avg` DECIMAL(3,2) NOT NULL DEFAULT 4.85,
  `created_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `updated_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uk_veh_reg` (`registration_no`),
  KEY `idx_veh_sup` (`supplier_id`),
  KEY `idx_veh_cat` (`category_id`),
  KEY `idx_veh_loc` (`base_location`),
  KEY `idx_veh_avail` (`availability_status`,`admin_approved`),
  CONSTRAINT `fk_veh_sup` FOREIGN KEY (`supplier_id`) REFERENCES `supplier_profiles` (`id`) ON DELETE CASCADE,
  CONSTRAINT `fk_veh_cat` FOREIGN KEY (`category_id`) REFERENCES `vehicle_categories` (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE `vehicle_features` (
  `id` BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
  `vehicle_id` BIGINT UNSIGNED NOT NULL,
  `feature_name` VARCHAR(100) NOT NULL,
  PRIMARY KEY (`id`),
  KEY `idx_vf_veh` (`vehicle_id`),
  CONSTRAINT `fk_vf_veh` FOREIGN KEY (`vehicle_id`) REFERENCES `vehicles` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE `vehicle_documents` (
  `id` BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
  `vehicle_id` BIGINT UNSIGNED NOT NULL,
  `doc_type` ENUM('registration_cr','revenue_licence','insurance','emission_test','fitness_cert') NOT NULL,
  `document_id` BIGINT UNSIGNED NULL,
  `expiry_date` DATE NULL,
  `status` ENUM('valid','expiring_soon','expired','pending') NOT NULL DEFAULT 'pending',
  `created_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  KEY `idx_vd_veh` (`vehicle_id`),
  CONSTRAINT `fk_vd_veh` FOREIGN KEY (`vehicle_id`) REFERENCES `vehicles` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE `availability_blocks` (
  `id` BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
  `vehicle_id` BIGINT UNSIGNED NOT NULL,
  `block_type` ENUM('maintenance','blackout','booking','agency_job','shared_route') NOT NULL,
  `reference_id` BIGINT UNSIGNED NULL,
  `start_datetime` DATETIME NOT NULL,
  `end_datetime` DATETIME NOT NULL,
  `notes` VARCHAR(255) NULL,
  `created_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  KEY `idx_ab_veh_dates` (`vehicle_id`,`start_datetime`,`end_datetime`),
  CONSTRAINT `fk_ab_veh` FOREIGN KEY (`vehicle_id`) REFERENCES `vehicles` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE `driver_shifts` (
  `id` BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
  `driver_id` BIGINT UNSIGNED NOT NULL,
  `shift_start` DATETIME NOT NULL,
  `shift_end` DATETIME NOT NULL,
  `status` ENUM('scheduled','active','completed','cancelled') NOT NULL DEFAULT 'scheduled',
  `booking_id` BIGINT UNSIGNED NULL,
  PRIMARY KEY (`id`),
  KEY `idx_ds_drv` (`driver_id`),
  CONSTRAINT `fk_ds_drv` FOREIGN KEY (`driver_id`) REFERENCES `driver_profiles` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE `fuel_prices` (
  `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `fuel_type` ENUM('petrol','diesel','hybrid','electric') NOT NULL,
  `grade_name` VARCHAR(80) NOT NULL,
  `price_per_unit` DECIMAL(10,2) NOT NULL,
  `effective_from` DATE NOT NULL,
  `is_active` TINYINT(1) NOT NULL DEFAULT 1,
  `updated_by` BIGINT UNSIGNED NULL,
  `created_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE `salary_rules` (
  `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `vehicle_tier` VARCHAR(60) NOT NULL,
  `daily_salary` DECIMAL(10,2) NOT NULL DEFAULT 3500.00,
  `overtime_hourly_rate` DECIMAL(10,2) NOT NULL DEFAULT 500.00,
  `bata_meal_allowance` DECIMAL(10,2) NOT NULL DEFAULT 1500.00,
  `night_out_allowance` DECIMAL(10,2) NOT NULL DEFAULT 2500.00,
  `accommodation_allowance` DECIMAL(10,2) NOT NULL DEFAULT 3000.00,
  `billable_days_per_month` INT NOT NULL DEFAULT 26,
  `is_active` TINYINT(1) NOT NULL DEFAULT 1,
  PRIMARY KEY (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE `rate_versions` (
  `id` BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
  `category_id` INT UNSIGNED NOT NULL,
  `service_mode` ENUM('self_drive','with_driver','airport_transfer','corporate') NOT NULL,
  `version_code` VARCHAR(30) NOT NULL,
  `daily_rate` DECIMAL(10,2) NOT NULL,
  `weekly_rate` DECIMAL(10,2) NOT NULL,
  `monthly_rate` DECIMAL(10,2) NOT NULL,
  `yearly_rate` DECIMAL(12,2) NOT NULL,
  `included_km_daily` INT NOT NULL DEFAULT 100,
  `excess_km_charge` DECIMAL(8,2) NOT NULL DEFAULT 95.00,
  `security_deposit` DECIMAL(10,2) NOT NULL DEFAULT 25000.00,
  `delivery_fee` DECIMAL(10,2) NOT NULL DEFAULT 2000.00,
  `collection_fee` DECIMAL(10,2) NOT NULL DEFAULT 2000.00,
  `late_return_hourly` DECIMAL(10,2) NOT NULL DEFAULT 1000.00,
  `pricing_method` ENUM('markup','gross_margin') NOT NULL DEFAULT 'markup',
  `markup_or_margin_pct` DECIMAL(5,2) NOT NULL DEFAULT 18.00,
  `operating_overhead_pct` DECIMAL(5,2) NOT NULL DEFAULT 5.00,
  `effective_from` DATE NOT NULL,
  `is_active` TINYINT(1) NOT NULL DEFAULT 1,
  `created_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  KEY `idx_rv_cat` (`category_id`,`service_mode`,`is_active`),
  CONSTRAINT `fk_rv_cat` FOREIGN KEY (`category_id`) REFERENCES `vehicle_categories` (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE `package_rules` (
  `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `slug` VARCHAR(60) NOT NULL,
  `title` VARCHAR(150) NOT NULL,
  `package_type` ENUM('airport','tour','wedding','long_term','corporate') NOT NULL,
  `min_days` INT NOT NULL DEFAULT 1,
  `included_km` INT NOT NULL DEFAULT 100,
  `discount_pct` DECIMAL(5,2) NOT NULL DEFAULT 0.00,
  `base_package_price` DECIMAL(12,2) NULL,
  `description` TEXT NULL,
  `is_active` TINYINT(1) NOT NULL DEFAULT 1,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uk_pkg_slug` (`slug`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE `extras` (
  `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `code` VARCHAR(40) NOT NULL,
  `name` VARCHAR(120) NOT NULL,
  `pricing_unit` ENUM('per_day','per_booking') NOT NULL DEFAULT 'per_day',
  `price` DECIMAL(10,2) NOT NULL,
  `is_active` TINYINT(1) NOT NULL DEFAULT 1,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uk_extras_code` (`code`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE `promotions` (
  `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `promo_code` VARCHAR(40) NOT NULL,
  `title` VARCHAR(150) NOT NULL,
  `description` VARCHAR(255) NULL,
  `discount_type` ENUM('percentage','fixed') NOT NULL DEFAULT 'percentage',
  `discount_value` DECIMAL(10,2) NOT NULL,
  `min_booking_amount` DECIMAL(10,2) NOT NULL DEFAULT 0.00,
  `applicable_model` ENUM('all','instant','quotation','shared_route') NOT NULL DEFAULT 'all',
  `valid_from` DATE NOT NULL,
  `valid_until` DATE NOT NULL,
  `usage_limit` INT NOT NULL DEFAULT 500,
  `used_count` INT NOT NULL DEFAULT 0,
  `is_active` TINYINT(1) NOT NULL DEFAULT 1,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uk_promo_code` (`promo_code`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ============================================================================
-- MODULE 3: BOOKING, INQUIRY & QUOTATION
-- ============================================================================

CREATE TABLE `search_requests` (
  `id` BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
  `user_id` BIGINT UNSIGNED NULL,
  `service_tab` ENUM('self_drive','with_driver','airport','shared_seats') NOT NULL,
  `pickup_location` VARCHAR(150) NULL,
  `dropoff_location` VARCHAR(150) NULL,
  `start_date` DATETIME NULL,
  `end_date` DATETIME NULL,
  `passengers` INT NULL,
  `created_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE `inventory_holds` (
  `id` BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
  `hold_token` CHAR(36) NOT NULL,
  `user_id` BIGINT UNSIGNED NOT NULL,
  `vehicle_id` BIGINT UNSIGNED NOT NULL,
  `start_datetime` DATETIME NOT NULL,
  `end_datetime` DATETIME NOT NULL,
  `expires_at` DATETIME NOT NULL,
  `status` ENUM('active','converted','expired','released') NOT NULL DEFAULT 'active',
  `created_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uk_hold_token` (`hold_token`),
  KEY `idx_hold_veh` (`vehicle_id`,`status`,`expires_at`),
  CONSTRAINT `fk_hold_user` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE CASCADE,
  CONSTRAINT `fk_hold_veh` FOREIGN KEY (`vehicle_id`) REFERENCES `vehicles` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE `inquiries` (
  `id` BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
  `inquiry_ref` VARCHAR(30) NOT NULL,
  `customer_user_id` BIGINT UNSIGNED NOT NULL,
  `category_id` INT UNSIGNED NOT NULL,
  `preferred_vehicle_id` BIGINT UNSIGNED NULL,
  `service_type` ENUM('with_driver','self_drive','airport','tour','wedding','corporate','long_term') NOT NULL DEFAULT 'with_driver',
  `pickup_location` VARCHAR(180) NOT NULL,
  `dropoff_location` VARCHAR(180) NOT NULL,
  `start_datetime` DATETIME NOT NULL,
  `end_datetime` DATETIME NOT NULL,
  `estimated_km` INT NOT NULL DEFAULT 200,
  `passenger_count` INT NOT NULL DEFAULT 2,
  `special_requirements` TEXT NULL,
  `assigned_staff_id` BIGINT UNSIGNED NULL,
  `status` ENUM('submitted','under_review','quoted','revision_requested','accepted','rejected','expired','converted') NOT NULL DEFAULT 'submitted',
  `created_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `updated_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uk_inq_ref` (`inquiry_ref`),
  KEY `idx_inq_cust` (`customer_user_id`),
  KEY `idx_inq_status` (`status`),
  CONSTRAINT `fk_inq_cust` FOREIGN KEY (`customer_user_id`) REFERENCES `users` (`id`) ON DELETE CASCADE,
  CONSTRAINT `fk_inq_cat` FOREIGN KEY (`category_id`) REFERENCES `vehicle_categories` (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE `quote_versions` (
  `id` BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
  `inquiry_id` BIGINT UNSIGNED NOT NULL,
  `version_no` INT NOT NULL DEFAULT 1,
  `quote_ref` VARCHAR(35) NOT NULL,
  `base_cost` DECIMAL(12,2) NOT NULL,
  `fuel_cost` DECIMAL(12,2) NOT NULL DEFAULT 0.00,
  `driver_allowance` DECIMAL(12,2) NOT NULL DEFAULT 0.00,
  `additional_charges` DECIMAL(12,2) NOT NULL DEFAULT 0.00,
  `discount_amount` DECIMAL(12,2) NOT NULL DEFAULT 0.00,
  `tax_amount` DECIMAL(12,2) NOT NULL DEFAULT 0.00,
  `total_amount` DECIMAL(12,2) NOT NULL,
  `deposit_required` DECIMAL(12,2) NOT NULL DEFAULT 0.00,
  `breakdown_json` JSON NULL,
  `notes` TEXT NULL,
  `valid_until` DATETIME NOT NULL,
  `is_current` TINYINT(1) NOT NULL DEFAULT 1,
  `status` ENUM('sent','accepted','rejected','superseded','expired') NOT NULL DEFAULT 'sent',
  `created_by` BIGINT UNSIGNED NOT NULL,
  `created_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uk_qv_ref` (`quote_ref`),
  KEY `idx_qv_inq` (`inquiry_id`,`is_current`),
  CONSTRAINT `fk_qv_inq` FOREIGN KEY (`inquiry_id`) REFERENCES `inquiries` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE `bookings` (
  `id` BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
  `booking_ref` VARCHAR(30) NOT NULL,
  `booking_model` ENUM('instant','quotation','corporate') NOT NULL DEFAULT 'instant',
  `customer_user_id` BIGINT UNSIGNED NOT NULL,
  `corporate_id` BIGINT UNSIGNED NULL,
  `cost_center` VARCHAR(60) NULL,
  `quote_version_id` BIGINT UNSIGNED NULL,
  `vehicle_id` BIGINT UNSIGNED NOT NULL,
  `supplier_id` BIGINT UNSIGNED NOT NULL,
  `driver_id` BIGINT UNSIGNED NULL,
  `service_mode` ENUM('self_drive','with_driver','airport_transfer') NOT NULL DEFAULT 'self_drive',
  `pickup_location` VARCHAR(180) NOT NULL,
  `dropoff_location` VARCHAR(180) NOT NULL,
  `start_datetime` DATETIME NOT NULL,
  `end_datetime` DATETIME NOT NULL,
  `passenger_count` INT NOT NULL DEFAULT 2,
  `rate_version_id` BIGINT UNSIGNED NULL,
  `base_rental_amount` DECIMAL(12,2) NOT NULL,
  `extras_amount` DECIMAL(12,2) NOT NULL DEFAULT 0.00,
  `delivery_collection_fee` DECIMAL(12,2) NOT NULL DEFAULT 0.00,
  `fuel_driver_amount` DECIMAL(12,2) NOT NULL DEFAULT 0.00,
  `discount_amount` DECIMAL(12,2) NOT NULL DEFAULT 0.00,
  `tax_amount` DECIMAL(12,2) NOT NULL DEFAULT 0.00,
  `security_deposit` DECIMAL(12,2) NOT NULL DEFAULT 0.00,
  `total_amount` DECIMAL(12,2) NOT NULL,
  `advance_required` DECIMAL(12,2) NOT NULL DEFAULT 0.00,
  `paid_amount` DECIMAL(12,2) NOT NULL DEFAULT 0.00,
  `extra_charges_final` DECIMAL(12,2) NOT NULL DEFAULT 0.00,
  `pricing_snapshot_json` JSON NULL,
  `promo_code` VARCHAR(40) NULL,
  `terms_accepted` TINYINT(1) NOT NULL DEFAULT 1,
  `status` ENUM('pending_payment','confirmed','assigned','handover_ready','active_rental','returned','completed','cancelled','disputed') NOT NULL DEFAULT 'pending_payment',
  `corporate_approval_status` ENUM('not_required','pending','approved','rejected') NOT NULL DEFAULT 'not_required',
  `approved_by` BIGINT UNSIGNED NULL,
  `notes` TEXT NULL,
  `created_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `updated_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uk_bk_ref` (`booking_ref`),
  KEY `idx_bk_cust` (`customer_user_id`),
  KEY `idx_bk_veh` (`vehicle_id`),
  KEY `idx_bk_sup` (`supplier_id`),
  KEY `idx_bk_status` (`status`),
  KEY `idx_bk_dates` (`start_datetime`,`end_datetime`),
  CONSTRAINT `fk_bk_cust` FOREIGN KEY (`customer_user_id`) REFERENCES `users` (`id`),
  CONSTRAINT `fk_bk_veh` FOREIGN KEY (`vehicle_id`) REFERENCES `vehicles` (`id`),
  CONSTRAINT `fk_bk_sup` FOREIGN KEY (`supplier_id`) REFERENCES `supplier_profiles` (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE `assignments` (
  `id` BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
  `booking_id` BIGINT UNSIGNED NOT NULL,
  `vehicle_id` BIGINT UNSIGNED NOT NULL,
  `driver_id` BIGINT UNSIGNED NULL,
  `assigned_by` BIGINT UNSIGNED NOT NULL,
  `driver_acknowledged` TINYINT(1) NOT NULL DEFAULT 0,
  `acknowledged_at` DATETIME NULL,
  `status` ENUM('assigned','acknowledged','in_progress','completed','reassigned') NOT NULL DEFAULT 'assigned',
  `created_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  KEY `idx_asg_bk` (`booking_id`),
  CONSTRAINT `fk_asg_bk` FOREIGN KEY (`booking_id`) REFERENCES `bookings` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE `rental_agreements` (
  `id` BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
  `booking_id` BIGINT UNSIGNED NOT NULL,
  `agreement_no` VARCHAR(40) NOT NULL,
  `terms_version` VARCHAR(20) NOT NULL DEFAULT 'v4.0',
  `signed_by_customer_at` DATETIME NULL,
  `ip_address` VARCHAR(45) NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uk_ra_bk` (`booking_id`),
  CONSTRAINT `fk_ra_bk` FOREIGN KEY (`booking_id`) REFERENCES `bookings` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE `handovers` (
  `id` BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
  `booking_id` BIGINT UNSIGNED NOT NULL,
  `handover_type` ENUM('pickup','return') NOT NULL,
  `odometer_km` INT NOT NULL,
  `fuel_level_pct` TINYINT NOT NULL DEFAULT 100,
  `condition_notes` TEXT NULL,
  `excess_km` INT NOT NULL DEFAULT 0,
  `late_hours` DECIMAL(5,2) NOT NULL DEFAULT 0.00,
  `damage_fee` DECIMAL(10,2) NOT NULL DEFAULT 0.00,
  `recorded_by` BIGINT UNSIGNED NOT NULL,
  `recorded_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  KEY `idx_ho_bk` (`booking_id`),
  CONSTRAINT `fk_ho_bk` FOREIGN KEY (`booking_id`) REFERENCES `bookings` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE `incidents` (
  `id` BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
  `booking_id` BIGINT UNSIGNED NULL,
  `route_trip_id` BIGINT UNSIGNED NULL,
  `reported_by` BIGINT UNSIGNED NOT NULL,
  `incident_type` ENUM('breakdown','accident','late_pickup','damage','passenger_issue','other') NOT NULL,
  `severity` ENUM('low','medium','high','critical') NOT NULL DEFAULT 'medium',
  `description` TEXT NOT NULL,
  `location_text` VARCHAR(180) NULL,
  `status` ENUM('open','investigating','resolved','closed') NOT NULL DEFAULT 'open',
  `resolution_notes` TEXT NULL,
  `created_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE `replacements` (
  `id` BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
  `booking_id` BIGINT UNSIGNED NOT NULL,
  `old_vehicle_id` BIGINT UNSIGNED NOT NULL,
  `new_vehicle_id` BIGINT UNSIGNED NOT NULL,
  `reason` VARCHAR(255) NOT NULL,
  `approved_by` BIGINT UNSIGNED NOT NULL,
  `replaced_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  CONSTRAINT `fk_rep_bk` FOREIGN KEY (`booking_id`) REFERENCES `bookings` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE `reviews` (
  `id` BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
  `booking_id` BIGINT UNSIGNED NOT NULL,
  `customer_user_id` BIGINT UNSIGNED NOT NULL,
  `supplier_id` BIGINT UNSIGNED NOT NULL,
  `vehicle_id` BIGINT UNSIGNED NOT NULL,
  `rating` TINYINT UNSIGNED NOT NULL,
  `comment` TEXT NULL,
  `is_published` TINYINT(1) NOT NULL DEFAULT 1,
  `created_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uk_rev_bk` (`booking_id`),
  CONSTRAINT `fk_rev_bk` FOREIGN KEY (`booking_id`) REFERENCES `bookings` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ============================================================================
-- MODULE 4: AGENCY HIRE MARKETPLACE & SHARED-ROUTE SEAT BOOKING
-- ============================================================================

CREATE TABLE `commission_versions` (
  `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `model_type` ENUM('agency_marketplace','instant_booking','shared_route') NOT NULL,
  `platform_commission_pct` DECIMAL(5,2) NOT NULL DEFAULT 10.00,
  `shared_route_fee_fixed` DECIMAL(10,2) NOT NULL DEFAULT 30.00,
  `effective_from` DATE NOT NULL,
  `is_active` TINYINT(1) NOT NULL DEFAULT 1,
  PRIMARY KEY (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE `agency_jobs` (
  `id` BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
  `job_ref` VARCHAR(30) NOT NULL,
  `agency_id` BIGINT UNSIGNED NOT NULL,
  `category_id` INT UNSIGNED NOT NULL,
  `service_mode` ENUM('with_driver','self_drive') NOT NULL DEFAULT 'with_driver',
  `pickup_location` VARCHAR(180) NOT NULL,
  `dropoff_location` VARCHAR(180) NOT NULL,
  `start_datetime` DATETIME NOT NULL,
  `end_datetime` DATETIME NOT NULL,
  `passenger_count` INT NOT NULL DEFAULT 2,
  `agreed_hire_fare` DECIMAL(12,2) NOT NULL,
  `agency_commission_pct` DECIMAL(5,2) NOT NULL DEFAULT 5.00,
  `platform_commission_pct` DECIMAL(5,2) NOT NULL DEFAULT 10.00,
  `agency_commission_amount` DECIMAL(12,2) NOT NULL DEFAULT 0.00,
  `platform_commission_amount` DECIMAL(12,2) NOT NULL DEFAULT 0.00,
  `total_supplier_commission` DECIMAL(12,2) NOT NULL DEFAULT 0.00,
  `customer_name_private` VARCHAR(150) NOT NULL,
  `customer_phone_private` VARCHAR(40) NOT NULL,
  `customer_notes_private` TEXT NULL,
  `customer_consent_id` BIGINT UNSIGNED NULL,
  `special_requirements` TEXT NULL,
  `status` ENUM('pending_approval','published','claimed_pending_payment','assigned','handover_confirmed','completed','rejected','cancelled','disputed') NOT NULL DEFAULT 'pending_approval',
  `approved_by` BIGINT UNSIGNED NULL,
  `approved_at` DATETIME NULL,
  `completed_at` DATETIME NULL,
  `created_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `updated_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uk_aj_ref` (`job_ref`),
  KEY `idx_aj_status` (`status`),
  KEY `idx_aj_agency` (`agency_id`),
  CONSTRAINT `fk_aj_agency` FOREIGN KEY (`agency_id`) REFERENCES `agency_profiles` (`id`) ON DELETE CASCADE,
  CONSTRAINT `fk_aj_cat` FOREIGN KEY (`category_id`) REFERENCES `vehicle_categories` (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE `job_claims` (
  `id` BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
  `agency_job_id` BIGINT UNSIGNED NOT NULL,
  `supplier_id` BIGINT UNSIGNED NOT NULL,
  `vehicle_id` BIGINT UNSIGNED NOT NULL,
  `driver_id` BIGINT UNSIGNED NULL,
  `commission_due` DECIMAL(12,2) NOT NULL,
  `commission_paid` TINYINT(1) NOT NULL DEFAULT 0,
  `contacts_unlocked` TINYINT(1) NOT NULL DEFAULT 0,
  `claimed_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `payment_verified_at` DATETIME NULL,
  `status` ENUM('pending_commission','active','completed','cancelled') NOT NULL DEFAULT 'pending_commission',
  PRIMARY KEY (`id`),
  UNIQUE KEY `uk_jc_job_active` (`agency_job_id`),
  KEY `idx_jc_sup` (`supplier_id`),
  CONSTRAINT `fk_jc_job` FOREIGN KEY (`agency_job_id`) REFERENCES `agency_jobs` (`id`) ON DELETE CASCADE,
  CONSTRAINT `fk_jc_sup` FOREIGN KEY (`supplier_id`) REFERENCES `supplier_profiles` (`id`),
  CONSTRAINT `fk_jc_veh` FOREIGN KEY (`vehicle_id`) REFERENCES `vehicles` (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE `route_trips` (
  `id` BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
  `trip_code` VARCHAR(30) NOT NULL,
  `supplier_id` BIGINT UNSIGNED NOT NULL,
  `vehicle_id` BIGINT UNSIGNED NOT NULL,
  `driver_id` BIGINT UNSIGNED NULL,
  `route_title` VARCHAR(180) NOT NULL,
  `origin_city` VARCHAR(100) NOT NULL,
  `destination_city` VARCHAR(100) NOT NULL,
  `departure_datetime` DATETIME NOT NULL,
  `estimated_arrival_datetime` DATETIME NOT NULL,
  `seat_capacity` TINYINT UNSIGNED NOT NULL,
  `seat_layout_type` ENUM('2x2','2x1','van_3x4','sedan_1x3') NOT NULL DEFAULT '2x2',
  `supplier_seat_fare` DECIMAL(10,2) NOT NULL,
  `platform_service_fee` DECIMAL(10,2) NOT NULL DEFAULT 30.00,
  `passenger_total_fare` DECIMAL(10,2) NOT NULL,
  `luggage_allowance` VARCHAR(120) NOT NULL DEFAULT '1 Large Suitcase + 1 Carry-on',
  `accessibility_notes` VARCHAR(180) NULL,
  `cancellation_policy` VARCHAR(255) NOT NULL DEFAULT 'Free cancellation up to 12 hours before departure',
  `status` ENUM('pending_approval','approved','boarding','departed','completed','cancelled','rejected') NOT NULL DEFAULT 'pending_approval',
  `approved_by` BIGINT UNSIGNED NULL,
  `created_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uk_rt_code` (`trip_code`),
  KEY `idx_rt_search` (`origin_city`,`destination_city`,`departure_datetime`,`status`),
  CONSTRAINT `fk_rt_sup` FOREIGN KEY (`supplier_id`) REFERENCES `supplier_profiles` (`id`),
  CONSTRAINT `fk_rt_veh` FOREIGN KEY (`vehicle_id`) REFERENCES `vehicles` (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE `route_stops` (
  `id` BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
  `route_trip_id` BIGINT UNSIGNED NOT NULL,
  `stop_order` TINYINT UNSIGNED NOT NULL,
  `stop_name` VARCHAR(150) NOT NULL,
  `stop_type` ENUM('boarding','dropoff','both') NOT NULL DEFAULT 'both',
  `scheduled_time` TIME NULL,
  PRIMARY KEY (`id`),
  KEY `idx_rs_trip` (`route_trip_id`,`stop_order`),
  CONSTRAINT `fk_rs_trip` FOREIGN KEY (`route_trip_id`) REFERENCES `route_trips` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE `seat_inventory` (
  `id` BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
  `route_trip_id` BIGINT UNSIGNED NOT NULL,
  `seat_number` VARCHAR(10) NOT NULL,
  `row_no` TINYINT UNSIGNED NOT NULL,
  `col_no` TINYINT UNSIGNED NOT NULL,
  `seat_type` ENUM('window','aisle','middle','front') NOT NULL DEFAULT 'window',
  `status` ENUM('available','held','booked','blocked') NOT NULL DEFAULT 'available',
  `held_by_user_id` BIGINT UNSIGNED NULL,
  `hold_expires_at` DATETIME NULL,
  `passenger_booking_id` BIGINT UNSIGNED NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uk_si_trip_seat` (`route_trip_id`,`seat_number`),
  KEY `idx_si_status` (`route_trip_id`,`status`),
  CONSTRAINT `fk_si_trip` FOREIGN KEY (`route_trip_id`) REFERENCES `route_trips` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE `passenger_bookings` (
  `id` BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
  `booking_ref` VARCHAR(30) NOT NULL,
  `route_trip_id` BIGINT UNSIGNED NOT NULL,
  `customer_user_id` BIGINT UNSIGNED NOT NULL,
  `boarding_stop_id` BIGINT UNSIGNED NOT NULL,
  `dropoff_stop_id` BIGINT UNSIGNED NOT NULL,
  `seat_count` TINYINT UNSIGNED NOT NULL,
  `seat_numbers_csv` VARCHAR(100) NOT NULL,
  `passenger_name` VARCHAR(150) NOT NULL,
  `passenger_phone` VARCHAR(30) NOT NULL,
  `passenger_nic` VARCHAR(40) NULL,
  `supplier_fare_total` DECIMAL(12,2) NOT NULL,
  `platform_fee_total` DECIMAL(12,2) NOT NULL,
  `total_paid` DECIMAL(12,2) NOT NULL,
  `status` ENUM('pending_payment','confirmed','boarded','completed','cancelled','no_show') NOT NULL DEFAULT 'pending_payment',
  `created_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uk_pb_ref` (`booking_ref`),
  KEY `idx_pb_trip` (`route_trip_id`),
  KEY `idx_pb_cust` (`customer_user_id`),
  CONSTRAINT `fk_pb_trip` FOREIGN KEY (`route_trip_id`) REFERENCES `route_trips` (`id`),
  CONSTRAINT `fk_pb_cust` FOREIGN KEY (`customer_user_id`) REFERENCES `users` (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE `tickets` (
  `id` BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
  `passenger_booking_id` BIGINT UNSIGNED NOT NULL,
  `ticket_code` VARCHAR(40) NOT NULL,
  `qr_payload` VARCHAR(255) NOT NULL,
  `boarding_status` ENUM('valid','boarded','no_show','cancelled') NOT NULL DEFAULT 'valid',
  `boarded_at` DATETIME NULL,
  `created_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uk_tkt_code` (`ticket_code`),
  CONSTRAINT `fk_tkt_pb` FOREIGN KEY (`passenger_booking_id`) REFERENCES `passenger_bookings` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE `boarding_events` (
  `id` BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
  `ticket_id` BIGINT UNSIGNED NOT NULL,
  `route_trip_id` BIGINT UNSIGNED NOT NULL,
  `driver_user_id` BIGINT UNSIGNED NOT NULL,
  `event_type` ENUM('boarded','duplicate_blocked','no_show') NOT NULL,
  `scanned_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  CONSTRAINT `fk_be_tkt` FOREIGN KEY (`ticket_id`) REFERENCES `tickets` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ============================================================================
-- MODULE 5: PAYMENTS & DOUBLE-ENTRY FINANCIAL LEDGER
-- ============================================================================

CREATE TABLE `payment_intents` (
  `id` BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
  `payment_ref` VARCHAR(40) NOT NULL,
  `idempotency_key` VARCHAR(80) NOT NULL,
  `payer_user_id` BIGINT UNSIGNED NOT NULL,
  `payable_type` ENUM('booking','quote','agency_commission','shared_seat','balance_due','deposit') NOT NULL,
  `payable_id` BIGINT UNSIGNED NOT NULL,
  `payment_method` ENUM('online_gateway','bank_transfer','offline_cash') NOT NULL DEFAULT 'online_gateway',
  `amount` DECIMAL(12,2) NOT NULL,
  `currency` CHAR(3) NOT NULL DEFAULT 'LKR',
  `gateway_provider` VARCHAR(50) NOT NULL DEFAULT 'payhere_sandbox',
  `gateway_signature` VARCHAR(255) NULL,
  `bank_slip_path` VARCHAR(255) NULL,
  `status` ENUM('created','pending_verification','paid','failed','refunded','cancelled') NOT NULL DEFAULT 'created',
  `verified_at` DATETIME NULL,
  `verified_by` BIGINT UNSIGNED NULL,
  `created_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uk_pi_ref` (`payment_ref`),
  UNIQUE KEY `uk_pi_idem` (`idempotency_key`),
  KEY `idx_pi_payable` (`payable_type`,`payable_id`),
  CONSTRAINT `fk_pi_user` FOREIGN KEY (`payer_user_id`) REFERENCES `users` (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE `payment_events` (
  `id` BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
  `payment_intent_id` BIGINT UNSIGNED NOT NULL,
  `event_type` VARCHAR(80) NOT NULL,
  `payload_json` JSON NULL,
  `signature_valid` TINYINT(1) NOT NULL DEFAULT 0,
  `created_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  CONSTRAINT `fk_pe_pi` FOREIGN KEY (`payment_intent_id`) REFERENCES `payment_intents` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE `ledger_accounts` (
  `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `code` VARCHAR(30) NOT NULL,
  `name` VARCHAR(120) NOT NULL,
  `account_type` ENUM('asset','liability','revenue','expense','escrow') NOT NULL,
  `owner_user_id` BIGINT UNSIGNED NULL,
  `created_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uk_la_code` (`code`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE `ledger_entries` (
  `id` BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
  `transaction_group` CHAR(36) NOT NULL,
  `account_id` INT UNSIGNED NOT NULL,
  `entry_type` ENUM('debit','credit') NOT NULL,
  `amount` DECIMAL(12,2) NOT NULL,
  `reference_type` VARCHAR(50) NOT NULL,
  `reference_id` BIGINT UNSIGNED NOT NULL,
  `description` VARCHAR(255) NOT NULL,
  `created_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  KEY `idx_le_group` (`transaction_group`),
  KEY `idx_le_acct` (`account_id`),
  CONSTRAINT `fk_le_acct` FOREIGN KEY (`account_id`) REFERENCES `ledger_accounts` (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE `invoices` (
  `id` BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
  `invoice_no` VARCHAR(40) NOT NULL,
  `user_id` BIGINT UNSIGNED NOT NULL,
  `source_type` ENUM('booking','passenger_booking','agency_commission','corporate_monthly') NOT NULL,
  `source_id` BIGINT UNSIGNED NOT NULL,
  `subtotal` DECIMAL(12,2) NOT NULL,
  `tax_amount` DECIMAL(12,2) NOT NULL DEFAULT 0.00,
  `discount_amount` DECIMAL(12,2) NOT NULL DEFAULT 0.00,
  `total_amount` DECIMAL(12,2) NOT NULL,
  `paid_amount` DECIMAL(12,2) NOT NULL DEFAULT 0.00,
  `status` ENUM('draft','issued','partially_paid','paid','void') NOT NULL DEFAULT 'issued',
  `issued_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uk_inv_no` (`invoice_no`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE `receipts` (
  `id` BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
  `receipt_no` VARCHAR(40) NOT NULL,
  `payment_intent_id` BIGINT UNSIGNED NOT NULL,
  `invoice_id` BIGINT UNSIGNED NULL,
  `user_id` BIGINT UNSIGNED NOT NULL,
  `amount` DECIMAL(12,2) NOT NULL,
  `issued_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uk_rec_no` (`receipt_no`),
  CONSTRAINT `fk_rec_pi` FOREIGN KEY (`payment_intent_id`) REFERENCES `payment_intents` (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE `credit_notes` (
  `id` BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
  `credit_note_no` VARCHAR(40) NOT NULL,
  `invoice_id` BIGINT UNSIGNED NOT NULL,
  `amount` DECIMAL(12,2) NOT NULL,
  `reason` VARCHAR(255) NOT NULL,
  `issued_by` BIGINT UNSIGNED NOT NULL,
  `issued_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uk_cn_no` (`credit_note_no`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE `refunds` (
  `id` BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
  `refund_ref` VARCHAR(40) NOT NULL,
  `payment_intent_id` BIGINT UNSIGNED NOT NULL,
  `user_id` BIGINT UNSIGNED NOT NULL,
  `refund_type` ENUM('security_deposit','cancellation','partial_adjustment','dispute') NOT NULL,
  `amount` DECIMAL(12,2) NOT NULL,
  `reason` VARCHAR(255) NOT NULL,
  `maker_user_id` BIGINT UNSIGNED NOT NULL,
  `checker_user_id` BIGINT UNSIGNED NULL,
  `status` ENUM('pending_checker','approved','processed','rejected') NOT NULL DEFAULT 'pending_checker',
  `processed_at` DATETIME NULL,
  `created_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uk_ref_no` (`refund_ref`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE `payouts` (
  `id` BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
  `payout_ref` VARCHAR(40) NOT NULL,
  `recipient_type` ENUM('supplier','agency') NOT NULL,
  `recipient_user_id` BIGINT UNSIGNED NOT NULL,
  `gross_amount` DECIMAL(12,2) NOT NULL,
  `deductions` DECIMAL(12,2) NOT NULL DEFAULT 0.00,
  `net_amount` DECIMAL(12,2) NOT NULL,
  `source_summary` VARCHAR(255) NOT NULL,
  `maker_user_id` BIGINT UNSIGNED NOT NULL,
  `checker_user_id` BIGINT UNSIGNED NULL,
  `status` ENUM('pending_checker','approved','paid','rejected') NOT NULL DEFAULT 'pending_checker',
  `paid_at` DATETIME NULL,
  `created_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uk_po_ref` (`payout_ref`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE `disputes` (
  `id` BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
  `dispute_ref` VARCHAR(40) NOT NULL,
  `entity_type` ENUM('booking','agency_job','shared_route','payment') NOT NULL,
  `entity_id` BIGINT UNSIGNED NOT NULL,
  `opened_by_user_id` BIGINT UNSIGNED NOT NULL,
  `amount_contested` DECIMAL(12,2) NOT NULL DEFAULT 0.00,
  `reason` TEXT NOT NULL,
  `status` ENUM('open','under_review','resolved_customer','resolved_partner','closed') NOT NULL DEFAULT 'open',
  `resolution_notes` TEXT NULL,
  `resolved_by` BIGINT UNSIGNED NULL,
  `created_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uk_disp_ref` (`dispute_ref`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ============================================================================
-- MODULE 6: ADMINISTRATION, SUPPORT, CMS, NOTIFICATIONS & AUDIT
-- ============================================================================

CREATE TABLE `notifications` (
  `id` BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
  `user_id` BIGINT UNSIGNED NOT NULL,
  `channel` ENUM('in_app','email','sms','whatsapp') NOT NULL DEFAULT 'in_app',
  `event_type` VARCHAR(60) NOT NULL,
  `title` VARCHAR(180) NOT NULL,
  `message` TEXT NOT NULL,
  `link_url` VARCHAR(255) NULL,
  `is_read` TINYINT(1) NOT NULL DEFAULT 0,
  `dispatch_status` ENUM('delivered','queued','simulated_no_credentials','failed') NOT NULL DEFAULT 'delivered',
  `created_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  KEY `idx_notif_user` (`user_id`,`is_read`),
  CONSTRAINT `fk_notif_user` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE `support_tickets` (
  `id` BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
  `ticket_ref` VARCHAR(30) NOT NULL,
  `user_id` BIGINT UNSIGNED NOT NULL,
  `booking_id` BIGINT UNSIGNED NULL,
  `category` ENUM('booking_issue','payment_issue','vehicle_issue','driver_issue','late_pickup','breakdown','accident','refund_request','supplier_complaint','shared_route_issue','general') NOT NULL DEFAULT 'general',
  `severity` ENUM('low','medium','high','urgent') NOT NULL DEFAULT 'medium',
  `subject` VARCHAR(180) NOT NULL,
  `description` TEXT NOT NULL,
  `attachment_path` VARCHAR(255) NULL,
  `assigned_agent_id` BIGINT UNSIGNED NULL,
  `status` ENUM('open','in_progress','waiting_customer','resolved','closed') NOT NULL DEFAULT 'open',
  `created_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `updated_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uk_st_ref` (`ticket_ref`),
  KEY `idx_st_user` (`user_id`),
  KEY `idx_st_status` (`status`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE `support_messages` (
  `id` BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
  `ticket_id` BIGINT UNSIGNED NOT NULL,
  `sender_user_id` BIGINT UNSIGNED NOT NULL,
  `is_internal_note` TINYINT(1) NOT NULL DEFAULT 0,
  `message` TEXT NOT NULL,
  `created_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  CONSTRAINT `fk_sm_ticket` FOREIGN KEY (`ticket_id`) REFERENCES `support_tickets` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE `audit_events` (
  `id` BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
  `user_id` BIGINT UNSIGNED NULL,
  `action` VARCHAR(100) NOT NULL,
  `entity_type` VARCHAR(60) NULL,
  `entity_id` BIGINT UNSIGNED NULL,
  `details_json` JSON NULL,
  `ip_address` VARCHAR(45) NULL,
  `created_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  KEY `idx_ae_user` (`user_id`),
  KEY `idx_ae_action` (`action`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE `home_banners` (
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

CREATE TABLE `cms_pages` (
  `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `slug` VARCHAR(80) NOT NULL,
  `title_en` VARCHAR(180) NOT NULL,
  `title_si` VARCHAR(180) NULL,
  `title_ta` VARCHAR(180) NULL,
  `content_en` MEDIUMTEXT NOT NULL,
  `content_si` MEDIUMTEXT NULL,
  `content_ta` MEDIUMTEXT NULL,
  `is_published` TINYINT(1) NOT NULL DEFAULT 1,
  `updated_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uk_cms_slug` (`slug`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE `translations` (
  `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `lang_key` VARCHAR(120) NOT NULL,
  `en_text` TEXT NOT NULL,
  `si_text` TEXT NULL,
  `ta_text` TEXT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uk_tr_key` (`lang_key`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE `system_settings` (
  `setting_key` VARCHAR(100) NOT NULL,
  `setting_value` TEXT NOT NULL,
  `setting_group` VARCHAR(50) NOT NULL DEFAULT 'general',
  `updated_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`setting_key`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE `loyalty_transactions` (
  `id` BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
  `user_id` BIGINT UNSIGNED NOT NULL,
  `points_delta` INT NOT NULL,
  `reason` VARCHAR(180) NOT NULL,
  `booking_id` BIGINT UNSIGNED NULL,
  `created_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  KEY `idx_lt_user` (`user_id`),
  CONSTRAINT `fk_lt_user` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE `rate_limits` (
  `rate_key` VARCHAR(120) NOT NULL,
  `hits` INT NOT NULL DEFAULT 1,
  `window_start` DATETIME NOT NULL,
  PRIMARY KEY (`rate_key`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ============================================================================
-- SEED DATA (Realistic Sri Lankan Development & Testing Dataset)
-- Demo Password for ALL seed accounts: Transport@2026
-- ============================================================================

INSERT INTO `roles` (`id`, `slug`, `name`, `category`, `description`) VALUES
(1, 'super_admin', 'Super Admin', 'internal', 'Full platform administrative control'),
(2, 'operations_manager', 'Operations Manager', 'internal', 'Bookings, fleet assignments, agency jobs, shared routes'),
(3, 'finance_officer', 'Finance Officer', 'internal', 'Payments, ledger, refunds, maker/checker payouts'),
(4, 'kyc_reviewer', 'KYC Reviewer', 'internal', 'Identity and vehicle document verification'),
(5, 'customer_support', 'Customer Support', 'internal', 'Tickets, incidents and dispute assistance'),
(6, 'fleet_manager', 'Fleet Manager', 'internal', 'Categories, vehicle inspections and availability'),
(7, 'cms_editor', 'CMS Editor', 'internal', 'Website pages and multilingual content'),
(8, 'auditor', 'Auditor', 'internal', 'Read-only financial and system audit logs'),
(9, 'customer', 'Customer', 'public', 'End customer booking vehicles and shared seats'),
(10, 'supplier', 'Vehicle Supplier', 'partner', 'Fleet owner supplying vehicles, jobs and shared routes'),
(11, 'agency', 'Agency / Hotel', 'partner', 'Travel agency or hotel submitting hire jobs'),
(12, 'driver', 'Driver', 'partner', 'Verified chauffeur and shared-route driver'),
(13, 'corporate', 'Corporate Organization', 'partner', 'Business account with employee travel management');

INSERT INTO `permissions` (`id`, `slug`, `name`, `module`) VALUES
(1, 'admin.dashboard', 'View Admin Dashboard', 'dashboard'),
(2, 'users.manage', 'Manage Users & Roles', 'users'),
(3, 'kyc.review', 'Review KYC & Documents', 'kyc'),
(4, 'fleet.manage', 'Manage Fleet & Categories', 'fleet'),
(5, 'pricing.manage', 'Configure Pricing Engine', 'pricing'),
(6, 'bookings.manage', 'Manage Bookings & Quotations', 'bookings'),
(7, 'marketplace.manage', 'Manage Agency Marketplace', 'marketplace'),
(8, 'routes.manage', 'Manage Shared Routes', 'routes'),
(9, 'finance.view', 'View Financial Ledger & Invoices', 'finance'),
(10, 'finance.approve', 'Maker/Checker Financial Approvals', 'finance'),
(11, 'support.manage', 'Manage Support Tickets & Disputes', 'support'),
(12, 'cms.manage', 'Manage CMS & Translations', 'cms'),
(13, 'audit.view', 'View Audit Logs & Reports', 'audit'),
(14, 'settings.manage', 'Manage System Settings', 'settings');

INSERT INTO `role_permissions` (`role_id`, `permission_id`) VALUES
(1,1),(1,2),(1,3),(1,4),(1,5),(1,6),(1,7),(1,8),(1,9),(1,10),(1,11),(1,12),(1,13),(1,14),
(2,1),(2,4),(2,6),(2,7),(2,8),(2,11),
(3,1),(3,9),(3,10),(3,13),
(4,1),(4,3),
(5,1),(5,11),(5,6),
(6,1),(6,4),(6,5),
(7,1),(7,12),
(8,1),(8,9),(8,13);

INSERT INTO `users` (`id`, `uuid`, `full_name`, `email`, `phone`, `password_hash`, `preferred_lang`, `email_verified_at`, `phone_verified_at`, `mfa_enabled`, `status`) VALUES
(1, '11111111-1111-4111-8111-000000000001', 'Kasun Perera (Super Admin)', 'admin@transportlanka.com', '+94771000001', '$2y$10$RNTWQRstqpV/ATaw9B3HxuZ5giv1L/6/VYdeClYCyVr7Lhl0QFxgq', 'en', NOW(), NOW(), 0, 'active'),
(2, '11111111-1111-4111-8111-000000000002', 'Nimali Jayawardena (Finance)', 'finance@transportlanka.com', '+94771000002', '$2y$10$RNTWQRstqpV/ATaw9B3HxuZ5giv1L/6/VYdeClYCyVr7Lhl0QFxgq', 'en', NOW(), NOW(), 0, 'active'),
(3, '11111111-1111-4111-8111-000000000003', 'Ruwan Silva (Customer)', 'customer@transportlanka.com', '+94772000003', '$2y$10$RNTWQRstqpV/ATaw9B3HxuZ5giv1L/6/VYdeClYCyVr7Lhl0QFxgq', 'en', NOW(), NOW(), 0, 'active'),
(4, '11111111-1111-4111-8111-000000000004', 'Lanka Fleet Solutions', 'supplier@transportlanka.com', '+94773000004', '$2y$10$RNTWQRstqpV/ATaw9B3HxuZ5giv1L/6/VYdeClYCyVr7Lhl0QFxgq', 'en', NOW(), NOW(), 0, 'active'),
(5, '11111111-1111-4111-8111-000000000005', 'Kandy Heritage Travels', 'supplier2@transportlanka.com', '+94773000005', '$2y$10$RNTWQRstqpV/ATaw9B3HxuZ5giv1L/6/VYdeClYCyVr7Lhl0QFxgq', 'en', NOW(), NOW(), 0, 'active'),
(6, '11111111-1111-4111-8111-000000000006', 'Ceylon Voyages & Hotels', 'agency@transportlanka.com', '+94774000006', '$2y$10$RNTWQRstqpV/ATaw9B3HxuZ5giv1L/6/VYdeClYCyVr7Lhl0QFxgq', 'en', NOW(), NOW(), 0, 'active'),
(7, '11111111-1111-4111-8111-000000000007', 'Saman Kumara (Driver)', 'driver@transportlanka.com', '+94775000007', '$2y$10$RNTWQRstqpV/ATaw9B3HxuZ5giv1L/6/VYdeClYCyVr7Lhl0QFxgq', 'si', NOW(), NOW(), 0, 'active'),
(8, '11111111-1111-4111-8111-000000000008', 'Serendib Holdings PLC', 'corporate@transportlanka.com', '+94112000008', '$2y$10$RNTWQRstqpV/ATaw9B3HxuZ5giv1L/6/VYdeClYCyVr7Lhl0QFxgq', 'en', NOW(), NOW(), 0, 'active'),
(9, '11111111-1111-4111-8111-000000000009', 'Kavitha Rajendran (Customer)', 'kavitha@transportlanka.com', '+94772000009', '$2y$10$RNTWQRstqpV/ATaw9B3HxuZ5giv1L/6/VYdeClYCyVr7Lhl0QFxgq', 'ta', NOW(), NOW(), 0, 'active'),
(10, '11111111-1111-4111-8111-000000000010', 'Tharindu Bandara (Ops)', 'ops@transportlanka.com', '+94771000010', '$2y$10$RNTWQRstqpV/ATaw9B3HxuZ5giv1L/6/VYdeClYCyVr7Lhl0QFxgq', 'en', NOW(), NOW(), 0, 'active');

INSERT INTO `user_roles` (`user_id`, `role_id`) VALUES
(1,1),(2,3),(3,9),(4,10),(5,10),(6,11),(7,12),(8,13),(9,9),(10,2);

INSERT INTO `customer_profiles` (`id`, `user_id`, `nic_or_passport`, `driving_licence_no`, `licence_expiry`, `nationality`, `address_line`, `city`, `district`, `kyc_status`, `loyalty_points`) VALUES
(1, 3, '199214501234', 'B4567891', '2029-08-15', 'Sri Lankan', '45 Galle Road, Dehiwala', 'Colombo', 'Colombo', 'verified', 420),
(2, 9, '199567802345', 'B7891234', '2030-03-20', 'Sri Lankan', '18 Point Pedro Road', 'Jaffna', 'Jaffna', 'verified', 150);

INSERT INTO `supplier_profiles` (`id`, `user_id`, `business_name`, `business_reg_no`, `nic_no`, `base_city`, `district`, `address`, `service_radius_km`, `kyc_status`, `bank_verified`, `rating_avg`, `total_completed_jobs`, `is_recommended`) VALUES
(1, 4, 'Lanka Fleet Solutions (Pvt) Ltd', 'PV-00214589', '198511203344', 'Colombo', 'Colombo', '128 Nawala Road, Nugegoda', 250, 'verified', 1, 4.92, 148, 1),
(2, 5, 'Kandy Heritage Travels', 'CP-0088123', '198834509988', 'Kandy', 'Kandy', '22 Peradeniya Road, Kandy', 200, 'verified', 1, 4.85, 92, 1);

INSERT INTO `agency_profiles` (`id`, `user_id`, `organization_name`, `organization_type`, `sltda_reg_no`, `business_reg_no`, `city`, `address`, `default_agency_commission_pct`, `kyc_status`) VALUES
(1, 6, 'Ceylon Voyages & Boutique Hotels', 'travel_agency', 'SLTDA/TA/2024/0819', 'PV-00349912', 'Colombo', '72 Horton Place, Colombo 07', 5.00, 'verified');

INSERT INTO `driver_profiles` (`id`, `user_id`, `supplier_id`, `nic_no`, `licence_no`, `licence_classes`, `licence_expiry`, `languages_spoken`, `experience_years`, `base_city`, `kyc_status`, `availability_status`, `rating_avg`) VALUES
(1, 7, 1, '198622304455', 'B1239876', 'B,B1,C1,D1', '2029-11-30', 'English,Sinhala,Tamil', 9, 'Colombo', 'verified', 'available', 4.95);

INSERT INTO `corporate_profiles` (`id`, `user_id`, `company_name`, `business_reg_no`, `tax_vat_no`, `industry`, `city`, `address`, `monthly_credit_limit`, `negotiated_discount_pct`, `billing_cycle`, `kyc_status`) VALUES
(1, 8, 'Serendib Holdings PLC', 'PQ-0001928', 'VAT-114092831', 'Tea & Logistics Exports', 'Colombo', 'Level 14, World Trade Center, Colombo 01', 1500000.00, 12.00, 'monthly', 'verified');

INSERT INTO `organization_members` (`corporate_id`, `user_id`, `employee_name`, `employee_email`, `department`, `cost_center`, `member_role`, `monthly_limit`) VALUES
(1, 8, 'Dinesh Wickramasinghe', 'corporate@transportlanka.com', 'Executive', 'CC-EXEC-01', 'admin', 350000.00),
(1, NULL, 'Anushka Fernando', 'anushka@serendib.lk', 'Export Operations', 'CC-EXP-04', 'manager', 200000.00),
(1, NULL, 'Praveen Nadarajah', 'praveen@serendib.lk', 'Field Logistics', 'CC-LOG-02', 'employee', 120000.00);

INSERT INTO `bank_accounts` (`user_id`, `account_holder`, `bank_name`, `branch_name`, `account_number_masked`, `account_number_enc`, `is_primary`, `is_verified`) VALUES
(4, 'Lanka Fleet Solutions (Pvt) Ltd', 'Commercial Bank of Ceylon', 'Nugegoda', '****7841', 'ENC_001002347841', 1, 1),
(5, 'Kandy Heritage Travels', 'Sampath Bank', 'Kandy Super Branch', '****9120', 'ENC_004500129120', 1, 1),
(6, 'Ceylon Voyages & Boutique Hotels', 'Hatton National Bank', 'Cinnamon Gardens', '****3318', 'ENC_000801233318', 1, 1);

-- Vehicle Categories (All 13 Required Categories)
INSERT INTO `vehicle_categories` (`id`, `slug`, `name`, `name_si`, `name_ta`, `description`, `icon_class`, `base_daily_rate`, `is_active`, `sort_order`) VALUES
(1, 'economy-cars', 'Economy Cars', 'ආර්ථික මෝටර් රථ', 'சிக்கன கார்கள்', 'Fuel-efficient compact cars for city & island trips', 'fa-car-side', 7500.00, 1, 1),
(2, 'hatchbacks', 'Hatchbacks', 'හැච්බැක් රථ', 'ஹேட்ச்பேக்', 'Agile hatchbacks ideal for urban Sri Lankan roads', 'fa-car', 8500.00, 1, 2),
(3, 'sedans', 'Sedans', 'සෙඩාන් රථ', 'செடான் கார்கள்', 'Comfortable mid-size sedans for business and family travel', 'fa-car-rear', 12500.00, 1, 3),
(4, 'premium-cars', 'Premium Cars', 'ප්‍රිමියම් රථ', 'பிரீமியம் கார்கள்', 'Executive hybrid & turbo sedans with refined comfort', 'fa-gem', 19500.00, 1, 4),
(5, 'suvs', 'SUVs', 'SUV රථ', 'எஸ்யூவி', 'Spacious SUVs for hill country and family expeditions', 'fa-truck-monster', 24000.00, 1, 5),
(6, 'luxury-vehicles', 'Luxury Vehicles', 'සුඛෝපභෝගී රථ', 'சொகுசு வாகனங்கள்', 'Chauffeur-ready flagship luxury saloons', 'fa-crown', 42000.00, 1, 6),
(7, 'vans', 'Vans', 'වෑන් රථ', 'வேன்கள்', 'High-roof tourist vans for group tours & airport transfers', 'fa-van-shuttle', 17500.00, 1, 7),
(8, 'mini-buses', 'Mini Buses', 'මිනි බස් රථ', 'மினி பேருந்துகள்', '20-29 seater coaches for corporate & group tours', 'fa-bus-simple', 28000.00, 1, 8),
(9, 'passenger-buses', 'Passenger Buses', 'මගී බස් රථ', 'பயணிகள் பேருந்துகள்', '40-54 seater luxury express & tour coaches', 'fa-bus', 45000.00, 1, 9),
(10, '4x4-vehicles', '4x4 Vehicles', '4x4 රථ', '4x4 வாகனங்கள்', 'Rugged 4WD double cabs & safari vehicles', 'fa-compass', 26000.00, 1, 10),
(11, 'wedding-vehicles', 'Wedding Vehicles', 'මංගල රථ', 'திருமண வாகனங்கள்', 'Decorated luxury & classic bridal fleet', 'fa-heart', 38000.00, 1, 11),
(12, 'goods-transport', 'Goods Transport', 'භාණ්ඩ ප්‍රවාහන රථ', 'சரக்கு வாகனங்கள்', 'Commercial lorries and delivery trucks', 'fa-truck', 16000.00, 1, 12),
(13, 'recovery-vehicles', 'Recovery Vehicles', 'රිකවරි රථ', 'மீட்பு வாகனங்கள்', '24/7 flatbed vehicle breakdown & towing trucks', 'fa-truck-pickup', 18000.00, 1, 13);

-- Realistic Sri Lankan Vehicle Fleet
INSERT INTO `vehicles` (`id`, `supplier_id`, `category_id`, `title`, `make`, `model`, `manufacture_year`, `registration_no`, `fuel_type`, `transmission`, `fuel_efficiency_km_l`, `passenger_capacity`, `luggage_capacity`, `has_ac`, `accessibility_features`, `self_drive_allowed`, `with_driver_allowed`, `base_location`, `district`, `daily_rate_override`, `security_deposit`, `included_km_per_day`, `excess_km_rate`, `primary_image`, `insurance_expiry`, `revenue_licence_expiry`, `inspection_status`, `availability_status`, `admin_approved`, `is_featured`, `rating_avg`) VALUES
(1, 1, 1, 'Suzuki Alto K10 Automatic 2023', 'Suzuki', 'Alto K10', 2023, 'WP CBI-4821', 'petrol', 'automatic', 18.50, 4, 2, 1, 'ISOFIX Child Seat Ready', 1, 1, 'Colombo', 'Colombo', 7500.00, 20000.00, 100, 75.00, 'assets/images/vehicles/hatchback.png', '2027-08-15', '2027-06-30', 'passed', 'available', 1, 1, 4.88),
(2, 1, 3, 'Toyota Corolla Axio Hybrid 2021', 'Toyota', 'Axio Hybrid', 2021, 'WP CAX-9012', 'hybrid', 'automatic', 19.00, 4, 3, 1, 'Dual Airbags, Rear Camera', 1, 1, 'Colombo', 'Colombo', 13000.00, 30000.00, 100, 95.00, 'assets/images/vehicles/sedan.png', '2027-09-20', '2027-07-15', 'passed', 'available', 1, 1, 4.94),
(3, 1, 4, 'Toyota Premio G-Superior 2020', 'Toyota', 'Premio', 2020, 'WP CBG-3319', 'petrol', 'automatic', 13.50, 4, 3, 1, 'Leather Interior, Cruise Control', 1, 1, 'Negombo (BIA)', 'Gampaha', 19500.00, 40000.00, 100, 120.00, 'assets/images/vehicles/sedan.png', '2027-10-10', '2027-09-01', 'passed', 'available', 1, 1, 4.96),
(4, 1, 5, 'Honda Vezel RS Sensing Hybrid', 'Honda', 'Vezel', 2022, 'WP CBK-7721', 'hybrid', 'automatic', 16.50, 5, 4, 1, 'High Ground Clearance, USB-C', 1, 1, 'Colombo', 'Colombo', 22000.00, 45000.00, 100, 130.00, 'assets/images/vehicles/suv.png', '2027-11-05', '2027-08-22', 'passed', 'available', 1, 1, 4.91),
(5, 2, 7, 'Toyota KDH High Roof Tourist Van', 'Toyota', 'HiAce KDH', 2021, 'CP PH-5541', 'diesel', 'automatic', 10.50, 14, 12, 1, 'Dual AC, Reclining Seats, Wi-Fi', 0, 1, 'Kandy', 'Kandy', 18500.00, 0.00, 120, 135.00, 'assets/images/vehicles/van.png', '2027-07-30', '2027-07-30', 'passed', 'available', 1, 1, 4.95),
(6, 1, 6, 'Mercedes-Benz E200 AMG Line', 'Mercedes-Benz', 'E200', 2022, 'WP CBM-1008', 'petrol', 'automatic', 11.00, 4, 3, 1, 'VIP Chauffeur Spec, Wi-Fi', 0, 1, 'Colombo', 'Colombo', 45000.00, 0.00, 100, 250.00, 'assets/images/vehicles/luxury.png', '2027-12-01', '2027-10-15', 'passed', 'available', 1, 1, 4.99),
(7, 2, 10, 'Toyota Land Cruiser Prado TX-L', 'Toyota', 'Prado', 2021, 'CP CBL-8840', 'diesel', 'automatic', 9.00, 7, 5, 1, '4WD Hill Descent, Cool Box', 0, 1, 'Kandy', 'Kandy', 34000.00, 0.00, 100, 190.00, 'assets/images/vehicles/suv.png', '2027-08-19', '2027-08-19', 'passed', 'available', 1, 1, 4.90),
(8, 2, 8, 'Mitsubishi Rosa Luxury Mini Coach', 'Mitsubishi', 'Rosa', 2020, 'CP ND-4410', 'diesel', 'manual', 7.50, 28, 25, 1, 'PA Mic System, Luggage Bay', 0, 1, 'Galle', 'Galle', 29500.00, 0.00, 120, 180.00, 'assets/images/vehicles/bus.png', '2027-06-25', '2027-06-25', 'passed', 'available', 1, 1, 4.86),
(9, 1, 9, 'Yutong 45-Seater Express Coach', 'Yutong', 'ZK6122H9', 2022, 'WP NB-9920', 'diesel', 'manual', 5.50, 45, 45, 1, 'Wheelchair Lift, USB Charging, AC', 0, 1, 'Colombo', 'Colombo', 48000.00, 0.00, 150, 240.00, 'assets/images/vehicles/bus.png', '2027-11-12', '2027-10-01', 'passed', 'available', 1, 0, 4.92),
(10, 1, 11, 'BMW 520d Bridal Edition', 'BMW', '520d', 2021, 'WP CBJ-2201', 'diesel', 'automatic', 14.00, 4, 2, 1, 'Fresh Floral Ribbon Option', 0, 1, 'Colombo', 'Colombo', 39000.00, 0.00, 80, 220.00, 'assets/images/vehicles/luxury.png', '2027-09-14', '2027-09-14', 'passed', 'available', 1, 1, 4.97);

INSERT INTO `fuel_prices` (`fuel_type`, `grade_name`, `price_per_unit`, `effective_from`, `is_active`) VALUES
('petrol', 'Octane 92 Petrol', 332.00, '2026-12-01', 1),
('diesel', 'Auto Diesel', 307.00, '2026-12-01', 1),
('hybrid', 'Octane 95 Petrol', 368.00, '2026-12-01', 1),
('electric', 'Fast DC kWh Rate', 95.00, '2026-12-01', 1);

INSERT INTO `salary_rules` (`vehicle_tier`, `daily_salary`, `overtime_hourly_rate`, `bata_meal_allowance`, `night_out_allowance`, `accommodation_allowance`, `billable_days_per_month`, `is_active`) VALUES
('standard_car', 3500.00, 500.00, 1500.00, 2500.00, 3000.00, 26, 1),
('van_suv', 4500.00, 650.00, 1800.00, 3000.00, 3500.00, 26, 1),
('coach_luxury', 6000.00, 850.00, 2200.00, 3500.00, 4500.00, 26, 1);

INSERT INTO `rate_versions` (`category_id`, `service_mode`, `version_code`, `daily_rate`, `weekly_rate`, `monthly_rate`, `yearly_rate`, `included_km_daily`, `excess_km_charge`, `security_deposit`, `delivery_fee`, `collection_fee`, `late_return_hourly`, `pricing_method`, `markup_or_margin_pct`, `operating_overhead_pct`, `effective_from`, `is_active`) VALUES
(1, 'self_drive', 'RV-ECO-2026-01', 7500.00, 47500.00, 165000.00, 1800000.00, 100, 75.00, 20000.00, 1500.00, 1500.00, 800.00, 'markup', 18.00, 5.00, '2026-12-01', 1),
(3, 'self_drive', 'RV-SED-2026-01', 12500.00, 78000.00, 275000.00, 2950000.00, 100, 95.00, 30000.00, 2000.00, 2000.00, 1200.00, 'markup', 18.00, 5.00, '2026-12-01', 1),
(5, 'self_drive', 'RV-SUV-2026-01', 22000.00, 138000.00, 490000.00, 5400000.00, 100, 130.00, 45000.00, 2500.00, 2500.00, 1800.00, 'gross_margin', 20.00, 5.00, '2026-12-01', 1),
(7, 'with_driver', 'RV-VAN-2026-01', 18500.00, 118000.00, 420000.00, 4600000.00, 120, 135.00, 0.00, 0.00, 0.00, 1500.00, 'markup', 15.00, 5.00, '2026-12-01', 1);

INSERT INTO `package_rules` (`slug`, `title`, `package_type`, `min_days`, `included_km`, `discount_pct`, `base_package_price`, `description`, `is_active`) VALUES
('bia-colombo-city', 'BIA Airport to Colombo City Transfer', 'airport', 1, 45, 0.00, 8900.00, 'Direct highway express transfer with flight tracking & meet-and-greet', 1),
('bia-kandy-transfer', 'BIA Airport to Kandy Direct', 'airport', 1, 120, 0.00, 22500.00, 'Comfortable AC transfer straight from Katunayake to Kandy', 1),
('cultural-triangle-5d', '5-Day Cultural Triangle & Ella Explorer', 'tour', 5, 850, 10.00, 115000.00, 'Kandy, Sigiriya, Nuwara Eliya & Ella chauffeur-driven tour', 1),
('royal-bridal-4h', 'Royal Wedding 4-Hour VIP Package', 'wedding', 1, 50, 0.00, 39000.00, 'Decorated luxury vehicle with uniformed chauffeur', 1),
('long-term-monthly', '30-Day Executive Long-Term Lease', 'long_term', 30, 3000, 22.00, NULL, 'Discounted monthly vehicle rental with full maintenance', 1);

INSERT INTO `extras` (`code`, `name`, `pricing_unit`, `price`, `is_active`) VALUES
('CHILD_SEAT', 'ISOFIX Child Safety Seat', 'per_day', 1200.00, 1),
('PORTABLE_WIFI', '4G Unlimited Tourist Wi-Fi Router', 'per_day', 950.00, 1),
('FULL_CDW', 'Zero-Excess Collision Damage Waiver', 'per_day', 2500.00, 1),
('AIRPORT_MEET', 'Airport Arrival Name-Board Meet & Greet', 'per_booking', 1800.00, 1),
('WEDDING_DECOR', 'Fresh Orchid Bridal Car Decor', 'per_booking', 12500.00, 1);

INSERT INTO `promotions` (`promo_code`, `title`, `description`, `discount_type`, `discount_value`, `min_booking_amount`, `applicable_model`, `valid_from`, `valid_until`, `is_active`) VALUES
('LANKA10', '10% Welcome Island Discount', 'Save 10% on instant self-drive or with-driver bookings above LKR 15,000', 'percentage', 10.00, 15000.00, 'instant', '2026-01-01', '2027-12-31', 1),
('AIRPORT1500', 'LKR 1,500 Off Airport Transfers', 'Flat LKR 1,500 off BIA / Mattala highway transfers', 'fixed', 1500.00, 8000.00, 'all', '2026-01-01', '2027-12-31', 1),
('SHARE50', 'LKR 50 Off Shared Route Seats', 'Save LKR 50 per seat on intercity express shuttles', 'fixed', 50.00, 300.00, 'shared_route', '2026-01-01', '2027-12-31', 1);

-- Commission Rules
INSERT INTO `commission_versions` (`model_type`, `platform_commission_pct`, `shared_route_fee_fixed`, `effective_from`, `is_active`) VALUES
('agency_marketplace', 10.00, 0.00, '2026-01-01', 1),
('instant_booking', 12.00, 0.00, '2026-01-01', 1),
('shared_route', 0.00, 30.00, '2026-01-01', 1);

-- Sample Bookings (Model 1)
INSERT INTO `bookings` (`id`, `booking_ref`, `booking_model`, `customer_user_id`, `vehicle_id`, `supplier_id`, `driver_id`, `service_mode`, `pickup_location`, `dropoff_location`, `start_datetime`, `end_datetime`, `passenger_count`, `base_rental_amount`, `extras_amount`, `delivery_collection_fee`, `fuel_driver_amount`, `discount_amount`, `security_deposit`, `total_amount`, `advance_required`, `paid_amount`, `status`, `created_at`) VALUES
(1, 'TL-BK-261201', 'instant', 3, 2, 1, NULL, 'self_drive', 'Colombo Fort', 'Colombo Fort', '2026-12-19 09:00:00', '2026-12-22 09:00:00', 4, 39000.00, 2850.00, 0.00, 0.00, 3900.00, 30000.00, 67950.00, 25000.00, 67950.00, 'confirmed', '2026-12-15 10:15:00'),
(2, 'TL-BK-261202', 'instant', 9, 5, 2, 1, 'with_driver', 'Bandaranaike International Airport (BIA)', 'Kandy City Centre', '2026-12-17 15:00:00', '2026-12-19 18:00:00', 8, 55500.00, 1800.00, 0.00, 14500.00, 0.00, 0.00, 71800.00, 25000.00, 71800.00, 'assigned', '2026-12-14 14:20:00'),
(3, 'TL-BK-261195', 'instant', 3, 1, 1, NULL, 'self_drive', 'Nugegoda Branch', 'Nugegoda Branch', '2026-12-05 08:00:00', '2026-12-08 08:00:00', 2, 22500.00, 0.00, 0.00, 0.00, 0.00, 20000.00, 42500.00, 15000.00, 42500.00, 'completed', '2026-12-02 09:00:00');

INSERT INTO `assignments` (`booking_id`, `vehicle_id`, `driver_id`, `assigned_by`, `driver_acknowledged`, `status`) VALUES
(2, 5, 1, 1, 1, 'acknowledged');

-- Sample Inquiry & Quotation (Model 2)
INSERT INTO `inquiries` (`id`, `inquiry_ref`, `customer_user_id`, `category_id`, `preferred_vehicle_id`, `service_type`, `pickup_location`, `dropoff_location`, `start_datetime`, `end_datetime`, `estimated_km`, `passenger_count`, `special_requirements`, `assigned_staff_id`, `status`) VALUES
(1, 'TL-INQ-261201', 3, 7, 5, 'tour', 'Colombo 03', 'Ella & Yala Round Trip', '2026-12-24 07:00:00', '2026-12-28 19:00:00', 780, 9, 'Need English-speaking chauffeur familiar with Yala safari gates & baby seat', 10, 'quoted');

INSERT INTO `quote_versions` (`id`, `inquiry_id`, `version_no`, `quote_ref`, `base_cost`, `fuel_cost`, `driver_allowance`, `additional_charges`, `discount_amount`, `tax_amount`, `total_amount`, `deposit_required`, `notes`, `valid_until`, `is_current`, `status`, `created_by`) VALUES
(1, 1, 1, 'TL-QT-261201-V1', 92500.00, 22805.00, 25000.00, 6000.00, 5000.00, 0.00, 141305.00, 40000.00, 'Includes 5-day KDH High Roof Van, 780km fuel estimate, chauffeur bata & night-out.', '2026-12-22 23:59:59', 1, 'sent', 10);

-- Sample Agency Marketplace Jobs (Model 3 - Exact Prompt Example Included!)
INSERT INTO `agency_jobs` (`id`, `job_ref`, `agency_id`, `category_id`, `service_mode`, `pickup_location`, `dropoff_location`, `start_datetime`, `end_datetime`, `passenger_count`, `agreed_hire_fare`, `agency_commission_pct`, `platform_commission_pct`, `agency_commission_amount`, `platform_commission_amount`, `total_supplier_commission`, `customer_name_private`, `customer_phone_private`, `customer_notes_private`, `special_requirements`, `status`, `approved_by`, `approved_at`) VALUES
(1, 'TL-JOB-261201', 1, 7, 'with_driver', 'Bandaranaike International Airport (BIA)', 'Galle Fort Boutique Hotel', '2026-12-21 10:30:00', '2026-12-23 16:00:00', 6, 45000.00, 5.00, 10.00, 2250.00, 4500.00, 6750.00, 'Mr. Jonathan Reed (UK Guest)', '+447700900123', 'Flight UL504 arriving 10:00 AM. Guest pays balance in cash/voucher.', 'English speaking chauffeur, cold water bottles, clean KDH or luxury van.', 'published', 1, NOW()),
(2, 'TL-JOB-261202', 1, 4, 'with_driver', 'Shangri-La Colombo', 'Heritance Tea Factory, Kandapola', '2026-12-23 08:00:00', '2026-12-25 18:00:00', 2, 60000.00, 5.00, 10.00, 3000.00, 6000.00, 9000.00, 'Ms. Elena Novak', '+4915123456789', 'VIP honeymoon couple - quiet executive sedan required.', 'Executive Premio or Hybrid Sedan with suited driver.', 'pending_approval', NULL, NULL);

-- Sample Shared-Route Trips (Model 4 - Exact Pricing Example Included: LKR 300 + LKR 30 = LKR 330)
INSERT INTO `route_trips` (`id`, `trip_code`, `supplier_id`, `vehicle_id`, `driver_id`, `route_title`, `origin_city`, `destination_city`, `departure_datetime`, `estimated_arrival_datetime`, `seat_capacity`, `seat_layout_type`, `supplier_seat_fare`, `platform_service_fee`, `passenger_total_fare`, `luggage_allowance`, `status`, `approved_by`) VALUES
(1, 'TL-RT-CMB-KDY-01', 2, 5, 1, 'Colombo Fort to Kandy Intercity Express Shuttle', 'Colombo', 'Kandy', '2026-12-18 07:30:00', '2026-12-18 10:45:00', 12, 'van_3x4', 1200.00, 120.00, 1320.00, '1 Cabin Bag + 1 Medium Suitcase', 'approved', 1),
(2, 'TL-RT-CMB-GAL-02', 1, 8, 1, 'Colombo Makumbura to Galle Southern Expressway', 'Colombo', 'Galle', '2026-12-18 09:00:00', '2026-12-18 10:30:00', 24, '2x2', 850.00, 85.00, 935.00, '1 Suitcase + 1 Backpack', 'approved', 1),
(3, 'TL-RT-KDY-MAT-03', 2, 5, 1, 'Kandy to Matale Morning Commuter Van', 'Kandy', 'Matale', '2026-12-19 06:45:00', '2026-12-19 07:45:00', 12, 'van_3x4', 300.00, 30.00, 330.00, '1 Carry-on Bag', 'approved', 1);

INSERT INTO `route_stops` (`id`, `route_trip_id`, `stop_order`, `stop_name`, `stop_type`, `scheduled_time`) VALUES
(1, 1, 1, 'Colombo Fort (Central Station Gate)', 'boarding', '07:30:00'),
(2, 1, 2, 'Kadawatha Highway Interchange', 'boarding', '08:05:00'),
(3, 1, 3, 'Peradeniya Junction', 'dropoff', '10:25:00'),
(4, 1, 4, 'Kandy City Centre (Dalada Veediya)', 'dropoff', '10:45:00'),
(5, 2, 1, 'Makumbura Multimodal Center (Kottawa)', 'boarding', '09:00:00'),
(6, 2, 2, 'Pinnaduwa Exit', 'dropoff', '10:15:00'),
(7, 2, 3, 'Galle Fort Bus Stand', 'dropoff', '10:30:00'),
(8, 3, 1, 'Kandy Goods Shed Terminal', 'boarding', '06:45:00'),
(9, 3, 2, 'Akurana Town', 'both', '07:10:00'),
(10, 3, 3, 'Matale Clock Tower', 'dropoff', '07:45:00');

-- Generate seats for Trip 1 (12 seats), Trip 2 (24 seats), Trip 3 (12 seats)
INSERT INTO `seat_inventory` (`route_trip_id`, `seat_number`, `row_no`, `col_no`, `seat_type`, `status`) VALUES
(1,'A1',1,1,'window','booked'),(1,'A2',1,2,'aisle','available'),(1,'A3',1,3,'window','available'),
(1,'B1',2,1,'window','available'),(1,'B2',2,2,'aisle','available'),(1,'B3',2,3,'window','available'),
(1,'C1',3,1,'window','available'),(1,'C2',3,2,'aisle','available'),(1,'C3',3,3,'window','available'),
(1,'D1',4,1,'window','available'),(1,'D2',4,2,'aisle','available'),(1,'D3',4,3,'window','available'),

(2,'1A',1,1,'window','available'),(2,'1B',1,2,'aisle','available'),(2,'1C',1,3,'aisle','available'),(2,'1D',1,4,'window','available'),
(2,'2A',2,1,'window','available'),(2,'2B',2,2,'aisle','available'),(2,'2C',2,3,'aisle','available'),(2,'2D',2,4,'window','available'),
(2,'3A',3,1,'window','available'),(2,'3B',3,2,'aisle','available'),(2,'3C',3,3,'aisle','available'),(2,'3D',3,4,'window','available'),
(2,'4A',4,1,'window','available'),(2,'4B',4,2,'aisle','available'),(2,'4C',4,3,'aisle','available'),(2,'4D',4,4,'window','available'),
(2,'5A',5,1,'window','available'),(2,'5B',5,2,'aisle','available'),(2,'5C',5,3,'aisle','available'),(2,'5D',5,4,'window','available'),
(2,'6A',6,1,'window','available'),(2,'6B',6,2,'aisle','available'),(2,'6C',6,3,'aisle','available'),(2,'6D',6,4,'window','available'),

(3,'A1',1,1,'window','available'),(3,'A2',1,2,'aisle','available'),(3,'A3',1,3,'window','available'),
(3,'B1',2,1,'window','available'),(3,'B2',2,2,'aisle','available'),(3,'B3',2,3,'window','available'),
(3,'C1',3,1,'window','available'),(3,'C2',3,2,'aisle','available'),(3,'C3',3,3,'window','available'),
(3,'D1',4,1,'window','available'),(3,'D2',4,2,'aisle','available'),(3,'D3',4,3,'window','available');

INSERT INTO `passenger_bookings` (`id`, `booking_ref`, `route_trip_id`, `customer_user_id`, `boarding_stop_id`, `dropoff_stop_id`, `seat_count`, `seat_numbers_csv`, `passenger_name`, `passenger_phone`, `passenger_nic`, `supplier_fare_total`, `platform_fee_total`, `total_paid`, `status`) VALUES
(1, 'TL-SR-261201', 1, 3, 1, 4, 1, 'A1', 'Ruwan Silva', '+94772000003', '199214501234', 1200.00, 120.00, 1320.00, 'confirmed');

UPDATE `seat_inventory` SET `passenger_booking_id` = 1 WHERE `route_trip_id` = 1 AND `seat_number` = 'A1';

INSERT INTO `tickets` (`passenger_booking_id`, `ticket_code`, `qr_payload`, `boarding_status`) VALUES
(1, 'TKT-261201-A1', 'TLQR|TKT-261201-A1|TRIP:1|SEAT:A1|HASH:9f82a1c4', 'valid');

-- Financial Accounts & Initial Ledger
INSERT INTO `ledger_accounts` (`id`, `code`, `name`, `account_type`) VALUES
(1, '1010-CASH', 'Platform Bank & Gateway Clearing', 'asset'),
(2, '2010-ESCROW', 'Security Deposits Held', 'liability'),
(3, '2020-SUP-PAY', 'Supplier Payable Liability', 'liability'),
(4, '2030-AGC-PAY', 'Agency Commission Payable', 'liability'),
(5, '4010-PLAT-REV', 'Platform Commission & Fee Revenue', 'revenue'),
(6, '5010-GATEWAY', 'Payment Gateway Fees', 'expense'),
(7, '2040-REFUND', 'Refunds Payable', 'liability');

INSERT INTO `payment_intents` (`id`, `payment_ref`, `idempotency_key`, `payer_user_id`, `payable_type`, `payable_id`, `payment_method`, `amount`, `currency`, `status`, `verified_at`) VALUES
(1, 'PAY-261201-01', 'idem-bk-1', 3, 'booking', 1, 'online_gateway', 67950.00, 'LKR', 'paid', '2026-12-15 10:17:00'),
(2, 'PAY-261202-01', 'idem-bk-2', 9, 'booking', 2, 'online_gateway', 71800.00, 'LKR', 'paid', '2026-12-14 14:25:00'),
(3, 'PAY-261195-01', 'idem-bk-3', 3, 'booking', 3, 'online_gateway', 42500.00, 'LKR', 'paid', '2026-12-02 09:05:00'),
(4, 'PAY-261201-SR1', 'idem-sr-1', 3, 'shared_seat', 1, 'online_gateway', 1320.00, 'LKR', 'paid', '2026-12-16 11:00:00');

INSERT INTO `invoices` (`id`, `invoice_no`, `user_id`, `source_type`, `source_id`, `subtotal`, `tax_amount`, `discount_amount`, `total_amount`, `paid_amount`, `status`) VALUES
(1, 'INV-TL-261201', 3, 'booking', 1, 71850.00, 0.00, 3900.00, 67950.00, 67950.00, 'paid'),
(2, 'INV-TL-261202', 9, 'booking', 2, 71800.00, 0.00, 0.00, 71800.00, 71800.00, 'paid'),
(3, 'INV-TL-261195', 3, 'booking', 3, 42500.00, 0.00, 0.00, 42500.00, 42500.00, 'paid');

INSERT INTO `receipts` (`receipt_no`, `payment_intent_id`, `invoice_id`, `user_id`, `amount`) VALUES
('REC-TL-261201', 1, 1, 3, 67950.00),
('REC-TL-261202', 2, 2, 9, 71800.00),
('REC-TL-261195', 3, 3, 3, 42500.00);

INSERT INTO `ledger_entries` (`transaction_group`, `account_id`, `entry_type`, `amount`, `reference_type`, `reference_id`, `description`) VALUES
('grp-0001', 1, 'debit', 67950.00, 'payment_intent', 1, 'Booking TL-BK-261201 customer collection'),
('grp-0001', 2, 'credit', 30000.00, 'payment_intent', 1, 'Security deposit held for TL-BK-261201'),
('grp-0001', 3, 'credit', 33404.00, 'payment_intent', 1, 'Supplier payable for TL-BK-261201'),
('grp-0001', 5, 'credit', 4546.00, 'payment_intent', 1, 'Platform 12% commission on rental'),
('grp-0002', 1, 'debit', 1320.00, 'payment_intent', 4, 'Shared route ticket TL-SR-261201'),
('grp-0002', 3, 'credit', 1200.00, 'payment_intent', 4, 'Supplier payable for seat A1'),
('grp-0002', 5, 'credit', 120.00, 'payment_intent', 4, 'Platform shared-route service fee');

-- Support & Notifications
INSERT INTO `support_tickets` (`ticket_ref`, `user_id`, `booking_id`, `category`, `severity`, `subject`, `description`, `assigned_agent_id`, `status`) VALUES
('SUP-261201', 3, 1, 'booking_issue', 'low', 'Requesting early pickup at 08:00 AM', 'Can I collect the Axio Hybrid at 08:00 AM instead of 09:00 AM in Colombo Fort?', 10, 'in_progress');

INSERT INTO `notifications` (`user_id`, `channel`, `event_type`, `title`, `message`, `link_url`, `is_read`) VALUES
(3, 'in_app', 'booking_confirmed', 'Booking TL-BK-261201 Confirmed', 'Your Toyota Corolla Axio Hybrid is confirmed for 19 Dec 2026.', 'customer/bookings/', 0),
(4, 'in_app', 'agency_job_published', 'New Agency Hire Job TL-JOB-261201', 'BIA Airport to Galle Fort Boutique Hotel (LKR 45,000) is open for claim.', 'supplier/jobs/', 0),
(7, 'in_app', 'driver_assigned', 'New Trip Assigned: TL-BK-261202', 'Airport pickup for 8 passengers to Kandy City Centre.', 'driver/trips/', 0);

-- Home Page Banners (cinematic landscape image/video — no square car cards)
INSERT INTO `home_banners`
  (`sort_order`, `is_active`, `media_type`, `media_path`, `badge`, `title`, `subtitle`,
   `cta_primary_label`, `cta_primary_url`, `cta_secondary_label`, `cta_secondary_url`)
VALUES
(1, 1, 'image', 'assets/images/banners/banner-coast.jpg',
 'One Island. Every Journey.',
 'Rent, Ride & Explore Sri Lanka',
 'Self-drive, chauffeur tours, airport transfers and shared seats with clear LKR pricing.',
 'Self Drive', 'self-drive.php', 'Shared Routes', 'shared-routes.php'),
(2, 1, 'image', 'assets/images/banners/banner-hills.jpg',
 'Upcountry chauffeur tours',
 'Travel Kandy, Ella & Galle',
 'Verified chauffeurs, fuel-aware quotes and highway transfers with no hidden surcharges.',
 'With Driver', 'with-driver.php', 'Airport Transfers', 'airport-transfers.php'),
(3, 1, 'image', 'assets/images/banners/banner-city.jpg',
 'TransportLanka.com',
 'Luxury Saloons & Intercity Seats',
 'Book bridal fleets, agency hires or exact seats with instant QR boarding passes.',
 'Shared Routes', 'shared-routes.php', 'Wedding & VIP', 'wedding-vip.php');

-- CMS Pages
INSERT INTO `cms_pages` (`slug`, `title_en`, `title_si`, `title_ta`, `content_en`) VALUES
('about', 'About TransportLanka.com', 'TransportLanka.com පිළිබඳව', 'TransportLanka.com பற்றி', 'TransportLanka.com ("One Island. Every Journey.") is Sri Lanka\'s unified transportation marketplace connecting travellers, verified vehicle suppliers, hotels, travel agencies, chauffeurs, and corporate enterprises under one transparent, secure platform.'),
('terms', 'Terms and Conditions', 'නියමයන් සහ කොන්දේසි', 'விதிமுறைகள் மற்றும் நிபந்தனைகள்', 'All instant bookings, quotations, agency hires, and shared-route seat reservations on TransportLanka.com are governed by Sri Lankan transport and consumer protection laws. Self-drive renters must present a valid Sri Lankan or International Driving Permit and NIC/Passport.'),
('privacy', 'Privacy Policy', 'පෞද්ගලිකත්ව ප්‍රතිපත්තිය', 'தனியுரிமைக் கொள்கை', 'TransportLanka.com stores KYC documents (NIC, Passport, Driving Licence, Business Registration) in encrypted private storage accessible strictly to authorized compliance reviewers. Payment card details are never stored on platform servers.');

-- System Settings
INSERT INTO `system_settings` (`setting_key`, `setting_value`, `setting_group`) VALUES
('site_name', 'TransportLanka.com', 'general'),
('tagline', 'One Island. Every Journey.', 'general'),
('default_currency', 'LKR', 'general'),
('default_timezone', 'Asia/Colombo', 'general'),
('support_email', 'support@transportlanka.com', 'contact'),
('support_hotline', '+94 775 61 68 69', 'contact'),
('social_facebook', 'https://www.facebook.com/chandilagroups/', 'social'),
('social_instagram', '', 'social'),
('social_whatsapp', 'https://wa.me/94775616869', 'social'),
('social_tiktok', '', 'social'),
('payhere_sandbox_mode', '1', 'integrations'),
('sms_gateway_configured', '0', 'integrations'),
('whatsapp_api_configured', '0', 'integrations'),
('google_maps_configured', '0', 'integrations'),
('ai_ocr_provider', 'heuristic_local', 'integrations'),
('shared_route_complaint_window_hours', '24', 'finance'),
('inventory_hold_minutes', '15', 'booking');

SET FOREIGN_KEY_CHECKS = 1;
