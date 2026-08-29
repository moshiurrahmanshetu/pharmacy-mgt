-- =============================================================================
-- PharmaCare RMS - Full Database Schema Installation File
-- Merged Phase 1 - Phase 6 Complete Database Structure with Sample Seed Data
-- Designed for Automated Web Installer Deployment
-- =============================================================================

SET FOREIGN_KEY_CHECKS = 0;

-- -----------------------------------------------------------------------------
-- 1. Table structure for table `users`
-- -----------------------------------------------------------------------------
CREATE TABLE IF NOT EXISTS `users` (
  `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `full_name` VARCHAR(100) NOT NULL,
  `username` VARCHAR(50) NOT NULL UNIQUE,
  `email` VARCHAR(100) NOT NULL UNIQUE,
  `password` VARCHAR(255) NOT NULL,
  `role` ENUM('admin', 'pharmacist', 'cashier') NOT NULL,
  `avatar` VARCHAR(255) DEFAULT 'default_avatar.svg',
  `phone` VARCHAR(20) DEFAULT NULL,
  `status` ENUM('active', 'inactive') NOT NULL DEFAULT 'active',
  `created_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `updated_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  INDEX `idx_username` (`username`),
  INDEX `idx_email` (`email`),
  INDEX `idx_role` (`role`),
  INDEX `idx_status` (`status`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- -----------------------------------------------------------------------------
-- 2. Table structure for table `categories`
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
-- 3. Table structure for table `medicines`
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
-- 4. Table structure for table `medicine_batches`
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
-- 5. Table structure for table `suppliers`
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
-- 6. Table structure for table `purchases`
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
-- 7. Table structure for table `purchase_items`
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
-- 8. Table structure for table `customers`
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
-- 9. Table structure for table `prescriptions`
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
-- 10. Table structure for table `sales`
-- -----------------------------------------------------------------------------
CREATE TABLE IF NOT EXISTS `sales` (
  `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `invoice_number` VARCHAR(50) NOT NULL,
  `customer_id` INT UNSIGNED NULL DEFAULT NULL,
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
  INDEX `idx_sale_customer` (`customer_id`),
  INDEX `idx_sale_customer_phone` (`customer_phone`),
  CONSTRAINT `fk_sales_user` 
    FOREIGN KEY (`sold_by`) 
    REFERENCES `users` (`id`) 
    ON DELETE RESTRICT 
    ON UPDATE CASCADE,
  CONSTRAINT `fk_sales_customer` 
    FOREIGN KEY (`customer_id`) 
    REFERENCES `customers` (`id`) 
    ON DELETE SET NULL 
    ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- -----------------------------------------------------------------------------
-- 11. Table structure for table `sale_items`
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

-- -----------------------------------------------------------------------------
-- 12. Table structure for table `settings`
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
-- Sample Seed Data (Demo Catalog & System Configuration)
-- -----------------------------------------------------------------------------

-- Categories
INSERT INTO `categories` (`id`, `name`, `status`) VALUES
  (1, 'Antibiotics', 'active'),
  (2, 'Analgesics & Pain Relief', 'active'),
  (3, 'Antihistamines & Allergy', 'active'),
  (4, 'Cardiovascular & Hypertension', 'active'),
  (5, 'Vitamins & Supplements', 'active')
ON DUPLICATE KEY UPDATE `name` = VALUES(`name`);

-- Medicines
INSERT INTO `medicines` (`id`, `name`, `generic_name`, `category_id`, `manufacturer`, `medicine_type`, `strength`, `unit`, `purchase_price`, `selling_price`, `minimum_stock`, `description`, `status`) VALUES
  (1, 'Amoxicillin 500mg', 'Amoxicillin Trihydrate', 1, 'GlaxoSmithKline', 'Capsule', '500mg', 'Box', 8.50, 12.00, 20, 'Broad-spectrum penicillin antibiotic used for bacterial infections.', 'active'),
  (2, 'Paracetamol Extra', 'Acetaminophen / Caffeine', 2, 'Square Pharmaceuticals', 'Tablet', '500mg/65mg', 'Strip', 2.00, 3.50, 50, 'Effective relief for headache, muscular aches, and fever.', 'active'),
  (3, 'Cetirizine 10mg', 'Cetirizine Hydrochloride', 3, 'Beximco Pharma', 'Tablet', '10mg', 'Box', 4.00, 6.50, 15, 'Non-drowsy antihistamine for allergy and hay fever symptoms.', 'active'),
  (4, 'Azithromycin 250mg', 'Azithromycin Monohydrate', 1, 'Pfizer Ltd.', 'Tablet', '250mg', 'Box', 14.00, 19.50, 25, 'Macrolide antibiotic for respiratory and skin infections.', 'active'),
  (5, 'Amlodipine 5mg', 'Amlodipine Besylate', 4, 'Novartis', 'Tablet', '5mg', 'Box', 6.00, 9.00, 10, 'Calcium channel blocker for management of hypertension.', 'active')
ON DUPLICATE KEY UPDATE `name` = VALUES(`name`);

-- Medicine Batches
INSERT INTO `medicine_batches` (`id`, `medicine_id`, `batch_number`, `expiry_date`, `quantity`) VALUES
  (1, 1, 'AMX-2026-01', DATE_ADD(CURRENT_DATE, INTERVAL 365 DAY), 85),
  (2, 1, 'AMX-2026-02', DATE_ADD(CURRENT_DATE, INTERVAL 60 DAY), 15),
  (3, 2, 'PAR-2026-01', DATE_ADD(CURRENT_DATE, INTERVAL 400 DAY), 150),
  (4, 3, 'CET-2026-01', DATE_ADD(CURRENT_DATE, INTERVAL 180 DAY), 45),
  (5, 4, 'AZI-2026-01', DATE_ADD(CURRENT_DATE, INTERVAL 300 DAY), 30),
  (6, 5, 'AML-2026-01', DATE_ADD(CURRENT_DATE, INTERVAL 500 DAY), 60)
ON DUPLICATE KEY UPDATE `batch_number` = VALUES(`batch_number`);

-- Suppliers
INSERT INTO `suppliers` (`id`, `supplier_name`, `company_name`, `phone`, `email`, `address`, `contact_person`, `status`) VALUES
  (1, 'Global Med Supply Co.', 'Global Healthcare Logistics Ltd.', '+1 (555) 234-5678', 'orders@globalmedsupply.com', '742 Evergreen Terrace, Sector 4, Springfield', 'Robert Vance', 'active'),
  (2, 'Apex Pharma Distributors', 'Apex Pharmaceuticals Corp.', '+1 (555) 876-5432', 'sales@apexpharma.net', '120 Innovation Way, Suite 300, Boston, MA', 'Sarah Jenkins', 'active'),
  (3, 'CarePlus Therapeutics', 'CarePlus BioHealth Inc.', '+1 (555) 345-6789', 'distribution@careplusbio.com', '45 Medical Center Blvd, Houston, TX', 'Michael Chang', 'active')
ON DUPLICATE KEY UPDATE `supplier_name` = VALUES(`supplier_name`);

-- Settings Default Configuration Row (id=1)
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
ON DUPLICATE KEY UPDATE `pharmacy_name` = VALUES(`pharmacy_name`);

SET FOREIGN_KEY_CHECKS = 1;
