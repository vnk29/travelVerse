<?php
/**
 * Complete Tours Setup Script
 * This will create tables and insert all 6 tours
 */

require_once __DIR__ . '/config.php';

header('Content-Type: text/html; charset=utf-8');
?>
<!DOCTYPE html>
<html>
<head>
    <title>Setting Up Tours</title>
    <style>
        body { font-family: Arial, sans-serif; padding: 20px; background: #f5f5f5; }
        .container { max-width: 900px; margin: 0 auto; background: white; padding: 30px; border-radius: 10px; box-shadow: 0 2px 10px rgba(0,0,0,0.1); }
        .success { color: #28a745; font-weight: bold; }
        .error { color: #dc3545; font-weight: bold; }
        .info { color: #007bff; }
        pre { background: #f8f9fa; padding: 15px; border-radius: 5px; overflow-x: auto; }
        .step { margin: 20px 0; padding: 15px; background: #f8f9fa; border-radius: 5px; }
    </style>
</head>
<body>
    <div class="container">
        <h1>Setting Up Tours Database</h1>
        <hr>
        
        <?php
        try {
            $pdo = get_db_connection();
            $pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
            
            echo "<div class='step'>";
            echo "<h3>Step 1: Creating Database Tables</h3>";
            
            // Read and execute schema
            $schema = file_get_contents(__DIR__ . '/migrations/create_tours_schema.sql');
            $statements = array_filter(array_map('trim', explode(';', $schema)));
            
            foreach ($statements as $statement) {
                if (!empty($statement) && !preg_match('/^--/', $statement)) {
                    try {
                        $pdo->exec($statement);
                    } catch (PDOException $e) {
                        if (strpos($e->getMessage(), 'already exists') === false) {
                            echo "<p class='error'>⚠ " . htmlspecialchars($e->getMessage()) . "</p>";
                        }
                    }
                }
            }
            echo "<p class='success'>✓ Database tables created/verified</p>";
            echo "</div>";
            
            echo "<div class='step'>";
            echo "<h3>Step 2: Inserting Tour Packages</h3>";
            
            // Read and execute tour data
            $toursData = file_get_contents(__DIR__ . '/migrations/insert_6_indian_tours.sql');
            
            // Split by SET statements to handle variables
            $parts = preg_split('/(SET @\w+_id = LAST_INSERT_ID\(\);)/', $toursData, -1, PREG_SPLIT_DELIM_CAPTURE);
            
            $currentTourVar = null;
            foreach ($parts as $part) {
                $part = trim($part);
                if (empty($part) || preg_match('/^--/', $part)) continue;
                
                if (preg_match('/SET @(\w+)_id = LAST_INSERT_ID\(\);/', $part, $matches)) {
                    $currentTourVar = $matches[1];
                    try {
                        $pdo->exec($part);
                    } catch (PDOException $e) {
                        echo "<p class='error'>⚠ Error setting variable: " . htmlspecialchars($e->getMessage()) . "</p>";
                    }
                } else {
                    // Execute SQL statements
                    $statements = array_filter(array_map('trim', explode(';', $part)));
                    foreach ($statements as $statement) {
                        if (!empty($statement) && !preg_match('/^--/', $statement)) {
                            try {
                                $pdo->exec($statement);
                            } catch (PDOException $e) {
                                if (strpos($e->getMessage(), 'Duplicate entry') === false) {
                                    echo "<p class='error'>⚠ " . htmlspecialchars($e->getMessage()) . "</p>";
                                }
                            }
                        }
                    }
                }
            }
            
            // Verify tours inserted
            $stmt = $pdo->query("SELECT COUNT(*) FROM tours");
            $tourCount = $stmt->fetchColumn();
            
            $stmt = $pdo->query("SELECT COUNT(*) FROM tour_itinerary");
            $itineraryCount = $stmt->fetchColumn();
            
            $stmt = $pdo->query("SELECT COUNT(*) FROM tour_images");
            $imageCount = $stmt->fetchColumn();
            
            echo "<p class='success'>✓ Tours inserted: $tourCount</p>";
            echo "<p class='success'>✓ Itinerary entries: $itineraryCount</p>";
            echo "<p class='success'>✓ Images added: $imageCount</p>";
            echo "</div>";
            
            echo "<div class='step'>";
            echo "<h3>Step 3: Verification</h3>";
            
            $stmt = $pdo->query("SELECT tour_id, tour_name, price, duration_days FROM tours ORDER BY tour_id");
            $tours = $stmt->fetchAll();
            
            echo "<table class='table table-striped'>";
            echo "<thead><tr><th>ID</th><th>Tour Name</th><th>Price</th><th>Duration</th></tr></thead>";
            echo "<tbody>";
            foreach ($tours as $t) {
                echo "<tr>";
                echo "<td>{$t['tour_id']}</td>";
                echo "<td>" . htmlspecialchars($t['tour_name']) . "</td>";
                echo "<td>₹" . number_format($t['price']) . "</td>";
                echo "<td>{$t['duration_days']} Days</td>";
                echo "</tr>";
            }
            echo "</tbody></table>";
            echo "</div>";
            
            echo "<hr>";
            echo "<h2 class='success'>✓ Setup Complete!</h2>";
            echo "<p>All 6 tour packages have been successfully added to the database.</p>";
            echo "<p><a href='tours/tours.php' class='btn btn-primary'>View Tours Page</a></p>";
            
        } catch (PDOException $e) {
            echo "<p class='error'>❌ Error: " . htmlspecialchars($e->getMessage()) . "</p>";
            echo "<pre>" . htmlspecialchars($e->getTraceAsString()) . "</pre>";
        }
        ?>
    </div>
</body>
</html>

