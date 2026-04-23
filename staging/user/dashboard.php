<?php
require_once __DIR__ . '/../functions.php';
require_login();
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>User Dashboard</title>
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css">
    <link rel="stylesheet" href="../css/style.css">
</head>
<body>
    <?php include __DIR__ . '/../includes/header.php'; ?>

    <header class="bg-secondary text-white py-5">
        <div class="container">
            <h1 class="display-4">Dashboard</h1>
            <p class="lead">Welcome, User ID: <?php echo htmlspecialchars($_SESSION['user_id']); ?></p>
        </div>
    </header>

    <main class="container my-5">
        <div class="page-section">
        <div class="row">
            <div class="col-md-4 mb-4">
                <div class="card">
                    <div class="card-body">
                        <h5 class="card-title">📋 My Bookings</h5>
                        <p class="card-text">View and manage your tour bookings.</p>
                        <a href="my-bookings.php" class="btn btn-primary">View Bookings</a>
                    </div>
                </div>
            </div>
            <div class="col-md-4 mb-4">
                <div class="card">
                    <div class="card-body">
                        <h5 class="card-title">👤 Profile</h5>
                        <p class="card-text">Update your profile information.</p>
                        <a href="profile.php" class="btn btn-primary">Edit Profile</a>
                    </div>
                </div>
            </div>
            <div class="col-md-4 mb-4">
                <div class="card">
                    <div class="card-body">
                        <h5 class="card-title">🎫 New Booking</h5>
                        <p class="card-text">Book a new tour package.</p>
                        <a href="../tours/book-tour.php" class="btn btn-primary">Book Now</a>
                    </div>
                </div>
            </div>
        </div>
        </div>
    </main>

    <?php include __DIR__ . '/../includes/footer.php'; ?>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>
