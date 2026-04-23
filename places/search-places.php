<?php
require_once __DIR__ . '/../functions.php';

// Get all filter parameters
$q = isset($_GET['q']) ? sanitize($_GET['q']) : '';
$category = isset($_GET['category']) ? sanitize($_GET['category']) : '';
$difficulty = isset($_GET['difficulty']) ? sanitize($_GET['difficulty']) : '';
$duration = isset($_GET['duration']) ? (int)$_GET['duration'] : 0;
$season = isset($_GET['season']) ? sanitize($_GET['season']) : '';
$price_min = isset($_GET['price_min']) ? (float)$_GET['price_min'] : 0;
$price_max = isset($_GET['price_max']) ? (float)$_GET['price_max'] : 0;
$distance_range = isset($_GET['distance_range']) ? sanitize($_GET['distance_range']) : '';
$sort = isset($_GET['sort']) ? sanitize($_GET['sort']) : 'distance';

$places = [];
$error = '';

    try {
        $pdo = get_db_connection();
        $country = DEFAULT_COUNTRY;

        // Check if distance column exists first
        $has_distance_column = false;
        try {
            $check_stmt = $pdo->query("SHOW COLUMNS FROM places LIKE 'distance_from_hyd'");
            $has_distance_column = $check_stmt->rowCount() > 0;
        } catch (Exception $e) {
            $has_distance_column = false;
        }

        // Build query with filters
        $where_conditions = ["(location LIKE ? OR location LIKE ? OR location LIKE ?)"];
        $params = ["%$country%", "%,$country%", "%$country,%"];
        
        // Default filter: Only show places within 100km of Hyderabad
        if ($has_distance_column) {
            $where_conditions[] = "distance_from_hyd <= 100";
        }

        if ($q) {
        $where_conditions[] = "(name LIKE ? OR location LIKE ? OR short_desc LIKE ?)";
        $params[] = "%$q%";
            $params[] = "%$q%";
            $params[] = "%$q%";
        }

        if ($category) {
            $where_conditions[] = "category = ?";
            $params[] = $category;
        }

        if ($difficulty) {
            $where_conditions[] = "difficulty = ?";
            $params[] = $difficulty;
        }

        if ($duration > 0) {
            $where_conditions[] = "duration_hours <= ?";
            $params[] = $duration;
        }

    if ($season) {
        $where_conditions[] = "best_season LIKE ?";
        $params[] = "%$season%";
    }

    if ($price_min > 0) {
        $where_conditions[] = "entry_fee >= ?";
        $params[] = $price_min;
    }

    if ($price_max > 0) {
        $where_conditions[] = "entry_fee <= ?";
        $params[] = $price_max;
    }

    // Distance range filter (only if column exists and range is specified)
    if ($distance_range && $has_distance_column) {
        switch ($distance_range) {
            case '0-25':
                $where_conditions[] = "distance_from_hyd <= 25";
                break;
            case '25-50':
                $where_conditions[] = "distance_from_hyd > 25 AND distance_from_hyd <= 50";
                break;
            case '50-100':
                $where_conditions[] = "distance_from_hyd > 50 AND distance_from_hyd <= 100";
                break;
        }
    }

        $where_clause = implode(' AND ', $where_conditions);
    
    // Sorting (distance column check already done above)
    if ($sort === 'distance' && !$has_distance_column) {
        $sort = 'name'; // Fallback to name if distance column doesn't exist
    }
    
    $order_by = $has_distance_column ? 'distance_from_hyd ASC' : 'name ASC';
    switch ($sort) {
        case 'distance':
            $order_by = $has_distance_column ? 'distance_from_hyd ASC' : 'name ASC';
            break;
        case 'price_low':
            $order_by = 'entry_fee ASC';
            break;
        case 'price_high':
            $order_by = 'entry_fee DESC';
            break;
        case 'duration':
            $order_by = 'duration_hours ASC';
            break;
        case 'name':
            $order_by = 'name ASC';
            break;
        default:
            $order_by = $has_distance_column ? 'distance_from_hyd ASC' : 'name ASC';
            break;
    }
    
    // Build SELECT query based on column existence
    $select_fields = "id, name, short_desc, location, image_url, category, difficulty, duration_hours, entry_fee, best_season, latitude, longitude";
    if ($has_distance_column) {
        $select_fields .= ", distance_from_hyd";
    }
    
    $stmt = $pdo->prepare("SELECT $select_fields FROM places WHERE $where_clause ORDER BY $order_by");
        $stmt->execute($params);
        $places = $stmt->fetchAll();

        // Get filter options
        $categories_stmt = $pdo->query("SELECT DISTINCT category FROM places WHERE category IS NOT NULL ORDER BY category");
        $categories = $categories_stmt->fetchAll(PDO::FETCH_COLUMN);

        $difficulties_stmt = $pdo->query("SELECT DISTINCT difficulty FROM places WHERE difficulty IS NOT NULL ORDER BY difficulty");
        $difficulties = $difficulties_stmt->fetchAll(PDO::FETCH_COLUMN);

    $seasons_stmt = $pdo->query("SELECT DISTINCT best_season FROM places WHERE best_season IS NOT NULL AND best_season != '' ORDER BY best_season");
    $seasons = $seasons_stmt->fetchAll(PDO::FETCH_COLUMN);

    // Get price range
    $price_stmt = $pdo->query("SELECT MIN(entry_fee) as min_price, MAX(entry_fee) as max_price FROM places WHERE entry_fee > 0");
    $price_range = $price_stmt->fetch();
    $min_price = $price_range['min_price'] ?? 0;
    $max_price = $price_range['max_price'] ?? 10000;

    } catch (Exception $e) {
        $error = $e->getMessage();
    $places = [];
    $categories = [];
    $difficulties = [];
    $seasons = [];
    $min_price = 0;
    $max_price = 10000;
}

// Smart image selection based on place name, category, and location
function getPlaceImage($image_url, $category, $name, $location = '') {
    // Use existing image if available
    if ($image_url && !empty($image_url) && filter_var($image_url, FILTER_VALIDATE_URL)) {
        return htmlspecialchars($image_url);
    }
    
    // Create a consistent hash from place name for consistent image assignment
    $name_lower = strtolower(trim($name));
    $hash = crc32($name_lower);
    
    // Extract keywords from name for better image matching
    $keywords = extractKeywords($name_lower, $category, $location);
    
    // Use curated image pools with hash-based selection for unique images per place
    $fallback_pools = getImagePools();
    
    // Determine which pool to use based on keywords or category
    $pool_key = 'default';
    if (!empty($keywords)) {
        $pool_key = $keywords[0];
    } elseif ($category) {
        $cat_lower = strtolower($category);
        if (isset($fallback_pools[$cat_lower])) {
            $pool_key = $cat_lower;
        }
    }
    
    // Ensure pool exists
    if (!isset($fallback_pools[$pool_key])) {
        $pool_key = 'default';
    }
    
    // Select unique image from pool based on hash (consistent for same place)
    // This ensures each place gets a different image even if they share keywords
    $pool = $fallback_pools[$pool_key];
    
    // Use a combination of hash and name length for more variety
    $name_length = strlen($name_lower);
    $combined_seed = ($hash + $name_length * 17) % (count($pool) * 3);
    $index = $combined_seed % count($pool);
    
    return $pool[$index];
}

