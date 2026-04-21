<?php
require_once __DIR__ . '/config.php';

// ============================================================
// Auth Guard — database-backed token isolation
// Each login gets a unique token stored in staff_sessions table.
// Logout ONLY deletes that specific token, leaving all other
// active logins (on other devices/browsers) completely unaffected.
// ============================================================

if (session_status() === PHP_SESSION_NONE) session_start();

$db = getDB();

// Ensure staff_sessions table exists
$db->exec("CREATE TABLE IF NOT EXISTS `staff_sessions` (
    `id`        INT AUTO_INCREMENT PRIMARY KEY,
    `staff_id`  INT NOT NULL,
    `token`     VARCHAR(64) NOT NULL UNIQUE,
    `ip`        VARCHAR(45) DEFAULT NULL,
    `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    `last_seen`  TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    FOREIGN KEY (`staff_id`) REFERENCES `staff`(`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4");

$_staffToken = $_SESSION['staff_token'] ?? '';

if (!$_staffToken) {
    // No token in this session — redirect to login
    header('Location: ' . rtrim(BASE_URL, '/') . '/login.php');
    exit;
}

// Validate the token against the DB (only valid if still present in staff_sessions)
$stmt = $db->prepare("
    SELECT s.id, s.name, s.role
    FROM staff s
    INNER JOIN staff_sessions ss ON ss.staff_id = s.id
    WHERE ss.token = ? AND s.is_active = 1
    LIMIT 1
");
$stmt->execute([$_staffToken]);
$_staffRow = $stmt->fetch();

if (!$_staffRow) {
    // Token no longer valid (logged out from another tab, or deactivated)
    unset($_SESSION['staff_token'], $_SESSION['staff_id'], $_SESSION['staff_name'], $_SESSION['staff_role']);
    header('Location: ' . rtrim(BASE_URL, '/') . '/login.php?reason=session_expired');
    exit;
}

// Refresh session vars from DB (in case role changed)
$_SESSION['staff_id']   = $_staffRow['id'];
$_SESSION['staff_name'] = $_staffRow['name'];
$_SESSION['staff_role'] = $_staffRow['role'];

// Touch last_seen
$db->prepare("UPDATE staff_sessions SET last_seen = NOW() WHERE token = ?")
   ->execute([$_staffToken]);

$_staffId   = $_staffRow['id'];
$_staffName = $_staffRow['name'];
$_staffRole = $_staffRow['role'];

// Role hierarchy
$_adminRoles = ['admin', 'manager'];
$_isAdmin    = in_array($_staffRole, $_adminRoles);

// Per-page role requirement ($requireRole should be set BEFORE including this file)
$requireRole = $requireRole ?? 'any';
if ($requireRole === 'admin' && !$_isAdmin) {
    header('Location: ' . rtrim(BASE_URL, '/') . '/index.php');
    exit;
}
