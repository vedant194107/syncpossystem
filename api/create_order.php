<?php
require_once __DIR__ . '/../config/config.php';
header('Content-Type: application/json');

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    echo json_encode(['success' => false, 'message' => 'Method not allowed']);
    exit;
}

$input = json_decode(file_get_contents('php://input'), true);
if (!$input) {
    echo json_encode(['success' => false, 'message' => 'Invalid JSON']);
    exit;
}

$db = getDB();

try {
    $db->beginTransaction();
    $restaurantId = getRestaurantId();

    // Generate unique order number
    do {
        $orderNumber = generateOrderNumber();
        $exists = $db->prepare("SELECT id FROM orders WHERE order_number = ? AND restaurant_id = ?");
        $exists->execute([$orderNumber, $restaurantId]);
    } while ($exists->fetch());

    // Handle customer
    $customerId = null;
    if (!empty($input['customer_name']) || !empty($input['customer_phone'])) {
        $name    = trim($input['customer_name'] ?? '');
        $phone   = trim($input['customer_phone'] ?? '');
        $address = trim($input['customer_address'] ?? '');

        // Check if customer already exists by phone (scoped to restaurant)
        if ($phone) {
            $cust = $db->prepare("SELECT id FROM customers WHERE phone = ? AND restaurant_id = ? LIMIT 1");
            $cust->execute([$phone, $restaurantId]);
            $existing = $cust->fetch();
            if ($existing) {
                $customerId = $existing['id'];
            } else {
                $ins = $db->prepare("INSERT INTO customers (name, phone, address, restaurant_id) VALUES (?, ?, ?, ?)");
                $ins->execute([$name, $phone, $address, $restaurantId]);
                $customerId = $db->lastInsertId();
            }
        } else {
            $ins = $db->prepare("INSERT INTO customers (name, phone, address, restaurant_id) VALUES (?, ?, ?, ?)");
            $ins->execute([$name, '', $address, $restaurantId]);
            $customerId = $db->lastInsertId();
        }
    }

    // Insert order
    $stmt = $db->prepare("
        INSERT INTO orders
        (order_number, restaurant_id, order_type, order_source, external_order_id, status, table_id, staff_id, customer_id,
         subtotal, discount_type, discount_value, discount_amount,
         tax_amount, total_amount, notes)
        VALUES (?, ?, ?, ?, ?, 'received', ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)
    ");
    $stmt->execute([
        $orderNumber,
        $restaurantId,
        $input['order_type'],
        $input['order_source'] ?? 'pos',
        $input['external_order_id'] ?? null,
        $input['table_id'] ?? null,
        $input['staff_id'] ?? null,
        $customerId,
        $input['subtotal'] ?? 0,
        $input['discount_type'] ?? 'fixed',
        $input['discount_value'] ?? 0,
        $input['discount_amount'] ?? 0,
        $input['tax_amount'] ?? 0,
        $input['total_amount'] ?? 0,
        $input['notes'] ?? ''
    ]);
    $orderId = $db->lastInsertId();

    // Insert order items
    $itemStmt = $db->prepare("
        INSERT INTO order_items
        (order_id, menu_item_id, item_name, item_price, quantity, total_price, notes)
        VALUES (?, ?, ?, ?, ?, ?, ?)
    ");
    foreach ($input['items'] as $item) {
        $itemStmt->execute([
            $orderId,
            $item['menu_item_id'],
            $item['item_name'],
            $item['item_price'],
            $item['quantity'],
            $item['total_price'],
            $item['notes'] ?? ''
        ]);
    }

    $db->commit();
    
    if (!empty($input['customer_phone'])) {
        if (session_status() === PHP_SESSION_NONE) {
            session_start();
        }
        $_SESSION['customer_phone'] = $input['customer_phone'];
    }

    echo json_encode([
        'success' => true,
        'order_id' => $orderId,
        'order_number' => $orderNumber,
        'message' => 'Order placed successfully'
    ]);
} catch (Exception $e) {
    $db->rollBack();
    echo json_encode(['success' => false, 'message' => $e->getMessage()]);
}
