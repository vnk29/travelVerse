<?php
/**
 * Migration: Add payment approval fields to bookings table
 * This adds fields for manual payment submission and admin approval
 */

require_once __DIR__ . '/../config.php';

echo "=== Adding Payment Approval Fields ===\n\n";

try {
    $pdo = get_db_connection();
    
    // Check existing columns
    $stmt = $pdo->query("SHOW COLUMNS FROM bookings");
    $columns = $stmt->fetchAll(PDO::FETCH_COLUMN);
    
    $fieldsToAdd = [
        'transaction_id' => "ALTER TABLE bookings ADD COLUMN transaction_id VARCHAR(100) DEFAULT NULL COMMENT 'Transaction ID/Reference Number from payment'",
        'transaction_screenshot' => "ALTER TABLE bookings ADD COLUMN transaction_screenshot VARCHAR(500) DEFAULT NULL COMMENT 'Path to uploaded payment screenshot'",
        'payment_submitted_at' => "ALTER TABLE bookings ADD COLUMN payment_submitted_at DATETIME DEFAULT NULL COMMENT 'When user submitted payment details'",
        'payment_notes' => "ALTER TABLE bookings ADD COLUMN payment_notes TEXT DEFAULT NULL COMMENT 'Additional notes from user about payment'"
    ];
    
    // Update payment_status enum to include 'pending' if not exists
    echo "Step 1: Checking payment_status enum...\n";
    $stmt = $pdo->query("SHOW COLUMNS FROM bookings WHERE Field = 'payment_status'");
    $paymentStatusCol = $stmt->fetch(PDO::FETCH_ASSOC);
    
    if ($paymentStatusCol && strpos($paymentStatusCol['Type'], 'pending') === false) {
        echo "  Updating payment_status enum to include 'pending'...\n";
        try {
            $pdo->exec("ALTER TABLE bookings MODIFY COLUMN payment_status ENUM('unpaid', 'pending', 'paid', 'refunded') DEFAULT 'unpaid'");
            echo "  ✓ Updated payment_status enum\n";
        } catch (PDOException $e) {
            echo "  ⚠ " . $e->getMessage() . "\n";
        }
    } else {
        echo "  ✓ payment_status enum already includes 'pending' or needs manual update\n";
    }
    
    // Add new columns
    echo "\nStep 2: Adding new columns...\n";
    foreach ($fieldsToAdd as $field => $sql) {
        if (!in_array($field, $columns)) {
            try {
                $pdo->exec($sql);
                echo "  ✓ Added column: $field\n";
            } catch (PDOException $e) {
                if (strpos($e->getMessage(), 'Duplicate column') === false) {
                    echo "  ⚠ Error adding $field: " . $e->getMessage() . "\n";
                } else {
                    echo "  - Column $field already exists\n";
                }
            }
        } else {
            echo "  - Column $field already exists\n";
        }
    }
    
    echo "\n=== Migration Complete ===\n";
    
} catch (PDOException $e) {
    echo "\n❌ Error: " . $e->getMessage() . "\n";
}

