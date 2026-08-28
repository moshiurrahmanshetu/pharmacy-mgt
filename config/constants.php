<?php
/**
 * Application Constants and Global Settings
 * Pharmacy Management System - Phase 1
 */

// Start session if not already started and headers not sent
if (session_status() === PHP_SESSION_NONE && !headers_sent()) {
    session_start();
}

// Application Metadata
define('APP_NAME', 'PharmaCare RMS');
define('APP_SHORT_NAME', 'PharmaCare');
define('APP_VERSION', '1.0.0');
define('APP_TAGLINE', 'Role-Based Pharmacy Management System');

// Directory Paths
define('ROOT_PATH', dirname(__DIR__));
define('CONFIG_PATH', ROOT_PATH . '/config');
define('INCLUDES_PATH', ROOT_PATH . '/includes');
define('AUTH_PATH', ROOT_PATH . '/auth');
define('ASSETS_PATH', ROOT_PATH . '/assets');

// Dynamic BASE_URL detection
if (!defined('BASE_URL')) {
    $protocol = (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off' || (isset($_SERVER['SERVER_PORT']) && $_SERVER['SERVER_PORT'] == 443)) ? "https://" : "http://";
    $host = isset($_SERVER['HTTP_HOST']) ? $_SERVER['HTTP_HOST'] : 'localhost';
    
    // Determine the base folder dynamically from the script path relative to document root
    $scriptDir = str_replace('\\', '/', dirname($_SERVER['SCRIPT_NAME'] ?? ''));
    
    // If the project is in a subdirectory (e.g., /pharmacy-mgt/auth -> /pharmacy-mgt)
    // Find where the project root sits relative to SCRIPT_NAME
    $docRoot = str_replace('\\', '/', $_SERVER['DOCUMENT_ROOT'] ?? '');
    $projectRoot = str_replace('\\', '/', ROOT_PATH);
    
    if (!empty($docRoot) && strpos($projectRoot, $docRoot) === 0) {
        $subDir = substr($projectRoot, strlen($docRoot));
        $subDir = '/' . trim($subDir, '/');
        $baseUrl = $protocol . $host . ($subDir !== '/' ? $subDir : '') . '/';
    } else {
        // Fallback for command line or non-standard server mappings
        $baseUrl = $protocol . $host . '/pharmacy-mgt/';
    }
    
    define('BASE_URL', $baseUrl);
}

// Database Credentials
define('DB_HOST', 'localhost');
define('DB_PORT', 3306);
define('DB_NAME', 'pharmacy_db');
define('DB_USER', 'root');
define('DB_PASS', '');
define('DB_CHARSET', 'utf8mb4');
