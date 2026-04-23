<?php
require_once __DIR__ . '/config.php';
require_once __DIR__ . '/functions.php';
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>About - Tourism Booking System</title>
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css">
    <link rel="stylesheet" href="css/style.css">
</head>
<body>
    <?php include __DIR__ . '/includes/header.php'; ?>

    <header class="bg-info text-white py-5">
        <div class="container">
            <h1 class="display-4">About Us</h1>
        </div>
    </header>

    <main class="container my-5">
        <div class="page-section">
        <div class="row">
            <div class="col-md-8">
                <h2 class="mb-4">About Tourism Booking System</h2>
                <p class="lead">We are committed to providing you with the best tourism experiences worldwide.</p>
                <p>Our platform connects travelers with amazing tour packages, tourist destinations, and affordable car rentals. Whether you're looking for adventure, relaxation, or cultural experiences, we have something for everyone.</p>
                
                <h3 class="mt-4">Why Choose Us?</h3>
                <ul class="list-group mb-4">
                    <li class="list-group-item">✅ Best prices guaranteed</li>
                    <li class="list-group-item">✅ Wide variety of tours and destinations</li>
                    <li class="list-group-item">✅ 24/7 customer support</li>
                    <li class="list-group-item">✅ Secure booking system</li>
                    <li class="list-group-item">✅ Easy cancellation policy</li>
                </ul>

                <h3>Contact Us</h3>
                <p>Email: info@tourism-booking.com</p>
                <p>Phone: +1 (555) 123-4567</p>
            </div>
        </div>
        </div>
    </main>

    <?php include __DIR__ . '/includes/footer.php'; ?>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>
