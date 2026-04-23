<?php
/**
 * Fix Duplicate Goa Tours
 * This script identifies and removes duplicate Goa tours, keeping only one
 */

require_once __DIR__ . '/functions.php';

?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Fix Duplicate Goa Tours</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <style>
        body { padding: 20px; background: #f5f5f5; }
        .container { max-width: 900px; background: white; padding: 30px; border-radius: 10px; box-shadow: 0 2px 10px rgba(0,0,0,0.1); }
        .success { color: #28a745; font-weight: bold; }
        .error { color: #dc3545; font-weight: bold; }
        .warning { color: #ffc107; font-weight: bold; }
        .info { color: #17a2b8; }
        .tour-item { padding: 10px; margin: 5px 0; background: #f8f9fa; border-left: 4px solid #007bff; }
        .tour-item.keep { border-left-color: #28a745; }
        .tour-item.remove { border-left-color: #dc3545; }
    </style>
</head>
<body>
    <div class="container">
        <h1 class="mb-4">Fix Duplicate Goa Tours</h1>
        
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
            
            echo "<div class='step'>";
            echo "<h4>Step 1: Finding Goa Tours...</h4>";
            
            // Find all Goa tours
            $query = "SELECT $idField, $nameField, price, duration_days, duration_nights, 
                             destinations, category, rating, reviews_count, 
                             is_featured, is_bestseller, created_at
                      FROM tours 
                      WHERE $nameField LIKE '%Goa%' OR destinations LIKE '%Goa%'
                      ORDER BY $idField ASC";
            
            $stmt = $pdo->query($query);
            $goaTours = $stmt->fetchAll();
            
            $goaCount = count($goaTours);
            echo "<p class='info'>Found <strong>$goaCount</strong> Goa tour(s)</p>";
            
            if ($goaCount > 1) {
                echo "<h5 class='mt-4'>Goa Tours Found:</h5>";
                echo "<div class='list-group mb-4'>";
                
                foreach ($goaTours as $index => $tour) {
                    $tourId = $tour[$idField];
                    $tourName = $tour[$nameField];
                    $isFirst = ($index === 0);
                    $class = $isFirst ? 'keep' : 'remove';
                    $action = $isFirst ? 'KEEP' : 'REMOVE';
                    
                    echo "<div class='tour-item $class'>";
                    echo "<strong>ID: {$tourId}</strong> - {$tourName}<br>";
                    echo "Price: ₹" . number_format($tour['price'], 2) . " | ";
                    echo "Duration: {$tour['duration_days']}D/{$tour['duration_nights']}N | ";
                    echo "Rating: " . ($tour['rating'] ?? 'N/A') . " | ";
                    echo "Reviews: " . ($tour['reviews_count'] ?? 0) . "<br>";
                    echo "<span class='badge bg-" . ($isFirst ? 'success' : 'danger') . "'>$action</span>";
                    echo "</div>";
                }
                echo "</div>";
                
                // Keep the first one, remove the rest
                $keepTourId = $goaTours[0][$idField];
                $toursToRemove = array_slice($goaTours, 1);
                
                echo "<h4>Step 2: Removing Duplicates...</h4>";
                
                $removedCount = 0;
                $pdo->beginTransaction();
                
                try {
                    foreach ($toursToRemove as $tour) {
                        $tourId = $tour[$idField];
                        $tourName = $tour[$nameField];
                        
                        // Delete related data first (foreign key constraints)
                        // Check if tables exist before deleting
                        try {
                            $pdo->exec("DELETE FROM tour_inclusions WHERE tour_id = $tourId");
                        } catch (PDOException $e) {
                            // Table might not exist, continue
                        }
                        
                        try {
                            $pdo->exec("DELETE FROM tour_images WHERE tour_id = $tourId");
                        } catch (PDOException $e) {
                            // Table might not exist, continue
                        }
                        
                        try {
                            $pdo->exec("DELETE FROM tour_itinerary WHERE tour_id = $tourId");
                        } catch (PDOException $e) {
                            // Table might not exist, continue
                        }
                        
                        try {
                            $pdo->exec("DELETE FROM tour_dates WHERE tour_id = $tourId");
                        } catch (PDOException $e) {
                            // Table might not exist, continue
                        }
                        
                        try {
                            $pdo->exec("DELETE FROM booking_items WHERE item_type = 'tour' AND item_id = $tourId");
                        } catch (PDOException $e) {
                            // Table might not exist, continue
                        }
                        
                        // Delete the tour
                        $pdo->exec("DELETE FROM tours WHERE $idField = $tourId");
                        
                        echo "<p class='success'>✓ Removed tour ID $tourId: $tourName</p>";
                        $removedCount++;
                    }
                    
                    $pdo->commit();
                } catch (PDOException $e) {
                    $pdo->rollBack();
                    echo "<p class='error'>✗ Error during deletion. Transaction rolled back: " . htmlspecialchars($e->getMessage()) . "</p>";
                    throw $e;
                }
                
                echo "<p class='success'><strong>✓ Removed $removedCount duplicate Goa tour(s)</strong></p>";
                echo "<p class='info'>✓ Kept tour ID $keepTourId: " . htmlspecialchars($goaTours[0][$nameField]) . "</p>";
                
            } else if ($goaCount === 1) {
                echo "<p class='success'>✓ Only one Goa tour found. No duplicates to remove.</p>";
                echo "<div class='tour-item keep'>";
                echo "<strong>ID: {$goaTours[0][$idField]}</strong> - {$goaTours[0][$nameField]}<br>";
                echo "Price: ₹" . number_format($goaTours[0]['price'], 2) . " | ";
                echo "Duration: {$goaTours[0]['duration_days']}D/{$goaTours[0]['duration_nights']}N";
                echo "</div>";
            } else {
                echo "<p class='warning'>⚠ No Goa tours found in database.</p>";
            }
            
            // Final verification
            echo "<h4 class='mt-4'>Step 3: Verification...</h4>";
            $stmt = $pdo->query($query);
            $finalGoaTours = $stmt->fetchAll();
            $finalCount = count($finalGoaTours);
            
            echo "<p class='info'>Final count: <strong>$finalCount</strong> Goa tour(s)</p>";
            
            if ($finalCount === 1) {
                echo "<p class='success'><strong>✓ SUCCESS! Only one Goa tour remains.</strong></p>";
            } else if ($finalCount > 1) {
                echo "<p class='error'><strong>✗ WARNING: Still $finalCount Goa tours found. Please check manually.</strong></p>";
            }
            
            echo "</div>";
            
        } catch (Exception $e) {
            echo "<div class='alert alert-danger'>";
            echo "<h4>Error</h4>";
            echo "<p>" . htmlspecialchars($e->getMessage()) . "</p>";
            echo "</div>";
        }
        ?>
        
        <div class="mt-4">
            <a href="tours/tours.php" class="btn btn-primary">View Tours Page</a>
            <a href="admin/manage-tours.php" class="btn btn-secondary">Manage Tours (Admin)</a>
        </div>
    </div>
</body>
</html>

