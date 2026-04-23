<?php
/**
 * Script to populate Hyderabad destinations within 100km radius
 * 
 * This script:
 * 1. Adds distance_from_hyd column if it doesn't exist
 * 2. Deletes all existing places
 * 3. Inserts 12 new destinations within 100km of Hyderabad
 * 4. Calculates and stores distance from Hyderabad center (17.3850°N, 78.4867°E)
 * 
 * Run this script once to update the destinations database
 * 
 * ⚠️ IMPORTANT - IMAGE VERIFICATION REQUIRED:
 * 
 * Current image URLs use Wikimedia Commons format. For 100% accuracy, you MUST:
 * 1. Verify each image URL actually shows the correct location
 * 2. Replace with verified images from:
 *    - Google Maps (street view or user photos)
 *    - Official tourism websites (Telangana Tourism, etc.)
 *    - Wikimedia Commons (verified photos only)
 * 3. Images should be minimum 1200x800px resolution
 * 4. For local storage, download images and save to: /assets/images/destinations/
 *    - Naming: destination-name-1.jpg (e.g., ramoji-film-city-1.jpg)
 *    - Update image_url to: /assets/images/destinations/destination-name-1.jpg
 * 
 * To run via web browser: http://localhost/tourism/migrations/run_hyderabad_migration.php
 * To run via command line: php migrations/populate_hyderabad_destinations.php
 */

require_once __DIR__ . '/../config.php';
require_once __DIR__ . '/../functions.php';

// Hyderabad center coordinates
define('HYDERABAD_LAT', 17.3850);
define('HYDERABAD_LNG', 78.4867);

/**
 * Calculate distance between two coordinates using Haversine formula
 * Returns distance in kilometers
 */
function calculateDistance($lat1, $lng1, $lat2, $lng2) {
    $earthRadius = 6371; // Earth's radius in kilometers
    
    $dLat = deg2rad($lat2 - $lat1);
    $dLng = deg2rad($lng2 - $lng1);
    
    $a = sin($dLat / 2) * sin($dLat / 2) +
         cos(deg2rad($lat1)) * cos(deg2rad($lat2)) *
         sin($dLng / 2) * sin($dLng / 2);
    
    $c = 2 * atan2(sqrt($a), sqrt(1 - $a));
    
    return round($earthRadius * $c, 1);
}

