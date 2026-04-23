<?php
require_once __DIR__ . '/config.php';

try {
    $pdo = get_db_connection();
    
    // Start transaction
    $pdo->beginTransaction();
    
    // Delete in correct order (respecting foreign keys)
    $pdo->exec("DELETE FROM tour_dates");
    $pdo->exec("DELETE FROM booking_items WHERE item_type = 'tour'");
    $pdo->exec("DELETE FROM bookings WHERE booking_type = 'tour'");
    $pdo->exec("DELETE FROM tours");
    
    // Commit
    $pdo->commit();
    
    // Verify
    $stmt = $pdo->query("SELECT COUNT(*) FROM tours");
    $count = $stmt->fetchColumn();
    
    if ($count == 0) {
        echo "SUCCESS: All tours deleted. Remaining: $count\n";
    } else {
        echo "WARNING: Still $count tours remaining\n";
    }
    
} catch (Exception $e) {
    if ($pdo->inTransaction()) {
        $pdo->rollBack();
    }
    echo "ERROR: " . $e->getMessage() . "\n";
}

