<?php
require_once __DIR__ . '/../config/config.php';
$db    = getDB();
$input = json_decode(file_get_contents('php://input'), true) ?? [];
$token = trim($input['token'] ?? '');

// Only delete THIS specific token from the DB — all other tabs remain logged in
if ($token) {
    $db->prepare("DELETE FROM staff_sessions WHERE token = ?")->execute([$token]);
}

header('Content-Type: application/json');
echo json_encode(['success' => true]);
