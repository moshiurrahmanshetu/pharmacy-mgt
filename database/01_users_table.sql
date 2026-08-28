-- =============================================================================
-- Pharmacy Management System - Phase 1 Database Schema
-- File: database/01_users_table.sql
-- Description: Creates the pharmacy_db database and the users table for authentication
-- =============================================================================

CREATE DATABASE IF NOT EXISTS `pharmacy_db` 
CHARACTER SET utf8mb4 
COLLATE utf8mb4_unicode_ci;

USE `pharmacy_db`;

-- -----------------------------------------------------------------------------
-- Table structure for table `users`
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
-- Seed default admin user
-- Username: admin
-- Email: admin@pharmacy.com
-- Password (Plain): Admin@123
-- Password (Hashed with BCRYPT): $2y$10$OkcuOdIxqyOpVE/IIvgO.OrX4i2OYGCD8O6GKfFeomHgepIRY65B6
-- -----------------------------------------------------------------------------
INSERT INTO `users` (`full_name`, `username`, `email`, `password`, `role`, `avatar`, `phone`, `status`)
VALUES (
  'System Administrator',
  'admin',
  'admin@pharmacy.com',
  '$2y$10$OkcuOdIxqyOpVE/IIvgO.OrX4i2OYGCD8O6GKfFeomHgepIRY65B6',
  'admin',
  'default_avatar.svg',
  '+1 (555) 019-2834',
  'active'
)
ON DUPLICATE KEY UPDATE 
  `password` = VALUES(`password`),
  `full_name` = VALUES(`full_name`),
  `email` = VALUES(`email`),
  `role` = VALUES(`role`),
  `status` = VALUES(`status`);
