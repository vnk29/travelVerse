<?php
/**
 * Database Migration Runner
 * Run this file to update your database schema and add Indian tours
 */

require_once __DIR__ . '/config.php';

echo "=== Tourism Database Migration ===\n\n";

try {
    $pdo = get_db_connection();
    
    echo "Step 1: Checking current database structure...\n";
    
    // Check if new columns exist
    $stmt = $pdo->query("SHOW COLUMNS FROM tours");
    $columns = $stmt->fetchAll(PDO::FETCH_COLUMN);
    
    $needsUpdate = false;
    $requiredColumns = ['images', 'day_itinerary', 'includes', 'excludes', 'highlights', 'best_time_to_visit', 'location'];
    
    foreach ($requiredColumns as $col) {
        if (!in_array($col, $columns)) {
            $needsUpdate = true;
            break;
        }
    }
    
    if ($needsUpdate) {
        echo "Step 2: Adding new columns to tours table...\n";
        
        // Add columns one by one (checking if they exist first)
        $alterStatements = [
            'images' => "ALTER TABLE tours ADD COLUMN images JSON DEFAULT NULL COMMENT 'Array of image URLs'",
            'day_itinerary' => "ALTER TABLE tours ADD COLUMN day_itinerary JSON DEFAULT NULL COMMENT 'Detailed day-to-day itinerary'",
            'includes' => "ALTER TABLE tours ADD COLUMN includes TEXT DEFAULT NULL COMMENT 'What is included in the tour'",
            'excludes' => "ALTER TABLE tours ADD COLUMN excludes TEXT DEFAULT NULL COMMENT 'What is not included in the tour'",
            'highlights' => "ALTER TABLE tours ADD COLUMN highlights TEXT DEFAULT NULL COMMENT 'Key highlights of the tour'",
            'best_time_to_visit' => "ALTER TABLE tours ADD COLUMN best_time_to_visit VARCHAR(100) DEFAULT NULL COMMENT 'Best time to visit'",
            'location' => "ALTER TABLE tours ADD COLUMN location VARCHAR(150) DEFAULT NULL COMMENT 'Main location/city of the tour'"
        ];
        
        // MySQL doesn't support IF NOT EXISTS in ALTER TABLE, so we check first
        foreach ($alterStatements as $col => $alterSql) {
            if (!in_array($col, $columns)) {
                try {
                    $pdo->exec($alterSql);
                    echo "  ✓ Added column: $col\n";
                } catch (PDOException $e) {
                    // Column might already exist or error
                    if (strpos($e->getMessage(), 'Duplicate column') === false) {
                        echo "  ⚠ Warning for $col: " . $e->getMessage() . "\n";
                    } else {
                        echo "  - Column $col already exists\n";
                    }
                }
            } else {
                echo "  - Column $col already exists\n";
            }
        }
        
        // Update bookings table
        echo "\nStep 3: Updating bookings table for QR code support...\n";
        $bookingColumns = [];
        $stmt = $pdo->query("SHOW COLUMNS FROM bookings");
        $bookingColumns = $stmt->fetchAll(PDO::FETCH_COLUMN);
        
        if (!in_array('qr_code_url', $bookingColumns)) {
            try {
                $pdo->exec("ALTER TABLE bookings ADD COLUMN qr_code_url VARCHAR(500) DEFAULT NULL COMMENT 'QR code URL for payment'");
                echo "  ✓ Added qr_code_url column\n";
            } catch (PDOException $e) {
                echo "  ⚠ " . $e->getMessage() . "\n";
            }
        }
        
        if (!in_array('payment_order_id', $bookingColumns)) {
            try {
                $pdo->exec("ALTER TABLE bookings ADD COLUMN payment_order_id VARCHAR(100) DEFAULT NULL COMMENT 'Payment gateway order ID'");
                echo "  ✓ Added payment_order_id column\n";
            } catch (PDOException $e) {
                echo "  ⚠ " . $e->getMessage() . "\n";
            }
        }
        
        if (!in_array('qr_expires_at', $bookingColumns)) {
            try {
                $pdo->exec("ALTER TABLE bookings ADD COLUMN qr_expires_at DATETIME DEFAULT NULL COMMENT 'QR code expiration time'");
                echo "  ✓ Added qr_expires_at column\n";
            } catch (PDOException $e) {
                echo "  ⚠ " . $e->getMessage() . "\n";
            }
        }
        
    } else {
        echo "✓ All required columns already exist!\n";
    }
    
    echo "\nStep 4: Checking for Indian tours data...\n";
    $stmt = $pdo->query("SELECT COUNT(*) FROM tours");
    $tourCount = $stmt->fetchColumn();
    
    if ($tourCount == 0) {
        echo "⚠ No tours found. Please run the SQL file: migrations/indian_tours_data.sql\n";
        echo "   You can do this via phpMyAdmin or MySQL command line.\n";
    } else {
        echo "✓ Found $tourCount tour(s) in database\n";
        
        // Check if we have Indian tours
        $stmt = $pdo->query("SELECT COUNT(*) FROM tours WHERE location LIKE '%India%' OR title LIKE '%India%'");
        $indianTourCount = $stmt->fetchColumn();
        
        if ($indianTourCount == 0) {
            echo "⚠ No Indian tours found. Consider running: migrations/indian_tours_data.sql\n";
        } else {
            echo "✓ Found $indianTourCount Indian tour(s)\n";
        }
    }
    
    echo "\n=== Migration Complete ===\n";
    echo "Your database is now ready!\n";
    echo "If you need to add Indian tours, run: migrations/indian_tours_data.sql\n";
    
} catch (PDOException $e) {
    echo "\n❌ Error: " . $e->getMessage() . "\n";
    echo "Please check your database connection in config.php\n";
}

