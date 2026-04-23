<?php
require_once __DIR__ . '/../functions.php';
$id = isset($_GET['id']) ? (int)$_GET['id'] : 0;

try {
    $pdo = get_db_connection();
    
    // Get tour details - check if using new schema (tour_id) or old schema (id)
    $columns = [];
    $stmt = $pdo->query("SHOW COLUMNS FROM tours");
    $columns = $stmt->fetchAll(PDO::FETCH_COLUMN);
    $useNewSchema = in_array('tour_id', $columns);
    
    $idField = $useNewSchema ? 'tour_id' : 'id';
    $stmt = $pdo->prepare("SELECT * FROM tours WHERE $idField = ?");
    $stmt->execute([$id]);
    $tour = $stmt->fetch();
    
    if ($tour) {
        $tourId = $tour[$useNewSchema ? 'tour_id' : 'id'];
        
        // Normalize field names for compatibility
        if (!$useNewSchema) {
            $tour['tour_name'] = $tour['title'] ?? '';
            $tour['tour_id'] = $tour['id'];
            $tour['duration_nights'] = isset($tour['duration_days']) ? max(0, $tour['duration_days'] - 1) : 0;
            $tour['rating'] = $tour['rating'] ?? 4.5;
            $tour['reviews_count'] = $tour['reviews_count'] ?? 0;
            $tour['destinations'] = $tour['location'] ?? $tour['destinations'] ?? '';
            $tour['highlights'] = $tour['highlights'] ?? '';
            $tour['max_guests'] = $tour['max_guests'] ?? 50;
        }
        
        // Get tour images
        if ($useNewSchema) {
            $stmt = $pdo->prepare('SELECT * FROM tour_images WHERE tour_id = ? ORDER BY is_featured DESC, display_order ASC');
            $stmt->execute([$tourId]);
            $tour['images'] = $stmt->fetchAll();
            
            // Get itinerary
            $stmt = $pdo->prepare('SELECT * FROM tour_itinerary WHERE tour_id = ? ORDER BY day_number ASC');
            $stmt->execute([$tourId]);
            $tour['itinerary'] = $stmt->fetchAll();
            
            // Get inclusions
            $stmt = $pdo->prepare('SELECT * FROM tour_inclusions WHERE tour_id = ? ORDER BY type, display_order ASC');
            $stmt->execute([$tourId]);
            $inclusions = $stmt->fetchAll();
            $tour['inclusions'] = array_filter($inclusions, fn($i) => $i['type'] === 'inclusion');
            $tour['exclusions'] = array_filter($inclusions, fn($i) => $i['type'] === 'exclusion');
        } else {
            // For old schema, try to parse JSON fields if they exist
            $parsedImages = [];
            if (isset($tour['images']) && !empty($tour['images']) && is_string($tour['images'])) {
                $decoded = json_decode($tour['images'], true);
                if (is_array($decoded)) {
                    $parsedImages = array_map(function($img) {
                        return ['image_url' => is_string($img) ? $img : ($img['url'] ?? ''), 'image_caption' => ''];
                    }, $decoded);
                }
            }
            if (empty($parsedImages) && !empty($tour['image_url'])) {
                $parsedImages = [['image_url' => $tour['image_url'], 'image_caption' => '']];
            }
            $tour['images'] = $parsedImages;
            
            $tour['itinerary'] = [];
            if (!empty($tour['day_itinerary']) && is_string($tour['day_itinerary'])) {
                $decoded = json_decode($tour['day_itinerary'], true);
                if (is_array($decoded)) {
                    $tour['itinerary'] = array_map(function($day, $index) {
                        return [
                            'day_number' => $day['day'] ?? ($index + 1),
                            'day_title' => $day['title'] ?? 'Day ' . ($index + 1),
                            'morning_activity' => $day['activities'] ?? '',
                            'afternoon_activity' => '',
                            'evening_activity' => '',
                            'meals' => $day['meals'] ?? '',
                            'accommodation' => $day['accommodation'] ?? '',
                            'travel_distance' => '',
                            'images' => ''
                        ];
                    }, $decoded, array_keys($decoded));
                }
            }
            
            // Parse includes/excludes
            $tour['inclusions'] = [];
            $tour['exclusions'] = [];
            if (!empty($tour['includes'])) {
                $includes = is_string($tour['includes']) ? explode(',', $tour['includes']) : [];
                $tour['inclusions'] = array_map(function($item) {
                    return ['item' => trim($item)];
                }, $includes);
            }
            if (!empty($tour['excludes'])) {
                $excludes = is_string($tour['excludes']) ? explode(',', $tour['excludes']) : [];
                $tour['exclusions'] = array_map(function($item) {
                    return ['item' => trim($item)];
                }, $excludes);
            }
        }
        
        // Set tour_id for booking
        $tour['tour_id'] = $tourId;
    }
} catch (Exception $e) {
    $tour = null;
    $error = $e->getMessage();
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title><?php echo $tour ? htmlspecialchars($tour['tour_name']) : 'Tour Details'; ?> - TravelVerse</title>
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.0/font/bootstrap-icons.css">
    <link rel="stylesheet" href="../css/style.css">
    <style>
        :root {
            --primary-orange: #f97316;
            --primary-blue: #3b82f6;
        }
        
        .hero-carousel {
            height: 70vh;
            min-height: 500px;
            position: relative;
            overflow: hidden;
        }
        
        .carousel-item img {
            width: 100%;
            height: 100%;
            object-fit: cover;
        }
        
        .hero-overlay {
            position: absolute;
            bottom: 0;
            left: 0;
            right: 0;
            background: linear-gradient(to top, rgba(0,0,0,0.8), transparent);
            padding: 60px 0 30px;
            color: white;
            z-index: 10;
        }
        
        .itinerary-timeline {
            position: relative;
            padding: 20px 0;
        }
        
        .timeline-line {
            position: absolute;
            left: 30px;
            top: 0;
            bottom: 0;
            width: 3px;
            background: linear-gradient(180deg, var(--primary-orange), var(--primary-blue));
        }
        
        .day-card {
            background: white;
            border-radius: 15px;
            padding: 25px;
            margin-bottom: 30px;
            box-shadow: 0 5px 20px rgba(0,0,0,0.1);
            position: relative;
            margin-left: 60px;
            transition: all 0.3s ease;
            cursor: pointer;
        }
        
        .day-card:hover {
            transform: translateX(10px);
            box-shadow: 0 10px 30px rgba(0,0,0,0.15);
        }
        
        .day-card-header {
            display: flex;
            justify-content: space-between;
            align-items: center;
            margin-bottom: 15px;
        }
        
        .day-content {
            max-height: 0;
            overflow: hidden;
            transition: max-height 0.3s ease;
        }
        
        .day-card.expanded .day-content {
            max-height: 2000px;
        }
        
        .day-toggle {
            font-size: 1.5rem;
            color: var(--primary-orange);
            transition: transform 0.3s ease;
        }
        
        .day-card.expanded .day-toggle {
            transform: rotate(180deg);
        }
        
        .day-number {
            position: absolute;
            left: -45px;
            top: 25px;
            width: 60px;
            height: 60px;
            border-radius: 50%;
            background: linear-gradient(135deg, var(--primary-orange), var(--primary-blue));
            color: white;
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 24px;
            font-weight: bold;
            box-shadow: 0 5px 15px rgba(249, 115, 22, 0.4);
        }
        
        .day-images {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(200px, 1fr));
            gap: 10px;
            margin-top: 15px;
        }
        
        .day-images img {
            width: 100%;
            height: 150px;
            object-fit: cover;
            border-radius: 10px;
            cursor: pointer;
            transition: transform 0.3s ease;
        }
        
        .day-images img:hover {
            transform: scale(1.05);
        }
        
        .gallery-item:hover .gallery-overlay {
            opacity: 1;
        }
        
        .gallery-item:hover img {
            transform: scale(1.1);
        }
        
        .review-item {
            padding: 15px;
            background: #f8f9fa;
            border-radius: 10px;
        }
        
        .activity-section {
            margin: 15px 0;
            padding: 15px;
            background: #f8f9fa;
            border-radius: 10px;
            border-left: 4px solid var(--primary-orange);
        }
        
        .booking-card {
            background: white;
            border-radius: 20px;
            padding: 30px;
            box-shadow: 0 10px 40px rgba(0,0,0,0.15);
            position: sticky;
            top: 100px;
        }
        
        .price-display {
            font-size: 48px;
            font-weight: 800;
            background: linear-gradient(135deg, var(--primary-orange), var(--primary-blue));
            -webkit-background-clip: text;
            -webkit-text-fill-color: transparent;
        }
        
        .inclusion-item {
            padding: 10px;
            margin: 5px 0;
            border-radius: 8px;
            display: flex;
            align-items: center;
        }
        
        .inclusion-item.included {
            background: #d1fae5;
            color: #065f46;
        }
        
        .inclusion-item.excluded {
            background: #fee2e2;
            color: #991b1b;
        }
        
        @media (max-width: 768px) {
            .day-card {
                margin-left: 0;
                padding-left: 70px;
            }
            .day-number {
                left: 10px;
            }
            .timeline-line {
                left: 40px;
            }
        }
    </style>
