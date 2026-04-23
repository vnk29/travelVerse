<?php
/**
 * SIMPLE TEST AND FIX - Direct approach
 */

require_once __DIR__ . '/config.php';

header('Content-Type: text/html; charset=utf-8');
?>
<!DOCTYPE html>
<html>
<head>
    <title>Test & Fix Tours</title>
    <style>
        body { font-family: Arial; padding: 20px; background: #f0f0f0; }
        .box { background: white; padding: 20px; margin: 10px 0; border-radius: 5px; border-left: 4px solid #007bff; }
        .success { border-left-color: #28a745; color: #28a745; }
        .error { border-left-color: #dc3545; color: #dc3545; }
        .warning { border-left-color: #ffc107; color: #856404; }
        pre { background: #f8f9fa; padding: 10px; border-radius: 3px; overflow-x: auto; }
        table { width: 100%; border-collapse: collapse; margin: 10px 0; }
        th, td { padding: 8px; border: 1px solid #ddd; text-align: left; }
        th { background: #f8f9fa; }
    </style>
</head>
<body>
    <h1>🔍 Testing & Fixing Tours</h1>
    
    <?php
    try {
        $pdo = get_db_connection();
        $pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
        
        echo "<div class='box'>";
        echo "<h3>1. Database Connection</h3>";
        echo "<p class='success'>✓ Connected</p>";
        echo "</div>";
        
        // Check if tours table exists
        echo "<div class='box'>";
        echo "<h3>2. Check Tours Table</h3>";
        try {
            $stmt = $pdo->query("SHOW TABLES LIKE 'tours'");
            if ($stmt->rowCount() > 0) {
                echo "<p class='success'>✓ Tours table exists</p>";
                
                // Check columns
                $stmt = $pdo->query("SHOW COLUMNS FROM tours");
                $cols = $stmt->fetchAll(PDO::FETCH_COLUMN);
                echo "<p>Columns: " . implode(', ', $cols) . "</p>";
                
                // Count tours
                $stmt = $pdo->query("SELECT COUNT(*) FROM tours");
                $count = $stmt->fetchColumn();
                echo "<p><strong>Current tours: $count</strong></p>";
                
                if ($count == 0) {
                    echo "<p class='warning'>⚠ No tours found! Will insert now...</p>";
                    
                    // INSERT TOURS DIRECTLY
                    echo "<h4>Inserting Tours...</h4>";
                    
                    $pdo->exec("INSERT INTO tours (tour_name, short_desc, price, duration_days, duration_nights, destinations, category, rating, reviews_count, featured_image, is_featured, is_bestseller) VALUES
                    ('Golden Triangle Tour', 'Delhi, Agra & Jaipur', 12999, 5, 4, 'Delhi, Agra, Jaipur', 'Heritage', 4.8, 1247, 'https://images.unsplash.com/photo-1524492412937-b28074a5d7da?w=800&h=600&fit=crop', 1, 1),
                    ('Kerala Backwaters & Beaches', 'God\'s Own Country', 18499, 6, 5, 'Cochin, Munnar, Alleppey', 'Nature', 4.7, 892, 'https://images.unsplash.com/photo-1559827260-dc66d52bef19?w=800&h=600&fit=crop', 1, 0),
                    ('Goa Beach Holiday', 'Sun, sand & Portuguese heritage', 9999, 4, 3, 'North Goa, South Goa', 'Beach', 4.6, 1156, 'https://images.unsplash.com/photo-1507525428034-b723cf961d3e?w=800&h=600&fit=crop', 0, 1),
                    ('Himalayan Adventure', 'Manali to Leh journey', 24999, 7, 6, 'Manali, Leh, Pangong', 'Adventure', 4.9, 634, 'https://images.unsplash.com/photo-1506905925346-21bda4d32df4?w=800&h=600&fit=crop', 1, 0),
                    ('Rajasthan Royal Heritage', 'Udaipur, Jodhpur, Jaisalmer', 22499, 8, 7, 'Udaipur, Jodhpur, Jaisalmer', 'Heritage', 4.8, 756, 'https://images.unsplash.com/photo-1564507592333-c60657eea523?w=800&h=600&fit=crop', 1, 0),
                    ('Andaman Islands Escape', 'Pristine beaches & coral reefs', 16999, 5, 4, 'Port Blair, Havelock', 'Beach', 4.7, 1023, 'https://images.unsplash.com/photo-1507525428034-b723cf961d3e?w=800&h=600&fit=crop', 0, 1)");
                    
                    echo "<p class='success'>✓ 6 tours inserted!</p>";
                    
                    // Verify
                    $stmt = $pdo->query("SELECT COUNT(*) FROM tours");
                    $newCount = $stmt->fetchColumn();
                    echo "<p class='success'><strong>New count: $newCount tours</strong></p>";
                } else {
                    echo "<p class='success'>✓ Tours already exist</p>";
                }
                
                // Show all tours
                $stmt = $pdo->query("SELECT tour_id, tour_name, price, duration_days FROM tours ORDER BY tour_id");
                $tours = $stmt->fetchAll();
                
                if (count($tours) > 0) {
                    echo "<h4>All Tours in Database:</h4>";
                    echo "<table>";
                    echo "<tr><th>ID</th><th>Name</th><th>Price</th><th>Days</th></tr>";
                    foreach ($tours as $t) {
                        echo "<tr>";
                        echo "<td>{$t['tour_id']}</td>";
                        echo "<td>" . htmlspecialchars($t['tour_name']) . "</td>";
                        echo "<td>₹" . number_format($t['price']) . "</td>";
                        echo "<td>{$t['duration_days']}</td>";
                        echo "</tr>";
                    }
                    echo "</table>";
                }
                
            } else {
                echo "<p class='error'>❌ Tours table does NOT exist!</p>";
                echo "<p>Creating table...</p>";
                
                $pdo->exec("CREATE TABLE tours (
                    tour_id INT PRIMARY KEY AUTO_INCREMENT,
                    tour_name VARCHAR(200) NOT NULL,
                    short_desc VARCHAR(255),
                    price DECIMAL(10,2),
                    duration_days INT,
                    duration_nights INT,
                    destinations VARCHAR(500),
                    category VARCHAR(50),
                    rating DECIMAL(3,2) DEFAULT 4.5,
                    reviews_count INT DEFAULT 0,
                    featured_image VARCHAR(255),
                    is_featured BOOLEAN DEFAULT FALSE,
                    is_bestseller BOOLEAN DEFAULT FALSE
                )");
                
                echo "<p class='success'>✓ Table created. Please refresh this page to insert tours.</p>";
            }
        } catch (PDOException $e) {
            echo "<p class='error'>❌ Error: " . htmlspecialchars($e->getMessage()) . "</p>";
        }
        echo "</div>";
        
        // Test the EXACT query from tours.php
        echo "<div class='box'>";
        echo "<h3>3. Testing tours.php Query</h3>";
        try {
            // This is the EXACT query from tours.php
            $testQuery = "SELECT t.* FROM tours t WHERE 1=1 AND t.price BETWEEN 0 AND 100000 ORDER BY t.is_bestseller DESC, t.is_featured DESC, t.rating DESC";
            
            echo "<p>Query: <code>$testQuery</code></p>";
            
            $stmt = $pdo->query($testQuery);
            $results = $stmt->fetchAll();
            
            echo "<p class='success'>✓ Query executed successfully</p>";
            echo "<p><strong>Results: " . count($results) . " tours</strong></p>";
            
            if (count($results) > 0) {
                echo "<p class='success'>✅ SUCCESS! Tours are queryable!</p>";
                echo "<p>First tour: " . htmlspecialchars($results[0]['tour_name']) . "</p>";
            } else {
                echo "<p class='error'>❌ Query returned 0 results</p>";
                echo "<p>Let me check what's wrong...</p>";
                
                // Try simpler query
                $simpleQuery = "SELECT * FROM tours LIMIT 10";
                $stmt = $pdo->query($simpleQuery);
                $simpleResults = $stmt->fetchAll();
                echo "<p>Simple query results: " . count($simpleResults) . " tours</p>";
                
                if (count($simpleResults) > 0) {
                    echo "<p class='warning'>⚠ Simple query works but filtered query doesn't. Checking columns...</p>";
                    
                    // Check if columns exist
                    $stmt = $pdo->query("SHOW COLUMNS FROM tours");
                    $allCols = $stmt->fetchAll(PDO::FETCH_COLUMN);
                    
                    $neededCols = ['is_bestseller', 'is_featured', 'rating'];
                    $missing = [];
                    foreach ($neededCols as $col) {
                        if (!in_array($col, $allCols)) {
                            $missing[] = $col;
                        }
                    }
                    
                    if (!empty($missing)) {
                        echo "<p class='error'>Missing columns: " . implode(', ', $missing) . "</p>";
                        echo "<p>Adding missing columns...</p>";
                        
                        foreach ($missing as $col) {
                            try {
                                if ($col === 'is_bestseller' || $col === 'is_featured') {
                                    $pdo->exec("ALTER TABLE tours ADD COLUMN $col BOOLEAN DEFAULT FALSE");
                                } else if ($col === 'rating') {
                                    $pdo->exec("ALTER TABLE tours ADD COLUMN $col DECIMAL(3,2) DEFAULT 4.5");
                                }
                                echo "<p class='success'>✓ Added column: $col</p>";
                            } catch (PDOException $e) {
                                echo "<p class='error'>Error adding $col: " . htmlspecialchars($e->getMessage()) . "</p>";
                            }
                        }
                        
                        echo "<p class='success'>✓ Columns added. Please refresh to test again.</p>";
                    }
                }
            }
        } catch (PDOException $e) {
            echo "<p class='error'>❌ Query Error: " . htmlspecialchars($e->getMessage()) . "</p>";
            echo "<pre>" . htmlspecialchars($e->getTraceAsString()) . "</pre>";
        }
        echo "</div>";
        
        echo "<div class='box success'>";
        echo "<h3>✅ Next Steps</h3>";
        echo "<p>1. If tours were inserted, refresh: <a href='tours/tours.php' target='_blank'>tours/tours.php</a></p>";
        echo "<p>2. If you see errors above, fix them first</p>";
        echo "<p>3. If still not working, check the error messages above</p>";
        echo "</div>";
        
    } catch (PDOException $e) {
        echo "<div class='box error'>";
        echo "<h3>❌ Database Error</h3>";
        echo "<p>" . htmlspecialchars($e->getMessage()) . "</p>";
        echo "</div>";
    }
    ?>
</body>
</html>





