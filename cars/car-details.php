<?php
require_once __DIR__ . '/../config.php';
require_once __DIR__ . '/../functions.php';

$id = isset($_GET['id']) ? (int)$_GET['id'] : 0;
$destination_id = isset($_GET['destination_id']) ? (int)$_GET['destination_id'] : 0;
$car = null;
$destination = null;
$error = '';

try {
    $pdo = get_db_connection();
    
    // Check if destination_id column exists
    $stmt = $pdo->query("SHOW COLUMNS FROM rental_cars");
    $columns = $stmt->fetchAll(PDO::FETCH_COLUMN);
    $has_destination_id = in_array('destination_id', $columns);
    
    // Get car details
    if ($has_destination_id) {
        $stmt = $pdo->prepare('SELECT rc.*, p.name as destination_name, p.location as destination_location 
                              FROM rental_cars rc 
                              LEFT JOIN places p ON rc.destination_id = p.id 
                              WHERE rc.id = ?');
    } else {
        $stmt = $pdo->prepare('SELECT rc.* FROM rental_cars rc WHERE rc.id = ?');
    }
    $stmt->execute([$id]);
    $car = $stmt->fetch();
    
    // Get destination details if provided
    if ($destination_id > 0) {
        $stmt = $pdo->prepare('SELECT * FROM places WHERE id = ?');
        $stmt->execute([$destination_id]);
        $destination = $stmt->fetch();
    }
    
} catch (Exception $e) {
    $error = $e->getMessage();
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Car Details - Tourism Booking System</title>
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
        .car-image-large {
            width: 100%;
            height: 400px;
            object-fit: cover;
            border-radius: 10px;
        }
        .feature-icon {
            font-size: 2rem;
            color: #007bff;
            margin-bottom: 10px;
        }
        .price-display {
            font-size: 2.5rem;
            font-weight: 700;
            color: #28a745;
        }
        .booking-card {
            background: #f8f9fa;
            border-radius: 10px;
            padding: 20px;
            position: sticky;
            top: 100px;
        }
        @media (max-width: 768px) {
            body {
                padding-top: 70px;
            }
            .booking-card {
                position: static;
            }
        }
    </style>
</head>
<body>
    <?php include __DIR__ . '/../includes/header.php'; ?>

    <main class="container my-5">
        <?php if ($error): ?>
            <div class="alert alert-danger">Error: <?php echo htmlspecialchars($error); ?></div>
        <?php elseif (!$car): ?>
            <div class="alert alert-warning">Car not found.</div>
        <?php else: ?>
            <div class="row">
                <div class="col-md-8">
                    <div class="mb-4">
                        <img src="<?php echo htmlspecialchars(get_car_image($car['brand'], $car['model'], $car['image_url'] ?? null, $car['seats'] ?? null)); ?>" 
                             alt="<?php echo htmlspecialchars($car['brand'] . ' ' . $car['model']); ?>" 
                             class="car-image-large">
                    </div>

                    <h1 class="mb-3"><?php echo htmlspecialchars($car['brand'] . ' ' . $car['model']); ?></h1>
                    
                    <div class="row mb-4">
                        <div class="col-md-6">
                            <div class="text-center p-3 border rounded">
                                <div class="feature-icon">
                                    <i class="bi bi-people"></i>
                                </div>
                                <h5><?php echo $car['seats']; ?> Seats</h5>
                                <p class="text-muted mb-0">Comfortable seating</p>
                            </div>
                        </div>
                        <div class="col-md-6">
                            <div class="text-center p-3 border rounded">
                                <div class="feature-icon">
                                    <i class="bi bi-geo-alt"></i>
                                </div>
                                <h5><?php echo htmlspecialchars(isset($car['location']) && $car['location'] ? $car['location'] : 'Multiple locations'); ?></h5>
                                <p class="text-muted mb-0">Pickup location</p>
                            </div>
                        </div>
                    </div>

                    <div class="card mb-4">
                        <div class="card-body">
                            <h5 class="card-title">Car Details</h5>
                            <table class="table">
                                <tr>
                                    <th>Brand:</th>
                                    <td><?php echo htmlspecialchars($car['brand']); ?></td>
                                </tr>
                                <tr>
                                    <th>Model:</th>
                                    <td><?php echo htmlspecialchars($car['model']); ?></td>
                                </tr>
                                <tr>
                                    <th>Plate Number:</th>
                                    <td><?php echo htmlspecialchars($car['plate_number']); ?></td>
                                </tr>
                                <tr>
                                    <th>Seating Capacity:</th>
                                    <td><?php echo $car['seats']; ?> passengers</td>
                                </tr>
                                <tr>
                                    <th>Location:</th>
                                    <td>
                                        <i class="bi bi-geo-alt"></i> 
                                        <?php echo htmlspecialchars(isset($car['location']) && $car['location'] ? $car['location'] : 'Contact for details'); ?>
                                    </td>
                                </tr>
                                <tr>
                                    <th>Status:</th>
                                    <td>
                                        <span class="badge bg-success">Available</span>
                                    </td>
                                </tr>
                            </table>
                        </div>
                    </div>

                    <?php if ($destination && isset($destination['name']) && isset($destination['location'])): ?>
                        <div class="alert alert-info">
                            <i class="bi bi-info-circle"></i> 
                            This car is available for your trip to <strong><?php echo htmlspecialchars($destination['name']); ?></strong> 
                            in <?php echo htmlspecialchars($destination['location']); ?>
                        </div>
                    <?php endif; ?>
                </div>

                <div class="col-md-4">
                    <div class="booking-card">
                        <h4 class="mb-3">Book This Car</h4>
                        <div class="mb-4">
                            <div class="price-display mb-2">
                                ₹<?php echo number_format($car['daily_rate'], 0); ?>
                            </div>
                            <p class="text-muted">per day</p>
                        </div>

                        <?php if (is_logged_in()): ?>
                            <a href="book-car.php?id=<?php echo $car['id']; ?><?php echo $destination_id ? '&destination_id=' . $destination_id : ''; ?>" 
                               class="btn btn-primary btn-lg w-100 mb-3">
                                <i class="bi bi-calendar-check"></i> Book Now
                            </a>
                        <?php else: ?>
                            <div class="alert alert-warning">
                                <i class="bi bi-exclamation-triangle"></i> 
                                Please <a href="../user/login.php">login</a> to book this car.
                            </div>
                        <?php endif; ?>

                        <div class="mt-4">
                            <h6>What's Included:</h6>
                            <ul class="list-unstyled">
                                <li><i class="bi bi-check-circle text-success"></i> Full insurance coverage</li>
                                <li><i class="bi bi-check-circle text-success"></i> 24/7 roadside assistance</li>
                                <li><i class="bi bi-check-circle text-success"></i> Free cancellation</li>
                                <li><i class="bi bi-check-circle text-success"></i> Flexible pickup/drop-off</li>
                            </ul>
                        </div>
                    </div>
                </div>
            </div>
        <?php endif; ?>
    </main>

    <?php include __DIR__ . '/../includes/footer.php'; ?>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>

