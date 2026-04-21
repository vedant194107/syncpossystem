<?php
/**
 * Zomato Order Status Update Endpoint
 * Form Field: Update Order Status Endpoint
 */
require_once __DIR__ . '/../../config/config.php';
require_once __DIR__ . '/../../config/zomato_config.php';

header('Content-Type: application/json');

// 1. Authentication
$headers = getallheaders();
$apiKey = $headers['api-key'] ?? $headers['Api-Key'] ?? '';

if ($apiKey !== ZOMATO_API_KEY) {
    http_response_code(401);
    echo json_encode(['success' => false, 'message' => 'Unauthorized: Invalid API Key']);
    exit;
}

// 2. Read Payload
$rawData = file_get_contents('php://input');
$input = json_decode($rawData, true);

if (!$input) {
    http_response_code(400);
    echo json_encode(['success' => false, 'message' => 'Invalid JSON payload']);
    exit;
}

try {
    $resId = (string)($input['res_id'] ?? '');
    $externalOrderId = (string)($input['order_id'] ?? '');
    $status = (string)($input['status'] ?? '');

    if (!$resId || !$externalOrderId || !$status) {
        throw new Exception("Missing required fields: res_id, order_id, and status are mandatory.");
    }

    $db = getDB();
    // 3. Verify Zomato ID mapping
    $stmt = $db->prepare("SELECT id FROM restaurants WHERE zomato_res_id = ?");
    $stmt->execute([$resId]);
    $restaurant = $stmt->fetch();
    
    if (!$restaurant) {
        throw new Exception("Unauthorized: Restaurant with Zomato ID $resId not found.");
    }
    $localResId = (int)$restaurant['id'];

    // Update local order status if necessary
    // Note: This endpoint is usually where Zomato tells US the status changed, 
    // OR it's where we tell THEM. Zomato's form says "pushing to this endpoint".
    // This usually means Zomato pushes their state changes here.

    $stmt = $db->prepare("UPDATE orders SET status = ? WHERE external_order_id = ? AND order_source = 'zomato'");
    $stmt->execute([$status, $externalOrderId]);

    echo json_encode([
        'success' => true,
        'message' => 'Status updated successfully'
    ]);

} catch (Exception $e) {
    http_response_code(500);
    echo json_encode(['success' => false, 'message' => $e->getMessage()]);
}
