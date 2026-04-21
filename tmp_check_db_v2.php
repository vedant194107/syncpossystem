<?php
require_once __DIR__ . '/config/config.php';
$db = getDB();
$res = [];

$q1 = $db->query("DESCRIBE menu_items");
$res['menu_items'] = $q1->fetchAll(PDO::FETCH_ASSOC);

$q2 = $db->query("DESCRIBE categories");
$res['categories'] = $q2->fetchAll(PDO::FETCH_ASSOC);

echo json_encode($res, JSON_PRETTY_PRINT);