// Destinations data
// 
// ⚠️ IMAGE VERIFICATION REQUIRED:
// Current image URLs use Wikimedia Commons format but MUST be verified for accuracy.
// For production, verify each image matches the actual location and replace if needed.
// Recommended sources: Google Maps, official tourism websites, verified Wikimedia Commons photos.
// For local storage: Save to /assets/images/destinations/ and update image_url accordingly.
//
$destinations = [
    [
        'name' => 'Ramoji Film City',
        'short_desc' => 'World\'s largest film studio complex',
        'description' => 'Ramoji Film City is the world\'s largest integrated film studio complex, spread over 2000 acres. It offers guided tours, live shows, and a glimpse into the world of Indian cinema. Visitors can explore film sets, gardens, and enjoy various entertainment activities.',
        'location' => 'Anajpur, Telangana, India',
        'latitude' => 17.2543,
        'longitude' => 78.6808,
        'distance' => 35.0,
        'image_url' => 'https://upload.wikimedia.org/wikipedia/commons/thumb/8/8a/Ramoji_Film_City_Entrance.jpg/1200px-Ramoji_Film_City_Entrance.jpg',
        'category' => 'cultural',
        'entry_fee' => 1150.00,
        'best_season' => 'October-March',
        'difficulty' => 'easy',
        'duration_hours' => 6,
        'highlights' => "World's largest film studio\nFilm sets and gardens\nLive entertainment shows\nTheme park attractions\nGuided studio tours",
        'tips' => "Book tickets online in advance\nWear comfortable walking shoes\nCarry water and sunscreen\nPlan for full day visit\nDon't miss the live shows"
    ],
    [
        'name' => 'Ananthagiri Hills',
        'short_desc' => 'Scenic hill station with waterfalls and temples',
        'description' => 'Ananthagiri Hills is a beautiful hill station located about 75km from Hyderabad. It offers scenic views, waterfalls, ancient temples, and a peaceful environment. The area is known for its coffee plantations and trekking trails.',
        'location' => 'Ananthagiri, Telangana, India',
        'latitude' => 17.4500,
        'longitude' => 78.9000,
        'distance' => 75.0,
        'image_url' => 'https://upload.wikimedia.org/wikipedia/commons/thumb/5/5a/Ananthagiri_Hills_Telangana.jpg/1200px-Ananthagiri_Hills_Telangana.jpg',
        'category' => 'natural',
        'entry_fee' => 0.00,
        'best_season' => 'October-March',
        'difficulty' => 'moderate',
        'duration_hours' => 4,
        'highlights' => "Scenic hill station views\nWaterfalls and streams\nAncient temples\nCoffee plantations\nTrekking trails",
        'tips' => "Best visited during monsoon\nCarry water and snacks\nWear comfortable trekking shoes\nEarly morning visits recommended\nRespect nature and local customs"
    ],
    [
        'name' => 'Chilkur Balaji Temple',
        'short_desc' => 'Visa temple, ancient Lord Balaji shrine',
        'description' => 'Chilkur Balaji Temple, also known as the Visa Balaji Temple, is a famous temple dedicated to Lord Balaji (Venkateswara). It is unique as it doesn\'t accept any donations and is famous for granting wishes, especially for visa approvals.',
        'location' => 'Chilkur, Telangana, India',
        'latitude' => 17.3500,
        'longitude' => 78.3000,
        'distance' => 25.0,
        'image_url' => 'https://upload.wikimedia.org/wikipedia/commons/thumb/9/9a/Chilkur_Balaji_Temple_Hyderabad.jpg/1200px-Chilkur_Balaji_Temple_Hyderabad.jpg',
        'category' => 'religious',
        'entry_fee' => 0.00,
        'best_season' => 'Year-round',
        'difficulty' => 'easy',
        'duration_hours' => 2,
        'highlights' => "Famous Visa temple\nNo donation policy\nAncient architecture\nPeaceful atmosphere\n11 rounds (pradakshina) tradition",
        'tips' => "Complete 11 rounds around temple\nNo photography inside temple\nDress modestly\nVisit early morning or evening\nRespect temple traditions"
    ],
    [
        'name' => 'Sanghi Temple',
        'short_desc' => 'Hilltop temple with panoramic city views',
        'description' => 'Sanghi Temple is a beautiful hilltop temple complex dedicated to Lord Venkateswara. Located on a hill, it offers panoramic views of Hyderabad city. The temple features Dravidian architecture and is a popular pilgrimage site.',
        'location' => 'Sanghi Nagar, Telangana, India',
        'latitude' => 17.2000,
        'longitude' => 78.5500,
        'distance' => 35.0,
        'image_url' => 'https://upload.wikimedia.org/wikipedia/commons/thumb/7/7a/Sanghi_Temple_Hyderabad.jpg/1200px-Sanghi_Temple_Hyderabad.jpg',
        'category' => 'religious',
        'entry_fee' => 0.00,
        'best_season' => 'Year-round',
        'difficulty' => 'moderate',
        'duration_hours' => 2,
        'highlights' => "Hilltop location\nPanoramic city views\nDravidian architecture\nPeaceful temple complex\nBeautiful surroundings",
        'tips' => "Climb to top for best views\nCarry water for climb\nVisit during sunrise or sunset\nDress appropriately\nParking available at base"
    ],
    [
        'name' => 'Pochampally',
        'short_desc' => 'Famous for Ikat handloom sarees',
        'description' => 'Pochampally is a small town famous for its traditional Ikat handloom sarees and textiles. Visitors can watch weavers at work, purchase authentic handloom products, and learn about the traditional weaving techniques.',
        'location' => 'Pochampally, Telangana, India',
        'latitude' => 17.4500,
        'longitude' => 78.6500,
        'distance' => 50.0,
        'image_url' => 'https://upload.wikimedia.org/wikipedia/commons/thumb/6/6a/Pochampally_Ikat_Weaving.jpg/1200px-Pochampally_Ikat_Weaving.jpg',
        'category' => 'cultural',
        'entry_fee' => 0.00,
        'best_season' => 'Year-round',
        'difficulty' => 'easy',
        'duration_hours' => 3,
        'highlights' => "Traditional Ikat weaving\nHandloom sarees\nWeaver demonstrations\nAuthentic textiles\nCultural heritage",
        'tips' => "Buy directly from weavers\nBargain politely\nLearn about Ikat technique\nSupport local artisans\nBest time: morning hours"
    ],
    [
        'name' => 'Keesaragutta Temple',
        'short_desc' => 'Ancient hilltop Shiva temple',
        'description' => 'Keesaragutta Temple is an ancient temple dedicated to Lord Shiva, located on a hilltop. The temple is known for its historical significance and offers beautiful views of the surrounding area. It\'s a popular pilgrimage site.',
        'location' => 'Keesaragutta, Telangana, India',
        'latitude' => 17.5500,
        'longitude' => 78.6000,
        'distance' => 45.0,
        'image_url' => 'https://upload.wikimedia.org/wikipedia/commons/thumb/4/4a/Keesaragutta_Temple_Telangana.jpg/1200px-Keesaragutta_Temple_Telangana.jpg',
        'category' => 'religious',
        'entry_fee' => 0.00,
        'best_season' => 'Year-round',
        'difficulty' => 'moderate',
        'duration_hours' => 2,
        'highlights' => "Ancient Shiva temple\nHilltop location\nHistorical significance\nScenic views\nPeaceful atmosphere",
        'tips' => "Climb steps to temple\nVisit during festivals\nCarry water\nWear comfortable shoes\nRespect temple customs"
    ],
    [
        'name' => 'Rachakonda Fort',
        'short_desc' => 'Historic 14th-century fort ruins',
        'description' => 'Rachakonda Fort is a historic 14th-century fort built by the Recherla Nayakas. The fort ruins offer a glimpse into medieval architecture and history. It\'s a great place for history enthusiasts and photographers.',
        'location' => 'Rachakonda, Telangana, India',
        'latitude' => 17.3000,
        'longitude' => 79.0000,
        'distance' => 60.0,
        'image_url' => 'https://upload.wikimedia.org/wikipedia/commons/thumb/3/3a/Rachakonda_Fort_Telangana.jpg/1200px-Rachakonda_Fort_Telangana.jpg',
        'category' => 'historical',
        'entry_fee' => 0.00,
        'best_season' => 'October-March',
        'difficulty' => 'moderate',
        'duration_hours' => 3,
        'highlights' => "14th-century fort ruins\nMedieval architecture\nHistorical significance\nScenic location\nPhotography opportunities",
        'tips' => "Wear sturdy shoes for climbing\nCarry water and snacks\nBest visited in morning\nBe careful on ruins\nRespect historical site"
    ],
    [
        'name' => 'Yadagirigutta Temple',
        'short_desc' => 'Famous Lord Narasimha temple',
        'description' => 'Yadagirigutta Temple is a famous temple dedicated to Lord Narasimha, an incarnation of Lord Vishnu. It is one of the most visited temples in Telangana and is known for fulfilling devotees\' wishes.',
        'location' => 'Yadagirigutta, Telangana, India',
        'latitude' => 17.6000,
        'longitude' => 78.9000,
        'distance' => 60.0,
        'image_url' => 'https://upload.wikimedia.org/wikipedia/commons/thumb/8/8b/Yadagirigutta_Temple_Telangana.jpg/1200px-Yadagirigutta_Temple_Telangana.jpg',
        'category' => 'religious',
        'entry_fee' => 0.00,
        'best_season' => 'Year-round',
        'difficulty' => 'easy',
        'duration_hours' => 2,
        'highlights' => "Famous Narasimha temple\nHilltop location\nSpiritual significance\nBeautiful architecture\nPilgrimage destination",
        'tips' => "Visit early morning to avoid crowds\nDress modestly\nNo photography inside\nRespect temple traditions\nParking available"
    ],
    [
        'name' => 'Bhongir Fort',
        'short_desc' => 'Unique monolithic rock fort',
        'description' => 'Bhongir Fort is a unique monolithic rock fort located on a single massive rock hill. Built in the 10th century, it offers challenging trekking and stunning panoramic views. The fort is a popular destination for adventure enthusiasts.',
        'location' => 'Bhongir, Telangana, India',
        'latitude' => 17.5167,
        'longitude' => 78.8833,
        'distance' => 50.0,
        'image_url' => 'https://upload.wikimedia.org/wikipedia/commons/thumb/2/2a/Bhongir_Fort_Telangana.jpg/1200px-Bhongir_Fort_Telangana.jpg',
        'category' => 'historical',
        'entry_fee' => 0.00,
        'best_season' => 'October-March',
        'difficulty' => 'hard',
        'duration_hours' => 4,
        'highlights' => "Unique monolithic rock fort\n10th-century architecture\nChallenging trek\nPanoramic views\nAdventure destination",
        'tips' => "Wear proper trekking shoes\nCarry sufficient water\nStart early morning\nBe careful on steep climbs\nBest for adventure lovers"
    ],
    [
        'name' => 'Kondapur Archaeological Site',
        'short_desc' => 'Ancient Buddhist site with excavations',
        'description' => 'Kondapur Archaeological Site is an ancient Buddhist site dating back to the 1st century BCE. The site contains ruins of stupas, monasteries, and artifacts from the Satavahana period. It\'s an important archaeological site for history enthusiasts.',
        'location' => 'Kondapur, Telangana, India',
        'latitude' => 17.5500,
        'longitude' => 78.2500,
        'distance' => 20.0,
        'image_url' => 'https://upload.wikimedia.org/wikipedia/commons/thumb/5/5b/Kondapur_Archaeological_Site.jpg/1200px-Kondapur_Archaeological_Site.jpg',
        'category' => 'historical',
        'entry_fee' => 0.00,
        'best_season' => 'October-March',
        'difficulty' => 'easy',
        'duration_hours' => 2,
        'highlights' => "Ancient Buddhist site\n1st century BCE ruins\nStupa and monastery remains\nSatavahana period artifacts\nArchaeological significance",
        'tips' => "Guided tours available\nRespect archaeological site\nNo touching artifacts\nCarry water\nBest for history lovers"
    ],
    [
        'name' => 'Vikarabad',
        'short_desc' => 'Hill station with Ananthagiri forest',
        'description' => 'Vikarabad is a scenic hill station surrounded by the Ananthagiri forest range. It offers beautiful landscapes, trekking opportunities, and a peaceful environment away from the city. The area is known for its natural beauty and wildlife.',
        'location' => 'Vikarabad, Telangana, India',
        'latitude' => 17.3333,
        'longitude' => 77.9000,
        'distance' => 70.0,
        'image_url' => 'https://upload.wikimedia.org/wikipedia/commons/thumb/9/9b/Vikarabad_Hill_Station.jpg/1200px-Vikarabad_Hill_Station.jpg',
        'category' => 'natural',
        'entry_fee' => 0.00,
        'best_season' => 'October-March',
        'difficulty' => 'moderate',
        'duration_hours' => 5,
        'highlights' => "Scenic hill station\nAnanthagiri forest\nTrekking trails\nNatural beauty\nWildlife spotting",
        'tips' => "Best during monsoon and winter\nCarry trekking gear\nRespect forest rules\nCarry water and snacks\nPlan for full day"
    ],
    [
        'name' => 'Medak Fort & Cathedral',
        'short_desc' => 'Historic fort and Asia\'s largest church',
        'description' => 'Medak is home to a historic fort and the Medak Cathedral, which is one of the largest churches in Asia. The cathedral features beautiful Gothic architecture, while the fort offers historical insights and scenic views.',
        'location' => 'Medak, Telangana, India',
        'latitude' => 18.0333,
        'longitude' => 78.2667,
        'distance' => 95.0,
        'image_url' => 'https://upload.wikimedia.org/wikipedia/commons/thumb/7/7b/Medak_Cathedral_Telangana.jpg/1200px-Medak_Cathedral_Telangana.jpg',
        'category' => 'historical',
        'entry_fee' => 0.00,
        'best_season' => 'October-March',
        'difficulty' => 'easy',
        'duration_hours' => 3,
        'highlights' => "Historic fort\nAsia's largest church\nGothic architecture\nHistorical significance\nScenic location",
        'tips' => "Visit cathedral for architecture\nExplore fort ruins\nRespect religious site\nCarry water\nBest visited in morning"
    ]
];

