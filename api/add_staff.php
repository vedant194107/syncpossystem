<?php
require_once __DIR__ . '/../config/config.php';
$db = getDB();
$input = json_decode(file_get_contents('php://input'), true);

$name = trim($input['name'] ?? '');
$role = $input['role'] ?? 'cashier';
$pin  = trim($input['pin'] ?? '');

if (!$name) {
    echo json_encode(['success' => false, 'message' => 'Name is required']);
    exit;
}

if ($pin && !preg_match('/^\d{4}$/', $pin)) {
    echo json_encode(['success' => false, 'message' => 'PIN must be exactly 4 digits']);
    exit;
}

$allowed = ['cashier','waiter','manager','admin'];
if (!in_array($role, $allowed)) $role = 'cashier';

$stmt = $db->prepare("INSERT INTO staff (name, role, pin) VALUES (?,?,?)");
$stmt->execute([$name, $role, $pin ?: null]);

header('Content-Type: application/json');
echo json_encode(['success' => true, 'id' => $db->lastInsertId()]);
