<?php
require_once 'config/database.php';
$db = getDB();

try {
    $sql = "CREATE TABLE IF NOT EXISTS `platform_announcements` (
      `id` int(11) NOT NULL AUTO_INCREMENT,
      `title` varchar(150) NOT NULL,
      `message` text NOT NULL,
      `type` enum('info', 'warning', 'critical') DEFAULT 'info',
      `target` enum('all', 'pos', 'admin') DEFAULT 'all',
      `is_active` tinyint(1) DEFAULT 1,
      `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
      PRIMARY KEY (`id`)
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;";
    
    $db->exec($sql);
    echo "Success: platform_announcements table created.";
} catch (Exception $e) {
    echo "Error: " . $e->getMessage();
}
