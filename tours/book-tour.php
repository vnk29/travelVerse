<?php
require_once __DIR__ . '/../functions.php';
require_login();

// Get URL parameters
$url_tour_id = isset($_GET['tour_id']) ? (int)$_GET['tour_id'] : 0;
$url_date = isset($_GET['date']) ? $_GET['date'] : '';
$url_travelers = isset($_GET['travelers']) ? (int)$_GET['travelers'] : 0;

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $tour_id = isset($_POST['tour_id']) ? (int)$_POST['tour_id'] : 0;
    $guests = isset($_POST['guests']) ? (int)$_POST['guests'] : 1;
    $start_date = isset($_POST['start_date']) ? $_POST['start_date'] : '';

    if ($tour_id && $guests > 0) {
        try {
            $pdo = get_db_connection();
            
            // Check if using new schema (tour_id) or old schema (id)
            $columns = [];
            $stmt = $pdo->query("SHOW COLUMNS FROM tours");
            $columns = $stmt->fetchAll(PDO::FETCH_COLUMN);
            $useNewSchema = in_array('tour_id', $columns);
            
            $idField = $useNewSchema ? 'tour_id' : 'id';
            $titleField = $useNewSchema ? 'tour_name' : 'title';
            
            // Get tour details
            $stmt = $pdo->prepare("SELECT $idField, $titleField, price FROM tours WHERE $idField = ?");
            $stmt->execute([$tour_id]);
            $tour = $stmt->fetch();
            
            if ($tour) {
                $tourName = $tour[$titleField];
                $actualTourId = $tour[$idField];
                
                // Store booking data in session for checkout
                $_SESSION['booking'] = [
                    'tour_id' => $actualTourId,
                    'tour_name' => $tourName,
                    'price' => (float)$tour['price'],
                    'quantity' => $guests,
                    'start_date' => $start_date
                ];
                
                // Redirect to checkout
                header('Location: ../checkout.php');
                exit;
            }
        } catch (Exception $e) {
            $error = $e->getMessage();
        }
    }
}

// If all required parameters are in URL, process booking immediately
if ($url_tour_id && $url_travelers > 0 && $url_date) {
    try {
        $pdo = get_db_connection();
        
        // Check if using new schema (tour_id) or old schema (id)
        $columns = [];
        $stmt = $pdo->query("SHOW COLUMNS FROM tours");
        $columns = $stmt->fetchAll(PDO::FETCH_COLUMN);
        $useNewSchema = in_array('tour_id', $columns);
        
        $idField = $useNewSchema ? 'tour_id' : 'id';
        $titleField = $useNewSchema ? 'tour_name' : 'title';
        
        // Get tour details
        $stmt = $pdo->prepare("SELECT $idField, $titleField, price FROM tours WHERE $idField = ?");
        $stmt->execute([$url_tour_id]);
        $tour = $stmt->fetch();
        
        if ($tour) {
            $tourName = $tour[$titleField];
            $actualTourId = $tour[$idField];
            
            // Store booking data in session for checkout
            $_SESSION['booking'] = [
                'tour_id' => $actualTourId,
                'tour_name' => $tourName,
                'price' => (float)$tour['price'],
                'quantity' => $url_travelers,
                'start_date' => $url_date
            ];
            
            // Redirect to checkout immediately
            header('Location: ../checkout.php');
            exit;
        }
    } catch (Exception $e) {
        $error = $e->getMessage();
    }
}

