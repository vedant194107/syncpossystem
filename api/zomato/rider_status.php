<?php
/**
 * Zomato Rider Status Endpoint
 * Form Field: Order Rider Status Endpoint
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

$db = getDB();

try {
    $orderId = $input['order_id'] ?? '';
    $riderName = $input['rider_name'] ?? '';
    $riderPhone = $input['rider_phone'] ?? '';
    $riderStatus = $input['rider_status'] ?? ''; // e.g. assigned, arriving, picked_up

    if (!$orderId || !$riderStatus) {
        throw new Exception("order_id and rider_status are required");
    }

    // Update local order notes or status
    $message = "Rider $riderName ($riderPhone) status: $riderStatus";
    
    $stmt = $db->prepare("UPDATE orders SET notes = CONCAT(notes, '\n', ?) WHERE external_order_id = ? AND order_source = 'zomato'");
    $stmt->execute([$message, $orderId]);

    echo json_encode([
        'success' => true,
        'message' => 'Rider status updated'
    ]);

} catch (Exception $e) {
    http_response_code(500);
    echo json_encode(['success' => false, 'message' => $e->getMessage()]);
}
