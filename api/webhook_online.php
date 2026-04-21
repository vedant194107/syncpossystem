<?php
require_once __DIR__ . '/../config/config.php';
header('Content-Type: application/json');

// Get raw POST data
$rawData = file_get_contents('php://input');
$input = json_decode($rawData, true);

if (!$input) {
    echo json_encode(['success' => false, 'message' => 'Invalid JSON payload']);
    exit;
}

$db = getDB();

try {
    $db->beginTransaction();

    $restaurantId = (int)($input['restaurant_id'] ?? 0);
    if (!$restaurantId) {
        throw new Exception("restaurant_id is required in the payload");
    }

    // Generate unique order number
    do {
        $orderNumber = generateOrderNumber();
        $exists = $db->prepare("SELECT id FROM orders WHERE order_number = ? AND restaurant_id = ?");
        $exists->execute([$orderNumber, $restaurantId]);
    } while ($exists->fetch());

    // Source normalization (Swiggy, Zomato, or Custom)
    $source = strtolower($input['order_source'] ?? 'online');
    $externalId = $input['external_order_id'] ?? null;

    // Handle customer
    $customerId = null;
    $custName = trim($input['customer_name'] ?? 'Online Customer');
    $custPhone = trim($input['customer_phone'] ?? '');
    $custAddr = trim($input['customer_address'] ?? '');

    if ($custPhone) {
        $checkCust = $db->prepare("SELECT id FROM customers WHERE phone = ? AND restaurant_id = ? LIMIT 1");
        $checkCust->execute([$custPhone, $restaurantId]);
        $existing = $checkCust->fetch();
        if ($existing) {
            $customerId = $existing['id'];
            if ($custAddr) {
                $db->prepare("UPDATE customers SET address = ? WHERE id = ?")->execute([$custAddr, $customerId]);
            }
        } else {
            $ins = $db->prepare("INSERT INTO customers (name, phone, address, restaurant_id) VALUES (?, ?, ?, ?)");
            $ins->execute([$custName, $custPhone, $custAddr, $restaurantId]);
            $customerId = $db->lastInsertId();
        }
    } else {
        $ins = $db->prepare("INSERT INTO customers (name, phone, address, restaurant_id) VALUES (?, ?, ?, ?)");
        $ins->execute([$custName, '', $custAddr, $restaurantId]);
        $customerId = $db->lastInsertId();
    }

    // Calculate totals
    $subtotal = 0;
    $items = $input['items'] ?? [];
    foreach ($items as $it) {
        $subtotal += ($it['item_price'] ?? 0) * ($it['quantity'] ?? 1);
    }
    
    $tax = $input['tax_amount'] ?? ($subtotal * 0.05);
    $total = $input['total_amount'] ?? ($subtotal + $tax);

    // Insert order
    $stmt = $db->prepare("
        INSERT INTO orders
        (order_number, restaurant_id, order_type, order_source, external_order_id, status, customer_id,
         subtotal, tax_amount, total_amount, notes)
        VALUES (?, ?, 'delivery', ?, ?, 'received', ?, ?, ?, ?, ?)
    ");
    $stmt->execute([
        $orderNumber,
        $restaurantId,
        $source,
        $externalId,
        $customerId,
        $subtotal,
        $tax,
        $total,
        $input['notes'] ?? 'Order via Webhook'
    ]);
    $orderId = $db->lastInsertId();

    // Insert items
    $itemStmt = $db->prepare("
        INSERT INTO order_items
        (order_id, menu_item_id, item_name, item_price, quantity, total_price, notes)
        VALUES (?, ?, ?, ?, ?, ?, ?)
    ");
    
    foreach ($items as $it) {
        $menuItemId = $it['menu_item_id'] ?? null;
        if (!$menuItemId && !empty($it['item_name'])) {
            $match = $db->prepare("SELECT id FROM menu_items WHERE name LIKE ? AND restaurant_id = ? LIMIT 1");
            $match->execute(['%' . $it['item_name'] . '%', $restaurantId]);
            $found = $match->fetch();
            $menuItemId = $found ? $found['id'] : null;
        }

        $itemStmt->execute([
            $orderId,
            $menuItemId,
            $it['item_name'] ?? 'Unknown Item',
            $it['item_price'] ?? 0,
            $it['quantity'] ?? 1,
            ($it['item_price'] ?? 0) * ($it['quantity'] ?? 1),
            $it['notes'] ?? ''
        ]);
    }

    $db->commit();

    echo json_encode([
        'success' => true,
        'order_id' => $orderId,
        'order_number' => $orderNumber,
        'message' => 'Online order recorded successfully'
    ]);

} catch (Exception $e) {
    if ($db->inTransaction()) $db->rollBack();
    echo json_encode(['success' => false, 'message' => $e->getMessage()]);
}
