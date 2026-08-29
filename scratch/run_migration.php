<?php
require_once __DIR__ . '/../config/constants.php';
require_once __DIR__ . '/../config/db.php';

try {
    $sql = file_get_contents(__DIR__ . '/../database/06_settings_and_alter.sql');
    $pdo->exec($sql);
    echo "SUCCESS: 06_settings_and_alter.sql executed successfully.\n";

    $stmt = $pdo->query("SELECT * FROM settings WHERE id = 1");
    $settings = $stmt->fetch();
    print_r($settings);
} catch (Exception $e) {
    echo "ERROR: " . $e->getMessage() . "\n";
}
