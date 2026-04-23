<?php
require_once __DIR__ . '/../functions.php';
require_login();

$action = $_GET['action'] ?? 'list';
$review_id = isset($_GET['id']) ? (int)$_GET['id'] : 0;

// Handle form submissions
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $action = $_POST['action'] ?? 'add';
    $tour_id = isset($_POST['tour_id']) ? (int)$_POST['tour_id'] : 0;
    $place_id = isset($_POST['place_id']) ? (int)$_POST['place_id'] : 0;
    $rating = isset($_POST['rating']) ? (int)$_POST['rating'] : 5;
    $comment = isset($_POST['comment']) ? trim($_POST['comment']) : '';
    
    try {
        $pdo = get_db_connection();
        
        // Check if reviews table exists
        $stmt = $pdo->query("SHOW TABLES LIKE 'reviews'");
        if ($stmt->rowCount() == 0) {
            $error = 'Reviews table does not exist. Please run the migration script.';
        } else {
            $user_id = $_SESSION['user_id'];
            
            if ($action === 'add') {
                // Check if review already exists
                $stmt = $pdo->prepare('SELECT id FROM reviews WHERE user_id = ? AND ((tour_id = ? AND tour_id > 0) OR (place_id = ? AND place_id > 0))');
                $stmt->execute([$user_id, $tour_id, $place_id]);
                if ($stmt->fetch()) {
                    $error = 'You have already reviewed this item.';
                } else {
                    $stmt = $pdo->prepare('INSERT INTO reviews (user_id, tour_id, place_id, rating, comment, created_at) VALUES (?, ?, ?, ?, ?, NOW())');
                    $stmt->execute([$user_id, $tour_id ?: null, $place_id ?: null, $rating, $comment]);
                    $success = 'Review added successfully!';
                }
            } elseif ($action === 'edit' && $review_id) {
                $stmt = $pdo->prepare('UPDATE reviews SET rating = ?, comment = ?, updated_at = NOW() WHERE id = ? AND user_id = ?');
                $stmt->execute([$rating, $comment, $review_id, $user_id]);
                $success = 'Review updated successfully!';
            } elseif ($action === 'delete' && $review_id) {
                $stmt = $pdo->prepare('DELETE FROM reviews WHERE id = ? AND user_id = ?');
                $stmt->execute([$review_id, $user_id]);
                $success = 'Review deleted successfully!';
            }
        }
    } catch (Exception $e) {
        $error = $e->getMessage();
    }
}

