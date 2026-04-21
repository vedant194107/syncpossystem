<?php
require_once __DIR__ . '/../config/config.php';
header('Content-Type: application/json');

$orderId = intval($_GET['order_id'] ?? 0);
if (!$orderId) { echo json_encode(['success' => false]); exit; }

try {
    $restaurantId = getRestaurantId();
    $db = getDB();
    $stmt = $db->prepare("
        SELECT o.*, c.name as customer_name, c.phone as customer_phone, rt.table_number
        FROM orders o
        LEFT JOIN customers c ON o.customer_id = c.id
        LEFT JOIN restaurant_tables rt ON o.table_id = rt.id
        WHERE o.id = ? AND o.restaurant_id = ?
    ");
    $stmt->execute([$orderId, $restaurantId]);
    $order = $stmt->fetch();
    if (!$order) { echo json_encode(['success' => false, 'message' => 'Not found']); exit; }

    $items = $db->prepare("SELECT * FROM order_items WHERE order_id = ? ORDER BY id");
    $items->execute([$orderId]);
    $orderItems = $items->fetchAll();

    // Fetch menu items for the edit form (scoped to restaurant)
    $menuStmt = $db->prepare("SELECT id, name, price, is_veg FROM menu_items WHERE restaurant_id = ? AND is_available = 1 ORDER BY name");
    $menuStmt->execute([$restaurantId]);
    $menu = $menuStmt->fetchAll();

    echo json_encode([
        'success' => true,
        'order'   => $order,
        'items'   => $orderItems,
        'menu'    => $menu
    ]);
} catch (Exception $e) {
    echo json_encode(['success' => false, 'message' => $e->getMessage()]);
}
