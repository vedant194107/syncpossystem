<?php
require_once __DIR__ . '/../config/config.php';
header('Content-Type: application/json');

$db     = getDB();
$catId  = $_GET['category'] ?? 'all';
$search = trim($_GET['q'] ?? '');

$restaurantId = getRestaurantId();

// Return items filtered by restaurant_id
$where  = "m.restaurant_id = ?";
$params = [$restaurantId];

if ($catId !== 'all' && is_numeric($catId)) {
    $where .= " AND m.category_id = ?";
    $params[] = (int)$catId;
}
if ($search !== '') {
    $where .= " AND m.name LIKE ?";
    $params[] = "%$search%";
}

$stmt = $db->prepare("
    SELECT m.id, m.name, m.price, m.image, m.is_veg, m.is_available,
           m.category_id, c.name as category_name
    FROM menu_items m
    JOIN categories c ON m.category_id = c.id
    WHERE $where
    ORDER BY m.category_id, m.sort_order
");
$stmt->execute($params);
$items = $stmt->fetchAll();

echo json_encode(['success' => true, 'items' => $items]);
