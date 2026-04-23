<?php
/**
 * Remove All Tours - Execute Now
 * This will immediately delete all tours from the database
 */

require_once __DIR__ . '/config.php';

header('Content-Type: text/html; charset=utf-8');
?>
<!DOCTYPE html>
<html>
<head>
    <title>Removing All Tours</title>
    <style>
        body { font-family: Arial, sans-serif; padding: 20px; background: #f5f5f5; }
        .container { max-width: 800px; margin: 0 auto; background: white; padding: 30px; border-radius: 10px; box-shadow: 0 2px 10px rgba(0,0,0,0.1); }
        .success { color: #28a745; font-weight: bold; }
        .error { color: #dc3545; font-weight: bold; }
        .info { color: #007bff; }
        pre { background: #f8f9fa; padding: 15px; border-radius: 5px; overflow-x: auto; }
    </style>
</head>
<body>
    <div class="container">
        <h1>Removing All Tours</h1>
        <hr>
        
        <?php
        try {
            $pdo = get_db_connection();
            
            // Check current count
            $stmt = $pdo->query("SELECT COUNT(*) FROM tours");
            $beforeCount = $stmt->fetchColumn();
            echo "<p class='info'>Tours found before deletion: <strong>$beforeCount</strong></p>";
            
            if ($beforeCount == 0) {
                echo "<p class='success'>✓ No tours to delete. Database is already empty.</p>";
            } else {
                // Start transaction
                $pdo->beginTransaction();
                
                echo "<p>Step 1: Deleting tour dates...</p>";
                $stmt = $pdo->exec("DELETE FROM tour_dates");
                $deletedDates = $stmt;
                echo "<p class='success'>✓ Deleted tour dates</p>";
                
                echo "<p>Step 2: Deleting booking items for tours...</p>";
                $stmt = $pdo->exec("DELETE FROM booking_items WHERE item_type = 'tour'");
                $deletedItems = $stmt;
                echo "<p class='success'>✓ Deleted tour booking items</p>";
                
                echo "<p>Step 3: Deleting bookings for tours...</p>";
                $stmt = $pdo->exec("DELETE FROM bookings WHERE booking_type = 'tour'");
                $deletedBookings = $stmt;
                echo "<p class='success'>✓ Deleted tour bookings</p>";
                
                echo "<p>Step 4: Deleting all tours...</p>";
                $stmt = $pdo->exec("DELETE FROM tours");
                $deletedTours = $stmt;
                echo "<p class='success'>✓ Deleted all tours</p>";
                
                // Commit transaction
                $pdo->commit();
                
                // Verify deletion
                $stmt = $pdo->query("SELECT COUNT(*) FROM tours");
                $afterCount = $stmt->fetchColumn();
                
                echo "<hr>";
                echo "<h2 class='success'>✓ Removal Complete!</h2>";
                echo "<p><strong>Tours deleted:</strong> $deletedTours</p>";
                echo "<p><strong>Remaining tours:</strong> $afterCount</p>";
                
                if ($afterCount == 0) {
                    echo "<p class='success'>✓ All tours have been successfully removed from the database!</p>";
                    echo "<p>You can now add new tours when ready.</p>";
                } else {
                    echo "<p class='error'>⚠ Warning: Some tours may still exist. Please check manually.</p>";
                }
            }
            
        } catch (PDOException $e) {
            // Rollback on error
            if ($pdo->inTransaction()) {
                $pdo->rollBack();
            }
            echo "<p class='error'>❌ Error: " . htmlspecialchars($e->getMessage()) . "</p>";
            echo "<p class='error'>Transaction rolled back. No changes were made.</p>";
        }
        ?>
        
        <hr>
        <p><a href="tours/tours.php">← Back to Tours Page</a> | <a href="index.php">Go to Home</a></p>
    </div>
</body>
</html>

