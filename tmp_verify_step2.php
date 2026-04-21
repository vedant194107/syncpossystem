<?php
require_once __DIR__ . '/config/config.php';
$db = getDB();
$q = $db->query("SELECT * FROM zomato_activity_log ORDER BY id DESC LIMIT 5");
echo json_encode($q->fetchAll(PDO::FETCH_ASSOC), JSON_PRETTY_PRINT);
