<?php
require_once __DIR__ . '/../config/config.php';
$db = getDB();
$input = json_decode(file_get_contents('php://input'), true);

$staffId = intval($input['staff_id'] ?? 0);
$pin     = trim($input['pin'] ?? '');

$restaurantId = getRestaurantId();
$stmt = $db->prepare("SELECT pin FROM staff WHERE id = ? AND restaurant_id = ? AND is_active = 1");
$stmt->execute([$staffId, $restaurantId]);
$staff = $stmt->fetch();

header('Content-Type: application/json');
if (!$staff) {
    echo json_encode(['success' => false, 'message' => 'Staff not found']);
    exit;
}

if ($staff['pin'] === null || $staff['pin'] === '') {
    echo json_encode(['success' => true]); // No PIN set — allow
    exit;
}

echo json_encode(['success' => ($staff['pin'] === $pin)]);
