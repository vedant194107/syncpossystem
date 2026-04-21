<?php
require_once __DIR__ . '/../config/config.php';

function checkAdminAuth() {
    if (!isset($_SESSION['admin_id'])) {
        header('Location: ' . BASE_URL . '/admin/login.php');
        exit;
    }
    
    // Global check for deactivated restaurant
    if (isset($_SESSION['restaurant_id']) && !isRestaurantActive($_SESSION['restaurant_id'])) {
        unset($_SESSION['admin_id'], $_SESSION['admin_username'], $_SESSION['admin_role'], $_SESSION['restaurant_id']);
        header('Location: ' . BASE_URL . '/admin/login.php?error=deactivated');
        exit;
    }

    // Feature Access Control
    $currentPage = basename($_SERVER['PHP_SELF']);
    $featureMap = [
        'reports.php' => 'reports',
        'riders.php'  => 'rider_management',
        'rider_details.php' => 'rider_management',
        'tables.php'  => 'dine_in',
        'online_orders.php' => 'online_orders'
    ];

    if (isset($featureMap[$currentPage])) {
        if (!isFeatureEnabled($featureMap[$currentPage])) {
            header('Location: ' . BASE_URL . '/admin/index.php?error=feature_disabled');
            exit;
        }
    }
}

function isAdmin() {
    return isset($_SESSION['admin_role']) && ($_SESSION['admin_role'] === 'super_admin' || $_SESSION['admin_role'] === 'owner');
}

function checkOwnerAccess() {
    checkAdminAuth();
    if ($_SESSION['admin_role'] !== 'owner' && $_SESSION['admin_role'] !== 'super_admin') {
        http_response_code(403);
        die("Unauthorized access. This area is restricted to Restaurant Owners.");
    }
}

function filterByRestaurant(&$query, &$params) {
    $restaurantId = getRestaurantId();
    if (strpos(strtoupper($query), 'WHERE') !== false) {
        $query = str_replace('WHERE', "WHERE restaurant_id = $restaurantId AND (", $query) . ")";
    } else {
        $query .= " WHERE restaurant_id = $restaurantId";
    }
    // Alternatively, just append to params if using placeholders properly
}
?>
