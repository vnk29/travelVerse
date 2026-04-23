<?php
require_once __DIR__ . '/../functions.php';

$q = isset($_GET['q']) ? sanitize($_GET['q']) : '';
$category = isset($_GET['category']) ? sanitize($_GET['category']) : '';
$difficulty = isset($_GET['difficulty']) ? sanitize($_GET['difficulty']) : '';
$duration = isset($_GET['duration']) ? (int)$_GET['duration'] : 0;
$places = [];
$error = '';

if ($q || $category || $difficulty || $duration > 0) {
    try {
        $pdo = get_db_connection();
        $country = DEFAULT_COUNTRY;

        // Build query with filters
        $where_conditions = ["(location LIKE ? OR location LIKE ? OR location LIKE ?)"];
        $params = ["%$country%", "%,$country%", "%$country,%"];

        if ($q) {
            $where_conditions[] = "(name LIKE ? OR location LIKE ?)";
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

        $where_clause = implode(' AND ', $where_conditions);
        $stmt = $pdo->prepare("SELECT id, name, short_desc, location, entry_fee, category, difficulty, duration_hours, image_url FROM places WHERE $where_clause ORDER BY name LIMIT 50");
        $stmt->execute($params);
        $places = $stmt->fetchAll();

        // Get filter options
        $categories_stmt = $pdo->query("SELECT DISTINCT category FROM places WHERE category IS NOT NULL ORDER BY category");
        $categories = $categories_stmt->fetchAll(PDO::FETCH_COLUMN);

        $difficulties_stmt = $pdo->query("SELECT DISTINCT difficulty FROM places WHERE difficulty IS NOT NULL ORDER BY difficulty");
        $difficulties = $difficulties_stmt->fetchAll(PDO::FETCH_COLUMN);

    } catch (Exception $e) {
        $error = $e->getMessage();
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Search Places</title>
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css">
    <link rel="stylesheet" href="../css/style.css">
</head>
<body>
    <?php include __DIR__ . '/../includes/header.php'; ?>

    <header class="bg-warning text-dark py-5">
        <div class="container">
            <h1 class="display-4">Discover Places</h1>
            <p class="lead">Find amazing tourist destinations</p>
        </div>
    </header>

    <main class="container my-5">
        <!-- Advanced Filters -->
        <div class="card mb-4">
            <div class="card-body">
                <h5 class="card-title mb-3">Advanced Filters</h5>
                <form method="GET" class="row g-3">
                    <div class="col-md-6">
                        <input type="text" class="form-control" name="q" placeholder="Search by name or location..." value="<?php echo htmlspecialchars($q); ?>">
                    </div>
                    <div class="col-md-2">
                        <select name="category" class="form-select">
                            <option value="">All Categories</option>
                            <?php if (isset($categories)): foreach ($categories as $cat): ?>
                                <option value="<?php echo htmlspecialchars($cat); ?>" <?php echo $category === $cat ? 'selected' : ''; ?>>
                                    <?php echo htmlspecialchars(ucfirst($cat)); ?>
                                </option>
                            <?php endforeach; endif; ?>
                        </select>
                    </div>
                    <div class="col-md-2">
                        <select name="difficulty" class="form-select">
                            <option value="">All Levels</option>
                            <?php if (isset($difficulties)): foreach ($difficulties as $diff): ?>
                                <option value="<?php echo htmlspecialchars($diff); ?>" <?php echo $difficulty === $diff ? 'selected' : ''; ?>>
                                    <?php echo htmlspecialchars(ucfirst($diff)); ?>
                                </option>
                            <?php endforeach; endif; ?>
                        </select>
                    </div>
                    <div class="col-md-2">
                        <select name="duration" class="form-select">
                            <option value="0">Any Duration</option>
                            <option value="2" <?php echo $duration === 2 ? 'selected' : ''; ?>>Up to 2h</option>
                            <option value="4" <?php echo $duration === 4 ? 'selected' : ''; ?>>Up to 4h</option>
                            <option value="6" <?php echo $duration === 6 ? 'selected' : ''; ?>>Up to 6h</option>
                            <option value="8" <?php echo $duration === 8 ? 'selected' : ''; ?>>Up to 8h</option>
                        </select>
                    </div>
                    <div class="col-12">
                        <button type="submit" class="btn btn-primary me-2">Search</button>
                        <a href="search-places.php" class="btn btn-outline-secondary">Clear</a>
                        <a href="filter-places.php" class="btn btn-outline-info float-end">Advanced Filters</a>
                    </div>
                </form>
            </div>
        </div>

        <?php if ($error): ?>
            <div class="alert alert-danger"><?php echo htmlspecialchars($error); ?></div>
        <?php elseif ($q || $category || $difficulty || $duration > 0): ?>
            <?php if (empty($places)): ?>
                <div class="alert alert-info">
                    No places found matching your criteria. Try adjusting your filters.
                </div>
            <?php else: ?>
                <div class="row">
                    <?php foreach ($places as $place): ?>
                        <div class="col-md-6 col-lg-4 mb-4">
                            <div class="card h-100">
                                <?php if ($place['image_url']): ?>
                                    <img src="<?php echo htmlspecialchars($place['image_url']); ?>" class="card-img-top" alt="<?php echo htmlspecialchars($place['name']); ?>" style="height: 200px; object-fit: cover;">
                                <?php endif; ?>
                                <div class="card-body">
                                    <div class="d-flex justify-content-between align-items-start mb-2">
                                        <h5 class="card-title"><?php echo htmlspecialchars($place['name']); ?></h5>
                                        <span class="badge bg-<?php echo $place['difficulty'] === 'easy' ? 'success' : ($place['difficulty'] === 'moderate' ? 'warning' : 'danger'); ?> small">
                                            <?php echo htmlspecialchars(ucfirst($place['difficulty'])); ?>
                                        </span>
                                    </div>
                                    <p class="card-text"><?php echo htmlspecialchars($place['short_desc']); ?></p>
                                    <p class="text-muted small">📍 <?php echo htmlspecialchars($place['location']); ?></p>
                                    <div class="row text-center small mb-2">
                                        <div class="col-6">
                                            <i class="fas fa-tag"></i> <?php echo htmlspecialchars(ucfirst($place['category'])); ?>
                                        </div>
                                        <div class="col-6">
                                            <i class="fas fa-clock"></i> <?php echo $place['duration_hours']; ?>h
                                        </div>
                                    </div>
                                    <?php if ($place['entry_fee']): ?>
                                        <p class="text-success fw-bold small mb-2">Entry Fee: <?php echo format_currency($place['entry_fee']); ?></p>
                                    <?php endif; ?>
                                    <a href="place-details.php?id=<?php echo $place['id']; ?>" class="btn btn-primary btn-sm">Learn More</a>
                                </div>
                            </div>
                        </div>
                    <?php endforeach; ?>
                </div>
            <?php endif; ?>
        <?php else: ?>
            <div class="alert alert-light">
                <h5>🔍 Search for tourist places</h5>
                <p>Enter a destination name or location to find interesting places to visit.</p>
            </div>

            <h3 class="mt-5 mb-4">All Places</h3>
            <div class="row">
                <?php
                try {
                    $pdo = get_db_connection();
                    // Show only places in the default country
                    $country = DEFAULT_COUNTRY;
                    $stmt = $pdo->prepare('SELECT id, name, short_desc, location, entry_fee FROM places WHERE (location LIKE ? OR location LIKE ? OR location LIKE ?) LIMIT 12');
                    $stmt->execute(["%$country%", "%,$country%", "%$country,%"]);
                    $all_places = $stmt->fetchAll();
                    foreach ($all_places as $place):
                ?>
                        <div class="col-md-6 col-lg-4 mb-4">
                            <div class="card h-100">
                                <div class="card-body">
                                    <h5 class="card-title"><?php echo htmlspecialchars($place['name']); ?></h5>
                                    <p class="card-text"><?php echo htmlspecialchars($place['short_desc']); ?></p>
                                    <p class="text-muted">📍 <?php echo htmlspecialchars($place['location']); ?></p>
                                    <?php if ($place['entry_fee']): ?>
                                        <p class="text-success fw-bold">Entry Fee: <?php echo format_currency($place['entry_fee']); ?></p>
                                    <?php endif; ?>
                                    <a href="place-details.php?id=<?php echo $place['id']; ?>" class="btn btn-primary btn-sm">Learn More</a>
                                </div>
                            </div>
                        </div>
                <?php
                    endforeach;
                } catch (Exception $e) {
                    echo '<div class="alert alert-danger">Error loading places: ' . htmlspecialchars($e->getMessage()) . '</div>';
                }
                ?>
            </div>
        <?php endif; ?>
    </main>

    <?php include __DIR__ . '/../includes/footer.php'; ?>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>
