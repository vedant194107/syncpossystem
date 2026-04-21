<?php
require_once __DIR__ . '/../config/config.php';
unset($_SESSION['superadmin_logged_in']);
header('Location: login.php');
exit;
