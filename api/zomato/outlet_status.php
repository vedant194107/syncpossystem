<?php
/**
 * Zomato Outlet Status Endpoint
 * Form Field: Endpoint for sending outlet status details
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
    $resId = $input['res_id'] ?? '';
    $status = $input['status'] ?? ''; // e.g. open, closed (out of gas), busy

    if (!$resId || !$status) {
        throw new Exception("res_id and status are required");
    }

    // Update local restaurant active status if Zomato is forcing a change
    // Note: This endpoint is usually where Zomato asks US for the status,
    // OR it's where we tell THEM. Zomato's form says "pushing to this endpoint".

    $stmt = $db->prepare("UPDATE restaurants SET is_zomato_active = ? WHERE zomato_res_id = ?");
    $stmt->execute([($status === 'open' ? 1 : 0), $resId]);

    echo json_encode([
        'success' => true,
        'message' => 'Outlet status updated to ' . $status
    ]);

} catch (Exception $e) {
    http_response_code(500);
    echo json_encode(['success' => false, 'message' => $e->getMessage()]);
}
