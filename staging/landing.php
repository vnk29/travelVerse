<?php
require_once __DIR__ . '/config.php';
require_once __DIR__ . '/functions.php';
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="description" content="TravelVerse - Discover extraordinary travel adventures and book your next journey with confidence">
    <meta name="theme-color" content="#667eea">
    <title>TravelVerse - Explore Your Next Adventure</title>
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css">
    <link rel="stylesheet" href="css/style.css">
</head>
<body>
    <?php include __DIR__ . '/includes/header.php'; ?>

    <?php include __DIR__ . '/includes/hero.php'; ?>

    <!-- Featured Tours Section -->
    <section class="py-5 bg-light">
        <div class="container">
            <div class="text-center mb-5">
                <h2 class="h1 mb-3">Featured Tours</h2>
                <p class="text-muted fs-5">Discover our most popular and highly-rated travel experiences</p>
            </div>

            <div class="row g-4">
                <?php
                    try {
                        $pdo = get_db_connection();
                        $stmt = $pdo->query('SELECT id, title, short_desc, price, category FROM tours LIMIT 6');
                        $tours = $stmt->fetchAll();
                        
                        if (empty($tours)) {
                            echo '<div class="col-12"><div class="alert alert-info">No tours available at this time.</div></div>';
                        } else {
                            foreach ($tours as $tour):
                ?>
                <div class="col-md-6 col-lg-4">
                    <div class="card tour-card h-100">
                        <div class="tour-image" style="background-image:url('https://picsum.photos/400/250?random=<?php echo htmlspecialchars($tour['id']); ?>')">
                            <span class="tour-badge"><?php echo htmlspecialchars($tour['category'] ?? 'Adventure'); ?></span>
                        </div>
                        <div class="card-body d-flex flex-column">
                            <h5 class="card-title"><?php echo htmlspecialchars($tour['title']); ?></h5>
                            <p class="card-text text-muted flex-grow-1"><?php echo htmlspecialchars(substr($tour['short_desc'], 0, 80)) . '...'; ?></p>
                            <div class="d-flex justify-content-between align-items-center mt-3">
                                <span class="text-success fw-bold">$<?php echo number_format($tour['price'], 2); ?></span>
                                <a href="tours/tour-details.php?id=<?php echo htmlspecialchars($tour['id']); ?>" class="btn btn-sm btn-primary">
                                    <i class="bi bi-arrow-right" aria-hidden="true"></i> View
                                </a>
                            </div>
                        </div>
                    </div>
                </div>
                <?php
                            endforeach;
                        }
                    } catch (Exception $e) {
                        echo '<div class="col-12"><div class="alert alert-danger">Error loading tours: ' . htmlspecialchars($e->getMessage()) . '</div></div>';
                    }
                ?>
            </div>

            <div class="text-center mt-5">
                <a href="tours/tour-listing.php" class="btn btn-primary btn-lg">
                    <i class="bi bi-compass" aria-hidden="true"></i> Explore All Tours
                </a>
            </div>
        </div>
    </section>

    <!-- Why Choose TravelVerse Section -->
    <section class="py-5">
        <div class="container">
            <div class="text-center mb-5">
                <h2 class="h1 mb-3">Why Choose TravelVerse?</h2>
                <p class="text-muted fs-5">Your trusted partner for unforgettable travel experiences</p>
            </div>

            <div class="row g-4">
                <div class="col-md-4">
                    <div class="card text-center h-100 border-0 shadow-sm">
                        <div class="card-body">
                            <div style="font-size:48px;margin-bottom:16px;color:#667eea">
                                <i class="bi bi-globe-americas"></i>
                            </div>
                            <h5 class="card-title">Worldwide Destinations</h5>
                            <p class="card-text text-muted">Explore over 500+ destinations across all continents with curated experiences</p>
                        </div>
                    </div>
                </div>
                <div class="col-md-4">
                    <div class="card text-center h-100 border-0 shadow-sm">
                        <div class="card-body">
                            <div style="font-size:48px;margin-bottom:16px;color:#764ba2">
                                <i class="bi bi-shield-check"></i>
                            </div>
                            <h5 class="card-title">Secure & Safe</h5>
                            <p class="card-text text-muted">24/7 support and verified partners ensure your safety and peace of mind</p>
                        </div>
                    </div>
                </div>
                <div class="col-md-4">
                    <div class="card text-center h-100 border-0 shadow-sm">
                        <div class="card-body">
                            <div style="font-size:48px;margin-bottom:16px;color:#f093fb">
                                <i class="bi bi-percent"></i>
                            </div>
                            <h5 class="card-title">Best Prices</h5>
                            <p class="card-text text-muted">Competitive rates with flexible payment options and exclusive member discounts</p>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </section>

    <!-- Newsletter CTA Section -->
    <section class="newsletter py-5">
        <div class="container">
            <div class="row align-items-center">
                <div class="col-md-6 mb-4 mb-md-0">
                    <h3 class="h2 mb-2">Stay Updated</h3>
                    <p class="text-muted mb-0">Get exclusive travel tips, early-bird discounts, and insider stories delivered to your inbox</p>
                </div>
                <div class="col-md-6">
                    <form class="d-flex gap-2">
                        <input 
                            type="email" 
                            class="form-control form-control-lg" 
                            placeholder="Enter your email" 
                            required 
                            aria-label="Email address"
                        >
                        <button class="btn btn-primary btn-lg" type="submit">
                            <i class="bi bi-send" aria-hidden="true"></i>
                        </button>
                    </form>
                </div>
            </div>
        </div>
    </section>

    <?php include __DIR__ . '/includes/footer.php'; ?>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
    <script src="js/script.js"></script>
    <script src="js/hero.js"></script>
</body>
</html>
