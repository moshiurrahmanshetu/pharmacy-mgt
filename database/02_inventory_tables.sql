-- =============================================================================
-- Pharmacy Management System - Phase 2 Inventory Schema
-- File: database/02_inventory_tables.sql
-- Description: Categories, Medicines, and Medicine Batches with Foreign Keys
-- =============================================================================

USE `pharmacy_db`;

-- -----------------------------------------------------------------------------
-- 1. Table structure for table `categories`
-- -----------------------------------------------------------------------------
CREATE TABLE IF NOT EXISTS `categories` (
  `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `name` VARCHAR(100) NOT NULL,
  `status` ENUM('active', 'inactive') NOT NULL DEFAULT 'active',
  `created_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  UNIQUE KEY `idx_category_name` (`name`),
  INDEX `idx_category_status` (`status`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- -----------------------------------------------------------------------------
-- 2. Table structure for table `medicines`
-- -----------------------------------------------------------------------------
CREATE TABLE IF NOT EXISTS `medicines` (
  `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `name` VARCHAR(200) NOT NULL,
  `generic_name` VARCHAR(200) DEFAULT NULL,
  `category_id` INT UNSIGNED NOT NULL,
  `manufacturer` VARCHAR(150) DEFAULT NULL,
  `medicine_type` VARCHAR(50) DEFAULT 'Tablet',
  `strength` VARCHAR(50) DEFAULT NULL,
  `unit` VARCHAR(50) DEFAULT 'Box',
  `purchase_price` DECIMAL(10,2) NOT NULL DEFAULT 0.00,
  `selling_price` DECIMAL(10,2) NOT NULL DEFAULT 0.00,
  `minimum_stock` INT NOT NULL DEFAULT 10,
  `description` TEXT DEFAULT NULL,
  `status` ENUM('active', 'inactive') NOT NULL DEFAULT 'active',
  `created_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `updated_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  INDEX `idx_med_name` (`name`),
  INDEX `idx_med_generic` (`generic_name`),
  INDEX `idx_med_category` (`category_id`),
  INDEX `idx_med_status` (`status`),
  CONSTRAINT `fk_medicines_category` 
    FOREIGN KEY (`category_id`) 
    REFERENCES `categories` (`id`) 
    ON DELETE RESTRICT 
    ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- -----------------------------------------------------------------------------
-- 3. Table structure for table `medicine_batches`
-- -----------------------------------------------------------------------------
CREATE TABLE IF NOT EXISTS `medicine_batches` (
  `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `medicine_id` INT UNSIGNED NOT NULL,
  `batch_number` VARCHAR(100) NOT NULL,
  `expiry_date` DATE NOT NULL,
  `quantity` INT NOT NULL DEFAULT 0,
  `created_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `updated_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  INDEX `idx_batch_medicine` (`medicine_id`),
  INDEX `idx_batch_expiry` (`expiry_date`),
  UNIQUE KEY `unique_batch_per_medicine` (`medicine_id`, `batch_number`),
  CONSTRAINT `fk_batches_medicine` 
    FOREIGN KEY (`medicine_id`) 
    REFERENCES `medicines` (`id`) 
    ON DELETE CASCADE 
    ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- -----------------------------------------------------------------------------
-- Sample Seed Data for Phase 2
-- -----------------------------------------------------------------------------

-- Sample Categories
INSERT INTO `categories` (`id`, `name`, `status`) VALUES
  (1, 'Antibiotics', 'active'),
  (2, 'Analgesics & Pain Relief', 'active'),
  (3, 'Antihistamines & Allergy', 'active'),
  (4, 'Cardiovascular & Hypertension', 'active'),
  (5, 'Vitamins & Supplements', 'active')
ON DUPLICATE KEY UPDATE `name` = VALUES(`name`);

-- Sample Medicines
INSERT INTO `medicines` (`id`, `name`, `generic_name`, `category_id`, `manufacturer`, `medicine_type`, `strength`, `unit`, `purchase_price`, `selling_price`, `minimum_stock`, `description`, `status`) VALUES
  (1, 'Amoxicillin 500mg', 'Amoxicillin Trihydrate', 1, 'GlaxoSmithKline', 'Capsule', '500mg', 'Box', 8.50, 12.00, 20, 'Broad-spectrum penicillin antibiotic used for bacterial infections.', 'active'),
  (2, 'Paracetamol Extra', 'Acetaminophen / Caffeine', 2, 'Square Pharmaceuticals', 'Tablet', '500mg/65mg', 'Strip', 2.00, 3.50, 50, 'Effective relief for headache, muscular aches, and fever.', 'active'),
  (3, 'Cetirizine 10mg', 'Cetirizine Hydrochloride', 3, 'Beximco Pharma', 'Tablet', '10mg', 'Box', 4.00, 6.50, 15, 'Non-drowsy antihistamine for allergy and hay fever symptoms.', 'active'),
  (4, 'Azithromycin 250mg', 'Azithromycin Monohydrate', 1, 'Pfizer Ltd.', 'Tablet', '250mg', 'Box', 14.00, 19.50, 25, 'Macrolide antibiotic for respiratory and skin infections.', 'active'),
  (5, 'Amlodipine 5mg', 'Amlodipine Besylate', 4, 'Novartis', 'Tablet', '5mg', 'Box', 6.00, 9.00, 10, 'Calcium channel blocker for management of hypertension.', 'active')
ON DUPLICATE KEY UPDATE `name` = VALUES(`name`);

-- Sample Batches (including Valid, Near Expiry, and Expired for testing)
INSERT INTO `medicine_batches` (`id`, `medicine_id`, `batch_number`, `expiry_date`, `quantity`) VALUES
  (1, 1, 'AMX-2026-01', DATE_ADD(CURRENT_DATE, INTERVAL 365 DAY), 85),
  (2, 1, 'AMX-2026-02', DATE_ADD(CURRENT_DATE, INTERVAL 60 DAY), 15),
  (3, 2, 'PCM-2025-A1', DATE_ADD(CURRENT_DATE, INTERVAL 400 DAY), 120),
  (4, 2, 'PCM-2024-X9', DATE_SUB(CURRENT_DATE, INTERVAL 15 DAY), 5),
  (5, 3, 'CTZ-2026-08', DATE_ADD(CURRENT_DATE, INTERVAL 45 DAY), 8),
  (6, 4, 'AZT-2027-11', DATE_ADD(CURRENT_DATE, INTERVAL 500 DAY), 50),
  (7, 5, 'AML-2026-04', DATE_ADD(CURRENT_DATE, INTERVAL 75 DAY), 4)
ON DUPLICATE KEY UPDATE `quantity` = VALUES(`quantity`), `expiry_date` = VALUES(`expiry_date`);
