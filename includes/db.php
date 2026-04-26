<?php
$host = 'localhost';
$db_name = 'farmlink';
$username = 'root';
$password = '';

try {
    $pdo = new PDO("mysql:host=$host;dbname=$db_name", $username, $password);
    $pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
    $pdo->setAttribute(PDO::ATTR_DEFAULT_FETCH_MODE, PDO::FETCH_ASSOC);

    // Lightweight auto-migration for older local databases.
    // Prevents runtime errors when new columns/tables are introduced in code.
    $columnExists = function (PDO $pdo, string $table, string $column): bool {
        $stmt = $pdo->prepare("SHOW COLUMNS FROM `$table` LIKE ?");
        $stmt->execute([$column]);
        return (bool)$stmt->fetch();
    };

    $tableExists = function (PDO $pdo, string $table): bool {
        $stmt = $pdo->prepare("SHOW TABLES LIKE ?");
        $stmt->execute([$table]);
        return (bool)$stmt->fetch();
    };

    if ($tableExists($pdo, 'properties')) {
        $requiredPropertyColumns = [
            'city' => "ALTER TABLE properties ADD COLUMN city VARCHAR(255) NULL",
            'area_name' => "ALTER TABLE properties ADD COLUMN area_name VARCHAR(255) NULL",
            'map_link' => "ALTER TABLE properties ADD COLUMN map_link TEXT NULL",
            'total_area' => "ALTER TABLE properties ADD COLUMN total_area VARCHAR(255) NULL",
            'rooms' => "ALTER TABLE properties ADD COLUMN rooms INT NOT NULL DEFAULT 0",
            'washrooms' => "ALTER TABLE properties ADD COLUMN washrooms INT NOT NULL DEFAULT 0",
            'parking_capacity' => "ALTER TABLE properties ADD COLUMN parking_capacity INT NOT NULL DEFAULT 0",
            'lawn_size' => "ALTER TABLE properties ADD COLUMN lawn_size VARCHAR(100) NULL",
            'has_pool' => "ALTER TABLE properties ADD COLUMN has_pool TINYINT(1) NOT NULL DEFAULT 0",
            'pool_size' => "ALTER TABLE properties ADD COLUMN pool_size VARCHAR(100) NULL",
            'weekday_10h_price' => "ALTER TABLE properties ADD COLUMN weekday_10h_price DECIMAL(12,2) NOT NULL DEFAULT 0",
            'weekday_20h_price' => "ALTER TABLE properties ADD COLUMN weekday_20h_price DECIMAL(12,2) NOT NULL DEFAULT 0",
            'weekend_10h_price' => "ALTER TABLE properties ADD COLUMN weekend_10h_price DECIMAL(12,2) NOT NULL DEFAULT 0",
            'weekend_20h_price' => "ALTER TABLE properties ADD COLUMN weekend_20h_price DECIMAL(12,2) NOT NULL DEFAULT 0",
            'features' => "ALTER TABLE properties ADD COLUMN features LONGTEXT NULL",
            'indoor_games' => "ALTER TABLE properties ADD COLUMN indoor_games LONGTEXT NULL",
            'whatsapp_number' => "ALTER TABLE properties ADD COLUMN whatsapp_number VARCHAR(50) NULL",
            'owner_name' => "ALTER TABLE properties ADD COLUMN owner_name VARCHAR(255) NULL",
            'status' => "ALTER TABLE properties ADD COLUMN status TINYINT(1) NOT NULL DEFAULT 0",
            'is_verified' => "ALTER TABLE properties ADD COLUMN is_verified TINYINT(1) NOT NULL DEFAULT 0",
            'main_image' => "ALTER TABLE properties ADD COLUMN main_image TEXT NULL",
            'rating' => "ALTER TABLE properties ADD COLUMN rating DECIMAL(3,1) NOT NULL DEFAULT 0.0",
            'is_deleted' => "ALTER TABLE properties ADD COLUMN is_deleted TINYINT(1) NOT NULL DEFAULT 0",
            'is_active' => "ALTER TABLE properties ADD COLUMN is_active TINYINT(1) NOT NULL DEFAULT 1"
        ];

        foreach ($requiredPropertyColumns as $column => $ddl) {
            if (!$columnExists($pdo, 'properties', $column)) {
                $pdo->exec($ddl);
            }
        }

        if (!$columnExists($pdo, 'properties', 'is_deleted')) {
            $pdo->exec("ALTER TABLE properties ADD COLUMN is_deleted TINYINT(1) NOT NULL DEFAULT 0");
        }
        if (!$columnExists($pdo, 'properties', 'is_active')) {
            $pdo->exec("ALTER TABLE properties ADD COLUMN is_active TINYINT(1) NOT NULL DEFAULT 1");
        }
    }

    if (!$tableExists($pdo, 'deleted_properties') && $tableExists($pdo, 'properties')) {
        $pdo->exec("CREATE TABLE deleted_properties AS SELECT * FROM properties WHERE 1=0");
    }
    if ($tableExists($pdo, 'deleted_properties') && !$columnExists($pdo, 'deleted_properties', 'deleted_at')) {
        $pdo->exec("ALTER TABLE deleted_properties ADD COLUMN deleted_at TIMESTAMP NULL DEFAULT CURRENT_TIMESTAMP");
    }

    if (!$tableExists($pdo, 'admin_notifications')) {
        $pdo->exec("CREATE TABLE admin_notifications (
            id INT AUTO_INCREMENT PRIMARY KEY,
            type VARCHAR(50),
            message TEXT,
            related_id INT,
            is_read TINYINT(1) DEFAULT 0,
            created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
        )");
    }

    if (!$tableExists($pdo, 'property_vouchers')) {
        $pdo->exec("CREATE TABLE property_vouchers (
            id INT AUTO_INCREMENT PRIMARY KEY,
            property_id INT NOT NULL,
            owner_id INT NOT NULL,
            billing_month DATE NOT NULL,
            amount DECIMAL(12,2) NOT NULL DEFAULT 1000.00,
            voucher_no VARCHAR(80) NOT NULL,
            status ENUM('unpaid','paid') NOT NULL DEFAULT 'unpaid',
            generated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
            paid_at DATETIME NULL,
            notes TEXT NULL,
            UNIQUE KEY uniq_property_month (property_id, billing_month),
            INDEX idx_voucher_status (status),
            INDEX idx_billing_month (billing_month)
        )");
    }

    if (!$tableExists($pdo, 'business_expenses')) {
        $pdo->exec("CREATE TABLE business_expenses (
            id INT AUTO_INCREMENT PRIMARY KEY,
            expense_date DATE NOT NULL,
            category VARCHAR(120) NOT NULL,
            amount DECIMAL(12,2) NOT NULL DEFAULT 0,
            description TEXT NULL,
            created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
            INDEX idx_expense_date (expense_date)
        )");
    }

    // Public review system (no login required)
    if (!$tableExists($pdo, 'property_reviews')) {
        $pdo->exec("CREATE TABLE property_reviews (
            id INT AUTO_INCREMENT PRIMARY KEY,
            property_id INT NOT NULL,
            user_id INT NULL,
            reviewer_name VARCHAR(120) NULL,
            ip_address VARCHAR(45) NULL,
            rating INT NULL,
            comment TEXT NULL,
            is_approved TINYINT(1) NOT NULL DEFAULT 0,
            created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
            INDEX idx_property_id (property_id),
            INDEX idx_user_id (user_id),
            INDEX idx_review_ip (ip_address),
            INDEX idx_review_approved (is_approved)
        )");
    } else {
        // Ensure legacy schema is compatible with guest reviews.
        try {
            $pdo->exec("ALTER TABLE property_reviews MODIFY COLUMN user_id INT NULL");
        } catch (PDOException $e) {
            // Ignore if already nullable or not required by current engine version.
        }
        if (!$columnExists($pdo, 'property_reviews', 'reviewer_name')) {
            $pdo->exec("ALTER TABLE property_reviews ADD COLUMN reviewer_name VARCHAR(120) NULL AFTER user_id");
        }
        if (!$columnExists($pdo, 'property_reviews', 'ip_address')) {
            $pdo->exec("ALTER TABLE property_reviews ADD COLUMN ip_address VARCHAR(45) NULL AFTER reviewer_name");
        }
        if (!$columnExists($pdo, 'property_reviews', 'is_approved')) {
            $pdo->exec("ALTER TABLE property_reviews ADD COLUMN is_approved TINYINT(1) NOT NULL DEFAULT 0 AFTER comment");
        }
    }

    if (!$tableExists($pdo, 'property_whatsapp_clicks')) {
        $pdo->exec("CREATE TABLE property_whatsapp_clicks (
            id INT AUTO_INCREMENT PRIMARY KEY,
            property_id INT NOT NULL,
            owner_id INT NOT NULL,
            visitor_key VARCHAR(64) NOT NULL,
            source VARCHAR(40) NULL,
            user_agent VARCHAR(500) NULL,
            ip_address VARCHAR(45) NULL,
            created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
            INDEX idx_pwc_property (property_id),
            INDEX idx_pwc_owner (owner_id),
            INDEX idx_pwc_visitor (visitor_key),
            INDEX idx_pwc_created (created_at)
        )");
    }

    // Auto-expire old availability dates so past dates never appear as bookable.
    if ($tableExists($pdo, 'property_availability')) {
        $pdo->exec("UPDATE property_availability SET status = 'expired' WHERE date < CURDATE() AND status = 'available'");
    }
} catch (PDOException $e) {
    // If it's an API call, return JSON
    if (strpos($_SERVER['REQUEST_URI'], '/api/') !== false) {
        header('Content-Type: application/json');
        http_response_code(500);
        echo json_encode([
            "success" => false,
            "message" => "Database connection failed. Please ensure MySQL is running and the 'farmlink' database exists.",
            "error" => $e->getMessage()
        ]);
        exit;
    }
    // For regular PHP pages, show a more descriptive message
    die("Database Connection Error: " . $e->getMessage() . ". <br><br><b>Tips:</b><br>1. Make sure XAMPP/WAMP MySQL is started.<br>2. Make sure you have created the database 'farmlink'.<br>3. Check schema.sql for the database structure.");
}
?>
