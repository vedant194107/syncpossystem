<?php
require_once __DIR__ . '/../config/config.php';
$db = getDB();

header('Content-Type: application/json');

$token = $_SESSION['staff_token'] ?? '';

if (!$token) {
    echo json_encode(['success' => false, 'message' => 'No active session']);
    exit;
}

// Verify token is still valid in DB
$stmt = $db->prepare("
    SELECT ss.token 
    FROM staff_sessions ss
    JOIN staff s ON ss.staff_id = s.id
    WHERE ss.token = ? AND s.is_active = 1
    LIMIT 1
");
$stmt->execute([$token]);

if ($stmt->fetch()) {
    echo json_encode(['success' => true, 'token' => $token]);
} else {
    unset($_SESSION['staff_token']);
    echo json_encode(['success' => false, 'message' => 'Session expired']);
}
