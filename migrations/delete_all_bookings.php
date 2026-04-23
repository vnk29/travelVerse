<?php
/**
 * Script to delete all bookings from the database
 * 
 * WARNING: This will permanently delete ALL bookings and booking items
 * 
 * Usage: php migrations/delete_all_bookings.php
 * Or run via browser: http://localhost/tourism/migrations/delete_all_bookings.php
 */

require_once __DIR__ . '/../config.php';

try {
    $pdo = get_db_connection();
    
    echo "Starting deletion of all bookings...\n\n";
    
    // First, count existing bookings
    $stmt = $pdo->query("SELECT COUNT(*) as count FROM bookings");
    $count = $stmt->fetch(PDO::FETCH_ASSOC)['count'];
    
    echo "Found $count booking(s) to delete.\n\n";
    
    if ($count == 0) {
        echo "No bookings found. Nothing to delete.\n";
        exit(0);
    }
    
    // Delete booking items first (due to foreign key constraint)
    echo "Deleting booking items...\n";
    $stmt = $pdo->exec("DELETE FROM booking_items");
    $itemsDeleted = $stmt;
    echo "✓ Deleted $itemsDeleted booking item(s).\n\n";
    
    // Delete all bookings
    echo "Deleting bookings...\n";
    $stmt = $pdo->exec("DELETE FROM bookings");
    $bookingsDeleted = $stmt;
    echo "✓ Deleted $bookingsDeleted booking(s).\n\n";
    
    // Reset auto increment
    echo "Resetting auto increment...\n";
    $pdo->exec("ALTER TABLE bookings AUTO_INCREMENT = 1");
    $pdo->exec("ALTER TABLE booking_items AUTO_INCREMENT = 1");
    echo "✓ Auto increment reset.\n\n";
    
    echo "✅ All bookings have been successfully deleted!\n";
    echo "Database is now clean and ready for new bookings.\n";
    
} catch (Exception $e) {
    echo "\n❌ Error during deletion: " . $e->getMessage() . "\n";
    echo "Stack trace:\n" . $e->getTraceAsString() . "\n";
    exit(1);
}
?>

