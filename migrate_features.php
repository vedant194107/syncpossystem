<?php
require_once __DIR__ . '/config/config.php';
$db = getDB();

try {
    // Add features column if not exists
    $db->exec("ALTER TABLE restaurants ADD COLUMN features TEXT NULL AFTER is_active");
    echo "Column 'features' added successfully.\n";
    
    // Set default features for existing restaurants
    $defaultFeatures = json_encode([
        'dine_in' => true,
        'takeaway' => true,
        'delivery' => true,
        'online_orders' => true,
        'reports' => true,
        'rider_management' => true
    ]);
    
    $db->prepare("UPDATE restaurants SET features = ? WHERE features IS NULL")->execute([$defaultFeatures]);
    echo "Default features set for existing restaurants.\n";

} catch (Exception $e) {
    if (strpos($e->getMessage(), 'Duplicate column name') !== false) {
        echo "Column 'features' already exists.\n";
    } else {
        echo "Error: " . $e->getMessage() . "\n";
    }
}
?>
