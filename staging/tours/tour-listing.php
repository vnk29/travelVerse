<?php
require_once __DIR__ . '/../functions.php';

try {
    $pdo = get_db_connection();
    $stmt = $pdo->query('SELECT id, title, price, short_desc FROM tours LIMIT 100');
    $tours = $stmt->fetchAll();
} catch (Exception $e) {
    $tours = [];
    $error = $e->getMessage();
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Explore Our Tours</title>
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css">
    <link rel="stylesheet" href="../css/style.css">
</head>
<body>
    <nav class="navbar navbar-expand-lg bg-white shadow-sm">
        <div class="container-fluid">
            <a class="navbar-brand" href="../index.php">
                <span style="display:inline-block;width:44px;height:44px;border-radius:10px;background:linear-gradient(135deg,var(--primary-purple),var(--primary-dark));margin-right:10px;"></span>
                <span style="color:var(--primary-dark);">TravelVerse</span>
            </a>
            <button class="navbar-toggler" type="button" data-bs-toggle="collapse" data-bs-target="#navbarNav">
                <span class="navbar-toggler-icon"></span>
            </button>
            <div class="collapse navbar-collapse" id="navbarNav">
                <ul class="navbar-nav ms-auto align-items-center">
                    <li class="nav-item"><a class="nav-link" href="../index.php">Home</a></li>
                    <li class="nav-item"><a class="nav-link active" href="tour-listing.php">Tours</a></li>
                    <li class="nav-item"><a class="nav-link" href="../places/search-places.php">Destinations</a></li>
                    <li class="nav-item"><a class="nav-link" href="../about.php">About</a></li>
                    <li class="nav-item ms-3"><a class="btn btn-outline-secondary" href="../user/login.php">Sign In</a></li>
                </ul>
            </div>
        </div>
    </nav>

    <section class="hero">
        <div class="container">
            <h1 class="hero-title">Explore Our Tours</h1>
            <p class="hero-sub">Discover extraordinary adventures across the globe</p>

            <div class="search-bar">
                <input class="form-control" type="text" placeholder="Search destinations...">
                <button class="btn btn-filter" type="button">Filters</button>
            </div>
        </div>
    </section>

    <main class="container my-5">
        <div class="page-section">
        <?php if (isset($error)): ?>
            <div class="alert alert-danger" role="alert">Error loading tours: <?php echo htmlspecialchars($error); ?></div>
        <?php endif; ?>

        <div class="tours-meta">
            <div class="text-muted">Showing <?php echo count($tours); ?> tours</div>
            <div class="d-flex align-items-center gap-3">
                <select class="form-select form-select-sm" style="width:160px;">
                    <option>Most Popular</option>
                    <option>Price: Low to High</option>
                    <option>Price: High to Low</option>
                </select>
                <div class="view-toggle">
                    <button class="btn btn-light" title="grid"><svg width="18" height="18" viewBox="0 0 24 24" fill="none" xmlns="http://www.w3.org/2000/svg"><rect x="3" y="3" width="8" height="8" rx="2" stroke="#6b7280" stroke-width="1.2"/><rect x="13" y="3" width="8" height="8" rx="2" stroke="#6b7280" stroke-width="1.2"/><rect x="3" y="13" width="8" height="8" rx="2" stroke="#6b7280" stroke-width="1.2"/><rect x="13" y="13" width="8" height="8" rx="2" stroke="#6b7280" stroke-width="1.2"/></svg></button>
                    <button class="btn btn-light" title="list">☰</button>
                </div>
            </div>
        </div>

        <div class="row mt-3">
            <?php if (empty($tours)): ?>
                <div class="col-12"><div class="alert alert-info">No tours available at the moment.</div></div>
            <?php else: ?>
                <?php foreach ($tours as $tour): ?>
                    <?php $img = 'https://picsum.photos/seed/tour' . (int)$tour['id'] . '/600/400'; ?>
                    <div class="col-md-6 col-lg-4 mb-4 tour-card">
                        <div class="card h-100">
                            <div class="tour-image" style="background-image:url('<?php echo $img; ?>')">
                                <div class="tour-badge">Popular</div>
                                <div class="tour-location"><?php echo htmlspecialchars(explode(' ', $tour['title'])[0] ?? 'Destination'); ?></div>
                            </div>
                            <div class="card-body">
                                <h5 class="card-title"><?php echo htmlspecialchars($tour['title']); ?></h5>
                                <p class="card-text text-muted"><?php echo htmlspecialchars($tour['short_desc']); ?></p>
                                <div class="d-flex justify-content-between align-items-center mt-3">
                                    <div class="fw-bold text-success"><?php echo format_currency($tour['price']); ?></div>
                                    <a href="tour-details.php?id=<?php echo $tour['id']; ?>" class="btn btn-primary btn-sm">View Details</a>
                                </div>
                            </div>
                        </div>
                    </div>
                <?php endforeach; ?>
            <?php endif; ?>
        </div>

        <!-- Newsletter CTA like in screenshot -->
        <section class="newsletter mt-5">
            <div class="container">
                <h2 style="color:var(--primary-dark);font-weight:800;">Subscribe to Our Newsletter</h2>
                <p class="text-muted">Get the latest travel deals, destination guides, and exclusive offers delivered to your inbox.</p>
                <form class="d-flex justify-content-center mt-3" onsubmit="event.preventDefault(); alert('Subscribed (demo)')">
                    <input class="form-control" type="email" placeholder="Enter your email">
                    <button class="btn btn-primary ms-3">Subscribe</button>
                </form>
            </div>
        </section>
        </div>
    </main>

    <footer class="bg-white border-top mt-5">
        <div class="container py-5">
            <div class="row">
                <div class="col-md-4 mb-3">
                    <h5 style="color:var(--primary-dark);">TravelVerse</h5>
                    <p class="text-muted">Your gateway to extraordinary adventures. Discover breathtaking destinations and create unforgettable memories.</p>
                    <p class="text-muted small">support@travelverse.com<br>+1 (555) 123-4567</p>
                </div>
                <div class="col-md-2 mb-3">
                    <h6>Company</h6>
                    <ul class="list-unstyled text-muted">
                        <li>About Us</li>
                        <li>Careers</li>
                        <li>Press</li>
                        <li>Blog</li>
                    </ul>
                </div>
                <div class="col-md-2 mb-3">
                    <h6>Support</h6>
                    <ul class="list-unstyled text-muted">
                        <li>Help Center</li>
                        <li>Contact Us</li>
                        <li>Privacy Policy</li>
                    </ul>
                </div>
                <div class="col-md-4 mb-3">
                    <h6>Discover</h6>
                    <ul class="list-unstyled text-muted">
                        <li>Tours</li>
                        <li>Destinations</li>
                        <li>Travel Guides</li>
                    </ul>
                </div>
            </div>
            <div class="text-center text-muted small mt-4">&copy; 2025 TravelVerse. All rights reserved.</div>
        </div>
    </footer>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>
