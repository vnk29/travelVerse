<?php
/**
 * Setup Script for 6 Popular Indian Tour Packages
 * This script creates tables and inserts complete tour data with:
 * - Tour details
 * - Day-wise itineraries
 * - Tour images
 * - Inclusions and exclusions
 */

require_once __DIR__ . '/functions.php';

?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Setup 6 Indian Tours - TravelVerse</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.0/font/bootstrap-icons.css">
    <style>
        body { padding: 40px; background: #f8f9fa; }
        .container { max-width: 1000px; background: white; padding: 40px; border-radius: 15px; box-shadow: 0 5px 20px rgba(0,0,0,0.1); }
        .success { color: #10b981; }
        .error { color: #ef4444; }
        .step { margin: 20px 0; padding: 20px; background: #f1f5f9; border-radius: 10px; border-left: 4px solid #3b82f6; }
        .tour-item { padding: 15px; margin: 10px 0; background: white; border-radius: 8px; border: 1px solid #e5e7eb; }
    </style>
</head>
<body>
<div class="container">
    <h1 class="mb-4"><i class="bi bi-airplane"></i> TravelVerse - Setup 6 Indian Tour Packages</h1>
    
<?php
try {
    $pdo = get_db_connection();
    
    // Step 1: Create/Verify Tables
    echo "<div class='step'>";
    echo "<h4><i class='bi bi-database'></i> Step 1: Creating/Verifying Database Tables...</h4>";
    
    // Read and execute schema
    $schemaFile = __DIR__ . '/migrations/setup_comprehensive_tours.sql';
    if (file_exists($schemaFile)) {
        $schema = file_get_contents($schemaFile);
        $statements = array_filter(array_map('trim', explode(';', $schema)));
        
        foreach ($statements as $statement) {
            if (!empty($statement) && !preg_match('/^--/', $statement) && !preg_match('/^DROP/i', $statement)) {
                try {
                    $pdo->exec($statement);
                } catch (PDOException $e) {
                    // Ignore "table already exists" errors
                    if (strpos($e->getMessage(), 'already exists') === false) {
                        echo "<p class='text-warning'>⚠️ " . htmlspecialchars($e->getMessage()) . "</p>";
                    }
                }
            }
        }
        echo "<p class='success'>✓ Tables created/verified successfully</p>";
    } else {
        echo "<p class='error'>⚠️ Schema file not found, creating tables manually...</p>";
        // Create tables manually if schema file doesn't exist
        $createTables = [
            "CREATE TABLE IF NOT EXISTS tours (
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
                created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
                updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4",
            
            "CREATE TABLE IF NOT EXISTS tour_itinerary (
                itinerary_id INT PRIMARY KEY AUTO_INCREMENT,
                tour_id INT,
                day_number INT,
                day_title VARCHAR(200),
                morning_activity TEXT,
                afternoon_activity TEXT,
                evening_activity TEXT,
                meals VARCHAR(100),
                accommodation VARCHAR(200),
                travel_distance VARCHAR(100),
                images TEXT,
                created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
                FOREIGN KEY (tour_id) REFERENCES tours(tour_id) ON DELETE CASCADE
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4",
            
            "CREATE TABLE IF NOT EXISTS tour_images (
                image_id INT PRIMARY KEY AUTO_INCREMENT,
                tour_id INT,
                image_url VARCHAR(255),
                image_caption VARCHAR(200),
                is_featured BOOLEAN DEFAULT FALSE,
                display_order INT DEFAULT 0,
                created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
                FOREIGN KEY (tour_id) REFERENCES tours(tour_id) ON DELETE CASCADE
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4",
            
            "CREATE TABLE IF NOT EXISTS tour_inclusions (
                inclusion_id INT PRIMARY KEY AUTO_INCREMENT,
                tour_id INT,
                type ENUM('inclusion', 'exclusion') NOT NULL,
                item TEXT,
                display_order INT DEFAULT 0,
                created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
                FOREIGN KEY (tour_id) REFERENCES tours(tour_id) ON DELETE CASCADE
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4"
        ];
        
        foreach ($createTables as $sql) {
            try {
                $pdo->exec($sql);
            } catch (PDOException $e) {
                echo "<p class='text-warning'>⚠️ " . htmlspecialchars($e->getMessage()) . "</p>";
            }
        }
        echo "<p class='success'>✓ Tables created successfully</p>";
    }
    echo "</div>";
    
    // Step 2: Clear existing tours (optional - comment out to keep existing data)
    echo "<div class='step'>";
    echo "<h4><i class='bi bi-trash'></i> Step 2: Clearing Existing Tours...</h4>";
    try {
        $pdo->exec("DELETE FROM tour_inclusions");
        $pdo->exec("DELETE FROM tour_images");
        $pdo->exec("DELETE FROM tour_itinerary");
        $pdo->exec("DELETE FROM tours");
        echo "<p class='success'>✓ Existing tours cleared</p>";
    } catch (PDOException $e) {
        echo "<p class='text-warning'>⚠️ " . htmlspecialchars($e->getMessage()) . "</p>";
    }
    echo "</div>";
    
    // Step 3: Insert Tours
    echo "<div class='step'>";
    echo "<h4><i class='bi bi-plus-circle'></i> Step 3: Inserting 6 Indian Tour Packages...</h4>";
    
    // Tour 1: Golden Triangle
    $tours = [
        [
            'name' => 'Golden Triangle Tour',
            'short_desc' => 'Explore the iconic cities of Delhi, Agra, and Jaipur',
            'description' => 'Experience the best of North India with our Golden Triangle Tour. This 5-day journey takes you through three of India\'s most iconic cities - Delhi, the capital; Agra, home to the magnificent Taj Mahal; and Jaipur, the Pink City. Discover rich history, stunning architecture, and vibrant culture as you travel through these UNESCO World Heritage sites.',
            'days' => 5,
            'nights' => 4,
            'price' => 12999,
            'destinations' => 'Delhi, Agra, Jaipur',
            'highlights' => 'Taj Mahal, Amber Fort, Qutub Minar, Hawa Mahal, Red Fort, Fatehpur Sikri',
            'season' => 'October to March',
            'category' => 'Heritage',
            'rating' => 4.8,
            'reviews' => 245,
            'featured' => true,
            'bestseller' => true,
            'featured_image' => 'https://images.unsplash.com/photo-1564507592333-c60657eea523?w=1200&h=800&fit=crop'
        ],
        [
            'name' => 'Kerala Backwaters & Beaches',
            'short_desc' => 'Serene houseboat experience and beautiful beaches',
            'description' => 'Discover God\'s Own Country with this enchanting Kerala tour. Cruise through the tranquil backwaters of Alleppey on a traditional houseboat, explore the lush tea gardens of Munnar, and relax on the pristine beaches of Kovalam. Experience the unique culture, delicious cuisine, and breathtaking natural beauty of Kerala.',
            'days' => 6,
            'nights' => 5,
            'price' => 18499,
            'destinations' => 'Cochin, Munnar, Alleppey, Kovalam',
            'highlights' => 'Alleppey Houseboat, Munnar Tea Gardens, Kovalam Beach, Spice Plantations, Kathakali Dance',
            'season' => 'September to May',
            'category' => 'Nature',
            'rating' => 4.7,
            'reviews' => 189,
            'featured' => true,
            'bestseller' => false,
            'featured_image' => 'https://images.unsplash.com/photo-1580597126188-c96e0fd46b8c?w=1200&h=800&fit=crop'
        ],
        [
            'name' => 'Goa Beach Holiday',
            'short_desc' => 'Sun, sand, and fun in India\'s party capital',
            'description' => 'Escape to the tropical paradise of Goa for an unforgettable beach holiday. Enjoy the golden sands of Baga Beach, explore historic Fort Aguada, witness the majestic Dudhsagar Falls, and indulge in thrilling water sports. Experience the perfect blend of relaxation, adventure, and vibrant nightlife in this coastal gem.',
            'days' => 4,
            'nights' => 3,
            'price' => 9999,
            'destinations' => 'North Goa, South Goa',
            'highlights' => 'Baga Beach, Fort Aguada, Dudhsagar Falls, Water Sports, Old Goa Churches, Spice Plantations',
            'season' => 'November to February',
            'category' => 'Beach',
            'rating' => 4.6,
            'reviews' => 312,
            'featured' => false,
            'bestseller' => true,
            'featured_image' => 'https://images.unsplash.com/photo-1512343879784-a960bf40e7f2?w=1200&h=800&fit=crop'
        ],
        [
            'name' => 'Himalayan Adventure (Manali-Leh)',
            'short_desc' => 'Thrilling journey through the mighty Himalayas',
            'description' => 'Embark on an epic adventure through the majestic Himalayas. This 7-day journey takes you from the charming hill station of Manali to the high-altitude desert of Leh. Cross breathtaking mountain passes, witness pristine lakes, and experience the unique culture of Ladakh. Perfect for adventure enthusiasts and nature lovers.',
            'days' => 7,
            'nights' => 6,
            'price' => 24999,
            'destinations' => 'Manali, Rohtang Pass, Leh, Pangong Lake',
            'highlights' => 'Rohtang Pass, Pangong Lake, Khardung La, Solang Valley, Nubra Valley, Monasteries',
            'season' => 'May to September',
            'category' => 'Adventure',
            'rating' => 4.9,
            'reviews' => 156,
            'featured' => true,
            'bestseller' => false,
            'featured_image' => 'https://images.unsplash.com/photo-1506905925346-21bda4d32df4?w=1200&h=800&fit=crop'
        ],
        [
            'name' => 'Rajasthan Royal Heritage',
            'short_desc' => 'Discover the royal grandeur of Rajasthan',
            'description' => 'Step into the world of Maharajas and palaces with this royal Rajasthan tour. Explore the romantic city of Udaipur with its stunning Lake Palace, experience the golden sands of Jaisalmer, visit the majestic Mehrangarh Fort in Jodhpur, and discover the sacred town of Pushkar. Immerse yourself in the rich culture, history, and hospitality of Rajasthan.',
            'days' => 8,
            'nights' => 7,
            'price' => 22499,
            'destinations' => 'Udaipur, Jaisalmer, Jodhpur, Pushkar',
            'highlights' => 'Udaipur Lake Palace, Jaisalmer Desert, Jodhpur Fort, Pushkar, Camel Safari, Palace Hotels',
            'season' => 'October to March',
            'category' => 'Heritage',
            'rating' => 4.8,
            'reviews' => 201,
            'featured' => true,
            'bestseller' => false,
            'featured_image' => 'https://images.unsplash.com/photo-1539650116574-75c0c6d73a6e?w=1200&h=800&fit=crop'
        ],
        [
            'name' => 'Andaman Islands Escape',
            'short_desc' => 'Tropical paradise with pristine beaches and water activities',
            'description' => 'Escape to the tropical paradise of Andaman Islands. Relax on the pristine Radhanagar Beach, explore the historic Cellular Jail, dive into the crystal-clear waters for scuba diving, and visit the beautiful Neil Island. Experience the perfect blend of history, adventure, and relaxation in this island paradise.',
            'days' => 5,
            'nights' => 4,
            'price' => 16999,
            'destinations' => 'Port Blair, Havelock Island, Neil Island',
            'highlights' => 'Radhanagar Beach, Cellular Jail, Scuba Diving, Neil Island, Snorkeling, Light & Sound Show',
            'season' => 'October to May',
            'category' => 'Beach',
            'rating' => 4.7,
            'reviews' => 178,
            'featured' => false,
            'bestseller' => false,
            'featured_image' => 'https://images.unsplash.com/photo-1544551763-46a013bb70d5?w=1200&h=800&fit=crop'
        ]
    ];
    
    $insertedTours = [];
    foreach ($tours as $index => $tour) {
        try {
            $stmt = $pdo->prepare("INSERT INTO tours (tour_name, short_desc, description, duration_days, duration_nights, price, destinations, highlights, best_season, category, rating, reviews_count, featured_image, is_featured, is_bestseller) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)");
            $stmt->execute([
                $tour['name'],
                $tour['short_desc'],
                $tour['description'],
                $tour['days'],
                $tour['nights'],
                $tour['price'],
                $tour['destinations'],
                $tour['highlights'],
                $tour['season'],
                $tour['category'],
                $tour['rating'],
                $tour['reviews'],
                $tour['featured_image'],
                $tour['featured'] ? 1 : 0,
                $tour['bestseller'] ? 1 : 0
            ]);
            $tourId = $pdo->lastInsertId();
            $insertedTours[] = ['id' => $tourId, 'name' => $tour['name']];
            echo "<div class='tour-item'><i class='bi bi-check-circle text-success'></i> " . htmlspecialchars($tour['name']) . " (ID: $tourId)</div>";
        } catch (PDOException $e) {
            echo "<div class='tour-item'><i class='bi bi-x-circle text-danger'></i> Error inserting " . htmlspecialchars($tour['name']) . ": " . htmlspecialchars($e->getMessage()) . "</div>";
        }
    }
    echo "<p class='success'>✓ " . count($insertedTours) . " tours inserted successfully</p>";
    echo "</div>";
    
    // Step 4: Insert Itineraries
    echo "<div class='step'>";
    echo "<h4><i class='bi bi-calendar-event'></i> Step 4: Inserting Day-wise Itineraries...</h4>";
    
    // Golden Triangle Itinerary
    $itineraries = [
        // Tour 1: Golden Triangle (5 days)
        1 => [
            ['day' => 1, 'title' => 'Arrival in Delhi', 
             'morning' => 'Arrival at Delhi airport/railway station. Meet and greet by our representative. Transfer to hotel and check-in.',
             'afternoon' => 'Visit Qutub Minar - a UNESCO World Heritage Site and the tallest brick minaret in the world. Explore the Lotus Temple, an architectural marvel.',
             'evening' => 'Visit India Gate and take a stroll through Connaught Place. Enjoy local street food.',
             'meals' => 'Dinner',
             'accommodation' => '3-star hotel in Delhi',
             'distance' => '',
             'images' => 'https://images.unsplash.com/photo-1524492412937-b28074a5d7da?w=800&h=600&fit=crop,https://images.unsplash.com/photo-1582979512210-99b6a53386f9?w=800&h=600&fit=crop'],
            ['day' => 2, 'title' => 'Delhi Sightseeing',
             'morning' => 'Visit Red Fort - a magnificent Mughal fort. Explore Jama Masjid, one of India\'s largest mosques. Enjoy a rickshaw ride through the bustling lanes of Chandni Chowk.',
             'afternoon' => 'Visit Humayun\'s Tomb - another UNESCO World Heritage Site. Explore Akshardham Temple, a modern architectural wonder.',
             'evening' => 'Free time for shopping at local markets. Return to hotel.',
             'meals' => 'Breakfast, Dinner',
             'accommodation' => '3-star hotel in Delhi',
             'distance' => '',
             'images' => 'https://images.unsplash.com/photo-1529258283598-8d8feec5d0c4?w=800&h=600&fit=crop,https://images.unsplash.com/photo-1582979512210-99b6a53386f9?w=800&h=600&fit=crop'],
            ['day' => 3, 'title' => 'Delhi to Agra (230 km, 4 hours)',
             'morning' => 'After breakfast, checkout from hotel and drive to Agra. En route, visit Mathura (birthplace of Lord Krishna) if time permits.',
             'afternoon' => 'Arrive in Agra and check-in at hotel. Visit the magnificent Taj Mahal - one of the Seven Wonders of the World. Built by Shah Jahan in memory of his wife Mumtaz Mahal.',
             'evening' => 'Visit Agra Fort - a UNESCO World Heritage Site. Later, visit Mehtab Bagh for a stunning sunset view of the Taj Mahal.',
             'meals' => 'Breakfast, Dinner',
             'accommodation' => '3-star hotel in Agra',
             'distance' => '230 km',
             'images' => 'https://images.unsplash.com/photo-1524492412937-b28074a5d7da?w=800&h=600&fit=crop,https://images.unsplash.com/photo-1564507592333-c60657eea523?w=800&h=600&fit=crop'],
            ['day' => 4, 'title' => 'Agra to Jaipur via Fatehpur Sikri (240 km, 5 hours)',
             'morning' => 'After breakfast, checkout and drive to Jaipur. En route, visit Fatehpur Sikri - a UNESCO World Heritage Site, the abandoned Mughal city built by Emperor Akbar.',
             'afternoon' => 'Continue drive to Jaipur. Arrive and check-in at hotel. Rest and relax.',
             'evening' => 'Visit local markets like Johari Bazaar and Bapu Bazaar for shopping. Experience the vibrant culture of the Pink City.',
             'meals' => 'Breakfast, Dinner',
             'accommodation' => '3-star hotel in Jaipur',
             'distance' => '240 km',
             'images' => 'https://images.unsplash.com/photo-1524492412937-b28074a5d7da?w=800&h=600&fit=crop,https://images.unsplash.com/photo-1539650116574-75c0c6d73a6e?w=800&h=600&fit=crop'],
            ['day' => 5, 'title' => 'Jaipur Sightseeing & Departure',
             'morning' => 'Visit Amber Fort with an optional elephant ride (subject to availability). Take a photo stop at Jal Mahal (Water Palace) - a palace in the middle of Man Sagar Lake.',
             'afternoon' => 'Visit City Palace - the royal residence. Explore Hawa Mahal (Palace of Winds) - an iconic five-story palace. Visit Jantar Mantar - an astronomical observatory and UNESCO World Heritage Site.',
             'evening' => 'Transfer to Jaipur airport/railway station for departure. Tour ends with beautiful memories.',
             'meals' => 'Breakfast',
             'accommodation' => '',
             'distance' => '',
             'images' => 'https://images.unsplash.com/photo-1539650116574-75c0c6d73a6e?w=800&h=600&fit=crop,https://images.unsplash.com/photo-1524492412937-b28074a5d7da?w=800&h=600&fit=crop']
        ],
        // Tour 2: Kerala (6 days) - Simplified for space
        2 => [
            ['day' => 1, 'title' => 'Arrival in Cochin',
             'morning' => 'Arrival at Cochin airport/railway station. Transfer to hotel and check-in.',
             'afternoon' => 'Visit Fort Kochi, Chinese Fishing Nets, and St. Francis Church.',
             'evening' => 'Enjoy Kathakali dance performance. Dinner at hotel.',
             'meals' => 'Dinner',
             'accommodation' => '3-star hotel in Cochin',
             'distance' => '',
             'images' => 'https://images.unsplash.com/photo-1580597126188-c96e0fd46b8c?w=800&h=600&fit=crop'],
            ['day' => 2, 'title' => 'Cochin to Munnar (130 km, 4 hours)',
             'morning' => 'After breakfast, drive to Munnar through scenic tea plantations.',
             'afternoon' => 'Arrive in Munnar and check-in. Visit tea gardens and tea museum.',
             'evening' => 'Leisure time. Enjoy the cool climate.',
             'meals' => 'Breakfast, Dinner',
             'accommodation' => '3-star resort in Munnar',
             'distance' => '130 km',
             'images' => 'https://images.unsplash.com/photo-1580597126188-c96e0fd46b8c?w=800&h=600&fit=crop'],
            ['day' => 3, 'title' => 'Munnar Sightseeing',
             'morning' => 'Visit Eravikulam National Park, Mattupetty Dam, and Echo Point.',
             'afternoon' => 'Explore spice plantations and enjoy nature walks.',
             'evening' => 'Return to hotel. Leisure time.',
             'meals' => 'Breakfast, Dinner',
             'accommodation' => '3-star resort in Munnar',
             'distance' => '',
             'images' => 'https://images.unsplash.com/photo-1580597126188-c96e0fd46b8c?w=800&h=600&fit=crop'],
            ['day' => 4, 'title' => 'Munnar to Alleppey (160 km, 4 hours)',
             'morning' => 'After breakfast, drive to Alleppey.',
             'afternoon' => 'Check-in to houseboat. Start backwater cruise through canals.',
             'evening' => 'Overnight stay on houseboat. Enjoy traditional Kerala meals.',
             'meals' => 'Breakfast, Lunch, Dinner',
             'accommodation' => 'Houseboat',
             'distance' => '160 km',
             'images' => 'https://images.unsplash.com/photo-1580597126188-c96e0fd46b8c?w=800&h=600&fit=crop'],
            ['day' => 5, 'title' => 'Alleppey to Kovalam (150 km, 4 hours)',
             'morning' => 'Disembark from houseboat after breakfast. Drive to Kovalam.',
             'afternoon' => 'Arrive in Kovalam and check-in at beach resort.',
             'evening' => 'Relax on Kovalam Beach. Enjoy sunset views.',
             'meals' => 'Breakfast, Dinner',
             'accommodation' => 'Beach resort in Kovalam',
             'distance' => '150 km',
             'images' => 'https://images.unsplash.com/photo-1580597126188-c96e0fd46b8c?w=800&h=600&fit=crop'],
            ['day' => 6, 'title' => 'Kovalam & Departure',
             'morning' => 'Enjoy beach activities and water sports (optional).',
             'afternoon' => 'Visit Padmanabhaswamy Temple. Transfer to Trivandrum airport/railway station.',
             'evening' => 'Departure with beautiful memories.',
             'meals' => 'Breakfast',
             'accommodation' => '',
             'distance' => '',
             'images' => 'https://images.unsplash.com/photo-1580597126188-c96e0fd46b8c?w=800&h=600&fit=crop']
        ],
        // Tour 3: Goa (4 days)
        3 => [
            ['day' => 1, 'title' => 'Arrival in Goa',
             'morning' => 'Arrival at Goa airport/railway station. Transfer to beach resort and check-in.',
             'afternoon' => 'Relax on Baga Beach. Enjoy water sports (parasailing, jet skiing).',
             'evening' => 'Visit Tito\'s Lane for nightlife. Dinner at beachside restaurant.',
             'meals' => 'Dinner',
             'accommodation' => 'Beach resort in North Goa',
             'distance' => '',
             'images' => 'https://images.unsplash.com/photo-1512343879784-a960bf40e7f2?w=800&h=600&fit=crop'],
            ['day' => 2, 'title' => 'Goa Sightseeing',
             'morning' => 'Visit Fort Aguada - a 17th-century Portuguese fort. Explore Sinquerim Beach.',
             'afternoon' => 'Visit Old Goa - Basilica of Bom Jesus and Se Cathedral. Explore spice plantations.',
             'evening' => 'Return to resort. Leisure time.',
             'meals' => 'Breakfast, Dinner',
             'accommodation' => 'Beach resort in North Goa',
             'distance' => '',
             'images' => 'https://images.unsplash.com/photo-1512343879784-a960bf40e7f2?w=800&h=600&fit=crop'],
            ['day' => 3, 'title' => 'Dudhsagar Falls & South Goa',
             'morning' => 'Early morning trip to Dudhsagar Falls - one of India\'s tallest waterfalls.',
             'afternoon' => 'Visit South Goa beaches - Colva and Benaulim. Explore local markets.',
             'evening' => 'Enjoy sunset at Palolem Beach. Return to resort.',
             'meals' => 'Breakfast, Dinner',
             'accommodation' => 'Beach resort in North Goa',
             'distance' => '',
             'images' => 'https://images.unsplash.com/photo-1512343879784-a960bf40e7f2?w=800&h=600&fit=crop'],
            ['day' => 4, 'title' => 'Departure',
             'morning' => 'Last minute shopping at Anjuna Flea Market. Check-out from hotel.',
             'afternoon' => 'Transfer to airport/railway station for departure.',
             'evening' => '',
             'meals' => 'Breakfast',
             'accommodation' => '',
             'distance' => '',
             'images' => 'https://images.unsplash.com/photo-1512343879784-a960bf40e7f2?w=800&h=600&fit=crop']
        ],
        // Tour 4: Himalayan Adventure (7 days) - Simplified
        4 => [
            ['day' => 1, 'title' => 'Arrival in Manali',
             'morning' => 'Arrival at Manali. Transfer to hotel and check-in.',
             'afternoon' => 'Visit Hadimba Temple and Manu Temple. Explore Mall Road.',
             'evening' => 'Rest and acclimatize to altitude.',
             'meals' => 'Dinner',
             'accommodation' => 'Hotel in Manali',
             'distance' => '',
             'images' => 'https://images.unsplash.com/photo-1506905925346-21bda4d32df4?w=800&h=600&fit=crop'],
            ['day' => 2, 'title' => 'Manali - Rohtang Pass',
             'morning' => 'Visit Rohtang Pass (subject to weather). Enjoy snow activities.',
             'afternoon' => 'Visit Solang Valley for adventure activities.',
             'evening' => 'Return to Manali. Rest.',
             'meals' => 'Breakfast, Dinner',
             'accommodation' => 'Hotel in Manali',
             'distance' => '',
             'images' => 'https://images.unsplash.com/photo-1506905925346-21bda4d32df4?w=800&h=600&fit=crop'],
            ['day' => 3, 'title' => 'Manali to Leh (via Sarchu)',
             'morning' => 'Early morning start for Leh. Cross high-altitude passes.',
             'afternoon' => 'Arrive in Sarchu. Overnight stay.',
             'evening' => 'Rest and acclimatize.',
             'meals' => 'Breakfast, Dinner',
             'accommodation' => 'Camp in Sarchu',
             'distance' => '250 km',
             'images' => 'https://images.unsplash.com/photo-1506905925346-21bda4d32df4?w=800&h=600&fit=crop'],
            ['day' => 4, 'title' => 'Sarchu to Leh',
             'morning' => 'Continue journey to Leh. Cross Tanglang La Pass.',
             'afternoon' => 'Arrive in Leh. Check-in and rest.',
             'evening' => 'Acclimatization day.',
             'meals' => 'Breakfast, Dinner',
             'accommodation' => 'Hotel in Leh',
             'distance' => '250 km',
             'images' => 'https://images.unsplash.com/photo-1506905925346-21bda4d32df4?w=800&h=600&fit=crop'],
            ['day' => 5, 'title' => 'Leh - Pangong Lake',
             'morning' => 'Drive to Pangong Lake via Chang La Pass.',
             'afternoon' => 'Arrive at Pangong Lake. Enjoy the stunning blue waters.',
             'evening' => 'Overnight stay near Pangong Lake.',
             'meals' => 'Breakfast, Dinner',
             'accommodation' => 'Camp near Pangong',
             'distance' => '160 km',
             'images' => 'https://images.unsplash.com/photo-1506905925346-21bda4d32df4?w=800&h=600&fit=crop'],
            ['day' => 6, 'title' => 'Pangong to Leh via Khardung La',
             'morning' => 'Return to Leh. Cross Khardung La Pass - one of the highest motorable roads.',
             'afternoon' => 'Visit Leh Palace and Shanti Stupa.',
             'evening' => 'Explore Leh market.',
             'meals' => 'Breakfast, Dinner',
             'accommodation' => 'Hotel in Leh',
             'distance' => '160 km',
             'images' => 'https://images.unsplash.com/photo-1506905925346-21bda4d32df4?w=800&h=600&fit=crop'],
            ['day' => 7, 'title' => 'Leh - Nubra Valley & Departure',
             'morning' => 'Visit Nubra Valley. Enjoy camel ride on sand dunes.',
             'afternoon' => 'Return to Leh. Transfer to airport for departure.',
             'evening' => '',
             'meals' => 'Breakfast',
             'accommodation' => '',
             'distance' => '',
             'images' => 'https://images.unsplash.com/photo-1506905925346-21bda4d32df4?w=800&h=600&fit=crop']
        ],
        // Tour 5: Rajasthan (8 days) - Simplified
        5 => [
            ['day' => 1, 'title' => 'Arrival in Udaipur',
             'morning' => 'Arrival at Udaipur airport/railway station. Transfer to hotel and check-in.',
             'afternoon' => 'Visit City Palace and Jagdish Temple.',
             'evening' => 'Boat ride on Lake Pichola. Visit Lake Palace.',
             'meals' => 'Dinner',
             'accommodation' => 'Heritage hotel in Udaipur',
             'distance' => '',
             'images' => 'https://images.unsplash.com/photo-1539650116574-75c0c6d73a6e?w=800&h=600&fit=crop'],
            ['day' => 2, 'title' => 'Udaipur Sightseeing',
             'morning' => 'Visit Saheliyon Ki Bari and Fateh Sagar Lake.',
             'afternoon' => 'Explore local markets. Visit crystal gallery.',
             'evening' => 'Enjoy cultural show. Dinner at rooftop restaurant.',
             'meals' => 'Breakfast, Dinner',
             'accommodation' => 'Heritage hotel in Udaipur',
             'distance' => '',
             'images' => 'https://images.unsplash.com/photo-1539650116574-75c0c6d73a6e?w=800&h=600&fit=crop'],
            ['day' => 3, 'title' => 'Udaipur to Jaisalmer (560 km, 8 hours)',
             'morning' => 'After breakfast, drive to Jaisalmer.',
             'afternoon' => 'Arrive in Jaisalmer. Check-in at hotel.',
             'evening' => 'Visit Jaisalmer Fort and Patwon Ki Haveli.',
             'meals' => 'Breakfast, Dinner',
             'accommodation' => 'Desert camp in Jaisalmer',
             'distance' => '560 km',
             'images' => 'https://images.unsplash.com/photo-1539650116574-75c0c6d73a6e?w=800&h=600&fit=crop'],
            ['day' => 4, 'title' => 'Jaisalmer Desert Safari',
             'morning' => 'Visit Sam Sand Dunes.',
             'afternoon' => 'Camel safari in the desert.',
             'evening' => 'Enjoy cultural program and dinner under the stars.',
             'meals' => 'Breakfast, Dinner',
             'accommodation' => 'Desert camp',
             'distance' => '',
             'images' => 'https://images.unsplash.com/photo-1539650116574-75c0c6d73a6e?w=800&h=600&fit=crop'],
            ['day' => 5, 'title' => 'Jaisalmer to Jodhpur (280 km, 5 hours)',
             'morning' => 'After breakfast, drive to Jodhpur.',
             'afternoon' => 'Arrive and check-in. Visit Mehrangarh Fort.',
             'evening' => 'Explore local markets. Visit Jaswant Thada.',
             'meals' => 'Breakfast, Dinner',
             'accommodation' => 'Heritage hotel in Jodhpur',
             'distance' => '280 km',
             'images' => 'https://images.unsplash.com/photo-1539650116574-75c0c6d73a6e?w=800&h=600&fit=crop'],
            ['day' => 6, 'title' => 'Jodhpur to Pushkar (180 km, 3 hours)',
             'morning' => 'After breakfast, drive to Pushkar.',
             'afternoon' => 'Arrive in Pushkar. Visit Pushkar Lake and Brahma Temple.',
             'evening' => 'Explore local markets. Attend evening aarti.',
             'meals' => 'Breakfast, Dinner',
             'accommodation' => 'Hotel in Pushkar',
             'distance' => '180 km',
             'images' => 'https://images.unsplash.com/photo-1539650116574-75c0c6d73a6e?w=800&h=600&fit=crop'],
            ['day' => 7, 'title' => 'Pushkar to Jaipur (150 km, 3 hours)',
             'morning' => 'After breakfast, drive to Jaipur.',
             'afternoon' => 'Arrive in Jaipur. Visit Amber Fort.',
             'evening' => 'Visit Hawa Mahal and City Palace.',
             'meals' => 'Breakfast, Dinner',
             'accommodation' => 'Heritage hotel in Jaipur',
             'distance' => '150 km',
             'images' => 'https://images.unsplash.com/photo-1539650116574-75c0c6d73a6e?w=800&h=600&fit=crop'],
            ['day' => 8, 'title' => 'Jaipur & Departure',
             'morning' => 'Visit Jantar Mantar. Last minute shopping.',
             'afternoon' => 'Transfer to airport/railway station for departure.',
             'evening' => '',
             'meals' => 'Breakfast',
             'accommodation' => '',
             'distance' => '',
             'images' => 'https://images.unsplash.com/photo-1539650116574-75c0c6d73a6e?w=800&h=600&fit=crop']
        ],
        // Tour 6: Andaman (5 days)
        6 => [
            ['day' => 1, 'title' => 'Arrival in Port Blair',
             'morning' => 'Arrival at Port Blair airport. Transfer to hotel and check-in.',
             'afternoon' => 'Visit Cellular Jail - a historic prison. Explore the museum.',
             'evening' => 'Attend Light & Sound Show at Cellular Jail.',
             'meals' => 'Dinner',
             'accommodation' => 'Hotel in Port Blair',
             'distance' => '',
             'images' => 'https://images.unsplash.com/photo-1544551763-46a013bb70d5?w=800&h=600&fit=crop'],
            ['day' => 2, 'title' => 'Port Blair to Havelock Island',
             'morning' => 'Early morning ferry to Havelock Island.',
             'afternoon' => 'Arrive and check-in at beach resort. Relax on Radhanagar Beach.',
             'evening' => 'Enjoy sunset. Leisure time.',
             'meals' => 'Breakfast, Dinner',
             'accommodation' => 'Beach resort in Havelock',
             'distance' => '',
             'images' => 'https://images.unsplash.com/photo-1544551763-46a013bb70d5?w=800&h=600&fit=crop'],
            ['day' => 3, 'title' => 'Havelock - Scuba Diving & Snorkeling',
             'morning' => 'Scuba diving session (optional, extra cost).',
             'afternoon' => 'Snorkeling at Elephant Beach.',
             'evening' => 'Relax on beach. Water sports activities.',
             'meals' => 'Breakfast, Dinner',
             'accommodation' => 'Beach resort in Havelock',
             'distance' => '',
             'images' => 'https://images.unsplash.com/photo-1544551763-46a013bb70d5?w=800&h=600&fit=crop'],
            ['day' => 4, 'title' => 'Havelock to Neil Island',
             'morning' => 'Ferry to Neil Island. Check-in at resort.',
             'afternoon' => 'Visit Laxmanpur Beach and Bharatpur Beach.',
             'evening' => 'Enjoy natural bridge. Sunset views.',
             'meals' => 'Breakfast, Dinner',
             'accommodation' => 'Resort in Neil Island',
             'distance' => '',
             'images' => 'https://images.unsplash.com/photo-1544551763-46a013bb70d5?w=800&h=600&fit=crop'],
            ['day' => 5, 'title' => 'Neil Island to Port Blair & Departure',
             'morning' => 'Ferry back to Port Blair.',
             'afternoon' => 'Visit Ross Island and North Bay Island.',
             'evening' => 'Transfer to airport for departure.',
             'meals' => 'Breakfast',
             'accommodation' => '',
             'distance' => '',
             'images' => 'https://images.unsplash.com/photo-1544551763-46a013bb70d5?w=800&h=600&fit=crop']
        ]
    ];
    
    $itineraryCount = 0;
    foreach ($insertedTours as $idx => $tourInfo) {
        $tourId = $tourInfo['id'];
        $tourIndex = $idx + 1;
        
        if (isset($itineraries[$tourIndex])) {
            foreach ($itineraries[$tourIndex] as $day) {
                try {
                    $stmt = $pdo->prepare("INSERT INTO tour_itinerary (tour_id, day_number, day_title, morning_activity, afternoon_activity, evening_activity, meals, accommodation, travel_distance, images) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?)");
                    $stmt->execute([
                        $tourId,
                        $day['day'],
                        $day['title'],
                        $day['morning'],
                        $day['afternoon'],
                        $day['evening'],
                        $day['meals'],
                        $day['accommodation'],
                        $day['distance'],
                        $day['images']
                    ]);
                    $itineraryCount++;
                } catch (PDOException $e) {
                    echo "<p class='text-danger'>Error inserting itinerary: " . htmlspecialchars($e->getMessage()) . "</p>";
                }
            }
        }
    }
    echo "<p class='success'>✓ $itineraryCount itinerary days inserted successfully</p>";
    echo "</div>";
    
    // Step 5: Insert Images
    echo "<div class='step'>";
    echo "<h4><i class='bi bi-images'></i> Step 5: Inserting Tour Images...</h4>";
    
    $tourImages = [
        1 => [
            ['url' => 'https://images.unsplash.com/photo-1564507592333-c60657eea523?w=1200&h=800&fit=crop', 'caption' => 'Taj Mahal at Sunrise', 'featured' => true],
            ['url' => 'https://images.unsplash.com/photo-1524492412937-b28074a5d7da?w=1200&h=800&fit=crop', 'caption' => 'Qutub Minar', 'featured' => false],
            ['url' => 'https://images.unsplash.com/photo-1529258283598-8d8feec5d0c4?w=1200&h=800&fit=crop', 'caption' => 'Red Fort Delhi', 'featured' => false],
            ['url' => 'https://images.unsplash.com/photo-1539650116574-75c0c6d73a6e?w=1200&h=800&fit=crop', 'caption' => 'Amber Fort Jaipur', 'featured' => false],
            ['url' => 'https://images.unsplash.com/photo-1582979512210-99b6a53386f9?w=1200&h=800&fit=crop', 'caption' => 'Hawa Mahal', 'featured' => false]
        ],
        2 => [
            ['url' => 'https://images.unsplash.com/photo-1580597126188-c96e0fd46b8c?w=1200&h=800&fit=crop', 'caption' => 'Kerala Backwaters', 'featured' => true],
            ['url' => 'https://images.unsplash.com/photo-1506905925346-21bda4d32df4?w=1200&h=800&fit=crop', 'caption' => 'Munnar Tea Gardens', 'featured' => false],
            ['url' => 'https://images.unsplash.com/photo-1544551763-46a013bb70d5?w=1200&h=800&fit=crop', 'caption' => 'Kovalam Beach', 'featured' => false]
        ],
        3 => [
            ['url' => 'https://images.unsplash.com/photo-1512343879784-a960bf40e7f2?w=1200&h=800&fit=crop', 'caption' => 'Goa Beach', 'featured' => true],
            ['url' => 'https://images.unsplash.com/photo-1544551763-46a013bb70d5?w=1200&h=800&fit=crop', 'caption' => 'Dudhsagar Falls', 'featured' => false],
            ['url' => 'https://images.unsplash.com/photo-1512343879784-a960bf40e7f2?w=1200&h=800&fit=crop', 'caption' => 'Fort Aguada', 'featured' => false]
        ],
        4 => [
            ['url' => 'https://images.unsplash.com/photo-1506905925346-21bda4d32df4?w=1200&h=800&fit=crop', 'caption' => 'Himalayan Mountains', 'featured' => true],
            ['url' => 'https://images.unsplash.com/photo-1506905925346-21bda4d32df4?w=1200&h=800&fit=crop', 'caption' => 'Pangong Lake', 'featured' => false],
            ['url' => 'https://images.unsplash.com/photo-1506905925346-21bda4d32df4?w=1200&h=800&fit=crop', 'caption' => 'Rohtang Pass', 'featured' => false]
        ],
        5 => [
            ['url' => 'https://images.unsplash.com/photo-1539650116574-75c0c6d73a6e?w=1200&h=800&fit=crop', 'caption' => 'Udaipur Lake Palace', 'featured' => true],
            ['url' => 'https://images.unsplash.com/photo-1539650116574-75c0c6d73a6e?w=1200&h=800&fit=crop', 'caption' => 'Jaisalmer Desert', 'featured' => false],
            ['url' => 'https://images.unsplash.com/photo-1539650116574-75c0c6d73a6e?w=1200&h=800&fit=crop', 'caption' => 'Jodhpur Fort', 'featured' => false]
        ],
        6 => [
            ['url' => 'https://images.unsplash.com/photo-1544551763-46a013bb70d5?w=1200&h=800&fit=crop', 'caption' => 'Andaman Beaches', 'featured' => true],
            ['url' => 'https://images.unsplash.com/photo-1544551763-46a013bb70d5?w=1200&h=800&fit=crop', 'caption' => 'Radhanagar Beach', 'featured' => false],
            ['url' => 'https://images.unsplash.com/photo-1544551763-46a013bb70d5?w=1200&h=800&fit=crop', 'caption' => 'Scuba Diving', 'featured' => false]
        ]
    ];
    
    $imageCount = 0;
    foreach ($insertedTours as $idx => $tourInfo) {
        $tourId = $tourInfo['id'];
        $tourIndex = $idx + 1;
        
        if (isset($tourImages[$tourIndex])) {
            foreach ($tourImages[$tourIndex] as $order => $img) {
                try {
                    $stmt = $pdo->prepare("INSERT INTO tour_images (tour_id, image_url, image_caption, is_featured, display_order) VALUES (?, ?, ?, ?, ?)");
                    $stmt->execute([
                        $tourId,
                        $img['url'],
                        $img['caption'],
                        $img['featured'] ? 1 : 0,
                        $order
                    ]);
                    $imageCount++;
                } catch (PDOException $e) {
                    echo "<p class='text-danger'>Error inserting image: " . htmlspecialchars($e->getMessage()) . "</p>";
                }
            }
        }
    }
    echo "<p class='success'>✓ $imageCount images inserted successfully</p>";
    echo "</div>";
    
    // Step 6: Insert Inclusions & Exclusions
    echo "<div class='step'>";
    echo "<h4><i class='bi bi-list-check'></i> Step 6: Inserting Inclusions & Exclusions...</h4>";
    
    $inclusions = [
        'Accommodation (3-star hotels with breakfast)',
        'Private AC vehicle for all transfers and sightseeing',
        'Professional English-speaking guide',
        'Monument entry fees',
        'Daily breakfast and dinner',
        'Airport/railway station pickup and drop',
        'All applicable taxes'
    ];
    
    $exclusions = [
        'Airfare/train tickets to start city',
        'Lunch and beverages',
        'Personal expenses and tips',
        'Camera fees at monuments',
        'Travel insurance',
        'Any optional activities',
        'GST (if applicable)'
    ];
    
    $inclusionCount = 0;
    foreach ($insertedTours as $tourInfo) {
        $tourId = $tourInfo['id'];
        
        // Insert inclusions
        foreach ($inclusions as $order => $item) {
            try {
                $stmt = $pdo->prepare("INSERT INTO tour_inclusions (tour_id, type, item, display_order) VALUES (?, 'inclusion', ?, ?)");
                $stmt->execute([$tourId, $item, $order]);
                $inclusionCount++;
            } catch (PDOException $e) {
                echo "<p class='text-danger'>Error inserting inclusion: " . htmlspecialchars($e->getMessage()) . "</p>";
            }
        }
        
        // Insert exclusions
        foreach ($exclusions as $order => $item) {
            try {
                $stmt = $pdo->prepare("INSERT INTO tour_inclusions (tour_id, type, item, display_order) VALUES (?, 'exclusion', ?, ?)");
                $stmt->execute([$tourId, $item, $order]);
                $inclusionCount++;
            } catch (PDOException $e) {
                echo "<p class='text-danger'>Error inserting exclusion: " . htmlspecialchars($e->getMessage()) . "</p>";
            }
        }
    }
    echo "<p class='success'>✓ $inclusionCount inclusions/exclusions inserted successfully</p>";
    echo "</div>";
    
    echo "<div class='alert alert-success mt-4'>";
    echo "<h4><i class='bi bi-check-circle'></i> Setup Complete!</h4>";
    echo "<p>All 6 Indian tour packages have been successfully created with complete details.</p>";
    echo "<p><a href='tours/tours.php' class='btn btn-primary'><i class='bi bi-eye'></i> View Tours Page</a></p>";
    echo "</div>";
    
} catch (Exception $e) {
    echo "<div class='alert alert-danger mt-4'>";
    echo "<h4><i class='bi bi-exclamation-triangle'></i> Error</h4>";
    echo "<p>" . htmlspecialchars($e->getMessage()) . "</p>";
    echo "</div>";
}
?>

</div>
</body>
</html>





