<?php
/**
 * Remove All Tours Script
 * Run this via browser or command line to remove all existing tours
 */

require_once __DIR__ . '/../config.php';

echo "=== Removing All Tours ===\n\n";

try {
    $pdo = get_db_connection();
    
    // Start transaction
    $pdo->beginTransaction();
    
    echo "Step 1: Deleting tour dates...\n";
    $stmt = $pdo->exec("DELETE FROM tour_dates");
    echo "  ✓ Deleted tour dates\n";
    
    echo "\nStep 2: Deleting booking items for tours...\n";
    $stmt = $pdo->exec("DELETE FROM booking_items WHERE item_type = 'tour'");
    echo "  ✓ Deleted tour booking items\n";
    
    echo "\nStep 3: Deleting bookings for tours...\n";
    $stmt = $pdo->exec("DELETE FROM bookings WHERE booking_type = 'tour'");
    echo "  ✓ Deleted tour bookings\n";
    
    echo "\nStep 4: Deleting all tours...\n";
    $stmt = $pdo->exec("DELETE FROM tours");
    echo "  ✓ Deleted all tours\n";
    
    // Commit transaction
    $pdo->commit();
    
    // Verify deletion
    $stmt = $pdo->query("SELECT COUNT(*) FROM tours");
    $count = $stmt->fetchColumn();
    
    echo "\n=== Removal Complete ===\n";
    echo "Remaining tours in database: $count\n";
    echo "\nAll tours have been successfully removed!\n";
    echo "You can now add new tours when ready.\n";
    
} catch (PDOException $e) {
    // Rollback on error
    if ($pdo->inTransaction()) {
        $pdo->rollBack();
    }
    echo "\n❌ Error: " . $e->getMessage() . "\n";
    echo "Transaction rolled back. No changes were made.\n";
}

