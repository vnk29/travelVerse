<?php
require_once __DIR__ . '/../functions.php';
$id = isset($_GET['id']) ? (int)$_GET['id'] : 0;

try {
    $pdo = get_db_connection();
    $stmt = $pdo->prepare('SELECT * FROM tours WHERE id = ?');
    $stmt->execute([$id]);
    $tour = $stmt->fetch();
} catch (Exception $e) {
    $tour = null;
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Tour Details</title>
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css">
    <link rel="stylesheet" href="../css/style.css">
</head>
<body>
        <?php include __DIR__ . '/../includes/header.php'; ?>

    <main class="container my-5">
        <?php if ($tour): ?>
            <div class="row">
                <div class="col-md-8">
                    <h1 class="mb-4"><?php echo htmlspecialchars($tour['title']); ?></h1>
                    <p class="lead text-muted"><?php echo htmlspecialchars($tour['short_desc']); ?></p>
                    
                    <div class="card mb-4">
                        <div class="card-body">
                            <h5 class="card-title">Tour Details</h5>
                            <p><strong>Duration:</strong> <?php echo $tour['duration_days']; ?> days</p>
                            <p><strong>Price:</strong> <span class="text-success fs-5"><?php echo format_currency($tour['price']); ?></span></p>
                            <p><strong>Max Guests:</strong> <?php echo $tour['max_guests']; ?></p>
                        </div>
                    </div>

                    <div class="card">
                        <div class="card-body">
                            <h5 class="card-title">Description</h5>
                            <p><?php echo nl2br(htmlspecialchars($tour['description'])); ?></p>
                        </div>
                    </div>

                    <?php if ($tour['itinerary']): ?>
                        <div class="card mt-4">
                            <div class="card-body">
                                <h5 class="card-title">Itinerary</h5>
                                <p><?php echo nl2br(htmlspecialchars($tour['itinerary'])); ?></p>
                            </div>
                        </div>
                    <?php endif; ?>
                </div>

                <div class="col-md-4">
                    <div class="card sticky-top">
                        <div class="card-body">
                            <h5 class="card-title">Book This Tour</h5>
                            <p class="display-6 text-success mb-3"><?php echo format_currency($tour['price']); ?></p>
                            <a href="book-tour.php?tour_id=<?php echo $tour['id']; ?>" class="btn btn-primary w-100 mb-2">Book Now</a>
                            <a href="tour-listing.php" class="btn btn-outline-secondary w-100">Back to Tours</a>
                        </div>
                    </div>
                </div>
            </div>
        <?php else: ?>
            <div class="alert alert-warning">
                <h4>Tour not found.</h4>
                <p><a href="tour-listing.php" class="btn btn-primary">Back to Tours</a></p>
            </div>
        <?php endif; ?>
    </main>

    <?php include __DIR__ . '/../includes/footer.php'; ?>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>