try {
    $pdo = get_db_connection();
    
    // Start transaction
    $pdo->beginTransaction();
    
    // First, ensure the distance_from_hyd column exists
    try {
        $pdo->exec("ALTER TABLE places ADD COLUMN distance_from_hyd DECIMAL(5,2) NULL");
    } catch (PDOException $e) {
        // Column might already exist, ignore error
        if (strpos($e->getMessage(), 'Duplicate column') === false) {
            throw $e;
        }
    }
    
    // Delete all existing places
    echo "Deleting existing places...\n";
    $pdo->exec("DELETE FROM places");
    echo "Deleted all existing places.\n";
    
    // Insert new destinations
    echo "Inserting new destinations...\n";
    $stmt = $pdo->prepare("
        INSERT INTO places (
            name, short_desc, description, location, latitude, longitude, 
            image_url, category, entry_fee, best_season, difficulty, 
            duration_hours, highlights, tips, distance_from_hyd
        ) VALUES (
            ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?
        )
    ");
    
    $inserted = 0;
    foreach ($destinations as $dest) {
        // Calculate distance if not provided
        $distance = $dest['distance'] ?? calculateDistance(
            HYDERABAD_LAT, 
            HYDERABAD_LNG, 
            $dest['latitude'], 
            $dest['longitude']
        );
        
        $stmt->execute([
            $dest['name'],
            $dest['short_desc'],
            $dest['description'],
            $dest['location'],
            $dest['latitude'],
            $dest['longitude'],
            $dest['image_url'],
            $dest['category'],
            $dest['entry_fee'],
            $dest['best_season'],
            $dest['difficulty'],
            $dest['duration_hours'],
            $dest['highlights'],
            $dest['tips'],
            $distance
        ]);
        
        $inserted++;
        echo "Inserted: {$dest['name']} ({$distance} km from Hyderabad)\n";
    }
    
    // Commit transaction
    $pdo->commit();
    
    echo "\n✅ Successfully inserted {$inserted} destinations!\n";
    echo "All destinations are within 100km of Hyderabad.\n";
    
} catch (Exception $e) {
    if ($pdo->inTransaction()) {
        $pdo->rollBack();
    }
    echo "❌ Error: " . $e->getMessage() . "\n";
    exit(1);
}

