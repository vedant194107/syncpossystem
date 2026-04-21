<?php
require 'config/config.php';
$db = getDB();

// Hash the password
$hash = password_hash('admin123', PASSWORD_BCRYPT);

try {
    // Try to update if exists
    $stmt = $db->prepare("UPDATE admin_users SET password = ? WHERE username = 'admin'");
    $stmt->execute([$hash]);
    
    // Check if any rows were actually updated 
    if ($stmt->rowCount() == 0) {
        echo "Admin user not found. Please ensure the admin user exists in your database.";
    } else {
        echo "Admin password successfully updated to 'admin123'!";
    }
} catch (Exception $e) {
    echo "Error: " . $e->getMessage();
}
?>
