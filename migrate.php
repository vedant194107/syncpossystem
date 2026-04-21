<?php
require_once 'config/database.php';
$db = getDB();

try {
    $sql = "CREATE TABLE IF NOT EXISTS `audit_logs` (
      `id` int(11) NOT NULL AUTO_INCREMENT,
      `admin_user` varchar(50) DEFAULT 'superadmin',
      `restaurant_id` int(11) DEFAULT NULL,
      `action` varchar(100) NOT NULL,
      `details` text DEFAULT NULL,
      `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
      PRIMARY KEY (`id`)
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;";
    
    $db->exec($sql);
    echo "Success: audit_logs table created.";
} catch (Exception $e) {
    echo "Error: " . $e->getMessage();
}
