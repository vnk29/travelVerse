<?php
require_once __DIR__ . '/../config.php';
require_once __DIR__ . '/../functions.php';

// Get destination filter from URL
$destination_id = isset($_GET['destination_id']) ? (int)$_GET['destination_id'] : 0;
$location_filter = isset($_GET['location']) ? trim($_GET['location']) : '';
$search_query = isset($_GET['q']) ? trim($_GET['q']) : '';

$cars = [];
$destination = null;
$error = '';
$has_location = false;
$has_destination_id = false;

try {
    $pdo = get_db_connection();
    
    // Check if new columns exist
    $stmt = $pdo->query("SHOW COLUMNS FROM rental_cars");
    $columns = $stmt->fetchAll(PDO::FETCH_COLUMN);
    $has_location = in_array('location', $columns);
    $has_destination_id = in_array('destination_id', $columns);
    
    // If destination_id is provided, get destination details and filter cars
    if ($destination_id > 0) {
        $stmt = $pdo->prepare('SELECT * FROM places WHERE id = ?');
        $stmt->execute([$destination_id]);
        $destination = $stmt->fetch();
    }
    
    // Build query for cars - handle both old and new schema
    if ($has_destination_id) {
        $sql = 'SELECT rc.*, p.name as destination_name, p.location as destination_location 
                FROM rental_cars rc 
                LEFT JOIN places p ON rc.destination_id = p.id 
                WHERE rc.availability_status = "available"';
    } else {
        $sql = 'SELECT rc.* FROM rental_cars rc WHERE rc.availability_status = "available"';
    }
    $params = [];
    
    if ($destination_id > 0 && $has_destination_id) {
        $sql .= ' AND (rc.destination_id = ?';
        $params[] = $destination_id;
        if ($has_location && $destination) {
            $sql .= ' OR rc.location LIKE ?';
            $params[] = '%' . $destination['location'] . '%';
        }
        $sql .= ')';
    } elseif ($destination_id > 0 && $has_location && $destination) {
        $sql .= ' AND rc.location LIKE ?';
        $params[] = '%' . $destination['location'] . '%';
    } elseif ($location_filter && $has_location) {
        $sql .= ' AND rc.location LIKE ?';
        $params[] = '%' . $location_filter . '%';
    }
    
    if ($search_query) {
        $sql .= ' AND (rc.model LIKE ? OR rc.brand LIKE ?';
        $search_param = '%' . $search_query . '%';
        $params[] = $search_param;
        $params[] = $search_param;
        if ($has_location) {
            $sql .= ' OR rc.location LIKE ?';
            $params[] = $search_param;
        }
        $sql .= ')';
    }
    
    $sql .= ' ORDER BY rc.daily_rate ASC';
    
    $stmt = $pdo->prepare($sql);
    $stmt->execute($params);
    $cars = $stmt->fetchAll();
    
} catch (Exception $e) {
    $error = $e->getMessage();
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Rent Cars - Tourism Booking System</title>
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.10.5/font/bootstrap-icons.css">
    <link rel="stylesheet" href="../css/style.css">
    <style>
        body {
            padding-top: 80px;
        }
        main.container {
            padding-top: 2rem;
        }
        .car-card {
            border-radius: 12px;
            overflow: hidden;
            background: #fff;
            box-shadow: 0 4px 6px rgba(0,0,0,0.1);
            transition: transform 0.3s ease, box-shadow 0.3s ease;
            height: 100%;
        }
        .car-card:hover {
            transform: translateY(-5px);
            box-shadow: 0 8px 15px rgba(0,0,0,0.2);
        }
        .car-image {
            width: 100%;
            height: 200px;
            object-fit: cover;
        }
        .car-badge {
            position: absolute;
            top: 10px;
            right: 10px;
            background: rgba(0,0,0,0.7);
            color: white;
            padding: 5px 10px;
            border-radius: 5px;
            font-size: 0.85rem;
        }
        .price-tag {
            font-size: 1.5rem;
            font-weight: 700;
            color: #28a745;
        }
        .filter-section {
            background: #f8f9fa;
            padding: 20px;
            border-radius: 10px;
            margin-bottom: 30px;
        }
        @media (max-width: 768px) {
            body {
                padding-top: 70px;
            }
        }
    </style>
</head>
<body>
    <?php include __DIR__ . '/../includes/header.php'; ?>

    <main class="container my-5">
        <div class="row mb-4">
            <div class="col-12">
                <h1 class="mb-2">Rent a Car</h1>
                <?php if ($destination): ?>
                    <p class="text-muted">Available cars for <strong><?php echo htmlspecialchars($destination['name']); ?></strong> in <?php echo htmlspecialchars($destination['location']); ?></p>
                <?php else: ?>
                    <p class="text-muted">Find the perfect car for your journey</p>
                <?php endif; ?>
            </div>
        </div>

        <!-- Filter Section -->
        <div class="filter-section">
            <form method="GET" action="" class="row g-3">
                <?php if ($destination_id): ?>
                    <input type="hidden" name="destination_id" value="<?php echo $destination_id; ?>">
                <?php endif; ?>
                <div class="col-md-4">
                    <label for="location" class="form-label">Location</label>
                    <input type="text" class="form-control" id="location" name="location" 
                           value="<?php echo htmlspecialchars($location_filter); ?>" 
                           placeholder="Enter city or location">
                </div>
                <div class="col-md-4">
                    <label for="q" class="form-label">Search</label>
                    <input type="text" class="form-control" id="q" name="q" 
                           value="<?php echo htmlspecialchars($search_query); ?>" 
                           placeholder="Search by model or brand">
                </div>
                <div class="col-md-4 d-flex align-items-end">
                    <button type="submit" class="btn btn-primary w-100">
                        <i class="bi bi-search"></i> Search Cars
                    </button>
                </div>
            </form>
        </div>

        <?php if ($error): ?>
            <div class="alert alert-danger">
                <i class="bi bi-exclamation-triangle"></i> Error: <?php echo htmlspecialchars($error); ?>
            </div>
        <?php elseif (empty($cars)): ?>
            <div class="alert alert-info">
                <i class="bi bi-info-circle"></i> No cars available for the selected criteria. 
                <a href="list.php">View all cars</a>
            </div>
        <?php else: ?>
            <div class="row g-4">
                <?php foreach ($cars as $car): ?>
                    <div class="col-lg-4 col-md-6">
                        <div class="car-card">
                            <div class="position-relative">
                                <img src="<?php echo htmlspecialchars(get_car_image($car['brand'], $car['model'], $car['image_url'] ?? null, $car['seats'] ?? null)); ?>" 
                                     alt="<?php echo htmlspecialchars($car['brand'] . ' ' . $car['model']); ?>" 
                                     class="car-image">
                                <div class="car-badge">
                                    <i class="bi bi-check-circle-fill text-success"></i> Available
                                </div>
                            </div>
                            <div class="p-3">
                                <h5 class="mb-2"><?php echo htmlspecialchars($car['brand'] . ' ' . $car['model']); ?></h5>
                                <div class="d-flex justify-content-between align-items-center mb-2">
                                    <span class="text-muted">
                                        <i class="bi bi-people"></i> <?php echo $car['seats']; ?> Seats
                                    </span>
                                    <span class="price-tag">
                                        ₹<?php echo number_format($car['daily_rate'], 0); ?>/day
                                    </span>
                                </div>
                                <?php if (isset($car['location']) && $car['location']): ?>
                                    <p class="text-muted small mb-2">
                                        <i class="bi bi-geo-alt"></i> <?php echo htmlspecialchars($car['location']); ?>
                                    </p>
                                <?php endif; ?>
                                <div class="d-grid gap-2">
                                    <a href="car-details.php?id=<?php echo $car['id']; ?><?php echo $destination_id ? '&destination_id=' . $destination_id : ''; ?>" 
                                       class="btn btn-primary">
                                        <i class="bi bi-eye"></i> View Details
                                    </a>
                                </div>
                            </div>
                        </div>
                    </div>
                <?php endforeach; ?>
            </div>
        <?php endif; ?>
    </main>

    <?php include __DIR__ . '/../includes/footer.php'; ?>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>

