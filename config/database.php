<?php
define('DB_HOST', 'localhost');
define('DB_NAME', 'restaurant_pos');
define('DB_USER', 'root');
define('DB_PASS', '');
define('DB_CHARSET', 'utf8mb4');

// define('DB_HOST', 'sql111.infinityfree.com');
// define('DB_NAME', 'if0_41389973_rastaurant_pos');
// define('DB_USER', 'if0_41389973');
// define('DB_PASS', 'Vkp1904VD');

function getDB() {
    static $pdo = null;
    if ($pdo === null) {
        $dsn = "mysql:host=" . DB_HOST . ";dbname=" . DB_NAME . ";charset=" . DB_CHARSET;
        $options = [
            PDO::ATTR_ERRMODE            => PDO::ERRMODE_EXCEPTION,
            PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
            PDO::ATTR_EMULATE_PREPARES   => false,
        ];
        try {
            $pdo = new PDO($dsn, DB_USER, DB_PASS, $options);
            // Sync MySQL timezone with PHP (IST = UTC+5:30)
            $pdo->exec("SET time_zone = '+05:30'");
        } catch (\PDOException $e) {
            http_response_code(500);
            die(json_encode(['success' => false, 'message' => 'Database connection failed: ' . $e->getMessage()]));
        }
    }
    return $pdo;
}
