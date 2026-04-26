<?php
require_once 'includes/db.php';
try {
    // 1. Add is_deleted and is_active columns to properties
    $pdo->exec("ALTER TABLE properties ADD COLUMN is_deleted TINYINT(1) DEFAULT 0, ADD COLUMN is_active TINYINT(1) DEFAULT 1");
    
    // 2. Create deleted_properties table for backup (as requested)
    $pdo->exec("CREATE TABLE IF NOT EXISTS deleted_properties AS SELECT * FROM properties WHERE 1=0");
    $pdo->exec("ALTER TABLE deleted_properties ADD COLUMN deleted_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP");

    // 3. Create admin_notifications table
    $pdo->exec("CREATE TABLE IF NOT EXISTS admin_notifications (
        id INT AUTO_INCREMENT PRIMARY KEY,
        type VARCHAR(50),
        message TEXT,
        related_id INT,
        is_read TINYINT(1) DEFAULT 0,
        created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
    )");
    
    echo "Database updated successfully";
} catch (Exception $e) {
    echo "Error: " . $e->getMessage();
}
unlink(__FILE__);
