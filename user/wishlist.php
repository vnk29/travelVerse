<?php
require_once __DIR__ . '/../functions.php';
require_login();

try {
    $pdo = get_db_connection();
    $user_id = $_SESSION['user_id'];
    
    // Check if wishlist table exists - use a more reliable method
    try {
        $stmt = $pdo->query("SELECT 1 FROM wishlist LIMIT 1");
        $table_exists = true;
    } catch (PDOException $e) {
        // Table doesn't exist or there's an error
        if (strpos($e->getMessage(), "doesn't exist") !== false || 
            strpos($e->getMessage(), "Unknown table") !== false) {
            $table_exists = false;
        } else {
            // Some other error, re-throw it
            throw $e;
        }
    }
    
    if (!$table_exists) {
        $wishlist_items = [];
        $error = 'Wishlist table does not exist. Please run the migration script.';
    } else {
        // Table exists, fetch wishlist items
        $stmt = $pdo->prepare('SELECT w.*, 
            p.name as place_name, p.image_url as place_image, p.location, p.entry_fee, p.id as place_id,
            t.title as tour_title, t.image_url as tour_image, t.price as tour_price, t.id as tour_id
            FROM wishlist w
            LEFT JOIN places p ON (w.destination_type = "place" AND w.destination_id = p.id)
            LEFT JOIN tours t ON (w.destination_type = "tour" AND w.destination_id = t.id)
            WHERE w.user_id = ?
            ORDER BY w.created_at DESC');
        $stmt->execute([$user_id]);
        $wishlist_items = $stmt->fetchAll();
    }
} catch (Exception $e) {
    $wishlist_items = [];
    $error = 'Error loading wishlist: ' . $e->getMessage();
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>My Wishlist - TravelVerse</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.10.5/font/bootstrap-icons.css" rel="stylesheet">
    <style>
        :root {
            --primary-gradient: linear-gradient(135deg, #f97316 0%, #3b82f6 100%);
            --dark-bg: #0f172a;
            --card-bg: #1e293b;
            --text-primary: #f1f5f9;
            --text-secondary: #94a3b8;
        }
        
        body {
            background: var(--dark-bg);
            color: var(--text-primary);
            min-height: 100vh;
            padding-top: 80px;
        }
        
        .page-header {
            background: var(--primary-gradient);
            padding: 3rem 0;
            margin-bottom: 3rem;
        }
        
        .wishlist-card {
            background: var(--card-bg);
            border-radius: 16px;
            overflow: hidden;
            border: 1px solid rgba(255, 255, 255, 0.1);
            transition: transform 0.3s ease, box-shadow 0.3s ease;
            height: 100%;
            display: flex;
            flex-direction: column;
        }
        
        .wishlist-card:hover {
            transform: translateY(-8px);
            box-shadow: 0 12px 40px rgba(0, 0, 0, 0.3);
        }
        
        .wishlist-image {
            width: 100%;
            height: 250px;
            object-fit: cover;
            background: var(--primary-gradient);
        }
        
        .wishlist-body {
            padding: 1.5rem;
            flex: 1;
            display: flex;
            flex-direction: column;
        }
        
        .wishlist-title {
            font-size: 1.25rem;
            font-weight: 700;
            margin-bottom: 0.5rem;
            color: var(--text-primary);
        }
        
        .wishlist-location {
            color: var(--text-secondary);
            font-size: 0.9rem;
            margin-bottom: 1rem;
        }
        
        .wishlist-price {
            font-size: 1.5rem;
            font-weight: 700;
            background: var(--primary-gradient);
            -webkit-background-clip: text;
            -webkit-text-fill-color: transparent;
            margin-bottom: 1rem;
        }
        
        .wishlist-actions {
            display: flex;
            gap: 0.5rem;
            margin-top: auto;
        }
        
        .btn-wishlist-remove {
            background: rgba(220, 53, 69, 0.2);
            border: 1px solid rgba(220, 53, 69, 0.5);
            color: #dc3545;
            transition: all 0.3s;
        }
        
        .btn-wishlist-remove:hover {
            background: rgba(220, 53, 69, 0.3);
            border-color: #dc3545;
            color: #fff;
        }
        
        .empty-state {
            text-align: center;
            padding: 4rem 2rem;
        }
        
        .empty-state i {
            font-size: 5rem;
            opacity: 0.3;
            margin-bottom: 1rem;
        }
    </style>
</head>
<body>
    <?php include __DIR__ . '/../includes/header.php'; ?>
    
    <div class="page-header">
        <div class="container">
            <h1 class="text-white mb-0"><i class="bi bi-heart-fill me-2"></i>My Wishlist</h1>
            <p class="text-white-50 mt-2 mb-0">Your saved destinations and tours</p>
        </div>
    </div>
    
    <main class="container">
        <?php if (isset($error)): ?>
            <div class="alert alert-danger alert-dismissible fade show">
                <?php echo htmlspecialchars($error); ?>
                <?php if (strpos($error, 'table does not exist') !== false): ?>
                    <br><br>
                    <a href="create-missing-tables.php?run=create" class="btn btn-sm btn-warning" target="_blank">
                        <i class="bi bi-tools me-1"></i>Run Migration Script
                    </a>
                <?php endif; ?>
                <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
            </div>
        <?php endif; ?>
        
        <?php if (empty($wishlist_items)): ?>
            <div class="empty-state">
                <i class="bi bi-heart"></i>
                <h3>Your Wishlist is Empty</h3>
                <p class="text-muted">Start exploring and save your favorite destinations!</p>
                <div class="mt-4">
                    <a href="../tours/tours.php" class="btn btn-primary btn-lg me-2">
                        <i class="bi bi-compass me-2"></i>Browse Tours
                    </a>
                    <a href="../places/search-places.php" class="btn btn-outline-primary btn-lg">
                        <i class="bi bi-geo-alt me-2"></i>Explore Destinations
                    </a>
                </div>
            </div>
        <?php else: ?>
            <div class="row g-4">
                <?php foreach ($wishlist_items as $item): 
                    $name = $item['place_name'] ?? $item['tour_title'] ?? 'Unknown';
                    $image = $item['place_image'] ?? $item['tour_image'] ?? '../images/default.jpg';
                    $location = $item['location'] ?? '';
                    $price = $item['entry_fee'] ?? $item['tour_price'] ?? 0;
                    $type = $item['destination_type'];
                    $item_id = $item['place_id'] ?? $item['tour_id'] ?? 0;
                    $detail_url = $type === 'place' ? '../places/place-details.php?id=' . $item_id : '../tours/tour-detail.php?id=' . $item_id;
                ?>
                    <div class="col-lg-4 col-md-6">
                        <div class="wishlist-card">
                            <img src="<?php echo htmlspecialchars($image); ?>" 
                                 alt="<?php echo htmlspecialchars($name); ?>" 
                                 class="wishlist-image"
                                 onerror="this.src='data:image/svg+xml,%3Csvg xmlns=%22http://www.w3.org/2000/svg%22 width=%22400%22 height=%22250%22%3E%3Crect width=%22400%22 height=%22250%22 fill=%22%23f97316%22/%3E%3Ctext x=%2250%25%22 y=%2250%25%22 text-anchor=%22middle%22 dy=%22.3em%22 fill=%22%23fff%22 font-size=%2240%22%3E<?php echo strtoupper(substr($name, 0, 1)); ?>%3C/text%3E%3C/svg%3E'">
                            <div class="wishlist-body">
                                <div class="wishlist-title"><?php echo htmlspecialchars($name); ?></div>
                                <?php if ($location): ?>
                                    <div class="wishlist-location">
                                        <i class="bi bi-geo-alt me-1"></i><?php echo htmlspecialchars($location); ?>
                                    </div>
                                <?php endif; ?>
                                <?php if ($price > 0): ?>
                                    <div class="wishlist-price"><?php echo format_currency($price); ?></div>
                                <?php endif; ?>
                                <div class="wishlist-actions">
                                    <a href="<?php echo $detail_url; ?>" class="btn btn-primary flex-fill">
                                        <i class="bi bi-eye me-1"></i>View Details
                                    </a>
                                    <button class="btn btn-wishlist-remove" onclick="removeFromWishlist(<?php echo $item['id']; ?>)">
                                        <i class="bi bi-heart-fill"></i>
                                    </button>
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
    <script>
        function removeFromWishlist(wishlistId) {
            if (confirm('Remove this item from your wishlist?')) {
                fetch('api/remove-wishlist.php', {
                    method: 'POST',
                    headers: {'Content-Type': 'application/json'},
                    body: JSON.stringify({wishlist_id: wishlistId})
                })
                .then(response => response.json())
                .then(data => {
                    if (data.success) {
                        location.reload();
                    } else {
                        alert(data.message || 'Error removing item');
                    }
                })
                .catch(error => {
                    console.error('Error:', error);
                    alert('An error occurred. Please try again.');
                });
            }
        }
    </script>
</body>
</html>
