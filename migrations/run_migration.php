<?php
/**
 * Migration script to add location and destination_id to rental_cars table
 * Run this file once to update your database schema
 */

require_once __DIR__ . '/../config.php';

try {
    $pdo = get_db_connection();
    
    echo "<!DOCTYPE html><html><head><title>Car Rental Migration</title><style>body{font-family:Arial;padding:20px;background:#f5f5f5;} .success{color:green;} .error{color:red;} .info{color:blue;}</style></head><body>";
    echo "<h2>Car Rental Database Migration</h2>";
    echo "<p>Starting migration...</p>";
    
    // Check which columns exist
    $stmt = $pdo->query("SHOW COLUMNS FROM rental_cars");
    $columns = $stmt->fetchAll(PDO::FETCH_COLUMN);
    $has_location = in_array('location', $columns);
    $has_destination_id = in_array('destination_id', $columns);
    
    // Add location column if it doesn't exist
    if (!$has_location) {
        try {
            $pdo->exec("ALTER TABLE rental_cars ADD COLUMN location VARCHAR(150) DEFAULT NULL AFTER plate_number");
            echo "<p class='success'>✓ Added location column.</p>";
            $has_location = true;
        } catch (PDOException $e) {
            echo "<p class='error'>✗ Error adding location column: " . htmlspecialchars($e->getMessage()) . "</p>";
        }
    } else {
        echo "<p class='info'>- Location column already exists.</p>";
    }
    
    // Add destination_id column if it doesn't exist
    if (!$has_destination_id) {
        try {
            $after_column = $has_location ? 'location' : 'plate_number';
            $pdo->exec("ALTER TABLE rental_cars ADD COLUMN destination_id INT DEFAULT NULL AFTER $after_column");
            echo "<p class='success'>✓ Added destination_id column.</p>";
            $has_destination_id = true;
        } catch (PDOException $e) {
            echo "<p class='error'>✗ Error adding destination_id column: " . htmlspecialchars($e->getMessage()) . "</p>";
        }
    } else {
        echo "<p class='info'>- Destination_id column already exists.</p>";
    }
    
    // Add indexes
    if ($has_location) {
        try {
            $pdo->exec("CREATE INDEX idx_rental_cars_location ON rental_cars(location)");
            echo "<p class='success'>✓ Added location index.</p>";
        } catch (PDOException $e) {
            if (strpos($e->getMessage(), 'Duplicate key name') === false) {
                echo "<p class='error'>✗ Error: " . htmlspecialchars($e->getMessage()) . "</p>";
            } else {
                echo "<p class='info'>- Location index already exists.</p>";
            }
        }
    }
    
    if ($has_destination_id) {
        try {
            $pdo->exec("CREATE INDEX idx_rental_cars_destination ON rental_cars(destination_id)");
            echo "<p class='success'>✓ Added destination_id index.</p>";
        } catch (PDOException $e) {
            if (strpos($e->getMessage(), 'Duplicate key name') === false) {
                echo "<p class='error'>✗ Error: " . htmlspecialchars($e->getMessage()) . "</p>";
            } else {
                echo "<p class='info'>- Destination index already exists.</p>";
            }
        }
    }
    
    // Update existing cars with sample locations (only if we have the columns)
    if ($has_location || $has_destination_id) {
        $updates = [
            [1, 'Agra, Uttar Pradesh, India', 1],
            [2, 'Delhi, India', 4],
            [3, 'Mumbai, Maharashtra, India', 3],
            [4, 'Jaipur, Rajasthan, India', 6],
            [5, 'Goa, India', NULL],
            [6, 'Kolkata, West Bengal, India', 7],
        ];
        
        if ($has_location && $has_destination_id) {
            $stmt = $pdo->prepare("UPDATE rental_cars SET location = ?, destination_id = ? WHERE id = ?");
        } elseif ($has_location) {
            $stmt = $pdo->prepare("UPDATE rental_cars SET location = ? WHERE id = ?");
        } else {
            $stmt = $pdo->prepare("UPDATE rental_cars SET destination_id = ? WHERE id = ?");
        }
        
        foreach ($updates as $update) {
            try {
                if ($has_location && $has_destination_id) {
                    $stmt->execute([$update[1], $update[2], $update[0]]);
                } elseif ($has_location) {
                    $stmt->execute([$update[1], $update[0]]);
                } else {
                    $stmt->execute([$update[2], $update[0]]);
                }
            } catch (PDOException $e) {
                // Car might not exist, skip
            }
        }
        echo "<p class='success'>✓ Updated existing cars with locations.</p>";
    }
    
    // Add more sample cars
    if ($has_location && $has_destination_id) {
        $new_cars = [
            ['Swift', 'Maruti', 'DL-001', 'Delhi, India', 4, 5, 1500.00, 'available'],
            ['Innova', 'Toyota', 'DL-002', 'Delhi, India', 4, 7, 2500.00, 'available'],
            ['Creta', 'Hyundai', 'AG-001', 'Agra, Uttar Pradesh, India', 1, 5, 2000.00, 'available'],
            ['Ertiga', 'Maruti', 'JP-001', 'Jaipur, Rajasthan, India', 6, 7, 2200.00, 'available'],
            ['Baleno', 'Maruti', 'MB-001', 'Mumbai, Maharashtra, India', 3, 5, 1800.00, 'available'],
            ['XUV500', 'Mahindra', 'KL-001', 'Kolkata, West Bengal, India', 7, 7, 2800.00, 'available'],
            ['Dzire', 'Maruti', 'HY-001', 'Hyderabad, Telangana, India', 8, 5, 1600.00, 'available'],
            ['Fortuner', 'Toyota', 'BN-001', 'Bengaluru, Karnataka, India', NULL, 7, 3500.00, 'available'],
        ];
        
        $stmt = $pdo->prepare("INSERT INTO rental_cars (model, brand, plate_number, location, destination_id, seats, daily_rate, availability_status) VALUES (?, ?, ?, ?, ?, ?, ?, ?)");
        $added = 0;
        foreach ($new_cars as $car) {
            try {
                $stmt->execute($car);
                $added++;
            } catch (PDOException $e) {
                if (strpos($e->getMessage(), 'Duplicate entry') === false) {
                    // Ignore duplicates
                }
            }
        }
        if ($added > 0) {
            echo "<p class='success'>✓ Added $added sample cars.</p>";
        } else {
            echo "<p class='info'>- Sample cars already exist.</p>";
        }
    }
    
    echo "<h3 class='success'>Migration completed successfully!</h3>";
    echo "<p>You can now use the car rental feature. <a href='../cars/list.php'>View Cars</a></p>";
    echo "</body></html>";
    
} catch (Exception $e) {
    echo "<p class='error'>Error: " . htmlspecialchars($e->getMessage()) . "</p>";
    echo "</body></html>";
    exit(1);
}
?>

