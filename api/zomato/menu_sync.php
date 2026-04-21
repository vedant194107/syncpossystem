<?php
/**
 * Zomato Menu Sync Callback Endpoint
 * Form Field: Callback endpoint for menu sync response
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
    $status = $input['status'] ?? ''; // e.g. success, failure
    $errors = $input['errors'] ?? [];

    if (!$resId || !$status) {
        throw new Exception("res_id and status are required");
    }

    // Log the sync result for the admin to see
    $logMsg = date('[Y-m-d H:i:s]') . " Menu Sync $status for Zomato ID: $resId. Errors: " . json_encode($errors);
    file_put_contents(__DIR__ . '/../../logs/zomato_sync.log', $logMsg . PHP_EOL, FILE_APPEND);

    echo json_encode([
        'success' => true,
        'message' => 'Sync response recorded'
    ]);

} catch (Exception $e) {
    http_response_code(500);
    echo json_encode(['success' => false, 'message' => $e->getMessage()]);
}
