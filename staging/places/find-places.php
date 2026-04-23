<?php
require_once __DIR__ . '/../functions.php';

// This would use geolocation API in real implementation
// For now, just show all places
try {
    $pdo = get_db_connection();
    // Restrict to default country
    $country = DEFAULT_COUNTRY;
    $stmt = $pdo->prepare('SELECT id, name, short_desc, location, entry_fee, latitude, longitude FROM places WHERE (location LIKE ? OR location LIKE ? OR location LIKE ?) ORDER BY name');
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
            <p class="lead">Discover tourist attractions near you</p>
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

        <h3 class="mt-5 mb-4">Popular Destinations</h3>
        <div class="row">
            <?php foreach ($places as $place): ?>
                <div class="col-md-6 col-lg-4 mb-4">
                    <div class="card h-100">
                        <div class="card-body">
                            <h5 class="card-title"><?php echo htmlspecialchars($place['name']); ?></h5>
                            <p class="card-text"><?php echo htmlspecialchars($place['short_desc']); ?></p>
                            <p class="text-muted">📍 <?php echo htmlspecialchars($place['location']); ?></p>
                            <?php if ($place['entry_fee']): ?>
                                <p class="text-success fw-bold">Entry Fee: <?php echo format_currency($place['entry_fee']); ?></p>
                            <?php endif; ?>
                            <a href="place-details.php?id=<?php echo $place['id']; ?>" class="btn btn-primary btn-sm">View Details</a>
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
