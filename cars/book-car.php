<?php
require_once __DIR__ . '/../config.php';
require_once __DIR__ . '/../functions.php';
require_login();

$car_id = isset($_GET['id']) ? (int)$_GET['id'] : 0;
$destination_id = isset($_GET['destination_id']) ? (int)$_GET['destination_id'] : 0;
$car = null;
$destination = null;
$error = '';
$success = false;

// Handle booking submission
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $car_id = isset($_POST['car_id']) ? (int)$_POST['car_id'] : 0;
    $destination_id = isset($_POST['destination_id']) ? (int)$_POST['destination_id'] : 0;
    $start_date = isset($_POST['start_date']) ? trim($_POST['start_date']) : '';
    $end_date = isset($_POST['end_date']) ? trim($_POST['end_date']) : '';
    $pickup_location = isset($_POST['pickup_location']) ? trim($_POST['pickup_location']) : '';

    if ($car_id && $start_date && $end_date && $pickup_location) {
        try {
            $pdo = get_db_connection();
            
            // Get car details
            $stmt = $pdo->prepare('SELECT * FROM rental_cars WHERE id = ? AND availability_status = "available"');
            $stmt->execute([$car_id]);
            $car = $stmt->fetch();
            
            if (!$car) {
                $error = 'Car not available or not found';
            } else {
                // Get destination if provided
                $destination = null;
                if ($destination_id > 0) {
                    $stmt = $pdo->prepare('SELECT * FROM places WHERE id = ?');
                    $stmt->execute([$destination_id]);
                    $destination = $stmt->fetch();
                }
                
                // Validate dates
                $start = new DateTime($start_date);
                $end = new DateTime($end_date);
                $today = new DateTime();
                $today->setTime(0, 0, 0);
                $start->setTime(0, 0, 0);
                $end->setTime(0, 0, 0);
                
                if ($start < $today) {
                    $error = 'Pickup date cannot be in the past';
                } elseif ($end < $start) {
                    $error = 'Return date must be after pickup date';
                } else {
                    // Calculate number of days
                    $days = $start->diff($end)->days + 1;
                    
                    if ($days > 0) {
                        $total_amount = $car['daily_rate'] * $days;
                        
                        // Create booking
                        $stmt = $pdo->prepare('INSERT INTO bookings (user_id, booking_type, total_amount, status, notes) VALUES (?, ?, ?, ?, ?)');
                        $destination_name = $destination ? $destination['name'] : 'your destination';
                        $notes = "Car rental for " . $destination_name . ". Pickup: " . $pickup_location;
                        $stmt->execute([$_SESSION['user_id'], 'car_rental', $total_amount, 'pending', $notes]);
                        $booking_id = $pdo->lastInsertId();
                        
                        // Create booking item
                        $car_name = $car['brand'] . ' ' . $car['model'];
                        $stmt = $pdo->prepare('INSERT INTO booking_items (booking_id, item_type, item_id, item_name, quantity, unit_price, subtotal, start_date, end_date) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?)');
                        $stmt->execute([
                            $booking_id, 
                            'car', 
                            $car_id, 
                            $car_name, 
                            1, 
                            $car['daily_rate'], 
                            $total_amount, 
                            $start_date, 
                            $end_date
                        ]);
                        
                        // Update car availability (optional - you might want to keep it available until confirmed)
                        // $stmt = $pdo->prepare('UPDATE rental_cars SET availability_status = "rented" WHERE id = ?');
                        // $stmt->execute([$car_id]);
                        
                        header('Location: ../user/my-bookings.php?success=1&booking_id=' . $booking_id);
                        exit;
                    } else {
                        $error = 'Invalid date range';
                    }
                }
            }
        } catch (Exception $e) {
            $error = 'Booking failed: ' . $e->getMessage();
        }
    } else {
        $error = 'Please fill all required fields';
    }
}