// Get curated image pools as fallback
function getImagePools() {
    return [
        'temple' => [
            'https://images.unsplash.com/photo-1580477667995-2b94f01c9516?w=800&auto=format&fit=crop&q=80',
            'https://images.unsplash.com/photo-1547036967-23d11aacaee0?w=800&auto=format&fit=crop&q=80',
            'https://images.unsplash.com/photo-1559827260-dc66d52bef19?w=800&auto=format&fit=crop&q=80',
            'https://images.unsplash.com/photo-1578662996442-48f60103fc96?w=800&auto=format&fit=crop&q=80',
            'https://images.unsplash.com/photo-1564501049412-61c2a3083791?w=800&auto=format&fit=crop&q=80',
            'https://images.unsplash.com/photo-1539650116574-75c0c6d73a6e?w=800&auto=format&fit=crop&q=80',
            'https://images.unsplash.com/photo-1515542622106-78bda8ba0e5b?w=800&auto=format&fit=crop&q=80',
            'https://images.unsplash.com/photo-1544966503-7cc5ac882d5f?w=800&auto=format&fit=crop&q=80',
            'https://images.unsplash.com/photo-1578662996442-48f60103fc96?w=800&auto=format&fit=crop&q=80',
            'https://images.unsplash.com/photo-1580477667995-2b94f01c9516?w=800&auto=format&fit=crop&q=80',
        ],
        'fort' => [
            'https://images.unsplash.com/photo-1559827260-dc66d52bef19?w=800&auto=format&fit=crop&q=80',
            'https://images.unsplash.com/photo-1578662996442-48f60103fc96?w=800&auto=format&fit=crop&q=80',
            'https://images.unsplash.com/photo-1564501049412-61c2a3083791?w=800&auto=format&fit=crop&q=80',
            'https://images.unsplash.com/photo-1547036967-23d11aacaee0?w=800&auto=format&fit=crop&q=80',
            'https://images.unsplash.com/photo-1580477667995-2b94f01c9516?w=800&auto=format&fit=crop&q=80',
            'https://images.unsplash.com/photo-1539650116574-75c0c6d73a6e?w=800&auto=format&fit=crop&q=80',
            'https://images.unsplash.com/photo-1515542622106-78bda8ba0e5b?w=800&auto=format&fit=crop&q=80',
            'https://images.unsplash.com/photo-1544966503-7cc5ac882d5f?w=800&auto=format&fit=crop&q=80',
            'https://images.unsplash.com/photo-1578662996442-48f60103fc96?w=800&auto=format&fit=crop&q=80',
            'https://images.unsplash.com/photo-1559827260-dc66d52bef19?w=800&auto=format&fit=crop&q=80',
        ],
        'palace' => [
            'https://images.unsplash.com/photo-1564501049412-61c2a3083791?w=800&auto=format&fit=crop&q=80',
            'https://images.unsplash.com/photo-1578662996442-48f60103fc96?w=800&auto=format&fit=crop&q=80',
            'https://images.unsplash.com/photo-1559827260-dc66d52bef19?w=800&auto=format&fit=crop&q=80',
            'https://images.unsplash.com/photo-1547036967-23d11aacaee0?w=800&auto=format&fit=crop&q=80',
            'https://images.unsplash.com/photo-1580477667995-2b94f01c9516?w=800&auto=format&fit=crop&q=80',
            'https://images.unsplash.com/photo-1539650116574-75c0c6d73a6e?w=800&auto=format&fit=crop&q=80',
            'https://images.unsplash.com/photo-1515542622106-78bda8ba0e5b?w=800&auto=format&fit=crop&q=80',
            'https://images.unsplash.com/photo-1544966503-7cc5ac882d5f?w=800&auto=format&fit=crop&q=80',
            'https://images.unsplash.com/photo-1578662996442-48f60103fc96?w=800&auto=format&fit=crop&q=80',
            'https://images.unsplash.com/photo-1564501049412-61c2a3083791?w=800&auto=format&fit=crop&q=80',
        ],
        'beach' => [
            'https://images.unsplash.com/photo-1507525428034-b723cf961d3e?w=800&auto=format&fit=crop&q=80',
            'https://images.unsplash.com/photo-1506905925346-21bda4d32df4?w=800&auto=format&fit=crop&q=80',
            'https://images.unsplash.com/photo-1505142468610-359e7d316be0?w=800&auto=format&fit=crop&q=80',
            'https://images.unsplash.com/photo-1501959915551-4e8d30928317?w=800&auto=format&fit=crop&q=80',
            'https://images.unsplash.com/photo-1512343879784-a960bf40e7f2?w=800&auto=format&fit=crop&q=80',
            'https://images.unsplash.com/photo-1507525428034-b723cf961d3e?w=800&auto=format&fit=crop&q=80',
            'https://images.unsplash.com/photo-1506905925346-21bda4d32df4?w=800&auto=format&fit=crop&q=80',
            'https://images.unsplash.com/photo-1505142468610-359e7d316be0?w=800&auto=format&fit=crop&q=80',
            'https://images.unsplash.com/photo-1501959915551-4e8d30928317?w=800&auto=format&fit=crop&q=80',
            'https://images.unsplash.com/photo-1512343879784-a960bf40e7f2?w=800&auto=format&fit=crop&q=80',
        ],
        'mountain' => [
            'https://images.unsplash.com/photo-1464822759844-d150ad8496f5?w=800&auto=format&fit=crop&q=80',
            'https://images.unsplash.com/photo-1506905925346-21bda4d32df4?w=800&auto=format&fit=crop&q=80',
            'https://images.unsplash.com/photo-1469474968028-56623f02e42e?w=800&auto=format&fit=crop&q=80',
            'https://images.unsplash.com/photo-1506905925346-21bda4d32df4?w=800&auto=format&fit=crop&q=80',
            'https://images.unsplash.com/photo-1464822759844-d150ad8496f5?w=800&auto=format&fit=crop&q=80',
            'https://images.unsplash.com/photo-1469474968028-56623f02e42e?w=800&auto=format&fit=crop&q=80',
            'https://images.unsplash.com/photo-1506905925346-21bda4d32df4?w=800&auto=format&fit=crop&q=80',
            'https://images.unsplash.com/photo-1464822759844-d150ad8496f5?w=800&auto=format&fit=crop&q=80',
            'https://images.unsplash.com/photo-1469474968028-56623f02e42e?w=800&auto=format&fit=crop&q=80',
            'https://images.unsplash.com/photo-1506905925346-21bda4d32df4?w=800&auto=format&fit=crop&q=80',
        ],
        'hill' => [
            'https://images.unsplash.com/photo-1464822759844-d150ad8496f5?w=800&auto=format&fit=crop&q=80',
            'https://images.unsplash.com/photo-1506905925346-21bda4d32df4?w=800&auto=format&fit=crop&q=80',
            'https://images.unsplash.com/photo-1469474968028-56623f02e42e?w=800&auto=format&fit=crop&q=80',
            'https://images.unsplash.com/photo-1506905925346-21bda4d32df4?w=800&auto=format&fit=crop&q=80',
            'https://images.unsplash.com/photo-1464822759844-d150ad8496f5?w=800&auto=format&fit=crop&q=80',
            'https://images.unsplash.com/photo-1469474968028-56623f02e42e?w=800&auto=format&fit=crop&q=80',
            'https://images.unsplash.com/photo-1506905925346-21bda4d32df4?w=800&auto=format&fit=crop&q=80',
            'https://images.unsplash.com/photo-1464822759844-d150ad8496f5?w=800&auto=format&fit=crop&q=80',
            'https://images.unsplash.com/photo-1469474968028-56623f02e42e?w=800&auto=format&fit=crop&q=80',
            'https://images.unsplash.com/photo-1506905925346-21bda4d32df4?w=800&auto=format&fit=crop&q=80',
        ],
        'lake' => [
            'https://images.unsplash.com/photo-1506905925346-21bda4d32df4?w=800&auto=format&fit=crop&q=80',
            'https://images.unsplash.com/photo-1469474968028-56623f02e42e?w=800&auto=format&fit=crop&q=80',
            'https://images.unsplash.com/photo-1506905925346-21bda4d32df4?w=800&auto=format&fit=crop&q=80',
            'https://images.unsplash.com/photo-1464822759844-d150ad8496f5?w=800&auto=format&fit=crop&q=80',
            'https://images.unsplash.com/photo-1505142468610-359e7d316be0?w=800&auto=format&fit=crop&q=80',
            'https://images.unsplash.com/photo-1416879595882-3373a0480b5b?w=800&auto=format&fit=crop&q=80',
            'https://images.unsplash.com/photo-1501959915551-4e8d30928317?w=800&auto=format&fit=crop&q=80',
            'https://images.unsplash.com/photo-1512343879784-a960bf40e7f2?w=800&auto=format&fit=crop&q=80',
            'https://images.unsplash.com/photo-1506905925346-21bda4d32df4?w=800&auto=format&fit=crop&q=80',
            'https://images.unsplash.com/photo-1469474968028-56623f02e42e?w=800&auto=format&fit=crop&q=80',
        ],
        'waterfall' => [
            'https://images.unsplash.com/photo-1469474968028-56623f02e42e?w=800&auto=format&fit=crop&q=80',
            'https://images.unsplash.com/photo-1506905925346-21bda4d32df4?w=800&auto=format&fit=crop&q=80',
            'https://images.unsplash.com/photo-1464822759844-d150ad8496f5?w=800&auto=format&fit=crop&q=80',
            'https://images.unsplash.com/photo-1505142468610-359e7d316be0?w=800&auto=format&fit=crop&q=80',
            'https://images.unsplash.com/photo-1469474968028-56623f02e42e?w=800&auto=format&fit=crop&q=80',
            'https://images.unsplash.com/photo-1416879595882-3373a0480b5b?w=800&auto=format&fit=crop&q=80',
            'https://images.unsplash.com/photo-1501959915551-4e8d30928317?w=800&auto=format&fit=crop&q=80',
            'https://images.unsplash.com/photo-1512343879784-a960bf40e7f2?w=800&auto=format&fit=crop&q=80',
            'https://images.unsplash.com/photo-1506905925346-21bda4d32df4?w=800&auto=format&fit=crop&q=80',
            'https://images.unsplash.com/photo-1469474968028-56623f02e42e?w=800&auto=format&fit=crop&q=80',
        ],
        'garden' => [
            'https://images.unsplash.com/photo-1416879595882-3373a0480b5b?w=800&auto=format&fit=crop&q=80',
            'https://images.unsplash.com/photo-1469474968028-56623f02e42e?w=800&auto=format&fit=crop&q=80',
            'https://images.unsplash.com/photo-1506905925346-21bda4d32df4?w=800&auto=format&fit=crop&q=80',
            'https://images.unsplash.com/photo-1416879595882-3373a0480b5b?w=800&auto=format&fit=crop&q=80',
            'https://images.unsplash.com/photo-1469474968028-56623f02e42e?w=800&auto=format&fit=crop&q=80',
            'https://images.unsplash.com/photo-1505142468610-359e7d316be0?w=800&auto=format&fit=crop&q=80',
            'https://images.unsplash.com/photo-1501959915551-4e8d30928317?w=800&auto=format&fit=crop&q=80',
            'https://images.unsplash.com/photo-1512343879784-a960bf40e7f2?w=800&auto=format&fit=crop&q=80',
            'https://images.unsplash.com/photo-1506905925346-21bda4d32df4?w=800&auto=format&fit=crop&q=80',
            'https://images.unsplash.com/photo-1464822759844-d150ad8496f5?w=800&auto=format&fit=crop&q=80',
        ],
        'park' => [
            'https://images.unsplash.com/photo-1416879595882-3373a0480b5b?w=800&auto=format&fit=crop&q=80',
            'https://images.unsplash.com/photo-1469474968028-56623f02e42e?w=800&auto=format&fit=crop&q=80',
            'https://images.unsplash.com/photo-1506905925346-21bda4d32df4?w=800&auto=format&fit=crop&q=80',
            'https://images.unsplash.com/photo-1416879595882-3373a0480b5b?w=800&auto=format&fit=crop&q=80',
            'https://images.unsplash.com/photo-1469474968028-56623f02e42e?w=800&auto=format&fit=crop&q=80',
            'https://images.unsplash.com/photo-1505142468610-359e7d316be0?w=800&auto=format&fit=crop&q=80',
            'https://images.unsplash.com/photo-1501959915551-4e8d30928317?w=800&auto=format&fit=crop&q=80',
            'https://images.unsplash.com/photo-1512343879784-a960bf40e7f2?w=800&auto=format&fit=crop&q=80',
            'https://images.unsplash.com/photo-1506905925346-21bda4d32df4?w=800&auto=format&fit=crop&q=80',
            'https://images.unsplash.com/photo-1464822759844-d150ad8496f5?w=800&auto=format&fit=crop&q=80',
        ],
        'museum' => [
            'https://images.unsplash.com/photo-1578662996442-48f60103fc96?w=800&auto=format&fit=crop&q=80',
            'https://images.unsplash.com/photo-1564501049412-61c2a3083791?w=800&auto=format&fit=crop&q=80',
            'https://images.unsplash.com/photo-1559827260-dc66d52bef19?w=800&auto=format&fit=crop&q=80',
            'https://images.unsplash.com/photo-1547036967-23d11aacaee0?w=800&auto=format&fit=crop&q=80',
            'https://images.unsplash.com/photo-1580477667995-2b94f01c9516?w=800&auto=format&fit=crop&q=80',
            'https://images.unsplash.com/photo-1539650116574-75c0c6d73a6e?w=800&auto=format&fit=crop&q=80',
            'https://images.unsplash.com/photo-1515542622106-78bda8ba0e5b?w=800&auto=format&fit=crop&q=80',
            'https://images.unsplash.com/photo-1544966503-7cc5ac882d5f?w=800&auto=format&fit=crop&q=80',
            'https://images.unsplash.com/photo-1578662996442-48f60103fc96?w=800&auto=format&fit=crop&q=80',
            'https://images.unsplash.com/photo-1564501049412-61c2a3083791?w=800&auto=format&fit=crop&q=80',
        ],
        'cave' => [
            'https://images.unsplash.com/photo-1506905925346-21bda4d32df4?w=800&auto=format&fit=crop&q=80',
            'https://images.unsplash.com/photo-1464822759844-d150ad8496f5?w=800&auto=format&fit=crop&q=80',
            'https://images.unsplash.com/photo-1469474968028-56623f02e42e?w=800&auto=format&fit=crop&q=80',
            'https://images.unsplash.com/photo-1506905925346-21bda4d32df4?w=800&auto=format&fit=crop&q=80',
            'https://images.unsplash.com/photo-1464822759844-d150ad8496f5?w=800&auto=format&fit=crop&q=80',
            'https://images.unsplash.com/photo-1416879595882-3373a0480b5b?w=800&auto=format&fit=crop&q=80',
            'https://images.unsplash.com/photo-1501959915551-4e8d30928317?w=800&auto=format&fit=crop&q=80',
            'https://images.unsplash.com/photo-1512343879784-a960bf40e7f2?w=800&auto=format&fit=crop&q=80',
            'https://images.unsplash.com/photo-1505142468610-359e7d316be0?w=800&auto=format&fit=crop&q=80',
            'https://images.unsplash.com/photo-1469474968028-56623f02e42e?w=800&auto=format&fit=crop&q=80',
        ],
        'wildlife' => [
            'https://images.unsplash.com/photo-1506905925346-21bda4d32df4?w=800&auto=format&fit=crop&q=80',
            'https://images.unsplash.com/photo-1469474968028-56623f02e42e?w=800&auto=format&fit=crop&q=80',
            'https://images.unsplash.com/photo-1416879595882-3373a0480b5b?w=800&auto=format&fit=crop&q=80',
            'https://images.unsplash.com/photo-1506905925346-21bda4d32df4?w=800&auto=format&fit=crop&q=80',
            'https://images.unsplash.com/photo-1469474968028-56623f02e42e?w=800&auto=format&fit=crop&q=80',
            'https://images.unsplash.com/photo-1464822759844-d150ad8496f5?w=800&auto=format&fit=crop&q=80',
            'https://images.unsplash.com/photo-1505142468610-359e7d316be0?w=800&auto=format&fit=crop&q=80',
            'https://images.unsplash.com/photo-1501959915551-4e8d30928317?w=800&auto=format&fit=crop&q=80',
            'https://images.unsplash.com/photo-1512343879784-a960bf40e7f2?w=800&auto=format&fit=crop&q=80',
            'https://images.unsplash.com/photo-1506905925346-21bda4d32df4?w=800&auto=format&fit=crop&q=80',
        ],
        'monument' => [
            'https://images.unsplash.com/photo-1559827260-dc66d52bef19?w=800&auto=format&fit=crop&q=80',
            'https://images.unsplash.com/photo-1578662996442-48f60103fc96?w=800&auto=format&fit=crop&q=80',
            'https://images.unsplash.com/photo-1564501049412-61c2a3083791?w=800&auto=format&fit=crop&q=80',
            'https://images.unsplash.com/photo-1547036967-23d11aacaee0?w=800&auto=format&fit=crop&q=80',
            'https://images.unsplash.com/photo-1580477667995-2b94f01c9516?w=800&auto=format&fit=crop&q=80',
            'https://images.unsplash.com/photo-1539650116574-75c0c6d73a6e?w=800&auto=format&fit=crop&q=80',
            'https://images.unsplash.com/photo-1515542622106-78bda8ba0e5b?w=800&auto=format&fit=crop&q=80',
            'https://images.unsplash.com/photo-1544966503-7cc5ac882d5f?w=800&auto=format&fit=crop&q=80',
            'https://images.unsplash.com/photo-1578662996442-48f60103fc96?w=800&auto=format&fit=crop&q=80',
            'https://images.unsplash.com/photo-1559827260-dc66d52bef19?w=800&auto=format&fit=crop&q=80',
        ],
        'default' => [
            'https://images.unsplash.com/photo-1506905925346-21bda4d32df4?w=800&auto=format&fit=crop&q=80',
            'https://images.unsplash.com/photo-1469474968028-56623f02e42e?w=800&auto=format&fit=crop&q=80',
            'https://images.unsplash.com/photo-1464822759844-d150ad8496f5?w=800&auto=format&fit=crop&q=80',
            'https://images.unsplash.com/photo-1505142468610-359e7d316be0?w=800&auto=format&fit=crop&q=80',
            'https://images.unsplash.com/photo-1416879595882-3373a0480b5b?w=800&auto=format&fit=crop&q=80',
            'https://images.unsplash.com/photo-1501959915551-4e8d30928317?w=800&auto=format&fit=crop&q=80',
            'https://images.unsplash.com/photo-1512343879784-a960bf40e7f2?w=800&auto=format&fit=crop&q=80',
            'https://images.unsplash.com/photo-1506905925346-21bda4d32df4?w=800&auto=format&fit=crop&q=80',
            'https://images.unsplash.com/photo-1469474968028-56623f02e42e?w=800&auto=format&fit=crop&q=80',
            'https://images.unsplash.com/photo-1464822759844-d150ad8496f5?w=800&auto=format&fit=crop&q=80',
            'https://images.unsplash.com/photo-1505142468610-359e7d316be0?w=800&auto=format&fit=crop&q=80',
            'https://images.unsplash.com/photo-1416879595882-3373a0480b5b?w=800&auto=format&fit=crop&q=80',
            'https://images.unsplash.com/photo-1501959915551-4e8d30928317?w=800&auto=format&fit=crop&q=80',
            'https://images.unsplash.com/photo-1512343879784-a960bf40e7f2?w=800&auto=format&fit=crop&q=80',
            'https://images.unsplash.com/photo-1506905925346-21bda4d32df4?w=800&auto=format&fit=crop&q=80',
            'https://images.unsplash.com/photo-1469474968028-56623f02e42e?w=800&auto=format&fit=crop&q=80',
            'https://images.unsplash.com/photo-1464822759844-d150ad8496f5?w=800&auto=format&fit=crop&q=80',
            'https://images.unsplash.com/photo-1505142468610-359e7d316be0?w=800&auto=format&fit=crop&q=80',
            'https://images.unsplash.com/photo-1416879595882-3373a0480b5b?w=800&auto=format&fit=crop&q=80',
            'https://images.unsplash.com/photo-1501959915551-4e8d30928317?w=800&auto=format&fit=crop&q=80',
        ],
    ];
}

