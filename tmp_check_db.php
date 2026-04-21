<?php
require_once 'config/database.php';
$db = getDB();
$columns = $db->query("DESCRIBE orders")->fetchAll(PDO::FETCH_ASSOC);
echo "<pre>";
print_r($columns);
echo "</pre>";
