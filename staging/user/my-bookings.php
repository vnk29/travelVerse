<?php
require_once __DIR__ . '/../functions.php';
require_login();

try {
    $pdo = get_db_connection();
    $stmt = $pdo->prepare('SELECT b.*, COUNT(bi.id) as item_count FROM bookings b LEFT JOIN booking_items bi ON b.id = bi.booking_id WHERE b.user_id = ? GROUP BY b.id ORDER BY b.created_at DESC');
    $stmt->execute([$_SESSION['user_id']]);
    $bookings = $stmt->fetchAll();
} catch (Exception $e) {
    $bookings = [];
    $error = $e->getMessage();
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>My Bookings</title>
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css">
    <link rel="stylesheet" href="../css/style.css">
</head>
<body>
    <?php include __DIR__ . '/../includes/header.php'; ?>

    <header class="bg-info text-white py-5">
        <div class="container">
            <h1 class="display-4">My Bookings</h1>
        </div>
    </header>

    <main class="container my-5">
        <?php if (isset($error)): ?>
            <div class="alert alert-danger"><?php echo htmlspecialchars($error); ?></div>
        <?php endif; ?>

        <?php if (empty($bookings)): ?>
            <div class="alert alert-info">
                <h4>No bookings yet</h4>
                <p>You haven't booked any tours yet. <a href="../tours/book-tour.php" class="btn btn-primary btn-sm">Book a tour now</a></p>
            </div>
        <?php else: ?>
            <div class="table-responsive">
                <table class="table table-striped table-hover">
                    <thead class="table-dark">
                        <tr>
                            <th>Booking ID</th>
                            <th>Type</th>
                            <th>Amount</th>
                            <th>Status</th>
                            <th>Payment</th>
                            <th>Date</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($bookings as $booking): ?>
                            <tr>
                                <td>#<?php echo $booking['id']; ?></td>
                                <td><?php echo htmlspecialchars(ucfirst(str_replace('_', ' ', $booking['booking_type']))); ?></td>
                                <td class="text-success fw-bold"><?php echo format_currency($booking['total_amount']); ?></td>
                                <td>
                                    <span class="badge bg-<?php
                                        echo match($booking['status']) {
                                            'pending' => 'warning',
                                            'confirmed' => 'success',
                                            'completed' => 'info',
                                            'cancelled' => 'danger',
                                            default => 'secondary'
                                        };
                                    ?>">
                                        <?php echo htmlspecialchars(ucfirst($booking['status'])); ?>
                                    </span>
                                </td>
                                <td>
                                    <span class="badge bg-<?php echo ($booking['payment_status'] === 'paid') ? 'success' : 'warning'; ?>">
                                        <?php echo htmlspecialchars(ucfirst($booking['payment_status'])); ?>
                                    </span>
                                </td>
                                <td><?php echo date('M d, Y', strtotime($booking['created_at'])); ?></td>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>

            <div class="mt-4">
                <a href="../tours/book-tour.php" class="btn btn-primary">Book Another Tour</a>
                <a href="dashboard.php" class="btn btn-outline-secondary">Back to Dashboard</a>
            </div>
        <?php endif; ?>
    </main>

    <?php include __DIR__ . '/../includes/footer.php'; ?>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>
