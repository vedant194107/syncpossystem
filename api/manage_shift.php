<?php
require_once __DIR__ . '/../config/config.php';
header('Content-Type: application/json');

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    echo json_encode(['success' => false, 'message' => 'Method not allowed']);
    exit;
}

$input = json_decode(file_get_contents('php://input'), true);
if (!$input || empty($input['action'])) {
    echo json_encode(['success' => false, 'message' => 'Missing action']);
    exit;
}

$action = $input['action'];
$type   = $input['type'] ?? '';
$id     = (int)($input['id'] ?? 0);
$shiftId = (int)($input['shift_id'] ?? 0);

// Specific validation for different actions
if ($action !== 'end_by_id' && (empty($type) || empty($id))) {
    echo json_encode(['success' => false, 'message' => 'Missing user type or ID']);
    exit;
}
if ($action === 'end_by_id' && empty($shiftId)) {
    echo json_encode(['success' => false, 'message' => 'Missing shift ID']);
    exit;
}

$db = getDB();

try {
    $restaurantId = getRestaurantId();
    if ($action === 'start') {
        // Check if already has an active shift
        $stmt = $db->prepare("SELECT id FROM shifts WHERE " . ($type === 'staff' ? 'staff_id' : 'rider_id') . " = ? AND restaurant_id = ? AND status = 'active'");
        $stmt->execute([$id, $restaurantId]);
        if ($stmt->fetch()) {
            echo json_encode(['success' => true, 'message' => 'Shift already active']);
            exit;
        }

        // Start new shift
        $sql = "INSERT INTO shifts (" . ($type === 'staff' ? 'staff_id' : 'rider_id') . ", restaurant_id, status) VALUES (?, ?, 'active')";
        $db->prepare($sql)->execute([$id, $restaurantId]);
        echo json_encode(['success' => true, 'message' => 'Shift started successfully']);
        
    } elseif ($action === 'end') {
        // End active shift for a user
        $sql = "UPDATE shifts SET end_time = CURRENT_TIMESTAMP, status = 'completed' WHERE " . ($type === 'staff' ? 'staff_id' : 'rider_id') . " = ? AND restaurant_id = ? AND status = 'active'";
        $stmt = $db->prepare($sql);
        $stmt->execute([$id, $restaurantId]);
        
        if ($stmt->rowCount() > 0) {
            echo json_encode(['success' => true, 'message' => 'Shift ended successfully']);
        } else {
            echo json_encode(['success' => false, 'message' => 'No active shift found']);
        }
    } elseif ($action === 'end_by_id') {
        // Force end a specific shift by ID
        $sql = "UPDATE shifts SET end_time = CURRENT_TIMESTAMP, status = 'completed' WHERE id = ? AND status = 'active'";
        $stmt = $db->prepare($sql);
        $stmt->execute([$shiftId]);
        
        if ($stmt->rowCount() > 0) {
            echo json_encode(['success' => true, 'message' => 'Shift ended successfully']);
        } else {
            echo json_encode(['success' => false, 'message' => 'Shift already completed or not found']);
        }
    } else {
        echo json_encode(['success' => false, 'message' => 'Invalid action']);
    }
} catch (Exception $e) {
    echo json_encode(['success' => false, 'message' => $e->getMessage()]);
}
