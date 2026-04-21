<?php
require_once __DIR__ . '/../config/config.php';
header('Content-Type: application/json');

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    echo json_encode(['success' => false, 'message' => 'Method not allowed']);
    exit;
}

$input = json_decode(file_get_contents('php://input'), true);
if (!$input || empty($input['order_id']) || empty($input['rider_id'])) {
    echo json_encode(['success' => false, 'message' => 'Missing order ID or rider ID']);
    exit;
}

$orderId = (int)$input['order_id'];
$riderId = (int)$input['rider_id'];

$db = getDB();

try {
    $db->beginTransaction();
    $restaurantId = getRestaurantId();

    // 1. Check if the order is still available (unassigned delivery order for THIS restaurant)
    $stmt = $db->prepare("SELECT id, rider_id, status, restaurant_id FROM orders WHERE id = ? AND restaurant_id = ? FOR UPDATE");
    $stmt->execute([$orderId, $restaurantId]);
    $order = $stmt->fetch();

    if (!$order) {
        throw new Exception("Order not found");
    }

    if ($order['rider_id'] !== null) {
        throw new Exception("Order has already been taken by another rider");
    }

    // 2. Assign the rider and update status (scoped by restaurant_id for safety)
    $update = $db->prepare("UPDATE orders SET rider_id = ?, status = 'dispatched', updated_at = NOW() WHERE id = ? AND restaurant_id = ?");
    $update->execute([$riderId, $orderId, $restaurantId]);

    $db->commit();
    echo json_encode(['success' => true, 'message' => 'Order claimed successfully']);

} catch (Exception $e) {
    if ($db->inTransaction()) $db->rollBack();
    echo json_encode(['success' => false, 'message' => $e->getMessage()]);
}
