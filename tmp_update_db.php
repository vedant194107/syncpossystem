<?php
require_once __DIR__ . '/config/config.php';
$db = getDB();

try {
    $sql = "ALTER TABLE `orders` 
            ADD COLUMN `order_source` ENUM('pos', 'swiggy', 'zomato') DEFAULT 'pos' AFTER `order_type`,
            ADD COLUMN `external_order_id` VARCHAR(50) DEFAULT NULL AFTER `order_number`
    ";
    $db->exec($sql);
    echo "Database updated successfully.\n";
} catch (Exception $e) {
    echo "Error updating database: " . $e->getMessage() . "\n";
}
?>
