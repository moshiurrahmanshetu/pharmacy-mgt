<?php
/**
 * Database Connection Handler (PDO)
 * Generated automatically by PharmaCare RMS Web Installer
 * Date: 2026-08-29 19:35:21
 */

require_once __DIR__ . '/constants.php';

/**
 * Returns a shared PDO database connection instance.
 *
 * @return PDO
 * @throws PDOException
 */
function getDBConnection(): PDO {
    static $pdo = null;

    if ($pdo === null) {
        $host = 'localhost';
        $port = 3306;
        $db   = 'pharmacy_db';
        $user = 'root';
        $pass = '';
        $charset = 'utf8mb4';

        $dsn = "mysql:host=" . $host . ";port=" . $port . ";dbname=" . $db . ";charset=" . $charset;
        
        $options = [
            PDO::ATTR_ERRMODE            => PDO::ERRMODE_EXCEPTION,
            PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
            PDO::ATTR_EMULATE_PREPARES   => false,
            PDO::MYSQL_ATTR_INIT_COMMAND => "SET NAMES " . $charset
        ];

        try {
            $pdo = new PDO($dsn, $user, $pass, $options);
        } catch (PDOException $e) {
            error_log("Database Connection Error: " . $e->getMessage());
            die("Database connection failed. Please ensure MySQL is running and credentials in config/db.php are correct.");
        }
    }

    return $pdo;
}

// Global PDO instance for application includes
$pdo = getDBConnection();
