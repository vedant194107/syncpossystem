<?php
require_once __DIR__ . '/config/config.php';
$db = getDB();

$sql = "
CREATE TABLE IF NOT EXISTS zomato_activity_log (
    id INT AUTO_INCREMENT PRIMARY KEY,
    order_id INT NOT NULL,
    status_sent VARCHAR(50) NOT NULL,
    response_payload TEXT,
    is_success TINYINT(1) DEFAULT 1,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
);";

try {
    $db->exec($sql);
    echo "SUCCESS: zomato_activity_log table created.";
} catch (Exception $e) {
    echo "ERROR: " . $e->getMessage();
}
