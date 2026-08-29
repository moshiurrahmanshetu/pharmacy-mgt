-- =============================================================================
-- Pharmacy Management System - Phase 6 Settings & Alter Schema
-- File: database/06_settings_and_alter.sql
-- Description: System Settings Table (Single-row configuration)
-- =============================================================================

USE `pharmacy_db`;

-- -----------------------------------------------------------------------------
-- Table structure for table `settings`
-- -----------------------------------------------------------------------------
CREATE TABLE IF NOT EXISTS `settings` (
  `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `pharmacy_name` VARCHAR(150) NOT NULL DEFAULT 'MediCare Pharmacy',
  `address` TEXT DEFAULT NULL,
  `phone` VARCHAR(50) DEFAULT NULL,
  `logo` VARCHAR(255) DEFAULT NULL,
  `invoice_prefix` VARCHAR(20) NOT NULL DEFAULT 'INV-',
  `purchase_invoice_prefix` VARCHAR(20) NOT NULL DEFAULT 'PUR-',
  `currency_symbol` VARCHAR(10) NOT NULL DEFAULT '৳',
  `tax_percent` DECIMAL(5,2) NOT NULL DEFAULT 0.00,
  `invoice_footer` TEXT DEFAULT NULL,
  `updated_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- -----------------------------------------------------------------------------
-- Seed default system settings (Row id=1)
-- -----------------------------------------------------------------------------
INSERT INTO `settings` (`id`, `pharmacy_name`, `address`, `phone`, `logo`, `invoice_prefix`, `purchase_invoice_prefix`, `currency_symbol`, `tax_percent`, `invoice_footer`)
VALUES (
  1,
  'MediCare Pharmacy',
  '742 Evergreen Medical Plaza, Sector 4, Dhaka, Bangladesh',
  '+880 1711-000000',
  'logo.svg',
  'INV-',
  'PUR-',
  '৳',
  0.00,
  'Thank you for your purchase! Please keep this receipt for warranty and return purposes.'
)
ON DUPLICATE KEY UPDATE 
  `pharmacy_name` = VALUES(`pharmacy_name`),
  `address` = VALUES(`address`),
  `phone` = VALUES(`phone`),
  `invoice_prefix` = VALUES(`invoice_prefix`),
  `purchase_invoice_prefix` = VALUES(`purchase_invoice_prefix`),
  `currency_symbol` = VALUES(`currency_symbol`),
  `tax_percent` = VALUES(`tax_percent`),
  `invoice_footer` = VALUES(`invoice_footer`);