// Get tour details if tour_id in URL (for form display)
$tour = null;
$selected_tour_id = 0;
if ($url_tour_id) {
    try {
        $pdo = get_db_connection();
        
        // Check if using new schema (tour_id) or old schema (id)
        $columns = [];
        $stmt = $pdo->query("SHOW COLUMNS FROM tours");
        $columns = $stmt->fetchAll(PDO::FETCH_COLUMN);
        $useNewSchema = in_array('tour_id', $columns);
        
        $idField = $useNewSchema ? 'tour_id' : 'id';
        $stmt = $pdo->prepare("SELECT * FROM tours WHERE $idField = ?");
        $stmt->execute([$url_tour_id]);
        $tour = $stmt->fetch();
        
        if ($tour) {
            $selected_tour_id = $tour[$idField];
        }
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
                <ul class="navbar-nav ms-auto align-items-center">
                    <li class="nav-item"><a class="nav-link" href="../index.php">Home</a></li>
                    <li class="nav-item"><a class="nav-link" href="tours.php">Tours</a></li>
                    <li class="nav-item"><a class="nav-link" href="../places/search-places.php">Destinations</a></li>
                    <li class="nav-item"><a class="nav-link" href="../about.php">About</a></li>
                    <?php if (!is_logged_in()): ?>
                        <li class="nav-item ms-3"><a class="btn btn-primary" href="../user/login.php">Sign In</a></li>
                        <li class="nav-item ms-2 d-none d-lg-block"><a class="btn btn-icon text-white" href="../user/register.php" title="Create account"><i class="bi bi-person-plus" aria-hidden="true"></i></a></li>
                    <?php else: ?>
                        <?php if (!is_admin()): ?>
                            <li class="nav-item"><a class="nav-link" href="../user/dashboard.php">Dashboard</a></li>
                        <?php endif; ?>
                        <li class="nav-item dropdown">
                            <a class="nav-link dropdown-toggle d-flex align-items-center" href="#" id="userMenu" role="button" data-bs-toggle="dropdown" aria-expanded="false">
                                <i class="bi bi-person-circle" style="font-size:1.2rem; margin-right:6px;" aria-hidden="true"></i>
                                <span><?php echo htmlspecialchars($_SESSION['user_name'] ?? $_SESSION['user_email'] ?? 'Account'); ?></span>
                            </a>
                            <ul class="dropdown-menu dropdown-menu-end" aria-labelledby="userMenu">
                                <?php if (is_admin()): ?>
                                    <li><a class="dropdown-item" href="../admin/dashboard.php"><i class="bi bi-speedometer2"></i> Admin Panel</a></li>
                                    <li><hr class="dropdown-divider"></li>
                                <?php else: ?>
                                    <li><a class="dropdown-item" href="../user/dashboard.php">Dashboard</a></li>
                                    <li><a class="dropdown-item" href="../user/my-bookings.php">My Bookings</a></li>
                                <?php endif; ?>
                                <li><a class="dropdown-item" href="../user/settings.php">Settings</a></li>
                                <li><hr class="dropdown-divider"></li>
                                <li><a class="dropdown-item text-danger" href="../user/logout.php">Logout</a></li>
                            </ul>
                        </li>
                    <?php endif; ?>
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
                                    
                                    // Check schema
                                    $columns = [];
                                    $stmt = $pdo->query("SHOW COLUMNS FROM tours");
                                    $columns = $stmt->fetchAll(PDO::FETCH_COLUMN);
                                    $useNewSchema = in_array('tour_id', $columns);
                                    
                                    $idField = $useNewSchema ? 'tour_id' : 'id';
                                    $titleField = $useNewSchema ? 'tour_name' : 'title';
                                    
                                    $stmt = $pdo->query("SELECT $idField, $titleField, price FROM tours ORDER BY $titleField");
                                    $available_tours = $stmt->fetchAll();
                                    foreach ($available_tours as $t):
                                        $tId = $t[$idField];
                                        $tTitle = $t[$titleField];
                                        $isSelected = ($selected_tour_id && $selected_tour_id == $tId);
                                ?>
                                    <option value="<?php echo $tId; ?>" <?php echo $isSelected ? 'selected' : ''; ?>>
                                        <?php echo htmlspecialchars($tTitle); ?> - <?php echo format_currency($t['price']); ?>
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
                            <input type="number" class="form-control" id="guests" name="guests" min="1" value="<?php echo $url_travelers > 0 ? $url_travelers : 1; ?>" required>
                        </div>

                        <div class="mb-3">
                            <label for="start_date" class="form-label">Preferred Start Date</label>
                            <input type="date" class="form-control" id="start_date" name="start_date" value="<?php echo htmlspecialchars($url_date); ?>">
                        </div>

                        <div class="d-grid gap-2">
                            <button type="submit" class="btn btn-primary btn-lg">Book Now</button>
                            <a href="tours.php" class="btn btn-outline-secondary">Cancel</a>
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
