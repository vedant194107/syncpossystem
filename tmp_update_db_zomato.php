<?php
require_once __DIR__ . '/config/config.php';
$db = getDB();

try {
    // Check if column exists to avoid errors on multiple runs
    $check = $db->query("SHOW COLUMNS FROM restaurants LIKE 'zomato_res_id'");
    if (!$check->fetch()) {
        $db->exec("ALTER TABLE restaurants ADD COLUMN zomato_res_id VARCHAR(100) DEFAULT NULL AFTER address");
        $db->exec("ALTER TABLE restaurants ADD COLUMN is_zomato_active TINYINT(1) DEFAULT 0 AFTER zomato_res_id");
        echo "Database updated successfully: Added zomato_res_id and is_zomato_active.\n";
    } else {
        echo "Database already updated.\n";
    }
} catch (Exception $e) {
    echo "Error: " . $e->getMessage() . "\n";
}
