<?php
require_once __DIR__ . '/../config/config.php';
header('Content-Type: application/json');

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    echo json_encode(['success' => false, 'message' => 'Method not allowed']); exit;
}

$input = json_decode(file_get_contents('php://input'), true);
$orderId = intval($input['order_id'] ?? 0);
if (!$orderId || empty($input['items'])) {
    echo json_encode(['success' => false, 'message' => 'Invalid data']); exit;
}

try {
    $db = getDB();
    $db->beginTransaction();

    // Delete old items
    $db->prepare("DELETE FROM order_items WHERE order_id = ?")->execute([$orderId]);

    // Recalculate totals
    $items   = $input['items'];
    $subtotal = 0;
    $itemStmt = $db->prepare("INSERT INTO order_items (order_id, menu_item_id, item_name, item_price, quantity, total_price, notes) VALUES (?, ?, ?, ?, ?, ?, ?)");
    foreach ($items as $item) {
        $lineTotal = round($item['item_price'] * $item['quantity'], 2);
        $subtotal += $lineTotal;
        $itemStmt->execute([
            $orderId,
            $item['menu_item_id'],
            $item['item_name'],
            $item['item_price'],
            $item['quantity'],
            $lineTotal,
            ''
        ]);
    }

    // Fetch existing order for tax/discount rates
    $order = $db->prepare("SELECT discount_type, discount_value, tax_amount FROM orders WHERE id = ?");
    $order->execute([$orderId]);
    $ord = $order->fetch();
    $taxRate = getSetting('tax_rate', '5');

    $discAmt = $ord['discount_type'] === 'percent'
        ? $subtotal * $ord['discount_value'] / 100
        : min($ord['discount_value'], $subtotal);
    $taxable  = $subtotal - $discAmt;
    $tax      = round($taxable * $taxRate / 100, 2);
    $total    = round($taxable + $tax, 2);

    $db->prepare("UPDATE orders SET subtotal = ?, discount_amount = ?, tax_amount = ?, total_amount = ? WHERE id = ?")
       ->execute([$subtotal, $discAmt, $tax, $total, $orderId]);

    $db->commit();
    echo json_encode(['success' => true, 'total' => $total]);
} catch (Exception $e) {
    $db->rollBack();
    echo json_encode(['success' => false, 'message' => $e->getMessage()]);
}