// Extract keywords from place name, category, and location
function extractKeywords($name, $category, $location) {
    $keywords = [];
    $name_lower = strtolower($name);
    $location_lower = strtolower($location ?? '');
    $category_lower = strtolower($category ?? '');
    
    // Common place type keywords
    $type_keywords = [
        'temple', 'fort', 'palace', 'beach', 'mountain', 'hill', 'lake', 
        'waterfall', 'garden', 'park', 'museum', 'cave', 'wildlife', 
        'monument', 'sanctuary', 'reserve', 'valley', 'desert', 'island',
        'bridge', 'tower', 'gate', 'square', 'market', 'bazaar'
    ];
    
    // Check name for keywords
    foreach ($type_keywords as $keyword) {
        if (strpos($name_lower, $keyword) !== false) {
            $keywords[] = $keyword;
        }
    }
    
    // Check location for keywords
    foreach ($type_keywords as $keyword) {
        if (strpos($location_lower, $keyword) !== false && !in_array($keyword, $keywords)) {
            $keywords[] = $keyword;
        }
    }
    
    // Add category if it matches
    if ($category_lower && in_array($category_lower, $type_keywords)) {
        $keywords[] = $category_lower;
    }
    
    return $keywords;
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Discover Destinations - TravelVerse</title>
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.0/font/bootstrap-icons.css">
    <link rel="stylesheet" href="../css/style.css">
    <link rel="stylesheet" href="../css/header-adaptive.css">
    <style>
        :root {
            --places-primary: #4facfe;
            --places-secondary: #00f2fe;
            --places-accent: #667eea;
        }

        body {
            background: linear-gradient(135deg, #f5f7fa 0%, #c3cfe2 100%);
            min-height: 100vh;
        }

        /* Hero Section */
        .places-hero {
            background: linear-gradient(135deg, var(--places-primary) 0%, var(--places-secondary) 100%);
            color: white;
            padding: 80px 0 60px;
            position: relative;
            overflow: hidden;
        }

        .places-hero::before {
            content: '';
            position: absolute;
            top: 0;
            left: 0;
            right: 0;
            bottom: 0;
            background: url('data:image/svg+xml,<svg width="100" height="100" xmlns="http://www.w3.org/2000/svg"><defs><pattern id="grid" width="100" height="100" patternUnits="userSpaceOnUse"><path d="M 100 0 L 0 0 0 100" fill="none" stroke="rgba(255,255,255,0.1)" stroke-width="1"/></pattern></defs><rect width="100" height="100" fill="url(%23grid)"/></svg>');
            opacity: 0.3;
        }

        .places-hero .container {
            position: relative;
            z-index: 1;
        }

        .places-hero h1 {
            font-size: 3.5rem;
            font-weight: 800;
            margin-bottom: 1rem;
            text-shadow: 0 4px 20px rgba(0,0,0,0.2);
        }

        .places-hero p {
            font-size: 1.25rem;
            opacity: 0.95;
        }

        /* Filter Section */
        .filter-section {
            background: white;
            border-radius: 20px;
            padding: 0;
            margin-top: -40px;
            position: relative;
            z-index: 10;
            box-shadow: 0 10px 40px rgba(0,0,0,0.1);
            margin-bottom: 3rem;
            overflow: hidden;
        }


        .filter-toggle {
            display: none;
        }

        .filter-header {
            display: flex;
            justify-content: space-between;
            align-items: center;
            margin-bottom: 0;
            cursor: pointer;
            padding: 1rem;
            border-radius: 12px;
            transition: all 0.3s ease;
            user-select: none;
        }

        .filter-header:hover {
            background: rgba(79, 172, 254, 0.05);
        }

        .filter-header h3 {
            margin: 0;
            display: flex;
            align-items: center;
            color: #1f2937;
            font-size: 1.25rem;
        }

        .filter-header #filterIcon {
            transition: transform 0.3s ease;
            font-size: 1.2rem;
            color: var(--places-primary);
        }

        .filter-toggle:checked ~ .filter-header #filterIcon {
            transform: rotate(180deg);
        }

        .filter-content {
            display: none;
            max-height: 0;
            overflow: hidden;
            transition: max-height 0.4s ease-out, padding 0.4s ease-out, opacity 0.3s ease-out;
            opacity: 0;
            padding: 0 2rem;
        }

        .filter-toggle:checked ~ .filter-content {
            display: block;
            max-height: 2000px;
            opacity: 1;
            padding: 1.5rem 2rem 2rem 2rem;
            margin-bottom: 0;
        }

        .filter-group {
            margin-bottom: 1.5rem;
        }

        .filter-group label {
            font-weight: 600;
            color: #333;
            margin-bottom: 0.5rem;
            display: block;
            font-size: 0.9rem;
        }

        .filter-group .form-control,
        .filter-group .form-select {
            border: 2px solid #e0e0e0;
            border-radius: 12px;
            padding: 0.75rem 1rem;
            transition: all 0.3s ease;
        }

        .filter-group .form-control:focus,
        .filter-group .form-select:focus {
            border-color: var(--places-primary);
            box-shadow: 0 0 0 3px rgba(79, 172, 254, 0.1);
        }

        .price-range {
            display: flex;
            gap: 1rem;
            align-items: center;
        }

        .price-range input {
            flex: 1;
        }

        /* Place Cards */
        .place-card {
            background: white;
            border-radius: 16px;
            overflow: hidden;
            box-shadow: 0 4px 20px rgba(0,0,0,0.08);
            transition: all 0.3s ease;
            height: 100%;
            display: flex;
            flex-direction: column;
        }

        .place-card:hover {
            transform: translateY(-8px);
            box-shadow: 0 12px 40px rgba(0,0,0,0.15);
        }

        .place-image-wrapper {
            position: relative;
            width: 100%;
            height: 250px;
            overflow: hidden;
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
        }

        .place-image {
            width: 100%;
            height: 100%;
            object-fit: cover;
            transition: transform 0.5s ease;
        }

        .place-card:hover .place-image {
            transform: scale(1.1);
        }

        .place-badges {
            position: absolute;
            top: 12px;
            left: 12px;
            right: 12px;
            display: flex;
            justify-content: space-between;
            z-index: 2;
        }

        .place-badge {
            background: rgba(255, 255, 255, 0.95);
            backdrop-filter: blur(10px);
            padding: 8px 14px;
            border-radius: 20px;
            font-size: 0.75rem;
            font-weight: 600;
            box-shadow: 0 2px 10px rgba(0,0,0,0.15);
            white-space: nowrap;
        }

        .place-badge.category {
            background: linear-gradient(135deg, var(--places-primary), var(--places-secondary));
            color: white;
        }

        .place-badge.difficulty-easy {
            background: #10b981;
            color: white;
        }

        .place-badge.difficulty-moderate {
            background: #f59e0b;
            color: white;
        }

        .place-badge.difficulty-hard {
            background: #ef4444;
            color: white;
        }

        .place-card-body {
            padding: 1.5rem;
            flex: 1;
            display: flex;
            flex-direction: column;
        }

        .place-title {
            font-size: 1.25rem;
            font-weight: 700;
            color: #1f2937;
            margin-bottom: 0.5rem;
        }

        .place-description {
            color: #6b7280;
            font-size: 0.9rem;
            line-height: 1.6;
            margin-bottom: 1rem;
            flex: 1;
        }

        .place-location {
            display: flex;
            align-items: center;
            gap: 0.5rem;
            color: #9ca3af;
            font-size: 0.85rem;
            margin-bottom: 1rem;
        }

        .place-meta {
            display: flex;
            justify-content: space-between;
            align-items: center;
            padding-top: 1rem;
            border-top: 1px solid #e5e7eb;
            margin-top: auto;
        }

        .place-price {
            font-size: 1.25rem;
            font-weight: 700;
            color: var(--places-primary);
        }

        .place-price.free {
            color: #10b981;
        }

        .place-duration {
            display: flex;
            align-items: center;
            gap: 0.25rem;
            color: #6b7280;
            font-size: 0.85rem;
        }

        .btn-view-details {
            background: linear-gradient(135deg, var(--places-primary), var(--places-secondary));
            border: none;
            color: white;
            padding: 0.75rem 1.5rem;
            border-radius: 12px;
            font-weight: 600;
            transition: all 0.3s ease;
            text-decoration: none;
            display: inline-block;
        }

        .btn-view-details:hover {
            transform: translateY(-2px);
            box-shadow: 0 6px 20px rgba(79, 172, 254, 0.4);
            color: white;
        }

        /* Results Header */
        .results-header {
            display: flex;
            justify-content: space-between;
            align-items: center;
            margin-bottom: 2rem;
            flex-wrap: wrap;
            gap: 1rem;
        }

        .results-count {
            font-size: 1.1rem;
            color: #6b7280;
            font-weight: 600;
        }

        .sort-select {
            border: 2px solid #e0e0e0;
            border-radius: 12px;
            padding: 0.5rem 1rem;
            background: white;
        }

        /* Empty State */
        .empty-state {
            text-align: center;
            padding: 4rem 2rem;
        }

        .empty-state-icon {
            font-size: 4rem;
            color: #d1d5db;
            margin-bottom: 1rem;
        }

        /* Responsive */
        @media (max-width: 768px) {
            .places-hero h1 {
                font-size: 2.5rem;
            }

            .filter-section {
                padding: 1.5rem;
                margin-top: -30px;
            }

            .filter-header {
                padding: 0.75rem 1rem;
            }

            .filter-toggle:checked ~ .filter-content {
                padding: 1rem 1.5rem 1.5rem 1.5rem;
            }

            .filter-header h3 {
                font-size: 1.1rem;
            }

            .place-image-wrapper {
                height: 200px;
            }
        }

        /* Loading Animation */
        .loading-placeholder {
            background: linear-gradient(90deg, #f0f0f0 25%, #e0e0e0 50%, #f0f0f0 75%);
            background-size: 200% 100%;
            animation: loading 1.5s infinite;
        }

        @keyframes loading {
            0% { background-position: 200% 0; }
            100% { background-position: -200% 0; }
        }
    </style>
</head>
<body>
    <?php include __DIR__ . '/../includes/header.php'; ?>

    <!-- Hero Section -->
    <section class="places-hero">
        <div class="container">
            <div class="text-center">
                <h1>Discover Destinations Near Hyderabad</h1>
                <p>Explore amazing tourist places within 100km of Hyderabad and create unforgettable memories</p>
            </div>
        </div>
    </section>

    <!-- Filter Section -->
    <div class="container">
        <div class="filter-section">
            <input type="checkbox" id="filterToggle" class="filter-toggle">
            <label for="filterToggle" class="filter-header">
                <h3>
                    <i class="bi bi-funnel-fill me-2"></i>Filters & Search
                </h3>
                <i class="bi bi-chevron-down" id="filterIcon"></i>
            </label>
            
            <div class="filter-content">
                <form method="GET" id="filterForm">
                    <div class="row g-3">
                        <!-- Search -->
                        <div class="col-md-12">
                            <div class="filter-group">
                                <label><i class="bi bi-search me-2"></i>Search Destinations</label>
                                <input type="text" class="form-control" name="q" placeholder="Search by name, location, or description..." value="<?php echo htmlspecialchars($q); ?>">
                            </div>
                    </div>

                        <!-- Category -->
                        <div class="col-md-3">
                            <div class="filter-group">
                                <label><i class="bi bi-tag me-2"></i>Category</label>
                        <select name="category" class="form-select">
                            <option value="">All Categories</option>
                                    <?php foreach ($categories as $cat): ?>
                                <option value="<?php echo htmlspecialchars($cat); ?>" <?php echo $category === $cat ? 'selected' : ''; ?>>
                                    <?php echo htmlspecialchars(ucfirst($cat)); ?>
                                </option>
                                    <?php endforeach; ?>
                        </select>
                    </div>
                        </div>

                        <!-- Difficulty -->
                        <div class="col-md-3">
                            <div class="filter-group">
                                <label><i class="bi bi-speedometer2 me-2"></i>Difficulty</label>
                        <select name="difficulty" class="form-select">
                            <option value="">All Levels</option>
                                    <?php foreach ($difficulties as $diff): ?>
                                <option value="<?php echo htmlspecialchars($diff); ?>" <?php echo $difficulty === $diff ? 'selected' : ''; ?>>
                                    <?php echo htmlspecialchars(ucfirst($diff)); ?>
                                </option>
                                    <?php endforeach; ?>
                        </select>
                    </div>
                        </div>

                        <!-- Duration -->
                        <div class="col-md-3">
                            <div class="filter-group">
                                <label><i class="bi bi-clock me-2"></i>Max Duration</label>
                        <select name="duration" class="form-select">
                            <option value="0">Any Duration</option>
                                    <option value="2" <?php echo $duration === 2 ? 'selected' : ''; ?>>Up to 2 hours</option>
                                    <option value="4" <?php echo $duration === 4 ? 'selected' : ''; ?>>Up to 4 hours</option>
                                    <option value="6" <?php echo $duration === 6 ? 'selected' : ''; ?>>Up to 6 hours</option>
                                    <option value="8" <?php echo $duration === 8 ? 'selected' : ''; ?>>Up to 8 hours</option>
                                </select>
                            </div>
                        </div>

                        <!-- Season -->
                        <div class="col-md-3">
                            <div class="filter-group">
                                <label><i class="bi bi-calendar3 me-2"></i>Best Season</label>
                                <select name="season" class="form-select">
                                    <option value="">All Seasons</option>
                                    <?php foreach ($seasons as $seas): ?>
                                        <option value="<?php echo htmlspecialchars($seas); ?>" <?php echo $season === $seas ? 'selected' : ''; ?>>
                                            <?php echo htmlspecialchars($seas); ?>
                                        </option>
                                    <?php endforeach; ?>
                                </select>
                            </div>
                        </div>

                        <!-- Distance Range -->
                        <div class="col-md-3">
                            <div class="filter-group">
                                <label><i class="bi bi-geo-alt me-2"></i>Distance from Hyderabad</label>
                                <select name="distance_range" class="form-select">
                                    <option value="">All Distances</option>
                                    <option value="0-25" <?php echo $distance_range === '0-25' ? 'selected' : ''; ?>>0-25 km</option>
                                    <option value="25-50" <?php echo $distance_range === '25-50' ? 'selected' : ''; ?>>25-50 km</option>
                                    <option value="50-100" <?php echo $distance_range === '50-100' ? 'selected' : ''; ?>>50-100 km</option>
                                </select>
                            </div>
                        </div>

                        <!-- Price Range -->
                        <div class="col-md-3">
                            <div class="filter-group">
                                <label><i class="bi bi-currency-rupee me-2"></i>Price Range</label>
                                <div class="price-range">
                                    <input type="number" class="form-control" name="price_min" placeholder="Min" value="<?php echo $price_min > 0 ? $price_min : ''; ?>" min="0">
                                    <span>to</span>
                                    <input type="number" class="form-control" name="price_max" placeholder="Max" value="<?php echo $price_max > 0 ? $price_max : ''; ?>" min="0">
                                </div>
                            </div>
                        </div>

                        <!-- Sort -->
                        <div class="col-md-6">
                            <div class="filter-group">
                                <label><i class="bi bi-sort-down me-2"></i>Sort By</label>
                                <select name="sort" class="form-select">
                                    <option value="distance" <?php echo $sort === 'distance' ? 'selected' : ''; ?>>Distance (Nearest First)</option>
                                    <option value="name" <?php echo $sort === 'name' ? 'selected' : ''; ?>>Name (A-Z)</option>
                                    <option value="price_low" <?php echo $sort === 'price_low' ? 'selected' : ''; ?>>Price (Low to High)</option>
                                    <option value="price_high" <?php echo $sort === 'price_high' ? 'selected' : ''; ?>>Price (High to Low)</option>
                                    <option value="duration" <?php echo $sort === 'duration' ? 'selected' : ''; ?>>Duration (Shortest First)</option>
                        </select>
                    </div>
                        </div>

                        <!-- Action Buttons -->
                    <div class="col-12">
                            <div class="d-flex gap-2 flex-wrap">
                                <button type="submit" class="btn btn-primary px-4">
                                    <i class="bi bi-search me-2"></i>Apply Filters
                                </button>
                                <a href="search-places.php" class="btn btn-outline-secondary px-4">
                                    <i class="bi bi-x-circle me-2"></i>Clear All
                                </a>
                            </div>
                        </div>
                    </div>
                </form>
            </div>
        </div>

        <!-- Results Section -->
        <div class="results-header">
            <div class="results-count">
                <i class="bi bi-geo-alt-fill me-2"></i>
                <?php echo count($places); ?> destination<?php echo count($places) !== 1 ? 's' : ''; ?> found
            </div>
        </div>

        <?php if ($error): ?>
            <div class="alert alert-danger">
                <i class="bi bi-exclamation-triangle me-2"></i>
                <?php echo htmlspecialchars($error); ?>
            </div>
        <?php elseif (empty($places)): ?>
            <div class="empty-state">
                <div class="empty-state-icon">
                    <i class="bi bi-inbox"></i>
                </div>
                <h3>No destinations found</h3>
                <p class="text-muted">Try adjusting your search criteria or filters</p>
                <a href="search-places.php" class="btn btn-primary mt-3">
                    <i class="bi bi-arrow-clockwise me-2"></i>Reset Filters
                </a>
                </div>
            <?php else: ?>
            <div class="row g-4">
                <?php foreach ($places as $place): 
                    $place_image = getPlaceImage($place['image_url'], $place['category'], $place['name'], $place['location'] ?? '');
                    $difficulty_class = 'difficulty-' . strtolower($place['difficulty'] ?? 'easy');
                ?>
                    <div class="col-lg-4 col-md-6">
                        <div class="place-card">
                            <div class="place-image-wrapper">
                                <img src="<?php echo $place_image; ?>" 
                                     alt="<?php echo htmlspecialchars($place['name']); ?>" 
                                     class="place-image"
                                     loading="lazy"
                                     onerror="this.src='https://images.unsplash.com/photo-1506905925346-21bda4d32df4?w=800&auto=format&fit=crop'">
                                <?php if (isset($_SESSION['user_id'])): ?>
                                <button class="btn btn-sm wishlist-btn-place" 
                                        data-place-id="<?php echo $place['id']; ?>"
                                        style="position: absolute; top: 12px; right: 12px; background: rgba(255,255,255,0.95); border: none; border-radius: 50%; width: 40px; height: 40px; display: flex; align-items: center; justify-content: center; cursor: pointer; transition: all 0.3s; z-index: 10; box-shadow: 0 2px 8px rgba(0,0,0,0.2);">
                                    <i class="bi bi-heart" style="font-size: 1.2rem; color: #dc3545;"></i>
                                </button>
                                <?php endif; ?>
                                <div class="place-badges">
                                    <span class="place-badge category">
                                        <?php echo htmlspecialchars(ucfirst($place['category'] ?? 'Place')); ?>
                                    </span>
                                    <?php if (isset($place['distance_from_hyd']) && $place['distance_from_hyd']): ?>
                                        <span class="place-badge" style="background: linear-gradient(135deg, #10b981, #059669); color: white; font-weight: 600; font-size: 0.8rem;">
                                            <i class="bi bi-geo-alt-fill"></i> <?php echo number_format($place['distance_from_hyd'], 1); ?> km from Hyderabad
                                        </span>
                                    <?php else: ?>
                                        <span class="place-badge <?php echo $difficulty_class; ?>">
                                            <?php echo htmlspecialchars(ucfirst($place['difficulty'] ?? 'Easy')); ?>
                                        </span>
                                    <?php endif; ?>
                                    </div>
                            </div>
                            <div class="place-card-body">
                                <h3 class="place-title"><?php echo htmlspecialchars($place['name']); ?></h3>
                                <p class="place-description"><?php echo htmlspecialchars($place['short_desc'] ?? 'Discover this amazing destination'); ?></p>
                                <div class="place-location">
                                    <i class="bi bi-geo-alt"></i>
                                    <span><?php echo htmlspecialchars($place['location']); ?></span>
                                    <?php if (isset($place['distance_from_hyd']) && $place['distance_from_hyd']): ?>
                                        <span class="ms-2 text-primary">
                                            <i class="bi bi-signpost-split"></i> <?php echo number_format($place['distance_from_hyd'], 1); ?> km from Hyderabad
                                        </span>
                                    <?php endif; ?>
                                        </div>
                                <div class="place-meta">
                                    <div>
                                        <div class="place-price <?php echo ($place['entry_fee'] ?? 0) == 0 ? 'free' : ''; ?>">
                                            <?php 
                                            if (($place['entry_fee'] ?? 0) == 0) {
                                                echo 'Free';
                                            } else {
                                                echo '₹' . number_format($place['entry_fee']);
                                            }
                                            ?>
                                        </div>
                                    </div>
                                    <div class="place-duration">
                                        <i class="bi bi-clock"></i>
                                        <span><?php echo $place['duration_hours'] ?? 2; ?>h</span>
                                    </div>
                                </div>
                                <div class="d-flex gap-2 mt-3">
                                    <a href="place-details.php?id=<?php echo $place['id']; ?>" class="btn-view-details flex-fill text-center">
                                        View Details <i class="bi bi-arrow-right ms-2"></i>
                                    </a>
                                    <?php if (isset($place['latitude']) && isset($place['longitude']) && $place['latitude'] && $place['longitude']): ?>
                                        <a href="https://www.google.com/maps/dir/?api=1&destination=<?php echo urlencode($place['latitude'] . ',' . $place['longitude']); ?>" 
                                           target="_blank" 
                                           rel="noopener noreferrer"
                                           class="btn btn-outline-primary flex-fill"
                                           style="border-radius: 12px; padding: 0.75rem 1rem; font-weight: 600;">
                                            <i class="bi bi-compass"></i> Get Directions
                                        </a>
                                    <?php endif; ?>
                                </div>
                                </div>
                            </div>
                        </div>
                    <?php endforeach; ?>
            </div>
        <?php endif; ?>
    </div>

    <?php include __DIR__ . '/../includes/footer.php'; ?>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
    <script>
        // Filter toggle animation
        document.getElementById('filterToggle')?.addEventListener('change', function() {
            const icon = document.getElementById('filterIcon');
            if (icon) {
                icon.style.transform = this.checked ? 'rotate(180deg)' : 'rotate(0deg)';
                icon.style.transition = 'transform 0.3s ease';
            }
        });

        // Wishlist functionality for places
        <?php if (isset($_SESSION['user_id'])): ?>
        document.addEventListener('DOMContentLoaded', function() {
            // Check which places are in wishlist
            fetch('../user/api/check-wishlist.php?type=place')
                .then(response => response.json())
                .then(data => {
                    if (data.success && data.items) {
                        data.items.forEach(item => {
                            const btn = document.querySelector(`.wishlist-btn-place[data-place-id="${item.destination_id}"]`);
                            if (btn) {
                                btn.innerHTML = '<i class="bi bi-heart-fill" style="font-size: 1.2rem; color: #dc3545;"></i>';
                                btn.classList.add('active');
                                btn.setAttribute('data-wishlist-id', item.id);
                            }
                        });
                    }
                });
            
            // Add/remove from wishlist on click
            document.querySelectorAll('.wishlist-btn-place').forEach(btn => {
                btn.addEventListener('click', function(e) {
                    e.preventDefault();
                    e.stopPropagation();
                    const placeId = this.getAttribute('data-place-id');
                    const isActive = this.classList.contains('active');
                    
                    if (isActive) {
                        const wishlistId = this.getAttribute('data-wishlist-id');
                        fetch('../user/api/remove-wishlist.php', {
                            method: 'POST',
                            headers: {'Content-Type': 'application/json'},
                            body: JSON.stringify({wishlist_id: wishlistId})
                        })
                        .then(response => response.json())
                        .then(data => {
                            if (data.success) {
                                this.innerHTML = '<i class="bi bi-heart" style="font-size: 1.2rem; color: #dc3545;"></i>';
                                this.classList.remove('active');
                                this.removeAttribute('data-wishlist-id');
                            }
                        });
                    } else {
                        fetch('../user/api/add-wishlist.php', {
                            method: 'POST',
                            headers: {'Content-Type': 'application/json'},
                            body: JSON.stringify({destination_type: 'place', destination_id: placeId})
                        })
                        .then(response => response.json())
                        .then(data => {
                            if (data.success) {
                                this.innerHTML = '<i class="bi bi-heart-fill" style="font-size: 1.2rem; color: #dc3545;"></i>';
                                this.classList.add('active');
                            } else {
                                alert(data.message || 'Error adding to wishlist');
                            }
                        });
                    }
                });
            });
        });
        <?php endif; ?>
    </script>
</body>
</html>