</head>
<body>
    <?php include __DIR__ . '/../includes/header.php'; ?>

    <?php if ($tour): ?>
    <!-- Hero Carousel -->
    <?php if (!empty($tour['images'])): ?>
    <div id="tourCarousel" class="carousel slide hero-carousel" data-bs-ride="carousel">
        <div class="carousel-inner">
            <?php foreach ($tour['images'] as $index => $image): ?>
            <div class="carousel-item <?php echo $index === 0 ? 'active' : ''; ?>">
                <img src="<?php echo htmlspecialchars($image['image_url'] ?? $image ?? ''); ?>" alt="<?php echo htmlspecialchars($image['image_caption'] ?? ''); ?>">
            </div>
            <?php endforeach; ?>
        </div>
        <button class="carousel-control-prev" type="button" data-bs-target="#tourCarousel" data-bs-slide="prev">
            <span class="carousel-control-prev-icon"></span>
        </button>
        <button class="carousel-control-next" type="button" data-bs-target="#tourCarousel" data-bs-slide="next">
            <span class="carousel-control-next-icon"></span>
        </button>
        <div class="hero-overlay">
            <div class="container">
                <h1 class="display-4 fw-bold mb-2"><?php echo htmlspecialchars($tour['tour_name'] ?? 'Tour'); ?></h1>
                <p class="lead mb-3"><?php echo htmlspecialchars($tour['short_desc'] ?? ''); ?></p>
                <div class="d-flex gap-4 align-items-center flex-wrap mb-3">
                    <span><i class="bi bi-calendar-check"></i> <?php echo $tour['duration_days'] ?? 0; ?> Days / <?php echo $tour['duration_nights'] ?? 0; ?> Nights</span>
                    <span><i class="bi bi-star-fill text-warning"></i> <?php echo number_format($tour['rating'] ?? 0, 1); ?> (<?php echo $tour['reviews_count'] ?? 0; ?> reviews)</span>
                    <span><i class="bi bi-geo-alt"></i> <?php echo htmlspecialchars($tour['destinations'] ?? ''); ?></span>
                    <?php if (!empty($tour['best_season'])): ?>
                    <span><i class="bi bi-calendar3"></i> Best: <?php echo htmlspecialchars($tour['best_season']); ?></span>
                    <?php endif; ?>
                </div>
                <div class="d-flex gap-3 align-items-center">
                    <div class="price-display" style="font-size: 36px; margin: 0;">
                        ₹<?php echo number_format($tour['price'] ?? 0); ?>
                        <small style="font-size: 18px; display: block;">per person</small>
                    </div>
                    <a href="#booking-section" class="btn btn-light btn-lg px-4" style="font-weight: 600;">
                        <i class="bi bi-calendar-check me-2"></i>Book Now
                    </a>
                    <div class="d-flex gap-2">
                        <a href="https://wa.me/?text=<?php echo urlencode($tour['tour_name'] . ' - ' . $_SERVER['HTTP_HOST'] . $_SERVER['REQUEST_URI']); ?>" 
                           target="_blank" 
                           class="btn btn-success btn-sm">
                            <i class="bi bi-whatsapp"></i>
                        </a>
                        <a href="https://www.facebook.com/sharer/sharer.php?u=<?php echo urlencode('http://' . $_SERVER['HTTP_HOST'] . $_SERVER['REQUEST_URI']); ?>" 
                           target="_blank" 
                           class="btn btn-primary btn-sm">
                            <i class="bi bi-facebook"></i>
                        </a>
                        <a href="https://twitter.com/intent/tweet?text=<?php echo urlencode($tour['tour_name']); ?>&url=<?php echo urlencode('http://' . $_SERVER['HTTP_HOST'] . $_SERVER['REQUEST_URI']); ?>" 
                           target="_blank" 
                           class="btn btn-info btn-sm">
                            <i class="bi bi-twitter"></i>
                        </a>
                    </div>
                </div>
            </div>
        </div>
    </div>
    <?php endif; ?>

    <main class="container my-5">
        <div class="row">
            <div class="col-lg-8">
                <!-- Tour Overview -->
                <div class="card mb-4">
                    <div class="card-body p-4">
                        <h2 class="mb-4">Tour Overview</h2>
                        <div class="description-text" style="line-height: 1.8; font-size: 16px;">
                            <?php echo nl2br(htmlspecialchars($tour['description'] ?? 'No description available.')); ?>
                        </div>
                    </div>
                </div>

                <!-- Highlights -->
                <?php if ($tour['highlights']): ?>
                <div class="card mb-4">
                    <div class="card-body p-4">
                        <h3 class="mb-4">Key Highlights</h3>
                        <div class="row">
                            <?php 
                            $highlights = explode(',', $tour['highlights']);
                            foreach ($highlights as $highlight): 
                            ?>
                            <div class="col-md-6 mb-3">
                                <div class="d-flex align-items-center">
                                    <i class="bi bi-check-circle-fill text-success me-2 fs-5"></i>
                                    <span><?php echo htmlspecialchars(trim($highlight)); ?></span>
                                </div>
                            </div>
                            <?php endforeach; ?>
                        </div>
                    </div>
                </div>
                <?php endif; ?>

                <!-- Day-wise Itinerary -->
                <?php if (!empty($tour['itinerary'])): ?>
                <div class="card mb-4">
                    <div class="card-body p-4">
                        <h2 class="mb-4">Detailed Itinerary</h2>
                        <div class="itinerary-timeline">
                            <div class="timeline-line"></div>
                            
                            <?php foreach ($tour['itinerary'] as $day): ?>
                            <div class="day-card" onclick="toggleDay(this)">
                                <div class="day-number"><?php echo $day['day_number']; ?></div>
                                <div class="day-card-header">
                                    <h4 class="fw-bold mb-0"><?php echo htmlspecialchars($day['day_title']); ?></h4>
                                    <i class="bi bi-chevron-down day-toggle"></i>
                                </div>
                                <div class="day-content">
                                
                                <?php if ($day['morning_activity']): ?>
                                <div class="activity-section">
                                    <h6 class="fw-bold text-primary mb-2"><i class="bi bi-sunrise"></i> Morning</h6>
                                    <p class="mb-0"><?php echo nl2br(htmlspecialchars($day['morning_activity'])); ?></p>
                                </div>
                                <?php endif; ?>
                                
                                <?php if ($day['afternoon_activity']): ?>
                                <div class="activity-section">
                                    <h6 class="fw-bold text-warning mb-2"><i class="bi bi-sun"></i> Afternoon</h6>
                                    <p class="mb-0"><?php echo nl2br(htmlspecialchars($day['afternoon_activity'])); ?></p>
                                </div>
                                <?php endif; ?>
                                
                                <?php if ($day['evening_activity']): ?>
                                <div class="activity-section">
                                    <h6 class="fw-bold text-info mb-2"><i class="bi bi-moon-stars"></i> Evening</h6>
                                    <p class="mb-0"><?php echo nl2br(htmlspecialchars($day['evening_activity'])); ?></p>
                                </div>
                                <?php endif; ?>
                                
                                <div class="row mt-3">
                                    <div class="col-md-4">
                                        <p class="mb-0"><i class="bi bi-fork-knife text-primary"></i> <strong>Meals:</strong><br><?php echo htmlspecialchars($day['meals']); ?></p>
                                    </div>
                                    <div class="col-md-4">
                                        <p class="mb-0"><i class="bi bi-house text-primary"></i> <strong>Stay:</strong><br><?php echo htmlspecialchars($day['accommodation'] ?: 'N/A'); ?></p>
                                    </div>
                                    <?php if ($day['travel_distance']): ?>
                                    <div class="col-md-4">
                                        <p class="mb-0"><i class="bi bi-signpost text-primary"></i> <strong>Distance:</strong><br><?php echo htmlspecialchars($day['travel_distance']); ?></p>
                                    </div>
                                    <?php endif; ?>
                                </div>
                                
                                <?php if ($day['images']): ?>
                                <div class="day-images">
                                    <?php 
                                    $dayImages = explode(',', $day['images']);
                                    foreach (array_slice($dayImages, 0, 3) as $imgUrl): 
                                    ?>
                                    <img src="<?php echo htmlspecialchars(trim($imgUrl)); ?>" alt="Day <?php echo $day['day_number']; ?> Image" onclick="openLightbox('<?php echo htmlspecialchars(trim($imgUrl)); ?>')">
                                    <?php endforeach; ?>
                                </div>
                                <?php endif; ?>
                                </div>
                            </div>
                            <?php endforeach; ?>
                        </div>
                    </div>
                </div>
                <?php endif; ?>

                <!-- Inclusions & Exclusions -->
                <div class="row mb-4">
                    <div class="col-md-6">
                        <div class="card">
                            <div class="card-body p-4">
                                <h4 class="text-success mb-4"><i class="bi bi-check-circle-fill"></i> What's Included</h4>
                                <?php foreach ($tour['inclusions'] as $inc): ?>
                                <div class="inclusion-item included">
                                    <i class="bi bi-check-circle-fill me-2"></i>
                                    <span><?php echo htmlspecialchars($inc['item']); ?></span>
                                </div>
                                <?php endforeach; ?>
                            </div>
                        </div>
                    </div>
                    <div class="col-md-6">
                        <div class="card">
                            <div class="card-body p-4">
                                <h4 class="text-danger mb-4"><i class="bi bi-x-circle-fill"></i> What's Not Included</h4>
                                <?php foreach ($tour['exclusions'] as $exc): ?>
                                <div class="inclusion-item excluded">
                                    <i class="bi bi-x-circle-fill me-2"></i>
                                    <span><?php echo htmlspecialchars($exc['item']); ?></span>
                                </div>
                                <?php endforeach; ?>
                            </div>
                        </div>
                    </div>
                </div>
                
                <!-- Tour Gallery -->
                <?php if (!empty($tour['images']) && count($tour['images']) > 1): ?>
                <div class="card mb-4">
                    <div class="card-body p-4">
                        <h2 class="mb-4">Tour Gallery</h2>
                        <div class="row g-3" id="tourGallery">
                            <?php foreach ($tour['images'] as $index => $image): ?>
                            <div class="col-md-4 col-sm-6">
                                <div class="gallery-item" style="position: relative; overflow: hidden; border-radius: 10px; cursor: pointer;" onclick="openLightbox('<?php echo htmlspecialchars($image['image_url'] ?? $image ?? ''); ?>')">
                                    <img src="<?php echo htmlspecialchars($image['image_url'] ?? $image ?? ''); ?>" 
                                         alt="<?php echo htmlspecialchars($image['image_caption'] ?? ''); ?>"
                                         class="img-fluid"
                                         style="width: 100%; height: 250px; object-fit: cover; transition: transform 0.3s ease;">
                                    <div class="gallery-overlay" style="position: absolute; top: 0; left: 0; right: 0; bottom: 0; background: rgba(0,0,0,0.3); opacity: 0; transition: opacity 0.3s ease; display: flex; align-items: center; justify-content: center;">
                                        <i class="bi bi-zoom-in text-white" style="font-size: 2rem;"></i>
                                    </div>
                                </div>
                            </div>
                            <?php endforeach; ?>
                        </div>
                    </div>
                </div>
                <?php endif; ?>
                
                <!-- Reviews Section -->
                <div class="card mb-4">
                    <div class="card-body p-4">
                        <h2 class="mb-4">Customer Reviews</h2>
                        <?php 
                        $sampleReviews = [
                            ['name' => 'Priya Sharma', 'rating' => 5, 'date' => '2024-01-15', 'comment' => 'Amazing experience! The tour was well-organized and the guide was very knowledgeable. Highly recommend!'],
                            ['name' => 'Rajesh Kumar', 'rating' => 5, 'date' => '2024-01-10', 'comment' => 'Best tour package I\'ve ever taken. Every detail was perfect, from accommodation to meals.'],
                            ['name' => 'Anita Patel', 'rating' => 4, 'date' => '2024-01-05', 'comment' => 'Great value for money. The itinerary was well-planned and we got to see all the highlights.'],
                            ['name' => 'Vikram Singh', 'rating' => 5, 'date' => '2023-12-28', 'comment' => 'Excellent service and beautiful destinations. The tour exceeded our expectations!'],
                        ];
                        foreach (array_slice($sampleReviews, 0, 4) as $review): 
                        ?>
                        <div class="review-item mb-4 pb-4 border-bottom">
                            <div class="d-flex justify-content-between align-items-start mb-2">
                                <div>
                                    <h6 class="fw-bold mb-1"><?php echo htmlspecialchars($review['name']); ?></h6>
                                    <div class="rating-stars">
                                        <?php for ($i = 0; $i < $review['rating']; $i++): ?>
                                            <i class="bi bi-star-fill text-warning"></i>
                                        <?php endfor; ?>
                                    </div>
                                </div>
                                <small class="text-muted"><?php echo date('M d, Y', strtotime($review['date'])); ?></small>
                            </div>
                            <p class="mb-0"><?php echo htmlspecialchars($review['comment']); ?></p>
                        </div>
                        <?php endforeach; ?>
                        
                        <?php if (is_logged_in()): ?>
                        <div class="mt-4">
                            <h5 class="mb-3">Write a Review</h5>
                            <form id="reviewForm">
                                <div class="mb-3">
                                    <label class="form-label">Rating</label>
                                    <select class="form-select" name="rating" required>
                                        <option value="5">5 - Excellent</option>
                                        <option value="4">4 - Very Good</option>
                                        <option value="3">3 - Good</option>
                                        <option value="2">2 - Fair</option>
                                        <option value="1">1 - Poor</option>
                                    </select>
                                </div>
                                <div class="mb-3">
                                    <label class="form-label">Your Review</label>
                                    <textarea class="form-control" name="comment" rows="4" required placeholder="Share your experience..."></textarea>
                                </div>
                                <button type="submit" class="btn btn-primary">Submit Review</button>
                            </form>
                        </div>
                        <?php else: ?>
                        <div class="alert alert-info">
                            <a href="../user/login.php">Login</a> to write a review
                        </div>
                        <?php endif; ?>
                    </div>
                </div>
            </div>

            <!-- Booking Sidebar -->
            <div class="col-lg-4">
                <div class="booking-card" id="booking-section">
                    <h3 class="fw-bold mb-4">Book This Tour</h3>
                    <div class="price-display text-center mb-2">
                        ₹<?php echo number_format($tour['price']); ?>
                    </div>
                    <p class="text-center text-muted mb-4">per person</p>
                    
                    <div class="mb-3">
                        <label class="form-label">Select Date</label>
                        <input type="date" class="form-control" id="tourDate" min="<?php echo date('Y-m-d'); ?>">
                    </div>
                    
                    <div class="mb-3">
                        <label class="form-label">Number of Travelers</label>
                        <select class="form-select" id="travelers">
                            <?php 
                            $maxGuests = $tour['max_guests'] ?? 50;
                            for ($i = 1; $i <= $maxGuests; $i++): 
                            ?>
                            <option value="<?php echo $i; ?>"><?php echo $i; ?> <?php echo $i == 1 ? 'Person' : 'Persons'; ?></option>
                            <?php endfor; ?>
                        </select>
                    </div>
                    
                    <div class="mb-4 p-3 bg-light rounded">
                        <div class="d-flex justify-content-between mb-2">
                            <span>Price per person:</span>
                            <strong>₹<?php echo number_format($tour['price']); ?></strong>
                        </div>
                        <div class="d-flex justify-content-between mb-2">
                            <span>Travelers:</span>
                            <span id="travelerCount">1</span>
                        </div>
                        <hr>
                        <div class="d-flex justify-content-between">
                            <strong>Total:</strong>
                            <strong class="text-primary" id="totalPrice">₹<?php echo number_format($tour['price']); ?></strong>
                        </div>
                    </div>
                    
                    <button onclick="bookTour()" class="btn btn-primary btn-lg w-100 mb-2">
                        <i class="bi bi-calendar-check me-2"></i>Book Now
                    </button>
                    <input type="hidden" id="tourId" value="<?php echo isset($tour['tour_id']) ? $tour['tour_id'] : (isset($tour['id']) ? $tour['id'] : ''); ?>">
                    <a href="tours.php" class="btn btn-outline-secondary w-100">
                        <i class="bi bi-arrow-left me-2"></i>Back to Tours
                    </a>
                    
                    <hr class="my-4">
                    
                    <div>
                        <h6 class="fw-bold mb-3"><i class="bi bi-shield-check text-success"></i> Why Book With Us?</h6>
                        <ul class="list-unstyled">
                            <li class="mb-2"><i class="bi bi-check-circle text-success me-2"></i>Best Price Guarantee</li>
                            <li class="mb-2"><i class="bi bi-check-circle text-success me-2"></i>24/7 Customer Support</li>
                            <li class="mb-2"><i class="bi bi-check-circle text-success me-2"></i>Flexible Cancellation</li>
                            <li class="mb-2"><i class="bi bi-check-circle text-success me-2"></i>Instant Confirmation</li>
                        </ul>
                    </div>
                    
                    <hr class="my-4">
                    
                    <!-- Share Buttons -->
                    <div>
                        <h6 class="fw-bold mb-3"><i class="bi bi-share"></i> Share This Tour</h6>
                        <div class="d-flex gap-2">
                            <a href="https://wa.me/?text=<?php echo urlencode($tour['tour_name'] . ' - ' . $_SERVER['HTTP_HOST'] . $_SERVER['REQUEST_URI']); ?>" 
                               target="_blank" 
                               class="btn btn-success btn-sm flex-fill">
                                <i class="bi bi-whatsapp"></i> WhatsApp
                            </a>
                            <a href="https://www.facebook.com/sharer/sharer.php?u=<?php echo urlencode('http://' . $_SERVER['HTTP_HOST'] . $_SERVER['REQUEST_URI']); ?>" 
                               target="_blank" 
                               class="btn btn-primary btn-sm flex-fill">
                                <i class="bi bi-facebook"></i> Facebook
                            </a>
                            <a href="https://twitter.com/intent/tweet?text=<?php echo urlencode($tour['tour_name']); ?>&url=<?php echo urlencode('http://' . $_SERVER['HTTP_HOST'] . $_SERVER['REQUEST_URI']); ?>" 
                               target="_blank" 
                               class="btn btn-info btn-sm flex-fill">
                                <i class="bi bi-twitter"></i> Twitter
                            </a>
                        </div>
                    </div>
                </div>
            </div>
        </div>
        
        <!-- Similar Tours -->
        <?php
        try {
            // Check if category column exists
            $hasCategory = in_array('category', $columns);
            $idField = $useNewSchema ? 'tour_id' : 'id';
            
            if ($hasCategory && !empty($tour['category'])) {
                $similarStmt = $pdo->prepare("SELECT * FROM tours WHERE category = ? AND $idField != ? ORDER BY RAND() LIMIT 3");
                $similarStmt->execute([$tour['category'], $tour['tour_id']]);
            } else {
                // If no category, just get random tours excluding current one
                $similarStmt = $pdo->prepare("SELECT * FROM tours WHERE $idField != ? ORDER BY RAND() LIMIT 3");
                $similarStmt->execute([$tour['tour_id']]);
            }
            $similarTours = $similarStmt->fetchAll();
            
            // Normalize field names
            foreach ($similarTours as &$st) {
                if (!$useNewSchema) {
                    $st['tour_name'] = $st['title'] ?? '';
                    $st['tour_id'] = $st['id'];
                    $st['featured_image'] = $st['image_url'] ?? '';
                    $st['duration_nights'] = isset($st['duration_days']) ? max(0, $st['duration_days'] - 1) : 0;
                } else {
                    if (!isset($st['duration_nights']) && isset($st['duration_days'])) {
                        $st['duration_nights'] = max(0, $st['duration_days'] - 1);
                    }
                }
            }
        } catch (Exception $e) {
            $similarTours = [];
        }
        ?>
        
        <?php if (!empty($similarTours)): ?>
        <div class="container my-5">
            <h2 class="mb-4">Similar Tours</h2>
            <div class="row g-4">
                <?php foreach ($similarTours as $stour): ?>
                <div class="col-md-4">
                    <div class="card tour-card" style="height: 100%;">
                        <div class="tour-image" style="background-image: url('<?php echo htmlspecialchars($stour['featured_image'] ?: 'https://images.unsplash.com/photo-1559827260-dc66d52bef19?w=800&h=600&fit=crop'); ?>'); height: 200px;">
                            <div class="duration-badge">
                                <i class="bi bi-calendar-check"></i> <?php echo $stour['duration_days']; ?>D / <?php echo $stour['duration_nights'] ?? ($stour['duration_days'] - 1); ?>N
                            </div>
                        </div>
                        <div class="card-body p-3">
                            <h6 class="fw-bold mb-2"><?php echo htmlspecialchars($stour['tour_name']); ?></h6>
                            <div class="price-tag" style="font-size: 24px; margin: 10px 0 5px;">
                                ₹<?php echo number_format($stour['price']); ?>
                            </div>
                            <a href="tour-detail.php?id=<?php echo $stour['tour_id']; ?>" class="btn btn-sm btn-primary w-100 mt-2">
                                View Details
                            </a>
                        </div>
                    </div>
                </div>
                <?php endforeach; ?>
            </div>
        </div>
        <?php endif; ?>
    </main>
    <?php else: ?>
    <main class="container my-5">
        <div class="alert alert-warning text-center py-5">
            <i class="bi bi-exclamation-triangle-fill fs-1 d-block mb-3"></i>
            <h4>Tour not found.</h4>
            <a href="tours.php" class="btn btn-primary">Back to Tours</a>
        </div>
    </main>
    <?php endif; ?>

    <?php include __DIR__ . '/../includes/footer.php'; ?>

    <!-- Lightbox Modal -->
    <div class="modal fade" id="imageLightbox" tabindex="-1">
        <div class="modal-dialog modal-lg modal-dialog-centered">
            <div class="modal-content bg-transparent border-0">
                <button type="button" class="btn-close btn-close-white position-absolute top-0 end-0 m-3" data-bs-dismiss="modal"></button>
                <img id="lightboxImage" src="" alt="" class="img-fluid rounded">
            </div>
        </div>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
    <script>
        const basePrice = <?php echo $tour ? $tour['price'] : 0; ?>;
        
        // Price calculator
        document.getElementById('travelers').addEventListener('change', function() {
            const count = parseInt(this.value);
            document.getElementById('travelerCount').textContent = count;
            document.getElementById('totalPrice').textContent = '₹' + (basePrice * count).toLocaleString('en-IN');
        });
        
        // Lightbox
        function openLightbox(imageUrl) {
            document.getElementById('lightboxImage').src = imageUrl;
            new bootstrap.Modal(document.getElementById('imageLightbox')).show();
        }
        
        // Book tour
        function bookTour() {
            const date = document.getElementById('tourDate').value;
            const travelers = document.getElementById('travelers').value;
            if (!date) {
                alert('Please select a date');
                return;
            }
            const tourId = document.getElementById('tourId').value;
            window.location.href = 'book-tour.php?tour_id=' + tourId + '&date=' + date + '&travelers=' + travelers;
        }
        
        // Toggle day card
        function toggleDay(card) {
            card.classList.toggle('expanded');
        }
        
        // Expand first day by default
        document.addEventListener('DOMContentLoaded', function() {
            const firstDay = document.querySelector('.day-card');
            if (firstDay) {
                firstDay.classList.add('expanded');
            }
        });
    </script>
</body>
</html>

