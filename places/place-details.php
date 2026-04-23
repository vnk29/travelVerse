<?php
require_once __DIR__ . '/../functions.php';
$id = isset($_GET['id']) ? (int)$_GET['id'] : 0;
$place = null;
$error = '';

try {
    $pdo = get_db_connection();
    // Check if distance_from_hyd column exists and include it if available
    $has_distance_column = false;
    try {
        $check_stmt = $pdo->query("SHOW COLUMNS FROM places LIKE 'distance_from_hyd'");
        $has_distance_column = $check_stmt->rowCount() > 0;
    } catch (Exception $e) {
        $has_distance_column = false;
    }
    
    $stmt = $pdo->prepare('SELECT * FROM places WHERE id = ?');
    $stmt->execute([$id]);
    $place = $stmt->fetch();
} catch (Exception $e) {
    $error = $e->getMessage();
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Place Details</title>
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css">
    <link rel="stylesheet" href="../css/style.css">
    <style>
        .place-image {
            max-height: 400px;
            object-fit: cover;
            width: 100%;
        }
        .category-badge {
            font-size: 0.9em;
            padding: 0.5em 1em;
        }
        .difficulty-badge {
            font-size: 0.9em;
            padding: 0.5em 1em;
        }
        .highlight-item {
            background-color: #f8f9fa;
            padding: 0.5rem;
            margin-bottom: 0.5rem;
            border-radius: 0.25rem;
            border-left: 4px solid #007bff;
        }
        .tip-item {
            background-color: #e9ecef;
            padding: 0.5rem;
            margin-bottom: 0.5rem;
            border-radius: 0.25rem;
            border-left: 4px solid #28a745;
        }
    </style>
</head>
<body>
    <?php include __DIR__ . '/../includes/header.php'; ?>

    <main class="container my-5">
        <?php if ($error): ?>
            <div class="alert alert-danger">Error: <?php echo htmlspecialchars($error); ?></div>
        <?php elseif ($place): ?>
            <div class="row">
                <div class="col-md-8">
                    <!-- Image Section -->
                    <?php if ($place['image_url']): ?>
                        <div class="mb-4">
                            <img src="<?php echo htmlspecialchars($place['image_url']); ?>" class="place-image rounded" alt="<?php echo htmlspecialchars($place['name']); ?>">
                        </div>
                    <?php endif; ?>

                    <h1 class="mb-4"><?php echo htmlspecialchars($place['name']); ?></h1>
                    <p class="lead"><?php echo htmlspecialchars($place['short_desc']); ?></p>

                    <!-- Category and Difficulty Badges -->
                    <div class="mb-4">
                        <span class="badge bg-primary category-badge me-2">
                            <i class="fas fa-tag"></i> <?php echo htmlspecialchars(ucfirst($place['category'])); ?>
                        </span>
                        <span class="badge bg-<?php echo $place['difficulty'] === 'easy' ? 'success' : ($place['difficulty'] === 'moderate' ? 'warning' : 'danger'); ?> difficulty-badge">
                            <i class="fas fa-mountain"></i> <?php echo htmlspecialchars(ucfirst($place['difficulty'])); ?> Level
                        </span>
                        <span class="badge bg-info">
                            <i class="fas fa-clock"></i> <?php echo $place['duration_hours']; ?> Hours
                        </span>
                        <?php if (isset($place['distance_from_hyd']) && $place['distance_from_hyd']): ?>
                            <span class="badge bg-success">
                                <i class="bi bi-geo-alt-fill"></i> <?php echo number_format($place['distance_from_hyd'], 1); ?> km from Hyderabad
                            </span>
                        <?php endif; ?>
                    </div>

                    <!-- Location & Details Card -->
                    <div class="card mb-4">
                        <div class="card-body">
                            <h5 class="card-title">Location & Details</h5>
                            <div class="row">
                                <div class="col-md-6">
                                    <p><strong>📍 Location:</strong> <?php echo htmlspecialchars($place['location']); ?></p>
                                    <?php if (isset($place['distance_from_hyd']) && $place['distance_from_hyd']): ?>
                                        <p><strong>📏 Distance from Hyderabad:</strong> <span class="text-success fw-bold"><?php echo number_format($place['distance_from_hyd'], 1); ?> km</span></p>
                                    <?php endif; ?>
                                    <?php if ($place['latitude'] && $place['longitude']): ?>
                                        <p><strong>🧭 Coordinates:</strong> <?php echo number_format($place['latitude'], 4); ?>, <?php echo number_format($place['longitude'], 4); ?></p>
                                        <a href="https://www.google.com/maps/dir/?api=1&destination=<?php echo $place['latitude']; ?>,<?php echo $place['longitude']; ?>" 
                                           target="_blank" 
                                           class="btn btn-primary btn-sm mt-2">
                                            <i class="bi bi-compass"></i> Get Directions on Google Maps
                                        </a>
                                    <?php endif; ?>
                                </div>
                                <div class="col-md-6">
                                    <?php if ($place['entry_fee']): ?>
                                        <p><strong>💰 Entry Fee:</strong> <?php echo format_currency($place['entry_fee']); ?></p>
                                    <?php endif; ?>
                                    <?php if ($place['best_season']): ?>
                                        <p><strong>🌤️ Best Season:</strong> <?php echo htmlspecialchars($place['best_season']); ?></p>
                                    <?php endif; ?>
                                </div>
                            </div>
                        </div>
                    </div>

                    <!-- Highlights Section -->
                    <?php if ($place['highlights']): ?>
                        <div class="card mb-4">
                            <div class="card-body">
                                <h5 class="card-title">Highlights</h5>
                                <div class="row">
                                    <?php
                                    $highlights = explode("\n", trim($place['highlights']));
                                    foreach ($highlights as $highlight):
                                        if (trim($highlight)):
                                    ?>
                                        <div class="col-md-6">
                                            <div class="highlight-item">
                                                <i class="bi bi-check-circle-fill text-primary me-2"></i>
                                                <?php echo htmlspecialchars(trim($highlight)); ?>
                                            </div>
                                        </div>
                                    <?php
                                        endif;
                                    endforeach;
                                    ?>
                                </div>
                            </div>
                        </div>
                    <?php endif; ?>

                    <!-- Tips Section -->
                    <?php if ($place['tips']): ?>
                        <div class="card mb-4">
                            <div class="card-body">
                                <h5 class="card-title">Travel Tips</h5>
                                <div class="row">
                                    <?php
                                    $tips = explode("\n", trim($place['tips']));
                                    foreach ($tips as $tip):
                                        if (trim($tip)):
                                    ?>
                                        <div class="col-md-6">
                                            <div class="tip-item">
                                                <i class="bi bi-lightbulb-fill text-success me-2"></i>
                                                <?php echo htmlspecialchars(trim($tip)); ?>
                                            </div>
                                        </div>
                                    <?php
                                        endif;
                                    endforeach;
                                    ?>
                                </div>
                            </div>
                        </div>
                    <?php endif; ?>

                    <!-- Description Section -->
                    <?php if ($place['description']): ?>
                        <div class="card mb-4">
                            <div class="card-body">
                                <h5 class="card-title">About This Place</h5>
                                <p class="card-text"><?php echo nl2br(htmlspecialchars($place['description'])); ?></p>
                            </div>
                        </div>
                    <?php endif; ?>
                </div>

                <!-- Sidebar -->
                <div class="col-md-4">
                    <!-- Weather Widget -->
                    <div class="card mb-4">
                        <div class="card-body">
                            <h6 class="card-title">
                                <i class="bi bi-cloud-sun"></i> Current Weather
                            </h6>
                            <div id="weather-widget">
                                <p class="text-muted small">Loading weather data...</p>
                            </div>
                        </div>
                    </div>

                    <!-- Available Cars -->
                    <?php
                    try {
                        $pdo = get_db_connection();
                        
                        // Check if new columns exist
                        $stmt = $pdo->query("SHOW COLUMNS FROM rental_cars");
                        $columns = $stmt->fetchAll(PDO::FETCH_COLUMN);
                        $has_location = in_array('location', $columns);
                        $has_destination_id = in_array('destination_id', $columns);
                        
                        if ($has_destination_id && $has_location) {
                            $stmt = $pdo->prepare('SELECT * FROM rental_cars WHERE (destination_id = ? OR location LIKE ?) AND availability_status = "available" LIMIT 3');
                            $location_pattern = '%' . $place['location'] . '%';
                            $stmt->execute([$place['id'], $location_pattern]);
                        } elseif ($has_location) {
                            $stmt = $pdo->prepare('SELECT * FROM rental_cars WHERE location LIKE ? AND availability_status = "available" LIMIT 3');
                            $location_pattern = '%' . $place['location'] . '%';
                            $stmt->execute([$location_pattern]);
                        } else {
                            // Fallback: show any available cars if columns don't exist
                            $stmt = $pdo->prepare('SELECT * FROM rental_cars WHERE availability_status = "available" LIMIT 3');
                            $stmt->execute();
                        }
                        $available_cars = $stmt->fetchAll();
                        
                        if (!empty($available_cars)):
                    ?>
                    <div class="card mb-4">
                        <div class="card-body">
                            <h6 class="card-title">
                                <i class="bi bi-car-front"></i> Available Car Rentals
                            </h6>
                            <p class="text-muted small mb-3">Rent a car for your trip to <?php echo htmlspecialchars($place['name']); ?></p>
                            <?php foreach ($available_cars as $car): ?>
                                <div class="d-flex justify-content-between align-items-center mb-2 p-2 border rounded">
                                    <div>
                                        <strong><?php echo htmlspecialchars($car['brand'] . ' ' . $car['model']); ?></strong><br>
                                        <small class="text-muted">
                                            <i class="bi bi-people"></i> <?php echo $car['seats']; ?> seats | 
                                            ₹<?php echo number_format($car['daily_rate'], 0); ?>/day
                                        </small>
                                    </div>
                                    <a href="../cars/car-details.php?id=<?php echo $car['id']; ?>&destination_id=<?php echo $place['id']; ?>" 
                                       class="btn btn-sm btn-primary">View</a>
                                </div>
                            <?php endforeach; ?>
                            <a href="../cars/list.php?destination_id=<?php echo $place['id']; ?>" class="btn btn-outline-primary btn-sm w-100 mt-2">
                                <i class="bi bi-car-front"></i> View All Cars
                            </a>
                        </div>
                    </div>
                    <?php endif; } catch (Exception $e) { /* Silently fail if cars table doesn't exist yet */ } ?>

                    <!-- Quick Actions -->
                    <div class="card">
                        <div class="card-body">
                            <h6 class="card-title">Quick Actions</h6>
                            <div class="d-grid gap-2">
                                <a href="gallery.php" class="btn btn-outline-primary btn-sm">
                                    <i class="bi bi-images"></i> View Gallery
                                </a>
                                <a href="find-places.php" class="btn btn-outline-secondary btn-sm">
                                    <i class="bi bi-geo-alt"></i> Find Nearby Places
                                </a>
                                <button class="btn btn-outline-success btn-sm" onclick="sharePlace()">
                                    <i class="bi bi-share"></i> Share
                                </button>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        <?php endif; ?>
    </main>

    <?php include __DIR__ . '/../includes/footer.php'; ?>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
    <script>
        // Weather widget functionality
        <?php if ($place && $place['latitude'] && $place['longitude']): ?>
        fetch('api/weather.php?action=coordinates&lat=<?php echo $place['latitude']; ?>&lng=<?php echo $place['longitude']; ?>')
            .then(response => response.json())
            .then(data => {
                if (data.success) {
                    const weather = data.data;
                    document.getElementById('weather-widget').innerHTML = `
                        <div class="d-flex align-items-center">
                            <img src="https://openweathermap.org/img/wn/${weather.icon}@2x.png" style="width: 50px; height: 50px;" alt="Weather icon">
                            <div class="ms-3">
                                <div class="fw-bold">${weather.temperature}°C</div>
                                <div class="small text-muted">${weather.description}</div>
                            </div>
                        </div>
                        <div class="mt-2 small">
                            <span>Humidity: ${weather.humidity}%</span> |
                            <span>Wind: ${weather.wind_speed} m/s</span>
                        </div>
                    `;
                } else {
                    document.getElementById('weather-widget').innerHTML = '<p class="text-muted small">Weather data unavailable</p>';
                }
            })
            .catch(error => {
                document.getElementById('weather-widget').innerHTML = '<p class="text-muted small">Failed to load weather</p>';
            });
        <?php endif; ?>

        // Share functionality
        function sharePlace() {
            if (navigator.share) {
                navigator.share({
                    title: '<?php echo addslashes($place['name'] ?? 'Tourist Place'); ?>',
                    text: '<?php echo addslashes($place['short_desc'] ?? 'Check out this amazing place!'); ?>',
                    url: window.location.href
                });
            } else {
                // Fallback: copy to clipboard
                navigator.clipboard.writeText(window.location.href).then(() => {
                    alert('Link copied to clipboard!');
                });
            }
        }
    </script>
</body>
</html>
