<?php
require_once __DIR__ . "/includes/db.php";

$tables = ['properties', 'property_images', 'property_availability', 'owner_user'];

foreach ($tables as $table) {
    echo "--- Table: $table ---\n";
    try {
        $stmt = $pdo->query("DESCRIBE $table");
        while ($row = $stmt->fetch()) {
            echo "{$row['Field']} | {$row['Type']} | {$row['Null']} | {$row['Key']} | {$row['Default']} | {$row['Extra']}\n";
        }
    } catch (Exception $e) {
        echo "Error or Table does not exist: " . $e->getMessage() . "\n";
    }
    echo "\n";
}
?>