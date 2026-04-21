<?php
require_once __DIR__ . '/../config/config.php';
header('Content-Type: application/json');

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    echo json_encode(['success' => false, 'message' => 'Method not allowed']);
    exit;
}

$input = json_decode(file_get_contents('php://input'), true);
if (!$input || empty($input['order_id'])) {
    echo json_encode(['success' => false, 'message' => 'Invalid input']);
    exit;
}

$db = getDB();

try {
    $restaurantId = getRestaurantId();
    $stmt = $db->prepare("
        UPDATE orders
        SET status = 'settled',
            payment_method = ?,
            updated_at = NOW()
        WHERE id = ? AND restaurant_id = ? AND status != 'settled'
    ");
    $stmt->execute([
        $input['payment_method'] ?? 'cash',
        $input['order_id'],
        $restaurantId
    ]);

    if ($stmt->rowCount() === 0) {
        echo json_encode(['success' => false, 'message' => 'Order not found or already settled']);
        exit;
    }

    echo json_encode(['success' => true, 'message' => 'Order settled successfully']);
} catch (Exception $e) {
    echo json_encode(['success' => false, 'message' => $e->getMessage()]);
}
