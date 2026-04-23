<?php
require_once __DIR__ . '/../functions.php';
require_login();

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $tour_id = isset($_POST['tour_id']) ? (int)$_POST['tour_id'] : 0;
    $guests = isset($_POST['guests']) ? (int)$_POST['guests'] : 1;
    $start_date = isset($_POST['start_date']) ? $_POST['start_date'] : '';

    if ($tour_id && $guests > 0) {
        try {
            $pdo = get_db_connection();
            
            // Get tour price
            $stmt = $pdo->prepare('SELECT price FROM tours WHERE id = ?');
            $stmt->execute([$tour_id]);
            $tour = $stmt->fetch();
            
            if ($tour) {
                $total_amount = $tour['price'] * $guests;
                
                // Create booking
                $stmt = $pdo->prepare('INSERT INTO bookings (user_id, booking_type, total_amount, status) VALUES (?, ?, ?, ?)');
                $stmt->execute([$_SESSION['user_id'], 'tour', $total_amount, 'pending']);
                $booking_id = $pdo->lastInsertId();
                
                // Create booking item
                $stmt = $pdo->prepare('INSERT INTO booking_items (booking_id, item_type, item_id, item_name, quantity, unit_price, subtotal, start_date) VALUES (?, ?, ?, ?, ?, ?, ?, ?)');
                $stmt->execute([$booking_id, 'tour', $tour_id, 'Tour Booking', $guests, $tour['price'], $total_amount, $start_date]);
                
                header('Location: ../user/my-bookings.php?success=1');
                exit;
            }
        } catch (Exception $e) {
            $error = $e->getMessage();
        }
    }
}

// Get tour details if tour_id in URL
$tour_id = isset($_GET['tour_id']) ? (int)$_GET['tour_id'] : 0;
$tour = null;
if ($tour_id) {
    try {
        $pdo = get_db_connection();
        $stmt = $pdo->prepare('SELECT * FROM tours WHERE id = ?');
        $stmt->execute([$tour_id]);
        $tour = $stmt->fetch();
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
    <title>Book Tour</title>
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css">
    <link rel="stylesheet" href="../css/style.css">
</head>
<body>
    <nav class="navbar navbar-expand-lg navbar-dark bg-dark">
        <div class="container-fluid">
            <a class="navbar-brand" href="../index.php">🌍 Tourism Booking</a>
            <button class="navbar-toggler" type="button" data-bs-toggle="collapse" data-bs-target="#navbarNav">
                <span class="navbar-toggler-icon"></span>
            </button>
            <div class="collapse navbar-collapse" id="navbarNav">
                <ul class="navbar-nav ms-auto">
                    <li class="nav-item"><a class="nav-link" href="../index.php">Home</a></li>
                    <li class="nav-item"><a class="nav-link" href="tour-listing.php">Tours</a></li>
                    <li class="nav-item"><a class="nav-link" href="../user/dashboard.php">Dashboard</a></li>
                </ul>
            </div>
        </div>
    </nav>

    <main class="container my-5">
        <div class="row justify-content-center">
            <div class="col-md-8">
                <h1 class="mb-4">Book a Tour</h1>

                <?php if (isset($error)): ?>
                    <div class="alert alert-danger"><?php echo htmlspecialchars($error); ?></div>
                <?php endif; ?>

                <form method="POST" onsubmit="return validateForm(this)" class="card">
                    <div class="card-body">
                        <div class="mb-3">
                            <label for="tour_id" class="form-label">Select Tour *</label>
                            <select class="form-select" id="tour_id" name="tour_id" required>
                                <option value="">-- Choose a tour --</option>
                                <?php
                                try {
                                    $pdo = get_db_connection();
                                    $stmt = $pdo->query('SELECT id, title, price FROM tours ORDER BY title');
                                    $available_tours = $stmt->fetchAll();
                                    foreach ($available_tours as $t):
                                ?>
                                    <option value="<?php echo $t['id']; ?>" <?php echo ($tour && $tour['id'] === $t['id']) ? 'selected' : ''; ?>>
                                        <?php echo htmlspecialchars($t['title']); ?> - <?php echo format_currency($t['price']); ?>
                                    </option>
                                <?php
                                    endforeach;
                                } catch (Exception $e) {
                                    echo '<option value="">Error loading tours</option>';
                                }
                                ?>
                            </select>
                        </div>

                        <div class="mb-3">
                            <label for="guests" class="form-label">Number of Guests *</label>
                            <input type="number" class="form-control" id="guests" name="guests" min="1" value="1" required>
                        </div>

                        <div class="mb-3">
                            <label for="start_date" class="form-label">Preferred Start Date</label>
                            <input type="date" class="form-control" id="start_date" name="start_date">
                        </div>

                        <div class="d-grid gap-2">
                            <button type="submit" class="btn btn-primary btn-lg">Book Now</button>
                            <a href="tour-listing.php" class="btn btn-outline-secondary">Cancel</a>
                        </div>
                    </div>
                </form>
            </div>
        </div>
    </main>

    <footer class="bg-dark text-white text-center py-4 mt-5">
        <p>&copy; 2025 Tourism Booking System. All rights reserved.</p>
    </footer>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
    <script src="../js/validation.js"></script>
</body>
</html>
