<?php
/**
 * Quick Check and Setup Tours
 * This will check if tours exist and set them up if needed
 */

require_once __DIR__ . '/config.php';

header('Content-Type: text/html; charset=utf-8');
?>
<!DOCTYPE html>
<html>
<head>
    <title>Check & Setup Tours</title>
    <style>
        body { font-family: Arial, sans-serif; padding: 20px; background: #f5f5f5; }
        .container { max-width: 900px; margin: 0 auto; background: white; padding: 30px; border-radius: 10px; box-shadow: 0 2px 10px rgba(0,0,0,0.1); }
        .success { color: #28a745; font-weight: bold; }
        .error { color: #dc3545; font-weight: bold; }
        .info { color: #007bff; }
        .warning { color: #ffc107; font-weight: bold; }
        pre { background: #f8f9fa; padding: 15px; border-radius: 5px; overflow-x: auto; }
        .step { margin: 20px 0; padding: 15px; background: #f8f9fa; border-radius: 5px; }
        .btn { display: inline-block; padding: 10px 20px; background: #007bff; color: white; text-decoration: none; border-radius: 5px; margin: 5px; }
        .btn:hover { background: #0056b3; }
        .btn-success { background: #28a745; }
        .btn-success:hover { background: #218838; }
    </style>
</head>
<body>
    <div class="container">
        <h1>🔍 Check & Setup Tours</h1>
        <hr>
        
        <?php
        try {
            $pdo = get_db_connection();
            $pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
            
            // Check if tours table exists
            echo "<div class='step'>";
            echo "<h3>Step 1: Checking Database</h3>";
            
            try {
                $stmt = $pdo->query("SHOW TABLES LIKE 'tours'");
                $tableExists = $stmt->rowCount() > 0;
                
                if ($tableExists) {
                    echo "<p class='success'>✓ Tours table exists</p>";
                    
                    // Check columns
                    $stmt = $pdo->query("SHOW COLUMNS FROM tours");
                    $columns = $stmt->fetchAll(PDO::FETCH_COLUMN);
                    $hasNewSchema = in_array('tour_id', $columns);
                    
                    if ($hasNewSchema) {
                        echo "<p class='success'>✓ New schema detected (tour_id, tour_name)</p>";
                        $idField = 'tour_id';
                        $nameField = 'tour_name';
                    } else {
                        echo "<p class='info'>ℹ Old schema detected (id, title)</p>";
                        $idField = 'id';
                        $nameField = 'title';
                    }
                    
                    // Count tours
                    $stmt = $pdo->query("SELECT COUNT(*) FROM tours");
                    $tourCount = $stmt->fetchColumn();
                    
                    echo "<p class='info'>Current tours in database: <strong>$tourCount</strong></p>";
                    
                    if ($tourCount > 0) {
                        // Show existing tours
                        $stmt = $pdo->query("SELECT $idField, $nameField, price, duration_days FROM tours LIMIT 10");
                        $tours = $stmt->fetchAll();
                        
                        echo "<table border='1' cellpadding='10' style='width:100%; border-collapse: collapse; margin-top: 10px;'>";
                        echo "<tr><th>ID</th><th>Name</th><th>Price</th><th>Duration</th></tr>";
                        foreach ($tours as $tour) {
                            echo "<tr>";
                            echo "<td>{$tour[$idField]}</td>";
                            echo "<td>" . htmlspecialchars($tour[$nameField]) . "</td>";
                            echo "<td>₹" . number_format($tour['price']) . "</td>";
                            echo "<td>{$tour['duration_days']} days</td>";
                            echo "</tr>";
                        }
                        echo "</table>";
                        
                        if ($tourCount >= 6) {
                            echo "<p class='success'>✓ Tours are already set up! You can view them at <a href='tours/tours.php'>tours/tours.php</a></p>";
                        } else {
                            echo "<p class='warning'>⚠ Only $tourCount tours found. Need to insert more tours.</p>";
                            echo "<a href='setup_tours.php' class='btn btn-success'>Run Full Setup</a>";
                        }
                    } else {
                        echo "<p class='error'>❌ No tours found in database!</p>";
                        echo "<p>You need to run the setup script to insert tours.</p>";
                        echo "<a href='setup_tours.php' class='btn btn-success'>Run Setup Now</a>";
                    }
                    
                } else {
                    echo "<p class='error'>❌ Tours table does not exist!</p>";
                    echo "<p>You need to create the database tables first.</p>";
                    echo "<a href='setup_tours.php' class='btn btn-success'>Create Tables & Insert Tours</a>";
                }
                
            } catch (PDOException $e) {
                echo "<p class='error'>❌ Error checking database: " . htmlspecialchars($e->getMessage()) . "</p>";
            }
            
            echo "</div>";
            
        } catch (PDOException $e) {
            echo "<p class='error'>❌ Database connection error: " . htmlspecialchars($e->getMessage()) . "</p>";
            echo "<p>Please check your database configuration in config.php</p>";
        }
        ?>
        
        <hr>
        <h3>Quick Links:</h3>
        <a href="tours/tours.php" class="btn">View New Tours Page</a>
        <a href="tours/tours.php" class="btn">View Tours Page</a>
        <a href="setup_tours.php" class="btn btn-success">Run Full Setup</a>
    </div>
</body>
</html>

