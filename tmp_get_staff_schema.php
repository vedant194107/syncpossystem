<?php
require_once __DIR__ . '/config/config.php';
$db = getDB();

echo "Schema for staff table:\n";
try {
    $stmt = $db->query("DESCRIBE staff");
    while ($row = $stmt->fetch(PDO::FETCH_ASSOC)) {
        echo $row['Field'] . " - " . $row['Type'] . "\n";
    }
} catch (Exception $e) {
    echo "Error: " . $e->getMessage() . "\n";
}
?>
