<?php
require_once __DIR__ . '/../functions.php';
require_admin();

$message = '';
$error = '';

// Handle delete tour
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action']) && $_POST['action'] === 'delete') {
    $tour_id = intval($_POST['tour_id'] ?? 0);
    
    if ($tour_id) {
        try {
            $pdo = get_db_connection();
            $stmt = $pdo->prepare('DELETE FROM tours WHERE id = ?');
            $stmt->execute([$tour_id]);
            $message = 'Tour deleted successfully.';
        } catch (Exception $e) {
            $error = 'Error deleting tour: ' . $e->getMessage();
        }
    }
}

// Handle add/edit tour
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action']) && ($_POST['action'] === 'add' || $_POST['action'] === 'edit')) {
    $title = sanitize($_POST['title'] ?? '');
    $short_desc = sanitize($_POST['short_desc'] ?? '');
    $description = sanitize($_POST['description'] ?? '');
    $duration_days = intval($_POST['duration_days'] ?? 0);
    $price = floatval($_POST['price'] ?? 0);
    $max_guests = intval($_POST['max_guests'] ?? 50);
    $image_url = sanitize($_POST['image_url'] ?? '');
    $itinerary = sanitize($_POST['itinerary'] ?? '');
    
    // Handle image file upload
    if (isset($_FILES['image_file']) && $_FILES['image_file']['error'] === UPLOAD_ERR_OK) {
        $upload_dir = __DIR__ . '/../uploads/tours/';
        if (!is_dir($upload_dir)) {
            mkdir($upload_dir, 0755, true);
        }
        
        $file_ext = strtolower(pathinfo($_FILES['image_file']['name'], PATHINFO_EXTENSION));
        $allowed_exts = ['jpg', 'jpeg', 'png', 'gif', 'webp'];
        
        if (in_array($file_ext, $allowed_exts)) {
            $new_filename = 'tour_' . ($_POST['action'] === 'edit' ? intval($_POST['tour_id'] ?? 0) : time()) . '_' . time() . '.' . $file_ext;
            $upload_path = $upload_dir . $new_filename;
            
            if (move_uploaded_file($_FILES['image_file']['tmp_name'], $upload_path)) {
                $image_url = '/tourism/uploads/tours/' . $new_filename;
            } else {
                $error = 'Failed to upload image file.';
            }
        } else {
            $error = 'Invalid image file type. Allowed: ' . implode(', ', $allowed_exts);
        }
    }
    
    if ($title && $price > 0) {
        try {
            $pdo = get_db_connection();
            
            if ($_POST['action'] === 'add') {
                $stmt = $pdo->prepare('INSERT INTO tours (title, short_desc, description, duration_days, price, max_guests, image_url, itinerary) VALUES (?, ?, ?, ?, ?, ?, ?, ?)');
                $stmt->execute([$title, $short_desc, $description, $duration_days, $price, $max_guests, $image_url, $itinerary]);
                $message = 'Tour added successfully.';
            } else {
                $tour_id = intval($_POST['tour_id'] ?? 0);
                if ($tour_id) {
                    // If no new image uploaded and no URL provided, keep existing image
                    if (empty($image_url) && isset($_POST['keep_existing_image'])) {
                        $stmt = $pdo->prepare('SELECT image_url FROM tours WHERE id = ?');
                        $stmt->execute([$tour_id]);
                        $existing = $stmt->fetch();
                        $image_url = $existing['image_url'] ?? '';
                    }
                    
                    $stmt = $pdo->prepare('UPDATE tours SET title = ?, short_desc = ?, description = ?, duration_days = ?, price = ?, max_guests = ?, image_url = ?, itinerary = ? WHERE id = ?');
                    $stmt->execute([$title, $short_desc, $description, $duration_days, $price, $max_guests, $image_url, $itinerary, $tour_id]);
                    $message = 'Tour updated successfully.';
                }
            }
        } catch (Exception $e) {
            $error = 'Error saving tour: ' . $e->getMessage();
        }
    } else {
        $error = 'Please fill in all required fields (Title and Price are required).';
    }
}

// Get tour for editing
$edit_tour = null;
if (isset($_GET['edit'])) {
    try {
        $pdo = get_db_connection();
        $stmt = $pdo->prepare('SELECT * FROM tours WHERE id = ?');
        $stmt->execute([intval($_GET['edit'])]);
        $edit_tour = $stmt->fetch();
    } catch (Exception $e) {
        $error = 'Error loading tour: ' . $e->getMessage();
    }
}

