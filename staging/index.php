<?php
require_once __DIR__ . '/config.php';
require_once __DIR__ . '/functions.php';
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Tourism Booking System - Home</title>
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css">
    <link rel="stylesheet" href="css/style.css">
</head>
<body>
    <?php include __DIR__ . '/includes/header.php'; ?>

        <?php include __DIR__ . '/includes/hero.php'; ?>

        <main class="container my-5">
            <div class="page-section">
        <!-- Services Section with Enhanced Design -->
        <section class="services-section mb-5">
            <div class="row g-4">
                <div class="col-lg-4 col-md-6">
                    <div class="service-card premium-service-card">
                        <div class="service-icon-wrapper">
                            <i class="bi bi-compass-fill service-icon"></i>
                        </div>
                        <div class="service-content">
                            <h3 class="service-title">Book Tours</h3>
                            <p class="service-description">Explore amazing tour packages around the world with expert guides and curated experiences.</p>
                            <a href="tours/tour-listing.php" class="btn btn-primary service-btn">
                                <span>Browse Tours</span>
                                <i class="bi bi-arrow-right"></i>
                            </a>
                        </div>
                    </div>
                </div>

                <div class="col-lg-4 col-md-6">
                    <div class="service-card premium-service-card">
                        <div class="service-icon-wrapper">
                            <i class="bi bi-geo-alt-fill service-icon"></i>
                        </div>
                        <div class="service-content">
                            <h3 class="service-title">Find Places</h3>
                            <p class="service-description">Discover incredible tourist destinations and hidden gems across India with detailed information.</p>
                            <a href="places/gallery.php" class="btn btn-success service-btn">
                                <span>Explore Places</span>
                                <i class="bi bi-arrow-right"></i>
                            </a>
                        </div>
                    </div>
                </div>

                <div class="col-lg-4 col-md-6">
                    <div class="service-card premium-service-card">
                        <div class="service-icon-wrapper">
                            <i class="bi bi-car-front-fill service-icon"></i>
                        </div>
                        <div class="service-content">
                            <h3 class="service-title">Rent Cars</h3>
                            <p class="service-description">Get affordable and reliable car rentals for your journey with flexible booking options.</p>
                            <a href="tours/tour-listing.php" class="btn btn-warning service-btn">
                                <span>Rent Now</span>
                                <i class="bi bi-arrow-right"></i>
                            </a>
                        </div>
                    </div>
                </div>
            </div>
        </section>

        <!-- Featured Destinations Section -->
        <section class="featured-destinations mb-5">
            <div class="section-header text-center mb-5">
                <h2 class="section-title">Popular Destinations</h2>
                <p class="section-subtitle">Explore the most visited and loved places in India</p>
            </div>

            <div class="row g-4">
                <?php
                    try {
                        $pdo = get_db_connection();
                        $stmt = $pdo->prepare('SELECT id, name, short_desc, location, image_url, entry_fee FROM places WHERE image_url IS NOT NULL AND image_url != "" ORDER BY RAND() LIMIT 6');
                        $stmt->execute();
                        $destinations = $stmt->fetchAll();

                        foreach ($destinations as $destination):
                ?>
                    <div class="col-lg-4 col-md-6">
                        <div class="destination-card premium-destination-card">
                            <div class="destination-image-wrapper">
                                <img src="<?php echo htmlspecialchars($destination['image_url']); ?>" alt="<?php echo htmlspecialchars($destination['name']); ?>" class="destination-image">
                                <div class="destination-overlay">
                                    <div class="destination-price">
                                        <?php if ($destination['entry_fee'] > 0): ?>
                                            ₹<?php echo number_format($destination['entry_fee']); ?>
                                        <?php else: ?>
                                            Free
                                        <?php endif; ?>
                                    </div>
                                </div>
                            </div>
                            <div class="destination-content">
                                <h4 class="destination-title"><?php echo htmlspecialchars($destination['name']); ?></h4>
                                <p class="destination-location">
                                    <i class="bi bi-geo-alt"></i>
                                    <?php echo htmlspecialchars($destination['location']); ?>
                                </p>
                                <p class="destination-description"><?php echo htmlspecialchars($destination['short_desc']); ?></p>
                                <a href="places/place-details.php?id=<?php echo $destination['id']; ?>" class="btn btn-outline-primary destination-btn">
                                    View Details
                                </a>
                            </div>
                        </div>
                    </div>
                <?php
                        endforeach;
                    } catch (Exception $e) {
                        echo '<div class="alert alert-danger">Error loading destinations: ' . htmlspecialchars($e->getMessage()) . '</div>';
                    }
                ?>
            </div>

            <div class="text-center mt-4">
                <a href="places/gallery.php" class="btn btn-primary btn-lg">
                    <i class="bi bi-grid-3x3-gap"></i>
                    View All Destinations
                </a>
            </div>
        </section>

        <!-- Featured Tours Section -->
        <section class="featured-tours">
            <div class="section-header text-center mb-5">
                <h2 class="section-title">Featured Tours</h2>
                <p class="section-subtitle">Curated tour packages for unforgettable experiences</p>
            </div>

            <div class="row g-4">
                <?php
                    try {
                        $pdo = get_db_connection();
                        $stmt = $pdo->query('SELECT id, title, short_desc, price, duration_days FROM tours LIMIT 3');
                        $tours = $stmt->fetchAll();

                        foreach ($tours as $tour):
                ?>
                    <div class="col-lg-4 col-md-6">
                        <div class="tour-card premium-tour-card">
                            <div class="tour-header">
                                <div class="tour-duration">
                                    <i class="bi bi-calendar"></i>
                                    <?php echo $tour['duration_days']; ?> Days
                                </div>
                                <div class="tour-price">
                                    ₹<?php echo number_format($tour['price']); ?>
                                </div>
                            </div>
                            <div class="tour-content">
                                <h4 class="tour-title"><?php echo htmlspecialchars($tour['title']); ?></h4>
                                <p class="tour-description"><?php echo htmlspecialchars($tour['short_desc']); ?></p>
                                <a href="tours/tour-details.php?id=<?php echo $tour['id']; ?>" class="btn btn-primary tour-btn">
                                    <span>View Details</span>
                                    <i class="bi bi-arrow-right"></i>
                                </a>
                            </div>
                        </div>
                    </div>
                <?php
                        endforeach;
                    } catch (Exception $e) {
                        echo '<div class="alert alert-danger">Error loading tours: ' . htmlspecialchars($e->getMessage()) . '</div>';
                    }
                ?>
            </div>

            <div class="text-center mt-4">
                <a href="tours/tour-listing.php" class="btn btn-outline-primary btn-lg">
                    <i class="bi bi-list-ul"></i>
                    View All Tours
                </a>
            </div>
        </section>
            </div>
        </main>

    <?php include __DIR__ . '/includes/footer.php'; ?>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
    <script src="js/script.js"></script>
</body>
</html>
