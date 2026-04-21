<?php
require_once __DIR__ . '/config/config.php';
$db = getDB();

echo "Schema for restaurants table:\n";
try {
    $stmt = $db->query("DESCRIBE restaurants");
    while ($row = $stmt->fetch(PDO::FETCH_ASSOC)) {
        echo $row['Field'] . " - " . $row['Type'] . "\n";
    }
} catch (Exception $e) {
    echo "Error: " . $e->getMessage() . "\n";
}

echo "\nSample restaurant data:\n";
try {
    $stmt = $db->query("SELECT * FROM restaurants LIMIT 1");
    $data = $stmt->fetch(PDO::FETCH_ASSOC);
    if ($data) {
        foreach ($data as $k => $v) {
            echo "$k: $v\n";
        }
    } else {
        echo "No data found.\n";
    }
} catch (Exception $e) {
    echo "Error data: " . $e->getMessage() . "\n";
}
?>
