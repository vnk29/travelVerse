<?php
/**
 * Migration: Add all payment-related columns to bookings table
 * This script adds payment_order_id, QR code fields, and payment approval fields
 * 
 * Usage: php migrations/add_payment_columns.php
 * Or run via browser: http://localhost/tourism/migrations/add_payment_columns.php
 */

require_once __DIR__ . '/../config.php';

try {
    $pdo = get_db_connection();
    
    echo "Starting migration: Add payment columns to bookings table...\n\n";
    
    // Get existing columns
    $stmt = $pdo->query("SHOW COLUMNS FROM bookings");
    $existingColumns = $stmt->fetchAll(PDO::FETCH_COLUMN);
    
    $columnsToAdd = [
        'payment_order_id' => "VARCHAR(100) DEFAULT NULL COMMENT 'Payment gateway order ID'",
        'qr_code_url' => "VARCHAR(500) DEFAULT NULL COMMENT 'QR code URL for payment'",
        'qr_expires_at' => "DATETIME DEFAULT NULL COMMENT 'QR code expiration time'",
        'transaction_id' => "VARCHAR(100) DEFAULT NULL COMMENT 'Transaction ID/Reference Number from payment'",
        'transaction_screenshot' => "VARCHAR(500) DEFAULT NULL COMMENT 'Path to uploaded payment screenshot'",
        'payment_submitted_at' => "DATETIME DEFAULT NULL COMMENT 'When user submitted payment details'",
        'payment_notes' => "TEXT DEFAULT NULL COMMENT 'Additional notes from user about payment'"
    ];
    
    // Add missing columns
    foreach ($columnsToAdd as $columnName => $columnDefinition) {
        if (!in_array($columnName, $existingColumns)) {
            echo "Adding column: $columnName...\n";
            $pdo->exec("ALTER TABLE bookings ADD COLUMN $columnName $columnDefinition");
            echo "✓ Column '$columnName' added successfully.\n";
        } else {
            echo "⊘ Column '$columnName' already exists, skipping.\n";
        }
    }
    
    // Update payment_status enum to include 'pending'
    echo "\nUpdating payment_status enum...\n";
    try {
        $pdo->exec("ALTER TABLE bookings MODIFY COLUMN payment_status ENUM('unpaid', 'pending', 'paid', 'refunded') DEFAULT 'unpaid'");
        echo "✓ payment_status enum updated successfully.\n";
    } catch (PDOException $e) {
        if (strpos($e->getMessage(), 'Duplicate column name') === false) {
            echo "⊘ payment_status enum may already be updated: " . $e->getMessage() . "\n";
        }
    }
    
    // Create index for payment_order_id
    echo "\nCreating index for payment_order_id...\n";
    try {
        $pdo->exec("CREATE INDEX idx_bookings_payment_order ON bookings(payment_order_id)");
        echo "✓ Index created successfully.\n";
    } catch (PDOException $e) {
        if (strpos($e->getMessage(), 'Duplicate key name') !== false) {
            echo "⊘ Index already exists, skipping.\n";
        } else {
            throw $e;
        }
    }
    
    echo "\n✅ Migration completed successfully!\n";
    echo "All payment-related columns have been added to the bookings table.\n";
    
} catch (Exception $e) {
    echo "\n❌ Error during migration: " . $e->getMessage() . "\n";
    echo "Stack trace:\n" . $e->getTraceAsString() . "\n";
    exit(1);
}
?>

