<?php
require_once __DIR__ . '/../config/config.php';
$db    = getDB();
$input = json_decode(file_get_contents('php://input'), true) ?? [];
$token = trim($input['token'] ?? '');

header('Content-Type: application/json');
if (!$token) { echo json_encode(['valid' => false]); exit; }

$restaurantId = getRestaurantId();
if (!isRestaurantActive($restaurantId)) {
    echo json_encode(['valid' => false, 'error' => 'restaurant_deactivated']);
    exit;
}

$stmt = $db->prepare("
    SELECT s.id, s.name, s.role, s.permissions, s.shift_mandatory
    FROM staff s
    INNER JOIN staff_sessions ss ON ss.staff_id = s.id
    WHERE ss.token = ? AND s.restaurant_id = ? AND s.is_active = 1
    LIMIT 1
");
$stmt->execute([$token, $restaurantId]);
$row = $stmt->fetch();

if (!$row) { echo json_encode(['valid' => false]); exit; }

$db->prepare("UPDATE staff_sessions SET last_seen = NOW() WHERE token = ?")->execute([$token]);

// Check for active shift
$hasActiveShift = true;
if ($row['shift_mandatory']) {
    $stmt = $db->prepare("SELECT id FROM shifts WHERE staff_id = ? AND status = 'active'");
    $stmt->execute([$row['id']]);
    $hasActiveShift = $stmt->fetch() ? true : false;
}

echo json_encode([
    'valid' => true, 
    'id' => (int)$row['id'], 
    'name' => $row['name'], 
    'role' => $row['role'],
    'permissions' => ($row['permissions'] !== null && $row['permissions'] !== '') ? json_decode($row['permissions'], true) : null,
    'has_active_shift' => $hasActiveShift
]);
