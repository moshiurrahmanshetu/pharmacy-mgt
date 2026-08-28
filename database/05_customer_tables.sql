-- =============================================================================
-- Pharmacy Management System - Phase 5 Customer & Prescription Schema
-- File: database/05_customer_tables.sql
-- Description: Customers, Prescriptions, and Sales Table Extension
-- =============================================================================

USE `pharmacy_db`;

-- -----------------------------------------------------------------------------
-- 1. Table structure for table `customers`
-- -----------------------------------------------------------------------------
CREATE TABLE IF NOT EXISTS `customers` (
  `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `full_name` VARCHAR(150) NOT NULL,
  `phone` VARCHAR(30) NOT NULL,
  `email` VARCHAR(100) DEFAULT NULL,
  `address` TEXT DEFAULT NULL,
  `date_of_birth` DATE DEFAULT NULL,
  `gender` ENUM('male', 'female', 'other') DEFAULT NULL,
  `notes` TEXT DEFAULT NULL,
  `created_by` INT UNSIGNED NOT NULL,
  `created_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  UNIQUE KEY `idx_customer_phone` (`phone`),
  INDEX `idx_customer_name` (`full_name`),
  INDEX `idx_customer_creator` (`created_by`),
  CONSTRAINT `fk_customers_user` 
    FOREIGN KEY (`created_by`) 
    REFERENCES `users` (`id`) 
    ON DELETE RESTRICT 
    ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- -----------------------------------------------------------------------------
-- 2. Table structure for table `prescriptions`
-- -----------------------------------------------------------------------------
CREATE TABLE IF NOT EXISTS `prescriptions` (
  `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `customer_id` INT UNSIGNED NOT NULL,
  `doctor_name` VARCHAR(150) DEFAULT NULL,
  `prescription_date` DATE NOT NULL,
  `file_path` VARCHAR(255) DEFAULT NULL,
  `notes` TEXT DEFAULT NULL,
  `uploaded_by` INT UNSIGNED NOT NULL,
  `created_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  INDEX `idx_prescription_customer` (`customer_id`),
  INDEX `idx_prescription_date` (`prescription_date`),
  INDEX `idx_prescription_uploader` (`uploaded_by`),
  CONSTRAINT `fk_prescriptions_customer` 
    FOREIGN KEY (`customer_id`) 
    REFERENCES `customers` (`id`) 
    ON DELETE CASCADE 
    ON UPDATE CASCADE,
  CONSTRAINT `fk_prescriptions_user` 
    FOREIGN KEY (`uploaded_by`) 
    REFERENCES `users` (`id`) 
    ON DELETE RESTRICT 
    ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- -----------------------------------------------------------------------------
-- 3. Extend table `sales` with nullable `customer_id` foreign key
-- -----------------------------------------------------------------------------
SET @dbname = DATABASE();
SET @tablename = 'sales';
SET @columnname = 'customer_id';
SET @preparedStatement = (SELECT IF(
  (
    SELECT COUNT(*) FROM INFORMATION_SCHEMA.COLUMNS
    WHERE
      (table_name = @tablename)
      AND (table_schema = @dbname)
      AND (column_name = @columnname)
  ) > 0,
  "SELECT 1",
  "ALTER TABLE `sales` ADD COLUMN `customer_id` INT UNSIGNED NULL AFTER `customer_phone`, ADD CONSTRAINT `fk_sales_customer` FOREIGN KEY (`customer_id`) REFERENCES `customers` (`id`) ON DELETE SET NULL ON UPDATE CASCADE;"
));
PREPARE alterIfNotExists FROM @preparedStatement;
EXECUTE alterIfNotExists;
DEALLOCATE PREPARE alterIfNotExists;

-- -----------------------------------------------------------------------------
-- Sample Seed Data for Testing Customers
-- -----------------------------------------------------------------------------
INSERT INTO `customers` (`id`, `full_name`, `phone`, `email`, `address`, `date_of_birth`, `gender`, `notes`, `created_by`) VALUES
  (1, 'Emily Watson', '+1 (555) 123-4567', 'emily.watson@example.com', '45 Baker St, Apt 3B, New York, NY', '1988-04-12', 'female', 'Allergic to Penicillin-based compounds.', 1),
  (2, 'David Miller', '+1 (555) 987-6543', 'david.miller@example.com', '12 Pine Ridge Rd, Springfield, IL', '1975-11-28', 'male', 'Hypertension patient. Regular prescription refills.', 1)
ON DUPLICATE KEY UPDATE `full_name` = VALUES(`full_name`);
