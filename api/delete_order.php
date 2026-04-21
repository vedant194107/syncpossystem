<?php
require_once __DIR__ . '/../config/config.php';
header('Content-Type: application/json');

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    echo json_encode(['success' => false, 'message' => 'Method not allowed']); exit;
}

$input = json_decode(file_get_contents('php://input'), true);
$orderId = intval($input['order_id'] ?? 0);
if (!$orderId) { echo json_encode(['success' => false, 'message' => 'Invalid order']); exit; }

try {
    $db = getDB();
    $db->beginTransaction();
    $db->prepare("DELETE FROM order_items WHERE order_id = ?")->execute([$orderId]);
    $db->prepare("DELETE FROM orders WHERE id = ?")->execute([$orderId]);
    $db->commit();
    echo json_encode(['success' => true]);
} catch (Exception $e) {
    $db->rollBack();
    echo json_encode(['success' => false, 'message' => $e->getMessage()]);
}
