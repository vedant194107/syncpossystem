<?php
require_once __DIR__ . '/../config/config.php';
header('Content-Type: application/json');

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    echo json_encode(['success' => false, 'message' => 'Method not allowed']);
    exit;
}

$input = json_decode(file_get_contents('php://input'), true);
if (!$input || empty($input['rider_id']) || empty($input['pin'])) {
    echo json_encode(['success' => false, 'message' => 'Invalid input']);
    exit;
}

$db = getDB();

try {
    $restaurantId = getRestaurantId();
    $stmt = $db->prepare("SELECT * FROM riders WHERE id = ? AND pin = ? AND restaurant_id = ? AND is_active = 1");
    $stmt->execute([$input['rider_id'], $input['pin'], $restaurantId]);
    $rider = $stmt->fetch();

    if ($rider) {
        // Since we want this to be tab-isolated like the staff login,
        // we'll return a token.
        $token = bin2hex(random_bytes(32));
        $ip = $_SERVER['REMOTE_ADDR'] ?? '';
        
        // We'll reuse the staff_sessions table but maybe add a rider_id column or just allow it to be null
        // Let's check table schema again.
        // Actually, let's create a rider_sessions table to be safe.
        $db->exec("CREATE TABLE IF NOT EXISTS `rider_sessions` (
            `id`        INT AUTO_INCREMENT PRIMARY KEY,
            `rider_id`  INT NOT NULL,
            `token`     VARCHAR(64) NOT NULL UNIQUE,
            `ip`        VARCHAR(45) DEFAULT NULL,
            `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
            `last_seen`  TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
            FOREIGN KEY (`rider_id`) REFERENCES `riders`(`id`) ON DELETE CASCADE
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4");

        $db->prepare("INSERT INTO rider_sessions (rider_id, token, ip) VALUES (?, ?, ?)")
           ->execute([$rider['id'], $token, $ip]);

        echo json_encode(['success' => true, 'token' => $token, 'rider_name' => $rider['name']]);
    } else {
        echo json_encode(['success' => false, 'message' => 'Invalid PIN']);
    }
} catch (Exception $e) {
    echo json_encode(['success' => false, 'message' => $e->getMessage()]);
}
