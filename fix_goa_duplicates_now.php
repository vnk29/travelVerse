<?php
/**
 * Quick Fix for Duplicate Goa Tours
 * This script immediately removes duplicate Goa tours
 */

require_once __DIR__ . '/functions.php';

header('Content-Type: text/html; charset=utf-8');

?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Fix Duplicate Goa Tours - Quick Fix</title>
    <style>
        body { font-family: Arial, sans-serif; padding: 20px; background: #f5f5f5; }
        .container { max-width: 800px; margin: 0 auto; background: white; padding: 30px; border-radius: 10px; box-shadow: 0 2px 10px rgba(0,0,0,0.1); }
        .success { color: #28a745; font-weight: bold; }
        .error { color: #dc3545; font-weight: bold; }
        .info { color: #17a2b8; }
        h1 { color: #333; }
        .btn { display: inline-block; padding: 10px 20px; background: #007bff; color: white; text-decoration: none; border-radius: 5px; margin-top: 20px; }
        .btn:hover { background: #0056b3; }
    </style>
</head>
<body>
    <div class="container">
        <h1>🔧 Fixing Duplicate Goa Tours...</h1>
        <hr>
        
        <?php
        try {
            $pdo = get_db_connection();
            $pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
            
            // Check which schema is being used
            $columns = [];
            $stmt = $pdo->query("SHOW COLUMNS FROM tours");
            $columns = $stmt->fetchAll(PDO::FETCH_COLUMN);
            $useNewSchema = in_array('tour_id', $columns);
            $idField = $useNewSchema ? 'tour_id' : 'id';
            $nameField = $useNewSchema ? 'tour_name' : 'title';
            
            echo "<h3>Step 1: Finding Goa Tours</h3>";
            
            // Find all Goa tours
            $query = "SELECT $idField, $nameField, price 
                      FROM tours 
                      WHERE $nameField LIKE '%Goa%' OR destinations LIKE '%Goa%'
                      ORDER BY $idField ASC";
            
            $stmt = $pdo->query($query);
            $goaTours = $stmt->fetchAll();
            
            $goaCount = count($goaTours);
            echo "<p class='info'>Found <strong>$goaCount</strong> Goa tour(s)</p>";
            
            if ($goaCount <= 1) {
                echo "<p class='success'>✓ Only one Goa tour found. No duplicates to remove.</p>";
                if ($goaCount == 1) {
                    echo "<p>Tour ID: {$goaTours[0][$idField]} - {$goaTours[0][$nameField]}</p>";
                }
            } else {
                echo "<ul>";
                foreach ($goaTours as $index => $tour) {
                    $status = $index === 0 ? "✓ KEEP" : "✗ REMOVE";
                    $color = $index === 0 ? "success" : "error";
                    echo "<li class='$color'><strong>$status</strong> - ID: {$tour[$idField]} - {$tour[$nameField]} (₹" . number_format($tour['price'], 2) . ")</li>";
                }
                echo "</ul>";
                
                // Get the ID to keep (first one)
                $keepTourId = $goaTours[0][$idField];
                $toursToRemove = array_slice($goaTours, 1);
                $removeIds = array_column($toursToRemove, $idField);
                $removeIdsStr = implode(',', $removeIds);
                
                echo "<h3>Step 2: Removing Duplicates</h3>";
                
                // Start transaction
                $pdo->beginTransaction();
                
                try {
                    // Delete related data for duplicates
                    $tables = ['tour_inclusions', 'tour_images', 'tour_itinerary', 'tour_dates'];
                    foreach ($tables as $table) {
                        try {
                            $stmt = $pdo->prepare("DELETE FROM $table WHERE tour_id IN ($removeIdsStr)");
                            $stmt->execute();
                            $deleted = $stmt->rowCount();
                            if ($deleted > 0) {
                                echo "<p class='info'>✓ Deleted $deleted records from $table</p>";
                            }
                        } catch (PDOException $e) {
                            // Table might not exist, skip
                        }
                    }
                    
                    // Delete booking items
                    try {
                        $stmt = $pdo->prepare("DELETE FROM booking_items WHERE item_type = 'tour' AND item_id IN ($removeIdsStr)");
                        $stmt->execute();
                        $deleted = $stmt->rowCount();
                        if ($deleted > 0) {
                            echo "<p class='info'>✓ Deleted $deleted booking items</p>";
                        }
                    } catch (PDOException $e) {
                        // Table might not exist, skip
                    }
                    
                    // Delete the duplicate tours
                    $stmt = $pdo->prepare("DELETE FROM tours WHERE $idField IN ($removeIdsStr)");
                    $stmt->execute();
                    $deleted = $stmt->rowCount();
                    
                    // Commit transaction
                    $pdo->commit();
                    
                    echo "<p class='success'><strong>✓ SUCCESS! Removed $deleted duplicate Goa tour(s)</strong></p>";
                    echo "<p class='info'>✓ Kept tour ID $keepTourId: " . htmlspecialchars($goaTours[0][$nameField]) . "</p>";
                    
                } catch (PDOException $e) {
                    $pdo->rollBack();
                    throw $e;
                }
            }
            
            // Final verification
            echo "<h3>Step 3: Verification</h3>";
            $stmt = $pdo->query($query);
            $finalGoaTours = $stmt->fetchAll();
            $finalCount = count($finalGoaTours);
            
            echo "<p class='info'>Final count: <strong>$finalCount</strong> Goa tour(s)</p>";
            
            if ($finalCount === 1) {
                echo "<p class='success'><strong>✅ SUCCESS! Only one Goa tour remains in the database.</strong></p>";
            } else if ($finalCount > 1) {
                echo "<p class='error'><strong>⚠ WARNING: Still $finalCount Goa tours found.</strong></p>";
            }
            
        } catch (Exception $e) {
            echo "<div style='background: #fee; padding: 15px; border-left: 4px solid #dc3545; margin: 20px 0;'>";
            echo "<h4 style='color: #dc3545; margin-top: 0;'>Error</h4>";
            echo "<p>" . htmlspecialchars($e->getMessage()) . "</p>";
            echo "</div>";
        }
        ?>
        
        <hr>
        <a href="tours/tours.php" class="btn">View Tours Page</a>
        <a href="fix_duplicate_goa_tours.php" class="btn" style="background: #6c757d;">Detailed View</a>
    </div>
</body>
</html>




