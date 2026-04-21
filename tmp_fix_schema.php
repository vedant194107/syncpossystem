<?php
require_once __DIR__ . '/config/config.php';
$db = getDB();
try {
    $db->exec("ALTER TABLE order_items MODIFY menu_item_id INT(11) NULL");
    echo "SUCCESS: menu_item_id is now nullable.";
} catch (Exception $e) {
    echo "ERROR: " . $e->getMessage();
}
