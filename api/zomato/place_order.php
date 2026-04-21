<?php
/**
 * Zomato Order Injection Endpoint
 */
require_once __DIR__ . '/../../config/config.php';
require_once __DIR__ . '/../../config/zomato_config.php';

header('Content-Type: application/json');

// Global error handler to ensure JSON response on fatal errors
register_shutdown_function(function() {
    $error = error_get_last();
    if ($error && ($error['type'] === E_ERROR || $error['type'] === E_PARSE)) {
        header('Content-Type: application/json');
        echo json_encode(['success' => false, 'message' => 'PHP Fatal Error: ' . $error['message']]);
    }
});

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
    $db->beginTransaction();

    // 3. Map Restaurant
    $resId = (string)($input['res_id'] ?? '');
    if (!$resId) throw new Exception("res_id is mandatory");

    $stmt = $db->prepare("SELECT id FROM restaurants WHERE zomato_res_id = ? LIMIT 1");
    $stmt->execute([$resId]);
    $restaurant = $stmt->fetch();

    if (!$restaurant) throw new Exception("Restaurant $resId not found.");
    $localResId = (int)$restaurant['id'];

    // 4. Generate Order Number
    do {
        $orderNumber = generateOrderNumber();
        $exists = $db->prepare("SELECT id FROM orders WHERE order_number = ? AND restaurant_id = ?");
        $exists->execute([$orderNumber, $localResId]);
    } while ($exists->fetch());

    // 5. Customer
    $custName = (string)($input['customer']['name'] ?? 'Zomato Customer');
    $custPhone = (string)($input['customer']['phone'] ?? '');
    $custAddr = (string)($input['delivery_address'] ?? '');
    
    $customerId = null;
    if ($custPhone) {
        $checkCust = $db->prepare("SELECT id FROM customers WHERE phone = ? AND restaurant_id = ? LIMIT 1");
        $checkCust->execute([$custPhone, $localResId]);
        $existing = $checkCust->fetch();
        if ($existing) {
            $customerId = $existing['id'];
        } else {
            $ins = $db->prepare("INSERT INTO customers (name, phone, address, restaurant_id) VALUES (?, ?, ?, ?)");
            $ins->execute([$custName, $custPhone, $custAddr, $localResId]);
            $customerId = $db->lastInsertId();
        }
    }

    // 6. Totals
    $subtotal = floatval($input['order_total_before_tax'] ?? 0);
    $tax = floatval($input['total_tax'] ?? 0);
    $total = floatval($input['order_total'] ?? ($subtotal + $tax));

    // 7. Insert Order
    $stmt = $db->prepare("
        INSERT INTO orders 
        (order_number, restaurant_id, order_type, order_source, external_order_id, status, customer_id, 
         subtotal, tax_amount, total_amount, notes)
        VALUES (?, ?, 'delivery', 'zomato', ?, 'received', ?, ?, ?, ?, ?)
    ");
    $stmt->execute([
        $orderNumber,
        $localResId,
        $input['order_id'] ?? null,
        $customerId,
        $subtotal,
        $tax,
        $total,
        $input['instructions'] ?? 'Order via Zomato'
    ]);
    $orderId = $db->lastInsertId();

    // 8. Items
    $itemStmt = $db->prepare("
        INSERT INTO order_items 
        (order_id, item_name, item_price, quantity, total_price, notes)
        VALUES (?, ?, ?, ?, ?, ?)
    ");
    
    $items = $input['items'] ?? [];
    foreach ($items as $it) {
        $p = floatval($it['price'] ?? 0);
        $q = intval($it['quantity'] ?? 1);
        $itemStmt->execute([
            $orderId, (string)$it['name'], $p, $q, ($p * $q), (string)($it['customizations'] ?? '')
        ]);
    }

    $db->commit();

    echo json_encode([
        'success' => true,
        'order_id' => $orderId,
        'order_number' => $orderNumber,
        'message' => 'Zomato order accepted'
    ]);

} catch (Exception $e) {
    if ($db->inTransaction()) $db->rollBack();
    http_response_code(500);
    echo json_encode(['success' => false, 'message' => $e->getMessage()]);
}
