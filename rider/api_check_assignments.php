<?php
require_once __DIR__ . '/../config/config.php';
header('Content-Type: application/json');

$riderId = (int)($_GET['rider_id'] ?? 0);
if (!$riderId) { echo json_encode(['hasNew' => false]); exit; }

$db = getDB();
// Check for dispatched orders (verify rider existence implicitly via query)
$stmt = $db->prepare("SELECT COUNT(*) FROM orders WHERE rider_id = ? AND status = 'dispatched'");
$stmt->execute([$riderId]);
$count = $stmt->fetchColumn();

// For simplicity, we just return true if count > 0. 
// A better version would track the last seen ID.
echo json_encode(['hasNew' => ($count > 0), 'count' => $count]);