// Get all tours
try {
    $pdo = get_db_connection();
    $search = $_GET['search'] ?? '';
    $query = 'SELECT t.*, 
              (SELECT COUNT(*) FROM tour_dates WHERE tour_id = t.id) as date_count,
              (SELECT COUNT(*) FROM booking_items WHERE item_type = "tour" AND item_id = t.id) as booking_count
              FROM tours t';
    
    if ($search) {
        $query .= ' WHERE t.title LIKE ? OR t.short_desc LIKE ?';
        $query .= ' ORDER BY t.created_at DESC';
        $stmt = $pdo->prepare($query);
        $search_term = "%$search%";
        $stmt->execute([$search_term, $search_term]);
    } else {
        $query .= ' ORDER BY t.created_at DESC';
        $stmt = $pdo->query($query);
    }
    
    $tours = $stmt->fetchAll();
} catch (Exception $e) {
    $error = 'Error loading tours: ' . $e->getMessage();
    $tours = [];
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Manage Tours - Admin</title>
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.0/font/bootstrap-icons.css">
    <link rel="stylesheet" href="/tourism/css/header-adaptive.css">
    <link rel="stylesheet" href="/tourism/admin/css/admin-sidebar.css">
    <style>
        body { background: #f5f7fa; }
        .admin-header {
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            color: white;
            padding: 2rem 0;
            margin-bottom: 2rem;
        }
        .content-card {
            background: white;
            border-radius: 10px;
            padding: 1.5rem;
            box-shadow: 0 2px 10px rgba(0,0,0,0.1);
        }
        .save-button-section {
            background: #f8f9fa;
            border-top: 3px solid #0d6efd;
            padding: 1.5rem;
            margin: 2rem -1.5rem -1.5rem;
            border-radius: 0 0 10px 10px;
        }
        .btn-save-primary {
            background: linear-gradient(135deg, #0d6efd 0%, #0a58ca 100%);
            border: none;
            box-shadow: 0 4px 15px rgba(13, 110, 253, 0.3);
            transition: all 0.3s ease;
        }
        .btn-save-primary:hover {
            transform: translateY(-2px);
            box-shadow: 0 6px 20px rgba(13, 110, 253, 0.4);
        }
    </style>
</head>
<body class="page-admin">
    <?php include __DIR__ . '/../includes/header.php'; ?>

    <div class="admin-header">
        <div class="container">
            <h1><i class="bi bi-map"></i> Manage Tours</h1>
        </div>
    </div>

    <div class="container mb-5">
        <?php if ($message): ?>
            <div class="alert alert-success alert-dismissible fade show">
                <?php echo htmlspecialchars($message); ?>
                <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
            </div>
        <?php endif; ?>

        <?php if ($error): ?>
            <div class="alert alert-danger alert-dismissible fade show">
                <?php echo htmlspecialchars($error); ?>
                <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
            </div>
        <?php endif; ?>

        <div class="row">
            <div class="col-md-3">
                <?php include __DIR__ . '/includes/sidebar.php'; ?>
            </div>

            <div class="col-md-9">
                <!-- Add/Edit Form -->
                <div class="content-card mb-4">
                    <h4><?php echo $edit_tour ? 'Edit Tour' : 'Add New Tour'; ?></h4>
                    <form method="POST" class="mt-3" enctype="multipart/form-data">
                        <input type="hidden" name="action" value="<?php echo $edit_tour ? 'edit' : 'add'; ?>">
                        <?php if ($edit_tour): ?>
                            <input type="hidden" name="tour_id" value="<?php echo $edit_tour['id']; ?>">
                            <input type="hidden" name="keep_existing_image" value="1">
                        <?php endif; ?>
                        
                        <div class="row">
                            <div class="col-md-6 mb-3">
                                <label class="form-label">Title *</label>
                                <input type="text" name="title" class="form-control" required value="<?php echo htmlspecialchars($edit_tour['title'] ?? ''); ?>">
                            </div>
                            <div class="col-md-6 mb-3">
                                <label class="form-label">Price (₹) *</label>
                                <input type="number" name="price" class="form-control" step="0.01" required value="<?php echo $edit_tour['price'] ?? ''; ?>">
                            </div>
                        </div>
                        
                        <div class="mb-3">
                            <label class="form-label">Short Description</label>
                            <input type="text" name="short_desc" class="form-control" value="<?php echo htmlspecialchars($edit_tour['short_desc'] ?? ''); ?>">
                        </div>
                        
                        <div class="mb-3">
                            <label class="form-label">Description</label>
                            <textarea name="description" class="form-control" rows="4"><?php echo htmlspecialchars($edit_tour['description'] ?? ''); ?></textarea>
                        </div>
                        
                        <div class="row">
                            <div class="col-md-4 mb-3">
                                <label class="form-label">Duration (Days)</label>
                                <input type="number" name="duration_days" class="form-control" value="<?php echo $edit_tour['duration_days'] ?? ''; ?>">
                            </div>
                            <div class="col-md-4 mb-3">
                                <label class="form-label">Max Guests</label>
                                <input type="number" name="max_guests" class="form-control" value="<?php echo $edit_tour['max_guests'] ?? 50; ?>">
                            </div>
                            <div class="col-md-4 mb-3">
                                <label class="form-label">Image URL</label>
                                <input type="url" name="image_url" class="form-control" value="<?php echo htmlspecialchars($edit_tour['image_url'] ?? ''); ?>" placeholder="Or upload image below">
                            </div>
                        </div>
                        
                        <div class="mb-3">
                            <label class="form-label">Upload Image File</label>
                            <input type="file" name="image_file" class="form-control" accept="image/jpeg,image/jpg,image/png,image/gif,image/webp">
                            <small class="text-muted">Upload an image file (JPG, PNG, GIF, WEBP) or provide an image URL above. Max size: 5MB</small>
                            <?php if ($edit_tour && !empty($edit_tour['image_url'])): ?>
                                <div class="mt-2">
                                    <small class="text-muted">Current image:</small><br>
                                    <img src="<?php echo htmlspecialchars($edit_tour['image_url']); ?>" alt="Current tour image" style="max-width: 200px; max-height: 150px; border-radius: 8px; margin-top: 8px; border: 1px solid #ddd;">
                                </div>
                            <?php endif; ?>
                        </div>
                        
                        <div class="mb-3">
                            <label class="form-label">Itinerary</label>
                            <textarea name="itinerary" class="form-control" rows="3"><?php echo htmlspecialchars($edit_tour['itinerary'] ?? ''); ?></textarea>
                        </div>
                        
                        <div class="save-button-section">
                            <div class="d-flex gap-3 align-items-center flex-wrap">
                                <button type="submit" class="btn btn-save-primary btn-lg px-5 text-white">
                                    <i class="bi bi-save"></i> <strong>SAVE</strong> <?php echo $edit_tour ? 'CHANGES' : 'TOUR'; ?>
                                </button>
                                <?php if ($edit_tour): ?>
                                    <a href="manage-tours.php" class="btn btn-secondary btn-lg">Cancel</a>
                                <?php endif; ?>
                                <div class="ms-auto text-muted">
                                    <i class="bi bi-info-circle"></i> <small>Fields marked with * are required</small>
                                </div>
                            </div>
                        </div>
                    </form>
                </div>

                <!-- Tours List -->
                <div class="content-card">
                    <div class="d-flex justify-content-between align-items-center mb-4">
                        <h4>All Tours (<?php echo count($tours); ?>)</h4>
                        <form method="GET" class="d-flex gap-2">
                            <input type="text" name="search" class="form-control" placeholder="Search tours..." value="<?php echo htmlspecialchars($search ?? ''); ?>">
                            <button type="submit" class="btn btn-primary"><i class="bi bi-search"></i></button>
                            <a href="manage-tours.php" class="btn btn-secondary"><i class="bi bi-arrow-clockwise"></i></a>
                        </form>
                    </div>

                    <?php if (empty($tours)): ?>
                        <div class="alert alert-info">No tours found.</div>
                    <?php else: ?>
                        <div class="table-responsive">
                            <table class="table table-hover">
                                <thead>
                                    <tr>
                                        <th>ID</th>
                                        <th>Title</th>
                                        <th>Duration</th>
                                        <th>Price</th>
                                        <th>Max Guests</th>
                                        <th>Dates</th>
                                        <th>Bookings</th>
                                        <th>Actions</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    <?php foreach ($tours as $tour): ?>
                                        <tr>
                                            <td><?php echo $tour['id']; ?></td>
                                            <td>
                                                <div><strong><?php echo htmlspecialchars($tour['title']); ?></strong></div>
                                                <small class="text-muted"><?php echo htmlspecialchars(substr($tour['short_desc'] ?? '', 0, 50)); ?>...</small>
                                            </td>
                                            <td><?php echo $tour['duration_days'] ?? 'N/A'; ?> days</td>
                                            <td><?php echo format_currency($tour['price']); ?></td>
                                            <td><?php echo $tour['max_guests']; ?></td>
                                            <td><?php echo $tour['date_count']; ?> dates</td>
                                            <td><?php echo $tour['booking_count']; ?></td>
                                            <td>
                                                <a href="manage-tours.php?edit=<?php echo $tour['id']; ?>" class="btn btn-sm btn-warning" title="Edit">
                                                    <i class="bi bi-pencil"></i>
                                                </a>
                                                <a href="/tourism/tours/tour-detail.php?id=<?php echo $tour['id']; ?>" class="btn btn-sm btn-info" title="View" target="_blank">
                                                    <i class="bi bi-eye"></i>
                                                </a>
                                                <form method="POST" style="display: inline;" onsubmit="return confirm('Are you sure you want to delete this tour? This action cannot be undone.');">
                                                    <input type="hidden" name="action" value="delete">
                                                    <input type="hidden" name="tour_id" value="<?php echo $tour['id']; ?>">
                                                    <button type="submit" class="btn btn-sm btn-danger" title="Delete">
                                                        <i class="bi bi-trash"></i>
                                                    </button>
                                                </form>
                                            </td>
                                        </tr>
                                    <?php endforeach; ?>
                                </tbody>
                            </table>
                        </div>
                    <?php endif; ?>
                </div>
            </div>
        </div>
    </div>

    <?php include __DIR__ . '/../includes/footer.php'; ?>
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>

