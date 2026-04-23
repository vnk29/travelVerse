<?php
/**
 * Comprehensive Tours Setup Script (Fixed Version)
 * This script will:
 * 1. Create all necessary database tables
 * 2. Add missing columns to existing tables
 * 3. Insert 6 Indian tour packages with detailed data
 * 
 * Run this script once to set up the tours system
 */

require_once __DIR__ . '/config.php';

echo "<!DOCTYPE html>
<html>
<head>
    <title>Setup Tours - TravelVerse</title>
    <link href='https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css' rel='stylesheet'>
    <style>
        body { padding: 40px; background: #f8f9fa; }
        .container { max-width: 800px; background: white; padding: 30px; border-radius: 10px; box-shadow: 0 2px 10px rgba(0,0,0,0.1); }
        .success { color: #10b981; }
        .error { color: #ef4444; }
        .warning { color: #f59e0b; }
        .step { margin: 20px 0; padding: 15px; background: #f1f5f9; border-radius: 5px; }
    </style>
</head>
<body>
<div class='container'>
    <h1 class='mb-4'>TravelVerse Tours Setup (Fixed)</h1>";

try {
    $pdo = get_db_connection();
    $pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
    
    // Step 1: Create/Update tables
    echo "<div class='step'>";
    echo "<h4>Step 1: Creating/Updating Database Tables...</h4>";
    
    // Check if tours table exists and get its structure
    $tablesExist = [];
    try {
        $stmt = $pdo->query("SHOW TABLES LIKE 'tours'");
        $tablesExist['tours'] = $stmt->rowCount() > 0;
    } catch (Exception $e) {
        $tablesExist['tours'] = false;
    }
    
    // Create tours table
    $createToursSQL = "
    CREATE TABLE IF NOT EXISTS tours (
        tour_id INT PRIMARY KEY AUTO_INCREMENT,
        tour_name VARCHAR(200) NOT NULL,
        short_desc VARCHAR(255),
        description TEXT,
        duration_days INT,
        duration_nights INT,
        price DECIMAL(10,2),
        destinations VARCHAR(500),
        highlights TEXT,
        best_season VARCHAR(100),
        category VARCHAR(50),
        rating DECIMAL(3,2) DEFAULT 4.5,
        reviews_count INT DEFAULT 0,
        featured_image VARCHAR(255),
        is_featured BOOLEAN DEFAULT FALSE,
        is_bestseller BOOLEAN DEFAULT FALSE,
        created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
        updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci";
    
    $pdo->exec($createToursSQL);
    echo "<p class='success'>✓ Tours table created/verified</p>";
    
    // Add missing columns to tours table if it already existed
    if ($tablesExist['tours']) {
        $columns = [];
        try {
            $stmt = $pdo->query("SHOW COLUMNS FROM tours");
            $columns = $stmt->fetchAll(PDO::FETCH_COLUMN);
        } catch (Exception $e) {
            // Ignore
        }
        
        $columnsToAdd = [
            'tour_id' => "ALTER TABLE tours ADD COLUMN tour_id INT AUTO_INCREMENT PRIMARY KEY FIRST",
            'tour_name' => "ALTER TABLE tours ADD COLUMN tour_name VARCHAR(200) AFTER tour_id",
            'short_desc' => "ALTER TABLE tours ADD COLUMN short_desc VARCHAR(255)",
            'duration_nights' => "ALTER TABLE tours ADD COLUMN duration_nights INT",
            'destinations' => "ALTER TABLE tours ADD COLUMN destinations VARCHAR(500)",
            'highlights' => "ALTER TABLE tours ADD COLUMN highlights TEXT",
            'best_season' => "ALTER TABLE tours ADD COLUMN best_season VARCHAR(100)",
            'category' => "ALTER TABLE tours ADD COLUMN category VARCHAR(50)",
            'rating' => "ALTER TABLE tours ADD COLUMN rating DECIMAL(3,2) DEFAULT 4.5",
            'reviews_count' => "ALTER TABLE tours ADD COLUMN reviews_count INT DEFAULT 0",
            'featured_image' => "ALTER TABLE tours ADD COLUMN featured_image VARCHAR(255)",
            'is_featured' => "ALTER TABLE tours ADD COLUMN is_featured BOOLEAN DEFAULT FALSE",
            'is_bestseller' => "ALTER TABLE tours ADD COLUMN is_bestseller BOOLEAN DEFAULT FALSE"
        ];
        
        foreach ($columnsToAdd as $colName => $sql) {
            if (!in_array($colName, $columns)) {
                try {
                    // Skip tour_id if it's the primary key - handle separately
                    if ($colName === 'tour_id') {
                        // Check if id column exists and rename it
                        if (in_array('id', $columns) && !in_array('tour_id', $columns)) {
                            $pdo->exec("ALTER TABLE tours CHANGE id tour_id INT AUTO_INCREMENT PRIMARY KEY");
                        }
                        continue;
                    }
                    $pdo->exec($sql);
                    echo "<p class='warning'>✓ Added missing column: $colName</p>";
                } catch (PDOException $e) {
                    // Column might already exist or can't be added
                    if (strpos($e->getMessage(), 'Duplicate column') === false) {
                        echo "<p class='warning'>⚠ Could not add column $colName: " . htmlspecialchars($e->getMessage()) . "</p>";
                    }
                }
            }
        }
    }
    
    // Create other tables
    $createTables = [
        'tour_itinerary' => "
        CREATE TABLE IF NOT EXISTS tour_itinerary (
            itinerary_id INT PRIMARY KEY AUTO_INCREMENT,
            tour_id INT,
            day_number INT,
            day_title VARCHAR(200),
            morning_activity TEXT,
            afternoon_activity TEXT,
            evening_activity TEXT,
            meals VARCHAR(100),
            accommodation VARCHAR(200),
            travel_distance VARCHAR(100),
            images TEXT,
            created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
            FOREIGN KEY (tour_id) REFERENCES tours(tour_id) ON DELETE CASCADE,
            INDEX idx_tour_day (tour_id, day_number)
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci",
        
        'tour_images' => "
        CREATE TABLE IF NOT EXISTS tour_images (
            image_id INT PRIMARY KEY AUTO_INCREMENT,
            tour_id INT,
            image_url VARCHAR(255),
            image_caption VARCHAR(200),
            is_featured BOOLEAN DEFAULT FALSE,
            display_order INT DEFAULT 0,
            created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
            FOREIGN KEY (tour_id) REFERENCES tours(tour_id) ON DELETE CASCADE,
            INDEX idx_tour_featured (tour_id, is_featured)
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci",
        
        'tour_inclusions' => "
        CREATE TABLE IF NOT EXISTS tour_inclusions (
            inclusion_id INT PRIMARY KEY AUTO_INCREMENT,
            tour_id INT,
            type ENUM('inclusion', 'exclusion') NOT NULL,
            item TEXT,
            display_order INT DEFAULT 0,
            created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
            FOREIGN KEY (tour_id) REFERENCES tours(tour_id) ON DELETE CASCADE,
            INDEX idx_tour_type (tour_id, type)
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci",
        
        'tour_dates' => "
        CREATE TABLE IF NOT EXISTS tour_dates (
            date_id INT PRIMARY KEY AUTO_INCREMENT,
            tour_id INT,
            start_date DATE NOT NULL,
            end_date DATE NOT NULL,
            available_seats INT DEFAULT 50,
            price DECIMAL(10,2),
            created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
            FOREIGN KEY (tour_id) REFERENCES tours(tour_id) ON DELETE CASCADE,
            INDEX idx_tour_dates (tour_id, start_date)
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci"
    ];
    
    foreach ($createTables as $tableName => $sql) {
        try {
            $pdo->exec($sql);
            echo "<p class='success'>✓ $tableName table created/verified</p>";
        } catch (PDOException $e) {
            echo "<p class='warning'>⚠ $tableName: " . htmlspecialchars($e->getMessage()) . "</p>";
        }
    }
    
    // Create indexes (only if columns exist)
    $indexes = [
        "CREATE INDEX idx_tours_category ON tours(category)" => "category",
        "CREATE INDEX idx_tours_price ON tours(price)" => "price",
        "CREATE INDEX idx_tours_featured ON tours(is_featured)" => "is_featured",
        "CREATE INDEX idx_tours_bestseller ON tours(is_bestseller)" => "is_bestseller"
    ];
    
    foreach ($indexes as $sql => $column) {
        try {
            // Check if column exists first
            $stmt = $pdo->query("SHOW COLUMNS FROM tours LIKE '$column'");
            if ($stmt->rowCount() > 0) {
                $pdo->exec($sql);
            }
        } catch (PDOException $e) {
            // Index might already exist, ignore
        }
    }
    
    echo "</div>";
    
    // Step 2: Insert tours
    echo "<div class='step'>";
    echo "<h4>Step 2: Inserting Tour Packages...</h4>";
    
    $dataFile = __DIR__ . '/migrations/insert_6_indian_tours_comprehensive.sql';
    if (!file_exists($dataFile)) {
        throw new Exception("Data file not found: $dataFile");
    }
    
    $data = file_get_contents($dataFile);
    
    // Remove comments and split by semicolon
    $data = preg_replace('/--.*$/m', '', $data);
    $statements = array_filter(array_map('trim', explode(';', $data)));
    
    $inserted = 0;
    foreach ($statements as $statement) {
        if (!empty($statement) && !preg_match('/^(SET|DELETE|DROP)/i', $statement)) {
            try {
                $pdo->exec($statement);
                if (preg_match('/^INSERT/i', $statement)) {
                    $inserted++;
                }
            } catch (PDOException $e) {
                // Show error but continue
                if (strpos($e->getMessage(), 'Duplicate entry') === false) {
                    echo "<p class='warning'>⚠ " . htmlspecialchars(substr($e->getMessage(), 0, 100)) . "...</p>";
                }
            }
        }
    }
    
    echo "<p class='success'>✓ Tours inserted successfully ($inserted statements executed)</p>";
    echo "</div>";
    
    // Step 3: Verify
    echo "<div class='step'>";
    echo "<h4>Step 3: Verifying Setup...</h4>";
    
    $tourCount = $pdo->query("SELECT COUNT(*) FROM tours")->fetchColumn();
    $itineraryCount = $pdo->query("SELECT COUNT(*) FROM tour_itinerary")->fetchColumn();
    $imageCount = $pdo->query("SELECT COUNT(*) FROM tour_images")->fetchColumn();
    $inclusionCount = $pdo->query("SELECT COUNT(*) FROM tour_inclusions")->fetchColumn();
    
    echo "<p class='success'>✓ Tours: $tourCount</p>";
    echo "<p class='success'>✓ Itinerary entries: $itineraryCount</p>";
    echo "<p class='success'>✓ Images: $imageCount</p>";
    echo "<p class='success'>✓ Inclusions/Exclusions: $inclusionCount</p>";
    echo "</div>";
    
    echo "<div class='alert alert-success mt-4'>
        <h5>Setup Complete! 🎉</h5>
        <p>Your tours system is now ready. You can:</p>
        <ul>
            <li><a href='tours/tours.php'>View Tours Listing</a></li>
            <li><a href='admin/manage-tours.php'>Manage Tours (Admin)</a></li>
        </ul>
    </div>";
    
} catch (Exception $e) {
    echo "<div class='alert alert-danger mt-4'>
        <h5>Error!</h5>
        <p>" . htmlspecialchars($e->getMessage()) . "</p>
        <p>Please check your database connection and try again.</p>
    </div>";
}

echo "</div></body></html>";
?>





