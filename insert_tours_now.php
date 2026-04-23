<?php
/**
 * Direct Tour Insertion Script
 * This will check and insert tours immediately
 */

require_once __DIR__ . '/config.php';

header('Content-Type: text/html; charset=utf-8');
?>
<!DOCTYPE html>
<html>
<head>
    <title>Inserting Tours Now</title>
    <style>
        body { font-family: Arial, sans-serif; padding: 20px; background: #f5f5f5; }
        .container { max-width: 900px; margin: 0 auto; background: white; padding: 30px; border-radius: 10px; box-shadow: 0 2px 10px rgba(0,0,0,0.1); }
        .success { color: #28a745; font-weight: bold; }
        .error { color: #dc3545; font-weight: bold; }
        .info { color: #007bff; }
        pre { background: #f8f9fa; padding: 15px; border-radius: 5px; overflow-x: auto; }
    </style>
</head>
<body>
    <div class="container">
        <h1>🚀 Inserting Tours Now...</h1>
        <hr>
        
        <?php
        try {
            $pdo = get_db_connection();
            $pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
            
            echo "<h3>Step 1: Creating Tables (if needed)</h3>";
            
            // Create tours table if it doesn't exist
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
            
            // Check if tours exist
            $stmt = $pdo->query("SELECT COUNT(*) FROM tours");
            $existingCount = $stmt->fetchColumn();
            
            if ($existingCount > 0) {
                echo "<p class='info'>ℹ Found $existingCount existing tours. Deleting old ones...</p>";
                $pdo->exec("DELETE FROM tour_images");
                $pdo->exec("DELETE FROM tours");
            }
            
            echo "<h3>Step 2: Inserting 6 Tour Packages</h3>";
            
            // Insert Tour 1: Golden Triangle
            $pdo->exec("INSERT INTO tours (tour_name, short_desc, description, duration_days, duration_nights, price, destinations, highlights, best_season, category, rating, reviews_count, featured_image, is_featured, is_bestseller) VALUES
            ('Golden Triangle Tour', 
            'Discover India\'s most iconic destinations - Delhi, Agra & Jaipur',
            'Experience the perfect introduction to India with our Golden Triangle Tour, covering three of the country\'s most fascinating cities. This 5-day journey takes you through Delhi\'s historic monuments, Agra\'s magnificent Taj Mahal, and Jaipur\'s royal heritage. Witness the perfect blend of Mughal and Rajput architecture, explore bustling markets, savor authentic Indian cuisine, and create memories that will last a lifetime.',
            5, 4, 12999.00, 
            'Delhi, Agra, Jaipur', 
            'Taj Mahal at sunrise, Amber Fort with elephant ride, Qutub Minar, Hawa Mahal, Red Fort, Fatehpur Sikri',
            'October to March', 
            'Heritage', 
            4.8, 1247,
            'https://images.unsplash.com/photo-1524492412937-b28074a5d7da?w=1920&h=1080&fit=crop',
            TRUE, TRUE)");
            
            $tour1_id = $pdo->lastInsertId();
            $pdo->exec("INSERT INTO tour_images (tour_id, image_url, image_caption, is_featured, display_order) VALUES
            ($tour1_id, 'https://images.unsplash.com/photo-1524492412937-b28074a5d7da?w=1920&h=1080&fit=crop', 'Taj Mahal - Agra', TRUE, 1),
            ($tour1_id, 'https://images.unsplash.com/photo-1564507592333-c60657eea523?w=1920&h=1080&fit=crop', 'Red Fort - Delhi', FALSE, 2),
            ($tour1_id, 'https://images.unsplash.com/photo-1539650116574-75c0c6d73a6e?w=1920&h=1080&fit=crop', 'Amber Fort - Jaipur', FALSE, 3)");
            
            echo "<p class='success'>✓ Golden Triangle Tour inserted (ID: $tour1_id)</p>";
            
            // Insert Tour 2: Kerala
            $pdo->exec("INSERT INTO tours (tour_name, short_desc, description, duration_days, duration_nights, price, destinations, highlights, best_season, category, rating, reviews_count, featured_image, is_featured, is_bestseller) VALUES
            ('Kerala Backwaters & Beaches',
            'Experience God\'s Own Country - Serene backwaters, tea gardens & pristine beaches',
            'Discover the enchanting beauty of Kerala, often called \"God\'s Own Country.\" This 6-day tour takes you through the tranquil backwaters of Alleppey, the misty tea plantations of Munnar, and the pristine beaches of Kovalam. Stay overnight in a traditional houseboat, cruise through palm-fringed canals, witness traditional Kathakali dance, enjoy Ayurvedic spa treatments, and relax on golden beaches.',
            6, 5, 18499.00,
            'Cochin, Munnar, Alleppey, Kovalam',
            'Alleppey Houseboat stay, Munnar Tea Gardens, Kovalam Beach, Kathakali dance, Ayurvedic spa',
            'September to May',
            'Nature',
            4.7, 892,
            'https://images.unsplash.com/photo-1559827260-dc66d52bef19?w=1920&h=1080&fit=crop',
            TRUE, FALSE)");
            
            $tour2_id = $pdo->lastInsertId();
            $pdo->exec("INSERT INTO tour_images (tour_id, image_url, image_caption, is_featured, display_order) VALUES
            ($tour2_id, 'https://images.unsplash.com/photo-1559827260-dc66d52bef19?w=1920&h=1080&fit=crop', 'Alleppey Backwaters', TRUE, 1),
            ($tour2_id, 'https://images.unsplash.com/photo-1544551763-46a013bb70d5?w=1920&h=1080&fit=crop', 'Munnar Tea Plantations', FALSE, 2),
            ($tour2_id, 'https://images.unsplash.com/photo-1506905925346-21bda4d32df4?w=1920&h=1080&fit=crop', 'Kovalam Beach', FALSE, 3)");
            
            echo "<p class='success'>✓ Kerala Backwaters Tour inserted (ID: $tour2_id)</p>";
            
            // Insert Tour 3: Goa
            $pdo->exec("INSERT INTO tours (tour_name, short_desc, description, duration_days, duration_nights, price, destinations, highlights, best_season, category, rating, reviews_count, featured_image, is_featured, is_bestseller) VALUES
            ('Goa Beach Holiday',
            'Sun, sand, and Portuguese heritage in India\'s party capital',
            'Experience the perfect beach holiday in Goa, India\'s smallest state known for its pristine beaches, vibrant nightlife, and Portuguese heritage. This 4-day tour takes you through North and South Goa, from the bustling beaches of Baga and Calangute to the serene shores of Palolem.',
            4, 3, 9999.00,
            'North Goa, South Goa',
            'Baga Beach, Fort Aguada, Dudhsagar Falls, Water Sports, Old Goa churches',
            'November to February',
            'Beach',
            4.6, 1156,
            'https://images.unsplash.com/photo-1507525428034-b723cf961d3e?w=1920&h=1080&fit=crop',
            FALSE, TRUE)");
            
            $tour3_id = $pdo->lastInsertId();
            $pdo->exec("INSERT INTO tour_images (tour_id, image_url, image_caption, is_featured, display_order) VALUES
            ($tour3_id, 'https://images.unsplash.com/photo-1507525428034-b723cf961d3e?w=1920&h=1080&fit=crop', 'Baga Beach - Goa', TRUE, 1),
            ($tour3_id, 'https://images.unsplash.com/photo-1559827260-dc66d52bef19?w=1920&h=1080&fit=crop', 'Calangute Beach', FALSE, 2)");
            
            echo "<p class='success'>✓ Goa Beach Holiday inserted (ID: $tour3_id)</p>";
            
            // Insert Tour 4: Himalayan
            $pdo->exec("INSERT INTO tours (tour_name, short_desc, description, duration_days, duration_nights, price, destinations, highlights, best_season, category, rating, reviews_count, featured_image, is_featured, is_bestseller) VALUES
            ('Himalayan Adventure - Manali to Leh',
            'Journey through the world\'s highest motorable passes',
            'Embark on an epic road trip from Manali to Leh, crossing some of the world\'s highest motorable passes. This 7-day adventure takes you through breathtaking landscapes, ancient monasteries, pristine lakes, and remote villages.',
            7, 6, 24999.00,
            'Manali, Sarchu, Leh, Nubra Valley, Pangong Lake',
            'Rohtang Pass, Pangong Lake, Khardung La Pass, Solang Valley, Nubra Valley',
            'May to September',
            'Adventure',
            4.9, 634,
            'https://images.unsplash.com/photo-1506905925346-21bda4d32df4?w=1920&h=1080&fit=crop',
            TRUE, FALSE)");
            
            $tour4_id = $pdo->lastInsertId();
            $pdo->exec("INSERT INTO tour_images (tour_id, image_url, image_caption, is_featured, display_order) VALUES
            ($tour4_id, 'https://images.unsplash.com/photo-1506905925346-21bda4d32df4?w=1920&h=1080&fit=crop', 'Pangong Lake - Ladakh', TRUE, 1),
            ($tour4_id, 'https://images.unsplash.com/photo-1512343879784-a960bf40e7f2?w=1920&h=1080&fit=crop', 'Khardung La Pass', FALSE, 2)");
            
            echo "<p class='success'>✓ Himalayan Adventure inserted (ID: $tour4_id)</p>";
            
            // Insert Tour 5: Rajasthan
            $pdo->exec("INSERT INTO tours (tour_name, short_desc, description, duration_days, duration_nights, price, destinations, highlights, best_season, category, rating, reviews_count, featured_image, is_featured, is_bestseller) VALUES
            ('Rajasthan Royal Heritage',
            'Explore the royal cities of Rajasthan - Udaipur, Jodhpur, Jaisalmer',
            'Discover the royal heritage of Rajasthan, the Land of Kings. This 8-day tour takes you through the most beautiful cities of Rajasthan: Udaipur, the City of Lakes; Jodhpur, the Blue City; and Jaisalmer, the Golden City.',
            8, 7, 22499.00,
            'Udaipur, Jodhpur, Jaisalmer, Pushkar',
            'Udaipur Lake Palace, Jaisalmer Desert, Jodhpur Fort, Pushkar Camel Fair, Camel safari',
            'October to March',
            'Heritage',
            4.8, 756,
            'https://images.unsplash.com/photo-1564507592333-c60657eea523?w=1920&h=1080&fit=crop',
            TRUE, FALSE)");
            
            $tour5_id = $pdo->lastInsertId();
            $pdo->exec("INSERT INTO tour_images (tour_id, image_url, image_caption, is_featured, display_order) VALUES
            ($tour5_id, 'https://images.unsplash.com/photo-1564507592333-c60657eea523?w=1920&h=1080&fit=crop', 'Udaipur Lake Palace', TRUE, 1),
            ($tour5_id, 'https://images.unsplash.com/photo-1539650116574-75c0c6d73a6e?w=1920&h=1080&fit=crop', 'Jaisalmer Fort', FALSE, 2)");
            
            echo "<p class='success'>✓ Rajasthan Royal Heritage inserted (ID: $tour5_id)</p>";
            
            // Insert Tour 6: Andaman
            $pdo->exec("INSERT INTO tours (tour_name, short_desc, description, duration_days, duration_nights, price, destinations, highlights, best_season, category, rating, reviews_count, featured_image, is_featured, is_bestseller) VALUES
            ('Andaman Islands Escape',
            'Discover pristine beaches, coral reefs, and tropical paradise',
            'Experience the tropical paradise of Andaman & Nicobar Islands, a group of islands in the Bay of Bengal. This 5-day tour takes you through Port Blair, Havelock Island, and Neil Island, offering pristine white-sand beaches, crystal-clear turquoise waters, vibrant coral reefs, and lush tropical rainforests.',
            5, 4, 16999.00,
            'Port Blair, Havelock Island, Neil Island',
            'Radhanagar Beach, Cellular Jail, Scuba Diving, Neil Island, Jolly Buoy Island, Coral reefs',
            'October to May',
            'Beach',
            4.7, 1023,
            'https://images.unsplash.com/photo-1507525428034-b723cf961d3e?w=1920&h=1080&fit=crop',
            FALSE, TRUE)");
            
            $tour6_id = $pdo->lastInsertId();
            $pdo->exec("INSERT INTO tour_images (tour_id, image_url, image_caption, is_featured, display_order) VALUES
            ($tour6_id, 'https://images.unsplash.com/photo-1507525428034-b723cf961d3e?w=1920&h=1080&fit=crop', 'Radhanagar Beach - Havelock', TRUE, 1),
            ($tour6_id, 'https://images.unsplash.com/photo-1559827260-dc66d52bef19?w=1920&h=1080&fit=crop', 'Cellular Jail - Port Blair', FALSE, 2)");
            
            echo "<p class='success'>✓ Andaman Islands Escape inserted (ID: $tour6_id)</p>";
            
            // Verify
            $stmt = $pdo->query("SELECT COUNT(*) FROM tours");
            $finalCount = $stmt->fetchColumn();
            
            echo "<hr>";
            echo "<h2 class='success'>✅ SUCCESS! $finalCount Tours Inserted</h2>";
            echo "<p><strong>All 6 tour packages have been successfully added to your database!</strong></p>";
            echo "<p><a href='tours/tours.php' style='display:inline-block; padding:15px 30px; background:#007bff; color:white; text-decoration:none; border-radius:5px; font-weight:bold;'>View Tours Now →</a></p>";
            
            // Show list
            $stmt = $pdo->query("SELECT tour_id, tour_name, price, duration_days FROM tours ORDER BY tour_id");
            $tours = $stmt->fetchAll();
            
            echo "<h3>Inserted Tours:</h3>";
            echo "<table border='1' cellpadding='10' style='width:100%; border-collapse: collapse;'>";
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
            
        } catch (PDOException $e) {
            echo "<p class='error'>❌ Error: " . htmlspecialchars($e->getMessage()) . "</p>";
            echo "<pre>" . htmlspecialchars($e->getTraceAsString()) . "</pre>";
        }
        ?>
    </div>
</body>
</html>

