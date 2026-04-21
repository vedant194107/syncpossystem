<?php
require_once __DIR__ . '/../config/config.php';
header('Content-Type: application/json');

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    echo json_encode(['success' => false, 'message' => 'Method not allowed']);
    exit;
}

$input = json_decode(file_get_contents('php://input'), true);
if (!$input || empty($input['id'])) {
    echo json_encode(['success' => false, 'message' => 'Missing staff ID']);
    exit;
}

$db = getDB();
$id = (int)$input['id'];

try {
    if (isset($input['shift_mandatory'])) {
        $val = $input['shift_mandatory'] ? 1 : 0;
        $db->prepare("UPDATE staff SET shift_mandatory = ? WHERE id = ?")
           ->execute([$val, $id]);
        echo json_encode(['success' => true, 'message' => 'Shift enforcement updated']);
    } else {
        echo json_encode(['success' => false, 'message' => 'No settings provided']);
    }
} catch (Exception $e) {
    echo json_encode(['success' => false, 'message' => $e->getMessage()]);
}
