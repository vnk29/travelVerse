<?php
require_once __DIR__ . '/../functions.php';

// Get filter parameters
$category = isset($_GET['category']) ? sanitize($_GET['category']) : '';
$season = isset($_GET['season']) ? sanitize($_GET['season']) : '';
$difficulty = isset($_GET['difficulty']) ? sanitize($_GET['difficulty']) : '';
$duration = isset($_GET['duration']) ? (int)$_GET['duration'] : 0;
$places = [];
$error = '';

try {
    $pdo = get_db_connection();
    $country = DEFAULT_COUNTRY;

    // Build query with filters
    $where_conditions = ["(location LIKE ? OR location LIKE ? OR location LIKE ?)"];
    $params = ["%$country%", "%,$country%", "%$country,%"];

    if ($category) {
        $where_conditions[] = "category = ?";
        $params[] = $category;
    }

    if ($season) {
        $where_conditions[] = "best_season LIKE ?";
        $params[] = "%$season%";
    }

    if ($difficulty) {
        $where_conditions[] = "difficulty = ?";
        $params[] = $difficulty;
    }

    if ($duration > 0) {
        $where_conditions[] = "duration_hours <= ?";
        $params[] = $duration;
    }

    $where_clause = implode(' AND ', $where_conditions);
    $stmt = $pdo->prepare("SELECT id, name, short_desc, location, image_url, category, difficulty, duration_hours, entry_fee, best_season FROM places WHERE $where_clause ORDER BY name");
    $stmt->execute($params);
    $places = $stmt->fetchAll();

    // Get filter options for dropdowns
    $categories_stmt = $pdo->query("SELECT DISTINCT category FROM places WHERE category IS NOT NULL ORDER BY category");
    $categories = $categories_stmt->fetchAll(PDO::FETCH_COLUMN);

    $seasons_stmt = $pdo->query("SELECT DISTINCT best_season FROM places WHERE best_season IS NOT NULL ORDER BY best_season");
    $seasons = $seasons_stmt->fetchAll(PDO::FETCH_COLUMN);

    $difficulties_stmt = $pdo->query("SELECT DISTINCT difficulty FROM places WHERE difficulty IS NOT NULL ORDER BY difficulty");
    $difficulties = $difficulties_stmt->fetchAll(PDO::FETCH_COLUMN);

} catch (Exception $e) {
    $error = $e->getMessage();
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Filter Places</title>
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css">
    <link rel="stylesheet" href="../css/style.css">
    <style>
        .filter-card {
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            color: white;
        }
        .filter-form .form-select, .filter-form .form-control {
            border: none;
            border-radius: 0.375rem;
        }
        .result-card {
            transition: transform 0.2s;
        }
        .result-card:hover {
            transform: translateY(-2px);
        }
        .result-image {
            height: 150px;
            object-fit: cover;
        }
    </style>
</head>
<body>
    <?php include __DIR__ . '/../includes/header.php'; ?>

    <header class="bg-primary text-white py-5">
        <div class="container">
            <h1 class="display-4">Advanced Place Filters</h1>
            <p class="lead">Find the perfect destination with our advanced filtering options</p>
        </div>
    </header>

    <main class="container my-5">
        <?php if ($error): ?>
            <div class="alert alert-danger"><?php echo htmlspecialchars($error); ?></div>
        <?php endif; ?>

        <!-- Filter Form -->
        <div class="card filter-card mb-5">
            <div class="card-body">
                <h5 class="card-title mb-4">Filter Destinations</h5>
                <form method="GET" class="filter-form row g-3">
                    <div class="col-md-3">
                        <label for="category" class="form-label">Category</label>
                        <select name="category" id="category" class="form-select">
                            <option value="">All Categories</option>
                            <?php foreach ($categories as $cat): ?>
                                <option value="<?php echo htmlspecialchars($cat); ?>" <?php echo $category === $cat ? 'selected' : ''; ?>>
                                    <?php echo htmlspecialchars(ucfirst($cat)); ?>
                                </option>
                            <?php endforeach; ?>
                        </select>
                    </div>

                    <div class="col-md-3">
                        <label for="season" class="form-label">Best Season</label>
                        <select name="season" id="season" class="form-select">
                            <option value="">All Seasons</option>
                            <?php foreach ($seasons as $seas): ?>
                                <option value="<?php echo htmlspecialchars($seas); ?>" <?php echo $season === $seas ? 'selected' : ''; ?>>
                                    <?php echo htmlspecialchars($seas); ?>
                                </option>
                            <?php endforeach; ?>
                        </select>
                    </div>

                    <div class="col-md-3">
                        <label for="difficulty" class="form-label">Difficulty Level</label>
                        <select name="difficulty" id="difficulty" class="form-select">
                            <option value="">All Levels</option>
                            <?php foreach ($difficulties as $diff): ?>
                                <option value="<?php echo htmlspecialchars($diff); ?>" <?php echo $difficulty === $diff ? 'selected' : ''; ?>>
                                    <?php echo htmlspecialchars(ucfirst($diff)); ?>
                                </option>
                            <?php endforeach; ?>
                        </select>
                    </div>

                    <div class="col-md-3">
                        <label for="duration" class="form-label">Max Duration (hours)</label>
                        <select name="duration" id="duration" class="form-select">
                            <option value="0">Any Duration</option>
                            <option value="2" <?php echo $duration === 2 ? 'selected' : ''; ?>>Up to 2 hours</option>
                            <option value="4" <?php echo $duration === 4 ? 'selected' : ''; ?>>Up to 4 hours</option>
                            <option value="6" <?php echo $duration === 6 ? 'selected' : ''; ?>>Up to 6 hours</option>
                            <option value="8" <?php echo $duration === 8 ? 'selected' : ''; ?>>Up to 8 hours</option>
                        </select>
                    </div>

                    <div class="col-12">
                        <button type="submit" class="btn btn-light me-2">
                            <i class="fas fa-search"></i> Apply Filters
                        </button>
                        <a href="filter-places.php" class="btn btn-outline-light">
                            <i class="fas fa-times"></i> Clear Filters
                        </a>
                    </div>
                </form>
            </div>
        </div>

        <!-- Results -->
        <div class="d-flex justify-content-between align-items-center mb-4">
            <h3>Search Results</h3>
            <p class="text-muted mb-0">Found <?php echo count($places); ?> destinations</p>
        </div>

        <?php if (empty($places)): ?>
            <div class="text-center py-5">
                <i class="fas fa-search fa-3x text-muted mb-3"></i>
                <h4 class="text-muted">No places match your filters</h4>
                <p class="text-muted">Try adjusting your search criteria.</p>
                <a href="gallery.php" class="btn btn-primary">View All Places</a>
            </div>
        <?php else: ?>
            <div class="row">
                <?php foreach ($places as $place): ?>
                    <div class="col-lg-4 col-md-6 mb-4">
                        <div class="card result-card h-100">
                            <?php if ($place['image_url']): ?>
                                <img src="<?php echo htmlspecialchars($place['image_url']); ?>" class="card-img-top result-image" alt="<?php echo htmlspecialchars($place['name']); ?>">
                            <?php else: ?>
                                <div class="bg-light d-flex align-items-center justify-content-center result-image">
                                    <span class="text-muted">No Image</span>
                                </div>
                            <?php endif; ?>

                            <div class="card-body">
                                <div class="d-flex justify-content-between align-items-start mb-2">
                                    <h6 class="card-title"><?php echo htmlspecialchars($place['name']); ?></h6>
                                    <span class="badge bg-<?php echo $place['difficulty'] === 'easy' ? 'success' : ($place['difficulty'] === 'moderate' ? 'warning' : 'danger'); ?> small">
                                        <?php echo htmlspecialchars(ucfirst($place['difficulty'])); ?>
                                    </span>
                                </div>

                                <p class="card-text small text-muted"><?php echo htmlspecialchars($place['short_desc']); ?></p>

                                <div class="row text-center small mb-3">
                                    <div class="col-4">
                                        <i class="fas fa-tag text-primary"></i><br>
                                        <?php echo htmlspecialchars(ucfirst($place['category'])); ?>
                                    </div>
                                    <div class="col-4">
                                        <i class="fas fa-clock text-info"></i><br>
                                        <?php echo $place['duration_hours']; ?>h
                                    </div>
                                    <div class="col-4">
                                        <i class="fas fa-rupee-sign text-success"></i><br>
                                        <?php echo $place['entry_fee'] ? number_format($place['entry_fee']) : 'Free'; ?>
                                    </div>
                                </div>

                                <a href="place-details.php?id=<?php echo $place['id']; ?>" class="btn btn-primary btn-sm w-100">View Details</a>
                            </div>
                        </div>
                    </div>
                <?php endforeach; ?>
            </div>
        <?php endif; ?>

        <!-- Quick Links -->
        <div class="text-center mt-5">
            <a href="gallery.php" class="btn btn-outline-primary me-2">View Gallery</a>
            <a href="search-places.php" class="btn btn-outline-secondary">Search Places</a>
        </div>
    </main>

    <?php include __DIR__ . '/../includes/footer.php'; ?>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
    <script src="https://kit.fontawesome.com/your-fontawesome-kit.js" crossorigin="anonymous"></script>
</body>
</html>
