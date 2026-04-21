<?php
// Simple Super Admin Auth Check
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

if (!isset($_SESSION['superadmin_logged_in'])) {
    header('Location: login.php');
    exit;
}
?>
