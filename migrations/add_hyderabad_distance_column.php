<?php
/**
 * Quick Migration: Add distance_from_hyd column to places table
 * 
 * Run this script to add the distance column before running populate_hyderabad_destinations.php
 * 
 * Usage: php migrations/add_hyderabad_distance_column.php
 */

require_once __DIR__ . '/../config.php';

echo "=== Adding distance_from_hyd Column ===\n\n";

try {
    $pdo = get_db_connection();
    
    // Check if column already exists
    $stmt = $pdo->query("SHOW COLUMNS FROM places LIKE 'distance_from_hyd'");
    if ($stmt->rowCount() > 0) {
        echo "✓ Column 'distance_from_hyd' already exists!\n";
        echo "You can proceed to run: php migrations/populate_hyderabad_destinations.php\n";
        exit(0);
    }
    
    // Add the column
    echo "Adding distance_from_hyd column...\n";
    $pdo->exec("ALTER TABLE places ADD COLUMN distance_from_hyd DECIMAL(5,2) NULL COMMENT 'Distance in kilometers from Hyderabad center (17.3850°N, 78.4867°E)'");
    
    // Create index for faster queries
    echo "Creating index...\n";
    try {
        $pdo->exec("CREATE INDEX idx_places_distance_hyd ON places(distance_from_hyd)");
        echo "✓ Index created successfully!\n";
    } catch (PDOException $e) {
        // Index might already exist, that's okay
        if (strpos($e->getMessage(), 'Duplicate key') === false) {
            echo "⚠ Index creation warning: " . $e->getMessage() . "\n";
        }
    }
    
    echo "\n✅ Successfully added distance_from_hyd column!\n";
    echo "You can now run: php migrations/populate_hyderabad_destinations.php\n";
    
} catch (PDOException $e) {
    echo "❌ Error: " . $e->getMessage() . "\n";
    echo "Please check your database connection in config.php\n";
    exit(1);
}