// Get car and destination details
try {
    $pdo = get_db_connection();
    
    // Check if destination_id column exists
    $stmt = $pdo->query("SHOW COLUMNS FROM rental_cars");
    $columns = $stmt->fetchAll(PDO::FETCH_COLUMN);
    $has_destination_id = in_array('destination_id', $columns);
    
    if ($car_id) {
        // Build query based on whether destination_id column exists
        if ($has_destination_id) {
            $stmt = $pdo->prepare('SELECT rc.*, p.name as destination_name, p.location as destination_location 
                                  FROM rental_cars rc 
                                  LEFT JOIN places p ON rc.destination_id = p.id 
                                  WHERE rc.id = ?');
        } else {
            $stmt = $pdo->prepare('SELECT rc.* FROM rental_cars rc WHERE rc.id = ?');
        }
        $stmt->execute([$car_id]);
        $car = $stmt->fetch();
    }
    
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
    <title>Book Car - Tourism Booking System</title>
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
        .booking-summary {
            background: #f8f9fa;
            border-radius: 10px;
            padding: 20px;
        }
        .car-preview {
            width: 100%;
            height: 200px;
            object-fit: cover;
            border-radius: 10px;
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
        <div class="row justify-content-center">
            <div class="col-lg-8">
                <h1 class="mb-4">Book Car Rental</h1>

                <?php if ($error): ?>
                    <div class="alert alert-danger">
                        <i class="bi bi-exclamation-triangle"></i> <?php echo htmlspecialchars($error); ?>
                    </div>
                <?php endif; ?>

                <?php if (!$car): ?>
                    <div class="alert alert-warning">Car not found.</div>
                <?php else: ?>
                    <div class="row">
                        <div class="col-md-8">
                            <form method="POST" id="bookingForm" onsubmit="return validateBookingForm()">
                                <input type="hidden" name="car_id" value="<?php echo $car['id']; ?>">
                                <?php if ($destination_id): ?>
                                    <input type="hidden" name="destination_id" value="<?php echo $destination_id; ?>">
                                <?php endif; ?>

                                <div class="card mb-4">
                                    <div class="card-body">
                                        <h5 class="card-title">Rental Details</h5>
                                        
                                        <div class="mb-3">
                                            <label for="start_date" class="form-label">Pickup Date *</label>
                                            <input type="date" class="form-control" id="start_date" name="start_date" 
                                                   min="<?php echo date('Y-m-d'); ?>" required>
                                        </div>

                                        <div class="mb-3">
                                            <label for="end_date" class="form-label">Return Date *</label>
                                            <input type="date" class="form-control" id="end_date" name="end_date" 
                                                   min="<?php echo date('Y-m-d'); ?>" required>
                                        </div>

                                        <div class="mb-3">
                                            <label for="pickup_location" class="form-label">Pickup Location *</label>
                                            <input type="text" class="form-control" id="pickup_location" name="pickup_location" 
                                                   value="<?php echo htmlspecialchars(isset($car['location']) && $car['location'] ? $car['location'] : ''); ?>" 
                                                   placeholder="Enter pickup location" required>
                                        </div>
                                    </div>
                                </div>

                                <div class="card mb-4">
                                    <div class="card-body">
                                        <h5 class="card-title">Personal Information</h5>
                                        <p class="text-muted">We'll use your account information for this booking.</p>
                                        <p><strong>Name:</strong> <?php echo htmlspecialchars($_SESSION['user_name'] ?? 'N/A'); ?></p>
                                        <p><strong>Email:</strong> <?php echo htmlspecialchars($_SESSION['user_email'] ?? 'N/A'); ?></p>
                                    </div>
                                </div>

                                <button type="submit" class="btn btn-primary btn-lg w-100">
                                    <i class="bi bi-check-circle"></i> Confirm Booking
                                </button>
                            </form>
                        </div>

                        <div class="col-md-4">
                            <div class="booking-summary">
                                <h5 class="mb-3">Booking Summary</h5>
                                
                                <?php if (isset($car['image_url']) && $car['image_url']): ?>
                                    <img src="<?php echo htmlspecialchars($car['image_url']); ?>" 
                                         alt="<?php echo htmlspecialchars($car['brand'] . ' ' . $car['model']); ?>" 
                                         class="car-preview mb-3">
                                <?php else: ?>
                                    <img src="https://images.unsplash.com/photo-1606664515524-ed2f786a0bd6?w=800" 
                                         alt="Car" 
                                         class="car-preview mb-3">
                                <?php endif; ?>
                                
                                <h6><?php echo htmlspecialchars($car['brand'] . ' ' . $car['model']); ?></h6>
                                <p class="text-muted small mb-3">
                                    <i class="bi bi-people"></i> <?php echo isset($car['seats']) ? $car['seats'] : 'N/A'; ?> Seats<br>
                                    <i class="bi bi-geo-alt"></i> <?php echo htmlspecialchars(isset($car['location']) && $car['location'] ? $car['location'] : 'Multiple locations'); ?>
                                </p>

                                <?php if ($destination && isset($destination['name']) && isset($destination['location'])): ?>
                                    <div class="alert alert-info small mb-3">
                                        <strong>Destination:</strong><br>
                                        <?php echo htmlspecialchars($destination['name']); ?><br>
                                        <small><?php echo htmlspecialchars($destination['location']); ?></small>
                                    </div>
                                <?php endif; ?>

                                <div class="border-top pt-3">
                                    <div class="d-flex justify-content-between mb-2">
                                        <span>Daily Rate:</span>
                                        <strong>₹<?php echo number_format(isset($car['daily_rate']) ? $car['daily_rate'] : 0, 0); ?></strong>
                                    </div>
                                    <div class="d-flex justify-content-between mb-2">
                                        <span>Days:</span>
                                        <strong id="days-count">-</strong>
                                    </div>
                                    <div class="border-top pt-2 mt-2">
                                        <div class="d-flex justify-content-between">
                                            <strong>Total Amount:</strong>
                                            <strong class="text-success" id="total-amount">₹0</strong>
                                        </div>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>
                <?php endif; ?>
            </div>
        </div>
    </main>

    <?php include __DIR__ . '/../includes/footer.php'; ?>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
    <script>
        const dailyRate = <?php echo ($car && isset($car['daily_rate'])) ? $car['daily_rate'] : 0; ?>;
        
        function calculateTotal() {
            const startDate = document.getElementById('start_date').value;
            const endDate = document.getElementById('end_date').value;
            
            if (startDate && endDate) {
                const start = new Date(startDate + 'T00:00:00');
                const end = new Date(endDate + 'T00:00:00');
                
                if (end >= start) {
                    const diffTime = Math.abs(end - start);
                    const diffDays = Math.ceil(diffTime / (1000 * 60 * 60 * 24)) + 1;
                    
                    document.getElementById('days-count').textContent = diffDays + ' day(s)';
                    document.getElementById('total-amount').textContent = '₹' + (dailyRate * diffDays).toLocaleString('en-IN');
                } else {
                    document.getElementById('days-count').textContent = '-';
                    document.getElementById('total-amount').textContent = '₹0';
                }
            } else {
                document.getElementById('days-count').textContent = '-';
                document.getElementById('total-amount').textContent = '₹0';
            }
        }
        
        document.getElementById('start_date').addEventListener('change', function() {
            const startDate = this.value;
            const endDateInput = document.getElementById('end_date');
            if (startDate) {
                endDateInput.min = startDate;
            }
            calculateTotal();
        });
        
        document.getElementById('end_date').addEventListener('change', calculateTotal);
        
        function validateBookingForm() {
            const startDate = document.getElementById('start_date').value;
            const endDate = document.getElementById('end_date').value;
            const pickupLocation = document.getElementById('pickup_location').value.trim();
            
            if (!startDate || !endDate || !pickupLocation) {
                alert('Please fill all required fields');
                return false;
            }
            
            const start = new Date(startDate + 'T00:00:00');
            const end = new Date(endDate + 'T00:00:00');
            const today = new Date();
            today.setHours(0, 0, 0, 0);
            
            if (start < today) {
                alert('Pickup date cannot be in the past');
                return false;
            }
            
            if (end < start) {
                alert('Return date must be after or equal to pickup date');
                return false;
            }
            
            if (pickupLocation.length < 3) {
                alert('Please enter a valid pickup location');
                return false;
            }
            
            return true;
        }
        
        // Initialize calculation on page load
        document.addEventListener('DOMContentLoaded', function() {
            calculateTotal();
        });
    </script>
</body>
</html>

