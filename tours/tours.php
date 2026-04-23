<?php
require_once __DIR__ . '/../functions.php';

// Get filter parameters
$duration_filter = isset($_GET['duration']) ? $_GET['duration'] : '';
$price_min = isset($_GET['price_min']) ? (int)$_GET['price_min'] : 0;
$price_max = isset($_GET['price_max']) ? (int)$_GET['price_max'] : 0;
$destination_filter = isset($_GET['destination']) ? $_GET['destination'] : '';
$category_filter = isset($_GET['category']) ? $_GET['category'] : '';
$search = isset($_GET['search']) ? trim($_GET['search']) : '';

try {
    $pdo = get_db_connection();
    
    // Check which columns exist in the tours table
    $columns = [];
    $stmt = $pdo->query("SHOW COLUMNS FROM tours");
    $columns = $stmt->fetchAll(PDO::FETCH_COLUMN);
    $useNewSchema = in_array('tour_id', $columns);
    
    $idField = $useNewSchema ? 'tour_id' : 'id';
    $nameField = $useNewSchema ? 'tour_name' : 'title';
    
    // Check if optional columns exist
    $hasIsFeatured = in_array('is_featured', $columns);
    $hasIsBestseller = in_array('is_bestseller', $columns);
    $hasCategory = in_array('category', $columns);
    $hasDestinations = in_array('destinations', $columns);
    $hasDurationDays = in_array('duration_days', $columns);
    $hasShortDesc = in_array('short_desc', $columns);
    $hasDescription = in_array('description', $columns);
    $hasLocation = in_array('location', $columns);
    $hasHighlights = in_array('highlights', $columns);
    $hasRating = in_array('rating', $columns);
    $hasReviewsCount = in_array('reviews_count', $columns);
    $hasFeaturedImage = in_array('featured_image', $columns);
    $hasImageUrl = in_array('image_url', $columns);
    
    // Build SELECT query with only existing columns
    $selectFields = [$idField, $nameField, 'price'];
    if ($hasShortDesc) $selectFields[] = 'short_desc';
    if ($hasDescription) $selectFields[] = 'description';
    if ($hasDurationDays) $selectFields[] = 'duration_days';
    if ($hasDestinations) $selectFields[] = 'destinations';
    if ($hasLocation) $selectFields[] = 'location';
    if ($hasCategory) $selectFields[] = 'category';
    if ($hasHighlights) $selectFields[] = 'highlights';
    if ($hasRating) $selectFields[] = 'rating';
    if ($hasReviewsCount) $selectFields[] = 'reviews_count';
    if ($hasFeaturedImage) $selectFields[] = 'featured_image';
    if ($hasImageUrl) $selectFields[] = 'image_url';
    if ($hasIsFeatured) $selectFields[] = 'is_featured';
    if ($hasIsBestseller) $selectFields[] = 'is_bestseller';
    
    // Build query
    $query = "SELECT " . implode(", ", $selectFields) . " FROM tours WHERE 1=1";
    $params = [];
    
    // Duration filter (only if column exists)
    if ($duration_filter && $hasDurationDays) {
        switch($duration_filter) {
            case '3-5':
                $query .= " AND duration_days >= 3 AND duration_days <= 5";
                break;
            case '5-7':
                $query .= " AND duration_days > 5 AND duration_days <= 7";
                break;
            case '7+':
                $query .= " AND duration_days > 7";
                break;
        }
    }
    
    // Price range filter
    if ($price_min > 0) {
        $query .= " AND price >= ?";
        $params[] = $price_min;
    }
    if ($price_max > 0) {
        $query .= " AND price <= ?";
        $params[] = $price_max;
    }
    
    // Destination filter (only if column exists)
    if ($destination_filter && $hasDestinations) {
        // Handle region-based filtering
        $regionMap = [
            'North India' => ['Delhi', 'Agra', 'Jaipur', 'Manali', 'Leh', 'Jodhpur', 'Udaipur', 'Jaisalmer', 'Pushkar'],
            'South India' => ['Cochin', 'Munnar', 'Alleppey', 'Kovalam', 'Kerala', 'Tamil Nadu', 'Karnataka'],
            'East India' => ['Kolkata', 'Darjeeling', 'Sikkim', 'Bhubaneswar'],
            'West India' => ['Goa', 'Mumbai', 'Pune', 'Ahmedabad']
        ];
        
        if (isset($regionMap[$destination_filter])) {
            $regionConditions = [];
            foreach ($regionMap[$destination_filter] as $city) {
                $regionConditions[] = "destinations LIKE ?";
                $params[] = "%$city%";
            }
            if (!empty($regionConditions)) {
                $query .= " AND (" . implode(" OR ", $regionConditions) . ")";
            }
        } else {
            $query .= " AND destinations LIKE ?";
            $params[] = "%$destination_filter%";
        }
    }
    
    // Category filter (only if column exists)
    if ($category_filter && $hasCategory) {
        $query .= " AND category = ?";
        $params[] = $category_filter;
    }
    
    // Search filter (only use columns that exist)
    if ($search) {
        $searchConditions = [];
        $searchParam = "%$search%";
        
        $searchConditions[] = "$nameField LIKE ?";
        $params[] = $searchParam;
        
        if ($hasShortDesc) {
            $searchConditions[] = "short_desc LIKE ?";
            $params[] = $searchParam;
        }
        if ($hasDescription) {
            $searchConditions[] = "description LIKE ?";
            $params[] = $searchParam;
        }
        if ($hasDestinations) {
            $searchConditions[] = "destinations LIKE ?";
            $params[] = $searchParam;
        }
        if ($hasHighlights) {
            $searchConditions[] = "highlights LIKE ?";
            $params[] = $searchParam;
        }
        
        if (!empty($searchConditions)) {
            $query .= " AND (" . implode(" OR ", $searchConditions) . ")";
        }
    }
    
    // Order by featured and bestseller first, then by price (only if columns exist)
    $orderBy = [];
    if ($hasIsFeatured) {
        $orderBy[] = "is_featured DESC";
    }
    if ($hasIsBestseller) {
        $orderBy[] = "is_bestseller DESC";
    }
    $orderBy[] = "price ASC";
    
    if (!empty($orderBy)) {
        $query .= " ORDER BY " . implode(", ", $orderBy);
    } else {
        $query .= " ORDER BY price ASC";
    }
    
    $stmt = $pdo->prepare($query);
    $stmt->execute($params);
    $tours = $stmt->fetchAll();
    
    // Remove duplicates by tour ID (keep first occurrence)
    $seenIds = [];
    $uniqueTours = [];
    foreach ($tours as $tour) {
        $tourId = $tour[$idField] ?? null;
        if ($tourId && !isset($seenIds[$tourId])) {
            $seenIds[$tourId] = true;
            $uniqueTours[] = $tour;
        }
    }
    $tours = $uniqueTours;
    
    // Normalize field names for compatibility
    foreach ($tours as &$tour) {
        if (!$useNewSchema) {
            $tour['tour_name'] = $tour['title'] ?? '';
            $tour['tour_id'] = $tour['id'] ?? 0;
            if ($hasDurationDays) {
                $tour['duration_nights'] = isset($tour['duration_days']) ? max(0, $tour['duration_days'] - 1) : 0;
            } else {
                $tour['duration_days'] = 0;
                $tour['duration_nights'] = 0;
            }
            $tour['rating'] = $hasRating ? ($tour['rating'] ?? 4.5) : 4.5;
            $tour['reviews_count'] = $hasReviewsCount ? ($tour['reviews_count'] ?? 0) : 0;
            $tour['destinations'] = $tour['location'] ?? $tour['destinations'] ?? '';
            $tour['highlights'] = $hasHighlights ? ($tour['highlights'] ?? '') : '';
            $tour['featured_image'] = $tour['image_url'] ?? $tour['featured_image'] ?? '';
            $tour['is_featured'] = $hasIsFeatured ? ($tour['is_featured'] ?? false) : false;
            $tour['is_bestseller'] = $hasIsBestseller ? ($tour['is_bestseller'] ?? false) : false;
            $tour['category'] = $hasCategory ? ($tour['category'] ?? '') : '';
        } else {
            // Ensure all expected fields exist even in new schema
            if (!$hasDurationDays) {
                $tour['duration_days'] = 0;
                $tour['duration_nights'] = 0;
            } elseif (!isset($tour['duration_nights'])) {
                $tour['duration_nights'] = isset($tour['duration_days']) ? max(0, $tour['duration_days'] - 1) : 0;
            }
            if (!$hasRating) $tour['rating'] = 4.5;
            if (!$hasReviewsCount) $tour['reviews_count'] = 0;
            if (!$hasDestinations) $tour['destinations'] = '';
            if (!$hasHighlights) $tour['highlights'] = '';
            if (!$hasFeaturedImage && !$hasImageUrl) $tour['featured_image'] = '';
            if (!$hasIsFeatured) $tour['is_featured'] = false;
            if (!$hasIsBestseller) $tour['is_bestseller'] = false;
            if (!$hasCategory) $tour['category'] = '';
        }
    }
    
    // Get unique categories and destinations for filters (only if columns exist)
    $categories = [];
    if ($hasCategory) {
        try {
            $cat_stmt = $pdo->query("SELECT DISTINCT category FROM tours WHERE category IS NOT NULL AND category != '' ORDER BY category");
            $categories = $cat_stmt->fetchAll(PDO::FETCH_COLUMN);
        } catch (Exception $e) {
            $categories = [];
        }
    }
    
    $destinations = [];
    if ($hasDestinations) {
        try {
            $dest_stmt = $pdo->query("SELECT DISTINCT destinations FROM tours WHERE destinations IS NOT NULL AND destinations != ''");
            $all_destinations = $dest_stmt->fetchAll(PDO::FETCH_COLUMN);
            foreach ($all_destinations as $dest) {
                $parts = explode(',', $dest);
                foreach ($parts as $part) {
                    $part = trim($part);
                    if ($part && !in_array($part, $destinations)) {
                        $destinations[] = $part;
                    }
                }
            }
            sort($destinations);
        } catch (Exception $e) {
            $destinations = [];
        }
    }
    
} catch (Exception $e) {
    $tours = [];
    $error = $e->getMessage();
    $categories = [];
    $destinations = [];
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Tour Packages - TravelVerse</title>
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.0/font/bootstrap-icons.css">
    <link rel="stylesheet" href="../css/style.css">
    <style>
        :root {
            --primary-orange: #f97316;
            --primary-blue: #3b82f6;
        }
        
        .hero-section {
            background: linear-gradient(135deg, var(--primary-orange) 0%, var(--primary-blue) 100%);
            padding: 100px 0 60px;
            color: white;
            text-align: center;
        }
        
        .tour-card {
            border-radius: 20px;
            overflow: hidden;
            box-shadow: 0 5px 20px rgba(0,0,0,0.1);
            transition: all 0.3s ease;
            height: 100%;
            background: white;
            position: relative;
        }
        
        .tour-card:hover {
            transform: translateY(-10px);
            box-shadow: 0 15px 40px rgba(0,0,0,0.2);
        }
        
        .tour-image {
            height: 280px;
            background-size: cover;
            background-position: center;
            position: relative;
        }
        
        .tour-badge {
            position: absolute;
            top: 15px;
            left: 15px;
            padding: 8px 16px;
            border-radius: 20px;
            font-size: 0.75rem;
            font-weight: 700;
            text-transform: uppercase;
            letter-spacing: 0.5px;
            z-index: 2;
        }
        
        .badge-bestseller {
            background: linear-gradient(135deg, #fbbf24, #f59e0b);
            color: white;
        }
        
        .badge-popular {
            background: linear-gradient(135deg, var(--primary-blue), #2563eb);
            color: white;
        }
        
        .badge-featured {
            background: linear-gradient(135deg, var(--primary-orange), #ea580c);
            color: white;
        }
        
        .duration-badge {
            position: absolute;
            top: 15px;
            right: 15px;
            background: rgba(0,0,0,0.7);
            backdrop-filter: blur(10px);
            color: white;
            padding: 8px 16px;
            border-radius: 20px;
            font-size: 0.875rem;
            font-weight: 600;
        }
        
        .price-tag {
            font-size: 32px;
            font-weight: 800;
            background: linear-gradient(135deg, var(--primary-orange), var(--primary-blue));
            -webkit-background-clip: text;
            -webkit-text-fill-color: transparent;
            margin: 15px 0 5px;
        }
        
        .price-label {
            font-size: 0.875rem;
            color: #6b7280;
        }
        
        .rating-stars {
            color: #fbbf24;
            font-size: 0.875rem;
        }
        
        .highlights-list {
            list-style: none;
            padding: 0;
            margin: 15px 0;
        }
        
        .highlights-list li {
            padding: 5px 0;
            font-size: 0.875rem;
            color: #4b5563;
        }
        
        .highlights-list li:before {
            content: "✓ ";
            color: #10b981;
            font-weight: bold;
            margin-right: 5px;
        }
        
        .filter-section {
            background: #f8f9fa;
            padding: 30px;
            border-radius: 15px;
            margin-bottom: 30px;
        }
        
        .filter-title {
            font-weight: 700;
            color: #1f2937;
            margin-bottom: 15px;
            font-size: 0.875rem;
            text-transform: uppercase;
            letter-spacing: 0.5px;
        }
        
        .price-range-slider {
            margin: 15px 0;
        }
        
        .price-display {
            display: flex;
            justify-content: space-between;
            margin-top: 10px;
            font-size: 0.875rem;
            color: #6b7280;
        }
        
        .btn-view-details {
            background: linear-gradient(135deg, var(--primary-orange), var(--primary-blue));
            border: none;
            color: white;
            padding: 12px 30px;
            border-radius: 25px;
            font-weight: 600;
            transition: all 0.3s ease;
        }
        
        .btn-view-details:hover {
            transform: scale(1.05);
            box-shadow: 0 5px 15px rgba(249, 115, 22, 0.4);
            color: white;
        }
        
        .category-badge {
            display: inline-block;
            padding: 4px 12px;
            border-radius: 12px;
            font-size: 0.75rem;
            font-weight: 600;
            text-transform: capitalize;
            margin-bottom: 8px;
        }
        
        .category-Heritage { background: #dbeafe; color: #1e40af; }
        .category-Nature { background: #d1fae5; color: #065f46; }
        .category-Beach { background: #fef3c7; color: #92400e; }
        .category-Adventure { background: #fce7f3; color: #9f1239; }
        
        @media (max-width: 768px) {
            .hero-section {
                padding: 60px 0 40px;
            }
            
            .tour-card {
                margin-bottom: 20px;
            }
        }
    </style>
</head>
<body>
    <?php include __DIR__ . '/../includes/header.php'; ?>

    <!-- Hero Section -->
    <section class="hero-section">
        <div class="container">
            <h1 class="display-3 fw-bold mb-3">Discover Amazing Tour Packages</h1>
            <p class="lead fs-4 mb-4">Explore India's most beautiful destinations with our curated tour packages</p>
            
            <!-- Search Bar -->
            <div class="row justify-content-center">
                <div class="col-md-8">
                    <form method="GET" action="" class="input-group input-group-lg">
                        <input type="text" 
                               class="form-control" 
                               placeholder="Search tours by name, destination, or highlights..." 
                               name="search"
                               value="<?php echo htmlspecialchars($search); ?>">
                        <button class="btn btn-light" type="button" data-bs-toggle="collapse" data-bs-target="#filtersCollapse">
                            <i class="bi bi-funnel"></i> Filters
                        </button>
                        <button class="btn btn-light" type="submit">
                            <i class="bi bi-search"></i> Search
                        </button>
                    </form>
                </div>
            </div>
        </div>
    </section>

    <main class="container my-5">
        <!-- Filters Section -->
        <div class="collapse" id="filtersCollapse">
            <div class="filter-section">
                <form method="GET" action="" id="filterForm">
                    <?php if ($search): ?>
                        <input type="hidden" name="search" value="<?php echo htmlspecialchars($search); ?>">
                    <?php endif; ?>
                    <div class="row g-4">
                        <div class="col-md-3">
                            <label class="filter-title">Duration</label>
                            <select name="duration" class="form-select" onchange="document.getElementById('filterForm').submit()">
                                <option value="">All Durations</option>
                                <option value="3-5" <?php echo $duration_filter == '3-5' ? 'selected' : ''; ?>>3-5 Days</option>
                                <option value="5-7" <?php echo $duration_filter == '5-7' ? 'selected' : ''; ?>>5-7 Days</option>
                                <option value="7+" <?php echo $duration_filter == '7+' ? 'selected' : ''; ?>>7+ Days</option>
                            </select>
                        </div>
                        
                        <div class="col-md-3">
                            <label class="filter-title">Price Range</label>
                            <div class="price-range-slider">
                                <div class="row g-2">
                                    <div class="col-6">
                                        <input type="number" name="price_min" class="form-control" placeholder="Min" value="<?php echo $price_min; ?>" min="0">
                                    </div>
                                    <div class="col-6">
                                        <input type="number" name="price_max" class="form-control" placeholder="Max" value="<?php echo $price_max; ?>" min="0">
                                    </div>
                                </div>
                            </div>
                        </div>
                        
                        <div class="col-md-3">
                            <label class="filter-title">Destination</label>
                            <select name="destination" class="form-select" onchange="document.getElementById('filterForm').submit()">
                                <option value="">All Destinations</option>
                                <optgroup label="Regions">
                                    <option value="North India" <?php echo $destination_filter == 'North India' ? 'selected' : ''; ?>>North India</option>
                                    <option value="South India" <?php echo $destination_filter == 'South India' ? 'selected' : ''; ?>>South India</option>
                                    <option value="East India" <?php echo $destination_filter == 'East India' ? 'selected' : ''; ?>>East India</option>
                                    <option value="West India" <?php echo $destination_filter == 'West India' ? 'selected' : ''; ?>>West India</option>
                                </optgroup>
                                <?php if (!empty($destinations)): ?>
                                <optgroup label="Cities">
                                    <?php foreach ($destinations as $dest): ?>
                                        <option value="<?php echo htmlspecialchars($dest); ?>" <?php echo $destination_filter == $dest ? 'selected' : ''; ?>>
                                            <?php echo htmlspecialchars($dest); ?>
                                        </option>
                                    <?php endforeach; ?>
                                </optgroup>
                                <?php endif; ?>
                            </select>
                        </div>
                        
                        <div class="col-md-3">
                            <label class="filter-title">Tour Type</label>
                            <select name="category" class="form-select" onchange="document.getElementById('filterForm').submit()">
                                <option value="">All Types</option>
                                <?php foreach ($categories as $cat): ?>
                                    <option value="<?php echo htmlspecialchars($cat); ?>" <?php echo $category_filter == $cat ? 'selected' : ''; ?>>
                                        <?php echo ucfirst(htmlspecialchars($cat)); ?>
                                    </option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                    </div>
                    <div class="mt-3 text-end">
                        <button type="submit" class="btn btn-primary">Apply Filters</button>
                        <a href="tours.php" class="btn btn-outline-secondary">Clear All</a>
                    </div>
                </form>
            </div>
        </div>

        <!-- Tours Meta -->
        <div class="d-flex justify-content-between align-items-center mb-4">
            <div>
                <h4 class="mb-0">Showing <?php echo count($tours); ?> tour<?php echo count($tours) != 1 ? 's' : ''; ?></h4>
                <small class="text-muted">Explore our handpicked tour packages across India</small>
            </div>
        </div>

        <!-- Tours Grid -->
        <?php if (isset($error)): ?>
            <div class="alert alert-danger">
                <strong>Error:</strong> <?php echo htmlspecialchars($error); ?>
            </div>
        <?php endif; ?>

        <?php if (empty($tours)): ?>
            <div class="alert alert-info text-center py-5">
                <i class="bi bi-info-circle fs-1 d-block mb-3"></i>
                <h4>No tours found</h4>
                <p>Try adjusting your filters or <a href="?">clear all filters</a>.</p>
            </div>
        <?php else: ?>
            <div class="row g-4">
                <?php foreach ($tours as $tour): ?>
                    <div class="col-md-6 col-lg-4">
                        <div class="tour-card">
                            <div class="tour-image" style="background-image: url('<?php echo htmlspecialchars($tour['featured_image'] ?: 'https://images.unsplash.com/photo-1559827260-dc66d52bef19?w=800&h=600&fit=crop'); ?>');">
                                <?php if ($tour['is_bestseller']): ?>
                                    <span class="tour-badge badge-bestseller">Bestseller</span>
                                <?php elseif ($tour['is_featured']): ?>
                                    <span class="tour-badge badge-featured">Featured</span>
                                <?php elseif (($tour['rating'] ?? 0) >= 4.5 && ($tour['reviews_count'] ?? 0) >= 100): ?>
                                    <span class="tour-badge badge-popular">Popular</span>
                                <?php endif; ?>
                                
                                <div class="duration-badge">
                                    <i class="bi bi-calendar-check"></i> <?php echo $tour['duration_days']; ?>D / <?php echo $tour['duration_nights']; ?>N
                                </div>
                            </div>
                            
                            <div class="card-body p-4">
                                <?php if ($tour['category']): ?>
                                    <span class="category-badge category-<?php echo htmlspecialchars($tour['category']); ?>">
                                        <?php echo ucfirst(htmlspecialchars($tour['category'])); ?>
                                    </span>
                                <?php endif; ?>
                                
                                <h5 class="card-title mb-2 fw-bold"><?php echo htmlspecialchars($tour['tour_name']); ?></h5>
                                <p class="text-muted small mb-3"><?php echo htmlspecialchars($tour['short_desc'] ?: substr($tour['description'] ?: '', 0, 100) . '...'); ?></p>
                                
                                <div class="price-tag">
                                    ₹<?php echo number_format($tour['price']); ?>
                                </div>
                                <p class="price-label mb-3">per person</p>
                                
                                <div class="mb-3">
                                    <div class="rating-stars mb-1">
                                        <?php 
                                        $rating = $tour['rating'] ?? 4.5;
                                        $fullStars = floor($rating);
                                        $hasHalfStar = ($rating - $fullStars) >= 0.5;
                                        for ($i = 0; $i < $fullStars; $i++) echo '<i class="bi bi-star-fill"></i> ';
                                        if ($hasHalfStar) echo '<i class="bi bi-star-half"></i> ';
                                        for ($i = $fullStars + ($hasHalfStar ? 1 : 0); $i < 5; $i++) echo '<i class="bi bi-star"></i> ';
                                        ?>
                                        <span class="text-dark ms-1"><?php echo number_format($rating, 1); ?></span>
                                        <span class="text-muted">(<?php echo $tour['reviews_count'] ?? 0; ?> reviews)</span>
                                    </div>
                                </div>
                                
                                <?php if ($tour['highlights']): ?>
                                    <ul class="highlights-list">
                                        <?php 
                                        $highlights = explode(',', $tour['highlights']);
                                        foreach (array_slice($highlights, 0, 3) as $highlight): 
                                        ?>
                                            <li><?php echo htmlspecialchars(trim($highlight)); ?></li>
                                        <?php endforeach; ?>
                                    </ul>
                                <?php endif; ?>
                                
                                <div class="mt-3 pt-3 border-top">
                                    <a href="tour-detail.php?id=<?php echo $tour['tour_id']; ?>" 
                                       class="btn btn-view-details w-100">
                                        View Details <i class="bi bi-arrow-right ms-1"></i>
                                    </a>
                                </div>
                            </div>
                        </div>
                    </div>
                <?php endforeach; ?>
            </div>
        <?php endif; ?>
    </main>

    <?php include __DIR__ . '/../includes/footer.php'; ?>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>
