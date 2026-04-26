<?php
require_once 'includes/db.php';
try {
    $pdo->exec("ALTER TABLE properties ADD COLUMN map_link TEXT AFTER longitude");
    echo "Column added successfully";
} catch (Exception $e) {
    echo "Error: " . $e->getMessage();
}
unlink(__FILE__);
