<?php
require_once __DIR__ . '/config/config.php';
$db = getDB();
$stmt = $db->query("SELECT id, name, zomato_res_id FROM restaurants");
$rows = $stmt->fetchAll(PDO::FETCH_ASSOC);
echo json_encode($rows, JSON_PRETTY_PRINT);
