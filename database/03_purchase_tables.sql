-- =============================================================================
-- Pharmacy Management System - Phase 3 Purchase & Supplier Schema
-- File: database/03_purchase_tables.sql
-- Description: Suppliers, Purchases (Invoices), and Purchase Items
-- =============================================================================

USE `pharmacy_db`;

-- -----------------------------------------------------------------------------
-- 1. Table structure for table `suppliers`
-- -----------------------------------------------------------------------------
CREATE TABLE IF NOT EXISTS `suppliers` (
  `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `supplier_name` VARCHAR(150) NOT NULL,
  `company_name` VARCHAR(150) DEFAULT NULL,
  `phone` VARCHAR(30) DEFAULT NULL,
  `email` VARCHAR(100) DEFAULT NULL,
  `address` TEXT DEFAULT NULL,
  `contact_person` VARCHAR(100) DEFAULT NULL,
  `status` ENUM('active', 'inactive') NOT NULL DEFAULT 'active',
  `created_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  INDEX `idx_supplier_name` (`supplier_name`),
  INDEX `idx_supplier_company` (`company_name`),
  INDEX `idx_supplier_status` (`status`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- -----------------------------------------------------------------------------
-- 2. Table structure for table `purchases` (Invoice Header)
-- -----------------------------------------------------------------------------
CREATE TABLE IF NOT EXISTS `purchases` (
  `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `invoice_number` VARCHAR(50) NOT NULL,
  `supplier_id` INT UNSIGNED NOT NULL,
  `purchase_date` DATE NOT NULL,
  `total_amount` DECIMAL(10,2) NOT NULL DEFAULT 0.00,
  `discount` DECIMAL(10,2) NOT NULL DEFAULT 0.00,
  `paid_amount` DECIMAL(10,2) NOT NULL DEFAULT 0.00,
  `due_amount` DECIMAL(10,2) NOT NULL DEFAULT 0.00,
  `created_by` INT UNSIGNED NOT NULL,
  `created_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  UNIQUE KEY `idx_purchase_invoice` (`invoice_number`),
  INDEX `idx_purchase_supplier` (`supplier_id`),
  INDEX `idx_purchase_date` (`purchase_date`),
  INDEX `idx_purchase_creator` (`created_by`),
  CONSTRAINT `fk_purchases_supplier` 
    FOREIGN KEY (`supplier_id`) 
    REFERENCES `suppliers` (`id`) 
    ON DELETE RESTRICT 
    ON UPDATE CASCADE,
  CONSTRAINT `fk_purchases_user` 
    FOREIGN KEY (`created_by`) 
    REFERENCES `users` (`id`) 
    ON DELETE RESTRICT 
    ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- -----------------------------------------------------------------------------
-- 3. Table structure for table `purchase_items` (Invoice Line Items)
-- -----------------------------------------------------------------------------
CREATE TABLE IF NOT EXISTS `purchase_items` (
  `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `purchase_id` INT UNSIGNED NOT NULL,
  `medicine_id` INT UNSIGNED NOT NULL,
  `batch_number` VARCHAR(100) NOT NULL,
  `expiry_date` DATE NOT NULL,
  `quantity` INT NOT NULL,
  `purchase_price` DECIMAL(10,2) NOT NULL,
  `subtotal` DECIMAL(10,2) NOT NULL,
  PRIMARY KEY (`id`),
  INDEX `idx_item_purchase` (`purchase_id`),
  INDEX `idx_item_medicine` (`medicine_id`),
  INDEX `idx_item_batch` (`batch_number`),
  CONSTRAINT `fk_items_purchase` 
    FOREIGN KEY (`purchase_id`) 
    REFERENCES `purchases` (`id`) 
    ON DELETE CASCADE 
    ON UPDATE CASCADE,
  CONSTRAINT `fk_items_medicine` 
    FOREIGN KEY (`medicine_id`) 
    REFERENCES `medicines` (`id`) 
    ON DELETE RESTRICT 
    ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- -----------------------------------------------------------------------------
-- Sample Seed Data for Phase 3 Suppliers
-- -----------------------------------------------------------------------------
INSERT INTO `suppliers` (`id`, `supplier_name`, `company_name`, `phone`, `email`, `address`, `contact_person`, `status`) VALUES
  (1, 'Global Med Supply Co.', 'Global Healthcare Logistics Ltd.', '+1 (555) 234-5678', 'orders@globalmedsupply.com', '742 Evergreen Terrace, Sector 4, Springfield', 'Robert Vance', 'active'),
  (2, 'Apex Pharma Distributors', 'Apex Pharmaceuticals Corp.', '+1 (555) 876-5432', 'sales@apexpharma.net', '120 Innovation Way, Suite 300, Boston, MA', 'Sarah Jenkins', 'active'),
  (3, 'CarePlus Therapeutics', 'CarePlus BioHealth Inc.', '+1 (555) 345-6789', 'distribution@careplusbio.com', '45 Medical Center Blvd, Houston, TX', 'Michael Chang', 'active')
ON DUPLICATE KEY UPDATE `supplier_name` = VALUES(`supplier_name`);
