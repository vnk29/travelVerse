<?php
require_once __DIR__ . '/../functions.php';

// This would use geolocation API in real implementation
// For now, just show all places
try {
    $pdo = get_db_connection();
    // Restrict to default country
    $country = DEFAULT_COUNTRY;
    
    // Check if distance_from_hyd column exists
    $has_distance_column = false;
    try {
        $check_stmt = $pdo->query("SHOW COLUMNS FROM places LIKE 'distance_from_hyd'");
        $has_distance_column = $check_stmt->rowCount() > 0;
    } catch (Exception $e) {
        $has_distance_column = false;
    }
    
    $select_fields = "id, name, short_desc, location, entry_fee, latitude, longitude";
    $order_by = "name";
    
    if ($has_distance_column) {
        $select_fields .= ", distance_from_hyd";
        $order_by = "distance_from_hyd ASC, name";
    }
    
    $stmt = $pdo->prepare("SELECT $select_fields FROM places WHERE (location LIKE ? OR location LIKE ? OR location LIKE ?) ORDER BY $order_by");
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
    <title>Find Nearby Places</title>
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css">
    <link rel="stylesheet" href="../css/style.css">
</head>
<body>
    <?php include __DIR__ . '/../includes/header.php'; ?>

    <header class="bg-info text-white py-5">
        <div class="container">
            <h1 class="display-4">Find Nearby Places</h1>
            <p class="lead">Discover tourist attractions within 100km of Hyderabad</p>
        </div>
    </header>

    <main class="container my-5">
        <?php if (isset($error)): ?>
            <div class="alert alert-danger"><?php echo htmlspecialchars($error); ?></div>
        <?php endif; ?>

        <div class="alert alert-info">
            <h5>📍 Location-based Search</h5>
            <p>This feature requires your location. Please enable location services or search manually.</p>
            <a href="search-places.php" class="btn btn-primary btn-sm">Search Places Manually</a>
        </div>

        <h3 class="mt-5 mb-4">Popular Destinations Near Hyderabad</h3>
        <div class="row">
            <?php foreach ($places as $place): ?>
                <div class="col-md-6 col-lg-4 mb-4">
                    <div class="card h-100">
                        <div class="card-body">
                            <div class="d-flex justify-content-between align-items-start mb-2">
                                <h5 class="card-title"><?php echo htmlspecialchars($place['name']); ?></h5>
                                <?php if (isset($place['distance_from_hyd']) && $place['distance_from_hyd']): ?>
                                    <span class="badge bg-success">
                                        <i class="bi bi-geo-alt-fill"></i> <?php echo number_format($place['distance_from_hyd'], 1); ?> km
                                    </span>
                                <?php endif; ?>
                            </div>
                            <p class="card-text"><?php echo htmlspecialchars($place['short_desc']); ?></p>
                            <p class="text-muted">
                                <i class="bi bi-geo-alt"></i> <?php echo htmlspecialchars($place['location']); ?>
                                <?php if (isset($place['distance_from_hyd']) && $place['distance_from_hyd']): ?>
                                    <span class="text-primary ms-2">• <?php echo number_format($place['distance_from_hyd'], 1); ?> km from Hyderabad</span>
                                <?php endif; ?>
                            </p>
                            <?php if ($place['entry_fee']): ?>
                                <p class="text-success fw-bold">Entry Fee: <?php echo format_currency($place['entry_fee']); ?></p>
                            <?php endif; ?>
                            <div class="d-flex gap-2">
                                <a href="place-details.php?id=<?php echo $place['id']; ?>" class="btn btn-primary btn-sm">View Details</a>
                                <?php if (isset($place['latitude']) && isset($place['longitude']) && $place['latitude'] && $place['longitude']): ?>
                                    <a href="https://www.google.com/maps/dir/?api=1&destination=<?php echo $place['latitude']; ?>,<?php echo $place['longitude']; ?>" 
                                       target="_blank" 
                                       class="btn btn-outline-primary btn-sm">
                                        <i class="bi bi-compass"></i> Directions
                                    </a>
                                <?php endif; ?>
                            </div>
                        </div>
                    </div>
                </div>
            <?php endforeach; ?>
        </div>
    </main>

    <?php include __DIR__ . '/../includes/footer.php'; ?>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>
