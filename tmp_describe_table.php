<?php
require_once __DIR__ . '/config/config.php';
$db = getDB();
$q = $db->query("DESCRIBE order_items");
$rows = $q->fetchAll(PDO::FETCH_ASSOC);
echo json_encode($rows, JSON_PRETTY_PRINT);