try {
    $pdo = get_db_connection();
    $user_id = $_SESSION['user_id'];
    
    // Check if reviews table exists
    $stmt = $pdo->query("SHOW TABLES LIKE 'reviews'");
    if ($stmt->rowCount() == 0) {
        $reviews = [];
        $error = 'Reviews table does not exist. Please run the migration script.';
    } else {
        // Get user reviews
        $stmt = $pdo->prepare('SELECT r.*, 
            t.title as tour_title, t.image_url as tour_image,
            p.name as place_name, p.image_url as place_image
            FROM reviews r
            LEFT JOIN tours t ON r.tour_id = t.id
            LEFT JOIN places p ON r.place_id = p.id
            WHERE r.user_id = ?
            ORDER BY r.created_at DESC');
        $stmt->execute([$user_id]);
        $reviews = $stmt->fetchAll();
    }
    
    // Get review for editing
    $edit_review = null;
    if ($action === 'edit' && $review_id) {
        $stmt = $pdo->prepare('SELECT * FROM reviews WHERE id = ? AND user_id = ?');
        $stmt->execute([$review_id, $user_id]);
        $edit_review = $stmt->fetch();
    }
} catch (Exception $e) {
    $reviews = [];
    $error = $e->getMessage() ?? $error ?? null;
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>My Reviews - TravelVerse</title>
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
        
        .review-card {
            background: var(--card-bg);
            border-radius: 16px;
            padding: 1.5rem;
            margin-bottom: 1.5rem;
            border: 1px solid rgba(255, 255, 255, 0.1);
        }
        
        .review-header {
            display: flex;
            gap: 1rem;
            margin-bottom: 1rem;
        }
        
        .review-image {
            width: 80px;
            height: 80px;
            border-radius: 12px;
            object-fit: cover;
        }
        
        .review-title {
            font-size: 1.25rem;
            font-weight: 700;
            margin-bottom: 0.25rem;
        }
        
        .review-rating {
            color: #fbbf24;
            font-size: 1.1rem;
        }
        
        .review-comment {
            color: var(--text-secondary);
            line-height: 1.6;
            margin-bottom: 1rem;
        }
        
        .review-date {
            color: var(--text-secondary);
            font-size: 0.85rem;
        }
        
        .review-actions {
            display: flex;
            gap: 0.5rem;
        }
        
        .star-rating {
            display: flex;
            gap: 0.25rem;
            font-size: 1.5rem;
            cursor: pointer;
        }
        
        .star-rating .bi-star {
            color: #6b7280;
        }
        
        .star-rating .bi-star-fill {
            color: #fbbf24;
        }
        
        .empty-state {
            text-align: center;
            padding: 4rem 2rem;
        }
    </style>
</head>
<body>
    <?php include __DIR__ . '/../includes/header.php'; ?>
    
    <div class="page-header">
        <div class="container">
            <h1 class="text-white mb-0"><i class="bi bi-star-fill me-2"></i>My Reviews</h1>
            <p class="text-white-50 mt-2 mb-0">Manage your reviews and ratings</p>
        </div>
    </div>
    
    <main class="container">
        <?php if (isset($success)): ?>
            <div class="alert alert-success alert-dismissible fade show">
                <?php echo htmlspecialchars($success); ?>
                <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
            </div>
        <?php endif; ?>
        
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
        
        <?php if ($action === 'edit' && $edit_review): ?>
            <div class="card bg-dark text-white mb-4">
                <div class="card-body">
                    <h4 class="mb-4">Edit Review</h4>
                    <form method="POST">
                        <input type="hidden" name="action" value="edit">
                        <input type="hidden" name="review_id" value="<?php echo $edit_review['id']; ?>">
                        <div class="mb-3">
                            <label class="form-label">Rating</label>
                            <div class="star-rating" id="editRating">
                                <?php for ($i = 1; $i <= 5; $i++): ?>
                                    <i class="bi bi-star<?php echo $i <= $edit_review['rating'] ? '-fill' : ''; ?>" data-rating="<?php echo $i; ?>"></i>
                                <?php endfor; ?>
                            </div>
                            <input type="hidden" name="rating" id="editRatingValue" value="<?php echo $edit_review['rating']; ?>">
                        </div>
                        <div class="mb-3">
                            <label class="form-label">Comment</label>
                            <textarea class="form-control bg-secondary border-secondary text-white" name="comment" rows="5" required><?php echo htmlspecialchars($edit_review['comment']); ?></textarea>
                        </div>
                        <div class="d-flex gap-2">
                            <button type="submit" class="btn btn-primary">Update Review</button>
                            <a href="reviews.php" class="btn btn-secondary">Cancel</a>
                        </div>
                    </form>
                </div>
            </div>
        <?php endif; ?>
        
        <?php if (empty($reviews)): ?>
            <div class="empty-state">
                <i class="bi bi-star" style="font-size: 5rem; opacity: 0.3;"></i>
                <h3>No Reviews Yet</h3>
                <p class="text-muted">You haven't written any reviews yet. Share your experiences!</p>
                <a href="../tours/tours.php" class="btn btn-primary btn-lg mt-3">
                    <i class="bi bi-compass me-2"></i>Explore Tours
                </a>
            </div>
        <?php else: ?>
            <?php foreach ($reviews as $review): 
                $name = $review['tour_title'] ?? $review['place_name'] ?? 'Unknown';
                $image = $review['tour_image'] ?? $review['place_image'] ?? '../images/default.jpg';
            ?>
                <div class="review-card">
                    <div class="review-header">
                        <img src="<?php echo htmlspecialchars($image); ?>" 
                             alt="<?php echo htmlspecialchars($name); ?>" 
                             class="review-image"
                             onerror="this.src='data:image/svg+xml,%3Csvg xmlns=%22http://www.w3.org/2000/svg%22 width=%2280%22 height=%2280%22%3E%3Crect width=%2280%22 height=%2280%22 fill=%22%23f97316%22/%3E%3Ctext x=%2250%25%22 y=%2250%25%22 text-anchor=%22middle%22 dy=%22.3em%22 fill=%22%23fff%22 font-size=%2224%22%3E<?php echo strtoupper(substr($name, 0, 1)); ?>%3C/text%3E%3C/svg%3E'">
                        <div class="flex-grow-1">
                            <div class="review-title"><?php echo htmlspecialchars($name); ?></div>
                            <div class="review-rating">
                                <?php for ($i = 1; $i <= 5; $i++): ?>
                                    <i class="bi bi-star<?php echo $i <= $review['rating'] ? '-fill' : ''; ?>"></i>
                                <?php endfor; ?>
                            </div>
                            <div class="review-date">
                                <i class="bi bi-calendar me-1"></i>
                                <?php echo date('F d, Y', strtotime($review['created_at'])); ?>
                            </div>
                        </div>
                    </div>
                    <div class="review-comment"><?php echo nl2br(htmlspecialchars($review['comment'])); ?></div>
                    <div class="review-actions">
                        <a href="reviews.php?action=edit&id=<?php echo $review['id']; ?>" class="btn btn-sm btn-outline-primary">
                            <i class="bi bi-pencil me-1"></i>Edit
                        </a>
                        <button class="btn btn-sm btn-outline-danger" onclick="deleteReview(<?php echo $review['id']; ?>)">
                            <i class="bi bi-trash me-1"></i>Delete
                        </button>
                    </div>
                </div>
            <?php endforeach; ?>
        <?php endif; ?>
    </main>
    
    <?php include __DIR__ . '/../includes/footer.php'; ?>
    
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
    <script>
        // Star rating for edit form
        const editRating = document.getElementById('editRating');
        if (editRating) {
            editRating.querySelectorAll('.bi-star, .bi-star-fill').forEach(star => {
                star.addEventListener('click', function() {
                    const rating = parseInt(this.getAttribute('data-rating'));
                    document.getElementById('editRatingValue').value = rating;
                    editRating.querySelectorAll('i').forEach((s, i) => {
                        s.className = i < rating ? 'bi bi-star-fill' : 'bi bi-star';
                    });
                });
            });
        }
        
        function deleteReview(reviewId) {
            if (confirm('Are you sure you want to delete this review?')) {
                const form = document.createElement('form');
                form.method = 'POST';
                form.innerHTML = `
                    <input type="hidden" name="action" value="delete">
                    <input type="hidden" name="review_id" value="${reviewId}">
                `;
                document.body.appendChild(form);
                form.submit();
            }
        }
    </script>
</body>
</html>
