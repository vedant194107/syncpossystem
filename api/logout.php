<?php
require_once __DIR__ . '/../config/config.php';
if (session_status() === PHP_SESSION_NONE) session_start();

$db    = getDB();
$token = $_SESSION['staff_token'] ?? '';

if ($token) {
    // Only invalidate THIS specific token — other devices/sessions stay logged in
    $db->prepare("DELETE FROM staff_sessions WHERE token = ?")->execute([$token]);
}

// Clear only the auth-related session keys (don't destroy whole PHP session
// so that a second, independently-logged-in tab retains its token)
unset(
    $_SESSION['staff_id'],
    $_SESSION['staff_name'],
    $_SESSION['staff_role'],
    $_SESSION['staff_token']
);

header('Location: ' . BASE_URL . '/login.php');
exit;
