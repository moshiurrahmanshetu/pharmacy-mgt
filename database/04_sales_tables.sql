-- =============================================================================
-- Pharmacy Management System - Phase 4 Sales & POS Schema
-- File: database/04_sales_tables.sql
-- Description: Sales invoices and Line Items with Batch Tracking Foreign Keys
-- =============================================================================

USE `pharmacy_db`;

-- -----------------------------------------------------------------------------
-- 1. Table structure for table `sales` (Sale Invoice Header)
-- -----------------------------------------------------------------------------
CREATE TABLE IF NOT EXISTS `sales` (
  `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `invoice_number` VARCHAR(50) NOT NULL,
  `customer_name` VARCHAR(150) DEFAULT 'Walk-in Customer',
  `customer_phone` VARCHAR(30) DEFAULT NULL,
  `subtotal` DECIMAL(10,2) NOT NULL DEFAULT 0.00,
  `discount` DECIMAL(10,2) NOT NULL DEFAULT 0.00,
  `grand_total` DECIMAL(10,2) NOT NULL DEFAULT 0.00,
  `paid_amount` DECIMAL(10,2) NOT NULL DEFAULT 0.00,
  `due_amount` DECIMAL(10,2) NOT NULL DEFAULT 0.00,
  `sold_by` INT UNSIGNED NOT NULL,
  `sale_date` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  UNIQUE KEY `idx_sale_invoice` (`invoice_number`),
  INDEX `idx_sale_date` (`sale_date`),
  INDEX `idx_sale_seller` (`sold_by`),
  INDEX `idx_sale_customer_phone` (`customer_phone`),
  CONSTRAINT `fk_sales_user` 
    FOREIGN KEY (`sold_by`) 
    REFERENCES `users` (`id`) 
    ON DELETE RESTRICT 
    ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- -----------------------------------------------------------------------------
-- 2. Table structure for table `sale_items` (Sale Line Items)
-- -----------------------------------------------------------------------------
CREATE TABLE IF NOT EXISTS `sale_items` (
  `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `sale_id` INT UNSIGNED NOT NULL,
  `medicine_id` INT UNSIGNED NOT NULL,
  `batch_id` INT UNSIGNED NOT NULL,
  `quantity` INT NOT NULL,
  `unit_price` DECIMAL(10,2) NOT NULL,
  `subtotal` DECIMAL(10,2) NOT NULL,
  PRIMARY KEY (`id`),
  INDEX `idx_sale_item_sale` (`sale_id`),
  INDEX `idx_sale_item_medicine` (`medicine_id`),
  INDEX `idx_sale_item_batch` (`batch_id`),
  CONSTRAINT `fk_sale_items_sale` 
    FOREIGN KEY (`sale_id`) 
    REFERENCES `sales` (`id`) 
    ON DELETE CASCADE 
    ON UPDATE CASCADE,
  CONSTRAINT `fk_sale_items_medicine` 
    FOREIGN KEY (`medicine_id`) 
    REFERENCES `medicines` (`id`) 
    ON DELETE RESTRICT 
    ON UPDATE CASCADE,
  CONSTRAINT `fk_sale_items_batch` 
    FOREIGN KEY (`batch_id`) 
    REFERENCES `medicine_batches` (`id`) 
    ON DELETE RESTRICT 
    ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
