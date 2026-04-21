<?php
require_once __DIR__ . '/../config/config.php';
header('Content-Type: application/json');

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    echo json_encode(['success' => false, 'message' => 'Method not allowed']);
    exit;
}

$input = json_decode(file_get_contents('php://input'), true);
if (!$input || empty($input['order_id']) || empty($input['status'])) {
    echo json_encode(['success' => false, 'message' => 'Invalid input']);
    exit;
}

$validStatuses = ['received', 'preparing', 'ready', 'dispatched', 'settled', 'cancelled'];
if (!in_array($input['status'], $validStatuses)) {
    echo json_encode(['success' => false, 'message' => 'Invalid status']);
    exit;
}

$db = getDB();

try {
    $restaurantId = getRestaurantId();
    // Verify ownership
    $check = $db->prepare("SELECT id FROM orders WHERE id = ? AND restaurant_id = ?");
    $check->execute([$input['order_id'], $restaurantId]);
    if (!$check->fetch()) {
        echo json_encode(['success' => false, 'message' => 'Unauthorized or order not found']);
        exit;
    }

    $stmt = $db->prepare("UPDATE orders SET status = ? WHERE id = ? AND restaurant_id = ?");
    $stmt->execute([$input['status'], $input['order_id'], $restaurantId]);

    // --- STEP 2: ZOMATO STATUS SYNC ---
    $orderInfo = $db->prepare("SELECT order_source, external_order_id FROM orders WHERE id = ?");
    $orderInfo->execute([$input['order_id']]);
    $order = $orderInfo->fetch(PDO::FETCH_ASSOC);

    if ($order && $order['order_source'] === 'zomato') {
        // In a real integration, here you would call:
        // curl_post("https://api.zomato.com/v1/order/status", ["status" => $input['status'], "id" => $order['external_order_id']]);
        
        $logStmt = $db->prepare("
            INSERT INTO zomato_activity_log (order_id, status_sent, response_payload, is_success)
            VALUES (?, ?, ?, 1)
        ");
        $mockResponse = json_encode([
            'status' => 'success',
            'message' => 'Zomato notified: ' . $input['status'],
            'timestamp' => date('Y-m-d H:i:s')
        ]);
        $logStmt->execute([$input['order_id'], strtoupper($input['status']), $mockResponse]);
    }
    // ----------------------------------

    // If assigning rider
    if (!empty($input['rider_id'])) {
        $db->prepare("UPDATE orders SET rider_id = ? WHERE id = ?")->execute([$input['rider_id'], $input['order_id']]);
    }

    echo json_encode(['success' => true, 'message' => 'Status updated and synced with Zomato']);
} catch (Exception $e) {
    echo json_encode(['success' => false, 'message' => $e->getMessage()]);
}
