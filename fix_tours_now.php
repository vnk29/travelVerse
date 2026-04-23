<?php
/**
 * COMPLETE TOUR FIX - This will check and fix everything
 */

require_once __DIR__ . '/config.php';

header('Content-Type: text/html; charset=utf-8');
?>
<!DOCTYPE html>
<html>
<head>
    <title>Fix Tours - Complete Solution</title>
    <style>
        body { font-family: Arial, sans-serif; padding: 20px; background: #f5f5f5; }
        .container { max-width: 1000px; margin: 0 auto; background: white; padding: 30px; border-radius: 10px; box-shadow: 0 2px 10px rgba(0,0,0,0.1); }
        .success { color: #28a745; font-weight: bold; }
        .error { color: #dc3545; font-weight: bold; }
        .info { color: #007bff; }
        .warning { color: #ffc107; font-weight: bold; }
        pre { background: #f8f9fa; padding: 15px; border-radius: 5px; overflow-x: auto; font-size: 12px; }
        .step { margin: 20px 0; padding: 15px; background: #f8f9fa; border-radius: 5px; }
        .btn { display: inline-block; padding: 12px 24px; background: #007bff; color: white; text-decoration: none; border-radius: 5px; margin: 5px; font-weight: bold; }
        .btn:hover { background: #0056b3; }
        table { width: 100%; border-collapse: collapse; margin: 15px 0; }
        table th, table td { padding: 10px; border: 1px solid #ddd; text-align: left; }
        table th { background: #f8f9fa; font-weight: bold; }
    </style>
</head>
<body>
    <div class="container">
        <h1>🔧 Complete Tour Fix & Setup</h1>
        <hr>
        
        <?php
        try {
            $pdo = get_db_connection();
            $pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
            
            echo "<div class='step'>";
            echo "<h3>Step 1: Database Connection</h3>";
            echo "<p class='success'>✓ Connected to database successfully</p>";
            echo "</div>";
            
            echo "<div class='step'>";
            echo "<h3>Step 2: Creating/Checking Tables</h3>";
            
            // Create tours table
            $pdo->exec("CREATE TABLE IF NOT EXISTS tours (
                tour_id INT PRIMARY KEY AUTO_INCREMENT,
                tour_name VARCHAR(200) NOT NULL,
                short_desc VARCHAR(255),
                description TEXT,
                duration_days INT,
                duration_nights INT,
                price DECIMAL(10,2),
                destinations VARCHAR(500),
                highlights TEXT,
                best_season VARCHAR(100),
                category VARCHAR(50),
                rating DECIMAL(3,2) DEFAULT 4.5,
                reviews_count INT DEFAULT 0,
                featured_image VARCHAR(255),
                is_featured BOOLEAN DEFAULT FALSE,
                is_bestseller BOOLEAN DEFAULT FALSE,
                created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4");
            echo "<p class='success'>✓ Tours table ready</p>";
            
            // Create tour_images table
            try {
                $pdo->exec("CREATE TABLE IF NOT EXISTS tour_images (
                    image_id INT PRIMARY KEY AUTO_INCREMENT,
                    tour_id INT,
                    image_url VARCHAR(255),
                    image_caption VARCHAR(200),
                    is_featured BOOLEAN DEFAULT FALSE,
                    display_order INT DEFAULT 0,
                    FOREIGN KEY (tour_id) REFERENCES tours(tour_id) ON DELETE CASCADE
                ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4");
                echo "<p class='success'>✓ Tour images table ready</p>";
            } catch (PDOException $e) {
                if (strpos($e->getMessage(), 'already exists') === false) {
                    echo "<p class='warning'>⚠ Images table: " . htmlspecialchars($e->getMessage()) . "</p>";
                } else {
                    echo "<p class='success'>✓ Tour images table ready</p>";
                }
            }
            
            echo "</div>";
            
            echo "<div class='step'>";
            echo "<h3>Step 3: Checking Existing Tours</h3>";
            
            $stmt = $pdo->query("SELECT COUNT(*) FROM tours");
            $existingCount = $stmt->fetchColumn();
            echo "<p class='info'>Current tours in database: <strong>$existingCount</strong></p>";
            
            if ($existingCount > 0) {
                echo "<p class='warning'>⚠ Found $existingCount existing tours. Will delete and recreate...</p>";
                try {
                    $pdo->exec("DELETE FROM tour_images");
                    $pdo->exec("DELETE FROM tours");
                    echo "<p class='success'>✓ Old tours deleted</p>";
                } catch (PDOException $e) {
                    echo "<p class='error'>⚠ Error deleting: " . htmlspecialchars($e->getMessage()) . "</p>";
                }
            }
            
            echo "</div>";
            
            echo "<div class='step'>";
            echo "<h3>Step 4: Inserting 6 Tour Packages</h3>";
            
            // Tour 1: Golden Triangle
            $pdo->exec("INSERT INTO tours (tour_name, short_desc, description, duration_days, duration_nights, price, destinations, highlights, best_season, category, rating, reviews_count, featured_image, is_featured, is_bestseller) VALUES
            ('Golden Triangle Tour', 
            'Discover India\'s most iconic destinations - Delhi, Agra & Jaipur',
            'Experience the perfect introduction to India with our Golden Triangle Tour, covering three of the country\'s most fascinating cities. This 5-day journey takes you through Delhi\'s historic monuments, Agra\'s magnificent Taj Mahal, and Jaipur\'s royal heritage.',
            5, 4, 12999.00, 
            'Delhi, Agra, Jaipur', 
            'Taj Mahal at sunrise, Amber Fort with elephant ride, Qutub Minar, Hawa Mahal',
            'October to March', 
            'Heritage', 
            4.8, 1247,
            'https://images.unsplash.com/photo-1524492412937-b28074a5d7da?w=1920&h=1080&fit=crop',
            TRUE, TRUE)");
            $t1 = $pdo->lastInsertId();
            $pdo->exec("INSERT INTO tour_images (tour_id, image_url, image_caption, is_featured, display_order) VALUES
            ($t1, 'https://images.unsplash.com/photo-1524492412937-b28074a5d7da?w=1920&h=1080&fit=crop', 'Taj Mahal', TRUE, 1),
            ($t1, 'https://images.unsplash.com/photo-1564507592333-c60657eea523?w=1920&h=1080&fit=crop', 'Red Fort', FALSE, 2)");
            echo "<p class='success'>✓ 1. Golden Triangle Tour (ID: $t1)</p>";
            
            // Tour 2: Kerala
            $pdo->exec("INSERT INTO tours (tour_name, short_desc, description, duration_days, duration_nights, price, destinations, highlights, best_season, category, rating, reviews_count, featured_image, is_featured, is_bestseller) VALUES
            ('Kerala Backwaters & Beaches',
            'Experience God\'s Own Country - Serene backwaters, tea gardens & pristine beaches',
            'Discover the enchanting beauty of Kerala, often called \"God\'s Own Country.\" This 6-day tour takes you through the tranquil backwaters of Alleppey, the misty tea plantations of Munnar, and the pristine beaches of Kovalam.',
            6, 5, 18499.00,
            'Cochin, Munnar, Alleppey, Kovalam',
            'Alleppey Houseboat stay, Munnar Tea Gardens, Kovalam Beach, Kathakali dance',
            'September to May',
            'Nature',
            4.7, 892,
            'https://images.unsplash.com/photo-1559827260-dc66d52bef19?w=1920&h=1080&fit=crop',
            TRUE, FALSE)");
            $t2 = $pdo->lastInsertId();
            $pdo->exec("INSERT INTO tour_images (tour_id, image_url, image_caption, is_featured, display_order) VALUES
            ($t2, 'https://images.unsplash.com/photo-1559827260-dc66d52bef19?w=1920&h=1080&fit=crop', 'Kerala Backwaters', TRUE, 1)");
            echo "<p class='success'>✓ 2. Kerala Backwaters (ID: $t2)</p>";
            
            // Tour 3: Goa
            $pdo->exec("INSERT INTO tours (tour_name, short_desc, description, duration_days, duration_nights, price, destinations, highlights, best_season, category, rating, reviews_count, featured_image, is_featured, is_bestseller) VALUES
            ('Goa Beach Holiday',
            'Sun, sand, and Portuguese heritage in India\'s party capital',
            'Experience the perfect beach holiday in Goa, India\'s smallest state known for its pristine beaches, vibrant nightlife, and Portuguese heritage.',
            4, 3, 9999.00,
            'North Goa, South Goa',
            'Baga Beach, Fort Aguada, Dudhsagar Falls, Water Sports',
            'November to February',
            'Beach',
            4.6, 1156,
            'https://images.unsplash.com/photo-1507525428034-b723cf961d3e?w=1920&h=1080&fit=crop',
            FALSE, TRUE)");
            $t3 = $pdo->lastInsertId();
            $pdo->exec("INSERT INTO tour_images (tour_id, image_url, image_caption, is_featured, display_order) VALUES
            ($t3, 'https://images.unsplash.com/photo-1507525428034-b723cf961d3e?w=1920&h=1080&fit=crop', 'Goa Beach', TRUE, 1)");
            echo "<p class='success'>✓ 3. Goa Beach Holiday (ID: $t3)</p>";
            
            // Tour 4: Himalayan
            $pdo->exec("INSERT INTO tours (tour_name, short_desc, description, duration_days, duration_nights, price, destinations, highlights, best_season, category, rating, reviews_count, featured_image, is_featured, is_bestseller) VALUES
            ('Himalayan Adventure - Manali to Leh',
            'Journey through the world\'s highest motorable passes',
            'Embark on an epic road trip from Manali to Leh, crossing some of the world\'s highest motorable passes. This 7-day adventure takes you through breathtaking landscapes.',
            7, 6, 24999.00,
            'Manali, Sarchu, Leh, Nubra Valley, Pangong Lake',
            'Rohtang Pass, Pangong Lake, Khardung La Pass, Solang Valley',
            'May to September',
            'Adventure',
            4.9, 634,
            'https://images.unsplash.com/photo-1506905925346-21bda4d32df4?w=1920&h=1080&fit=crop',
            TRUE, FALSE)");
            $t4 = $pdo->lastInsertId();
            $pdo->exec("INSERT INTO tour_images (tour_id, image_url, image_caption, is_featured, display_order) VALUES
            ($t4, 'https://images.unsplash.com/photo-1506905925346-21bda4d32df4?w=1920&h=1080&fit=crop', 'Himalayan Adventure', TRUE, 1)");
            echo "<p class='success'>✓ 4. Himalayan Adventure (ID: $t4)</p>";
            
            // Tour 5: Rajasthan
            $pdo->exec("INSERT INTO tours (tour_name, short_desc, description, duration_days, duration_nights, price, destinations, highlights, best_season, category, rating, reviews_count, featured_image, is_featured, is_bestseller) VALUES
            ('Rajasthan Royal Heritage',
            'Explore the royal cities of Rajasthan - Udaipur, Jodhpur, Jaisalmer',
            'Discover the royal heritage of Rajasthan, the Land of Kings. This 8-day tour takes you through the most beautiful cities of Rajasthan.',
            8, 7, 22499.00,
            'Udaipur, Jodhpur, Jaisalmer, Pushkar',
            'Udaipur Lake Palace, Jaisalmer Desert, Jodhpur Fort, Pushkar Camel Fair',
            'October to March',
            'Heritage',
            4.8, 756,
            'https://images.unsplash.com/photo-1564507592333-c60657eea523?w=1920&h=1080&fit=crop',
            TRUE, FALSE)");
            $t5 = $pdo->lastInsertId();
            $pdo->exec("INSERT INTO tour_images (tour_id, image_url, image_caption, is_featured, display_order) VALUES
            ($t5, 'https://images.unsplash.com/photo-1564507592333-c60657eea523?w=1920&h=1080&fit=crop', 'Rajasthan Heritage', TRUE, 1)");
            echo "<p class='success'>✓ 5. Rajasthan Royal Heritage (ID: $t5)</p>";
            
            // Tour 6: Andaman
            $pdo->exec("INSERT INTO tours (tour_name, short_desc, description, duration_days, duration_nights, price, destinations, highlights, best_season, category, rating, reviews_count, featured_image, is_featured, is_bestseller) VALUES
            ('Andaman Islands Escape',
            'Discover pristine beaches, coral reefs, and tropical paradise',
            'Experience the tropical paradise of Andaman & Nicobar Islands, a group of islands in the Bay of Bengal. This 5-day tour takes you through Port Blair, Havelock Island, and Neil Island.',
            5, 4, 16999.00,
            'Port Blair, Havelock Island, Neil Island',
            'Radhanagar Beach, Cellular Jail, Scuba Diving, Neil Island',
            'October to May',
            'Beach',
            4.7, 1023,
            'https://images.unsplash.com/photo-1507525428034-b723cf961d3e?w=1920&h=1080&fit=crop',
            FALSE, TRUE)");
            $t6 = $pdo->lastInsertId();
            $pdo->exec("INSERT INTO tour_images (tour_id, image_url, image_caption, is_featured, display_order) VALUES
            ($t6, 'https://images.unsplash.com/photo-1507525428034-b723cf961d3e?w=1920&h=1080&fit=crop', 'Andaman Islands', TRUE, 1)");
            echo "<p class='success'>✓ 6. Andaman Islands Escape (ID: $t6)</p>";
            
            echo "</div>";
            
            echo "<div class='step'>";
            echo "<h3>Step 5: Verification</h3>";
            
            $stmt = $pdo->query("SELECT COUNT(*) FROM tours");
            $finalCount = $stmt->fetchColumn();
            
            $stmt = $pdo->query("SELECT tour_id, tour_name, price, duration_days FROM tours ORDER BY tour_id");
            $tours = $stmt->fetchAll();
            
            echo "<p class='success'>✓ Total tours in database: <strong>$finalCount</strong></p>";
            
            echo "<table>";
            echo "<tr><th>ID</th><th>Tour Name</th><th>Price</th><th>Duration</th></tr>";
            foreach ($tours as $tour) {
                echo "<tr>";
                echo "<td>{$tour['tour_id']}</td>";
                echo "<td>" . htmlspecialchars($tour['tour_name']) . "</td>";
                echo "<td>₹" . number_format($tour['price']) . "</td>";
                echo "<td>{$tour['duration_days']} days</td>";
                echo "</tr>";
            }
            echo "</table>";
            
            // Test query
            echo "<h4>Testing Query (Same as tours.php uses):</h4>";
            $testQuery = "SELECT t.* FROM tours t WHERE 1=1 AND t.price BETWEEN 0 AND 100000 ORDER BY t.is_bestseller DESC, t.is_featured DESC, t.rating DESC";
            $testStmt = $pdo->query($testQuery);
            $testTours = $testStmt->fetchAll();
            echo "<p class='success'>✓ Query test: Found <strong>" . count($testTours) . "</strong> tours</p>";
            
            if (count($testTours) > 0) {
                echo "<p class='success' style='font-size: 18px; padding: 15px; background: #d4edda; border-radius: 5px;'>";
                echo "✅ <strong>SUCCESS!</strong> Tours are in database and query works!<br>";
                echo "You can now view them at: <a href='tours/tours.php' style='color: #155724; font-weight: bold;'>tours/tours.php</a>";
                echo "</p>";
            } else {
                echo "<p class='error'>❌ Query returned 0 tours. There may be a query issue.</p>";
            }
            
            echo "</div>";
            
        } catch (PDOException $e) {
            echo "<div class='step'>";
            echo "<h3 class='error'>❌ Error Occurred</h3>";
            echo "<p class='error'>" . htmlspecialchars($e->getMessage()) . "</p>";
            echo "<pre>" . htmlspecialchars($e->getTraceAsString()) . "</pre>";
            echo "</div>";
        }
        ?>
        
        <hr>
        <h3>Quick Links:</h3>
        <a href="tours/tours.php" class="btn">View Tours Page (New)</a>
        <a href="tours/tours.php" class="btn">View Tours Page</a>
    </div>
</body>
</html>

