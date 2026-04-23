<?php
require_once __DIR__ . '/../functions.php';

try {
    $pdo = get_db_connection();
    $country = DEFAULT_COUNTRY;
    $stmt = $pdo->prepare('SELECT id, name, short_desc, location, image_url, category, difficulty, duration_hours, entry_fee FROM places WHERE (location LIKE ? OR location LIKE ? OR location LIKE ?) ORDER BY name');
    $stmt->execute(["%$country%", "%,$country%", "%$country,%"]);
    $places = $stmt->fetchAll();
} catch (Exception $e) {
    $places = [];
    $error = $e->getMessage();
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Places Gallery</title>
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css">
    <link rel="stylesheet" href="../css/style.css">
    <style>
        .gallery-card {
            transition: transform 0.2s;
            height: 100%;
        }
        .gallery-card:hover {
            transform: translateY(-5px);
        }
        .gallery-image {
            height: 200px;
            object-fit: cover;
        }
        .category-badge {
            position: absolute;
            top: 10px;
            right: 10px;
            font-size: 0.8em;
        }
        .difficulty-badge {
            position: absolute;
            top: 10px;
            left: 10px;
            font-size: 0.8em;
        }
    </style>
</head>
<body>
    <?php include __DIR__ . '/../includes/header.php'; ?>

    <header class="bg-success text-white py-5">
        <div class="container">
            <h1 class="display-4">Places Gallery</h1>
            <p class="lead">Explore all tourist destinations in a beautiful gallery view</p>
        </div>
    </header>

    <main class="container my-5">
        <div class="page-section">
        <?php if (isset($error)): ?>
            <div class="alert alert-danger"><?php echo htmlspecialchars($error); ?></div>
        <?php endif; ?>

        <div class="row mb-4">
            <div class="col-md-6">
                <p class="text-muted">Showing <?php echo count($places); ?> destinations</p>
            </div>
            <div class="col-md-6 text-end">
                <a href="filter-places.php" class="btn btn-outline-primary">Advanced Filters</a>
                <a href="search-places.php" class="btn btn-outline-secondary ms-2">Search Places</a>
            </div>
        </div>

        <div class="row">
            <?php foreach ($places as $place): ?>
                <div class="col-lg-3 col-md-4 col-sm-6 mb-4">
                    <div class="card gallery-card h-100 position-relative">
                        <?php if ($place['image_url']): ?>
                            <img src="<?php echo htmlspecialchars($place['image_url']); ?>" class="card-img-top gallery-image" alt="<?php echo htmlspecialchars($place['name']); ?>">
                        <?php else: ?>
                            <div class="bg-light d-flex align-items-center justify-content-center gallery-image">
                                <span class="text-muted">No Image</span>
                            </div>
                        <?php endif; ?>

                        <span class="badge bg-primary category-badge"><?php echo htmlspecialchars(ucfirst($place['category'])); ?></span>
                        <span class="badge bg-<?php echo $place['difficulty'] === 'easy' ? 'success' : ($place['difficulty'] === 'moderate' ? 'warning' : 'danger'); ?> difficulty-badge">
                            <?php echo htmlspecialchars(ucfirst($place['difficulty'])); ?>
                        </span>

                        <div class="card-body d-flex flex-column">
                            <h6 class="card-title"><?php echo htmlspecialchars($place['name']); ?></h6>
                            <p class="card-text small text-muted"><?php echo htmlspecialchars($place['short_desc']); ?></p>

                            <div class="mt-auto">
                                <div class="row text-center small mb-2">
                                    <div class="col-6">
                                        <i class="fas fa-clock"></i> <?php echo $place['duration_hours']; ?>h
                                    </div>
                                    <div class="col-6">
                                        <?php if ($place['entry_fee']): ?>
                                            <i class="fas fa-rupee-sign"></i> <?php echo number_format($place['entry_fee']); ?>
                                        <?php else: ?>
                                            <span class="text-success">Free</span>
                                        <?php endif; ?>
                                    </div>
                                </div>
                                <a href="place-details.php?id=<?php echo $place['id']; ?>" class="btn btn-primary btn-sm w-100">View Details</a>
                            </div>
                        </div>
                    </div>
                </div>
            <?php endforeach; ?>
        </div>

        <?php if (empty($places)): ?>
            <div class="text-center py-5">
                <h3 class="text-muted">No places found</h3>
                <p class="text-muted">Check back later for new destinations.</p>
            </div>
        <?php endif; ?>
        </div>
    </main>

    <?php include __DIR__ . '/../includes/footer.php'; ?>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
    <script src="https://kit.fontawesome.com/your-fontawesome-kit.js" crossorigin="anonymous"></script>
</body>
</html>
