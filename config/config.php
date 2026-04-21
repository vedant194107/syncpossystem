<?php
require_once __DIR__ . '/database.php';

// Set timezone to IST (India Standard Time)
date_default_timezone_set('Asia/Kolkata');

// Start session if not already started
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

// App base URL
define('BASE_URL', '/Restaurant pos system');
// define('BASE_URL', '');


// Load settings from DB into constants
function getRestaurantId() {
    // Priority: Session (set after login), or default to 1 (first restaurant)
    if (isset($_SESSION['restaurant_id'])) {
        return (int)$_SESSION['restaurant_id'];
    }
    // For now, if not logged in, we might need a default or determine via domain/subdomain
    return 1; 
}

function isRestaurantActive($id) {
    if (!$id) return false;
    try {
        $db = getDB();
        $stmt = $db->prepare("SELECT is_active FROM restaurants WHERE id = ?");
        $stmt->execute([(int)$id]);
        return (bool)$stmt->fetchColumn();
    } catch (Exception $e) {
        return false;
    }
}

function isFeatureEnabled($feature, $restaurantId = null) {
    if ($restaurantId === null) {
        $restaurantId = getRestaurantId();
    }
    
    static $restaurantFeatures = [];
    
    if (!isset($restaurantFeatures[$restaurantId])) {
        try {
            $db = getDB();
            $stmt = $db->prepare("SELECT features FROM restaurants WHERE id = ?");
            $stmt->execute([$restaurantId]);
            $featuresJson = $stmt->fetchColumn();
            $restaurantFeatures[$restaurantId] = $featuresJson ? json_decode($featuresJson, true) : [];
        } catch (Exception $e) {
            return false;
        }
    }
    
    // By default, if features are not set or the key is missing, assume true for safety (backward compat)
    // or you can assume false. Looking at common sense, we'll assume true if the JSON is missing entirely.
    if (empty($restaurantFeatures[$restaurantId])) return true;
    
    return $restaurantFeatures[$restaurantId][$feature] ?? true;
}

function getSetting($key, $default = '') {
    static $settings = [];
    $restaurantId = getRestaurantId();
    
    if (!isset($settings[$restaurantId])) {
        try {
            $db = getDB();
            $stmt = $db->prepare("SELECT key_name, key_value FROM settings WHERE restaurant_id = ?");
            $stmt->execute([$restaurantId]);
            $settings[$restaurantId] = $stmt->fetchAll(PDO::FETCH_KEY_PAIR);
        } catch (Exception $e) {
            return $default;
        }
    }
    if (!isset($settings[$restaurantId][$key])) {
        // Fallback for core restaurant info from 'restaurants' table
        if (in_array($key, ['restaurant_name', 'phone', 'address'])) {
            try {
                $db = getDB();
                $field = $key === 'restaurant_name' ? 'name' : $key;
                $stmt = $db->prepare("SELECT $field FROM restaurants WHERE id = ?");
                $stmt->execute([$restaurantId]);
                $val = $stmt->fetchColumn();
                if ($val !== false) return $val;
            } catch (Exception $e) {}
        }
        return $default;
    }
    return $settings[$restaurantId][$key];
}

function formatCurrency($amount) {
    $symbol = getSetting('currency_symbol', '₹');
    return $symbol . number_format((float)$amount, 2);
}

function generateOrderNumber() {
    return 'ORD-' . date('Ymd') . '-' . str_pad(rand(1, 9999), 4, '0', STR_PAD_LEFT);
}

function getStatusBadge($status) {
    $badges = [
        'received'   => ['class' => 'badge-received',  'label' => 'Received',   'icon' => 'fa-clock'],
        'preparing'  => ['class' => 'badge-preparing', 'label' => 'Preparing',  'icon' => 'fa-fire'],
        'ready'      => ['class' => 'badge-ready',     'label' => 'Food Ready', 'icon' => 'fa-check-circle'],
        'dispatched' => ['class' => 'badge-dispatched','label' => 'Dispatched', 'icon' => 'fa-motorcycle'],
        'settled'    => ['class' => 'badge-settled',   'label' => 'Settled',    'icon' => 'fa-check-double'],
        'cancelled'  => ['class' => 'badge-cancelled', 'label' => 'Cancelled',  'icon' => 'fa-times-circle'],
    ];
    return $badges[$status] ?? ['class' => 'badge-secondary', 'label' => ucfirst($status), 'icon' => 'fa-question'];
}

function getOrderTypeLabel($type) {
    $labels = [
        'dine_in'  => '<span class="type-badge type-dinein"><i class="fas fa-chair"></i> Dine In</span>',
        'takeaway' => '<span class="type-badge type-takeaway"><i class="fas fa-shopping-bag"></i> Take Away</span>',
        'delivery' => '<span class="type-badge type-delivery"><i class="fas fa-motorcycle"></i> Delivery</span>',
    ];
    return $labels[$type] ?? ucfirst($type);
}

function timeAgo($datetime) {
    $tz  = new DateTimeZone('Asia/Kolkata');
    $now = new DateTime('now', $tz);
    $ago = new DateTime($datetime, $tz);
    $diff = $now->diff($ago);
    if ($diff->days > 0)  return $diff->days . 'd ' . $diff->h . 'h ago';
    if ($diff->h   > 0)  return $diff->h . 'h ' . $diff->i . 'm ago';
    if ($diff->i   > 0)  return $diff->i . 'm ago';
    return 'Just now';
}

/**
 * Log administrative actions for auditing
 * @param string $action The action name (e.g. 'deactivate_restaurant')
 * @param int|null $resId The affected restaurant ID
 * @param mixed $details Optional details (array or string)
 */
function logAudit($action, $resId = null, $details = null) {
    try {
        $db = getDB();
        $adminUser = 'Unknown';
        
        if (isset($_SESSION['superadmin_logged_in'])) {
            $adminUser = 'superadmin';
        } elseif (isset($_SESSION['admin_user'])) {
            $adminUser = $_SESSION['admin_user'] ?? 'admin';
        }
        
        if (is_array($details) || is_object($details)) {
            $details = json_encode($details);
        }
        
        $stmt = $db->prepare("INSERT INTO audit_logs (admin_user, restaurant_id, action, details) VALUES (?, ?, ?, ?)");
        $stmt->execute([$adminUser, $resId, $action, $details]);
    } catch (Exception $e) {
        // Fail silently to avoid breaking the main application flow
        error_log("Audit Log Error: " . $e->getMessage());
    }
}

