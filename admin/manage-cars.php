<?php
require_once __DIR__ . '/../functions.php';
require_admin();

$message = '';
$error = '';

// Handle delete car
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action']) && $_POST['action'] === 'delete') {
    $car_id = intval($_POST['car_id'] ?? 0);
    
    if ($car_id) {
        try {
            $pdo = get_db_connection();
            $stmt = $pdo->prepare('DELETE FROM rental_cars WHERE id = ?');
            $stmt->execute([$car_id]);
            $message = 'Car deleted successfully.';
        } catch (Exception $e) {
            $error = 'Error deleting car: ' . $e->getMessage();
        }
    }
}

// Handle add/edit car
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action']) && ($_POST['action'] === 'add' || $_POST['action'] === 'edit')) {
    $model = sanitize($_POST['model'] ?? '');
    $brand = sanitize($_POST['brand'] ?? '');
    $plate_number = sanitize($_POST['plate_number'] ?? '');
    $seats = intval($_POST['seats'] ?? 5);
    $daily_rate = floatval($_POST['daily_rate'] ?? 0);
    $availability_status = sanitize($_POST['availability_status'] ?? 'available');
    $image_url = sanitize($_POST['image_url'] ?? '');
    
    // Handle image file upload
    if (isset($_FILES['image_file']) && $_FILES['image_file']['error'] === UPLOAD_ERR_OK) {
        $upload_dir = __DIR__ . '/../uploads/cars/';
        if (!is_dir($upload_dir)) {
            mkdir($upload_dir, 0755, true);
        }
        
        $file_ext = strtolower(pathinfo($_FILES['image_file']['name'], PATHINFO_EXTENSION));
        $allowed_exts = ['jpg', 'jpeg', 'png', 'gif', 'webp'];
        
        if (in_array($file_ext, $allowed_exts)) {
            $new_filename = 'car_' . ($_POST['action'] === 'edit' ? intval($_POST['car_id'] ?? 0) : time()) . '_' . time() . '.' . $file_ext;
            $upload_path = $upload_dir . $new_filename;
            
            if (move_uploaded_file($_FILES['image_file']['tmp_name'], $upload_path)) {
                $image_url = '/tourism/uploads/cars/' . $new_filename;
            } else {
                $error = 'Failed to upload image file.';
            }
        } else {
            $error = 'Invalid image file type. Allowed: ' . implode(', ', $allowed_exts);
        }
    }
    
    if ($model && $brand && $plate_number && $daily_rate > 0) {
        try {
            $pdo = get_db_connection();
            
            if ($_POST['action'] === 'add') {
                $stmt = $pdo->prepare('INSERT INTO rental_cars (model, brand, plate_number, seats, daily_rate, availability_status, image_url) VALUES (?, ?, ?, ?, ?, ?, ?)');
                $stmt->execute([$model, $brand, $plate_number, $seats, $daily_rate, $availability_status, $image_url]);
                $message = 'Car added successfully.';
            } else {
                $car_id = intval($_POST['car_id'] ?? 0);
                if ($car_id) {
                    // If no new image uploaded and no URL provided, keep existing image
                    if (empty($image_url) && isset($_POST['keep_existing_image'])) {
                        $stmt = $pdo->prepare('SELECT image_url FROM rental_cars WHERE id = ?');
                        $stmt->execute([$car_id]);
                        $existing = $stmt->fetch();
                        $image_url = $existing['image_url'] ?? '';
                    }
                    
                    $stmt = $pdo->prepare('UPDATE rental_cars SET model = ?, brand = ?, plate_number = ?, seats = ?, daily_rate = ?, availability_status = ?, image_url = ? WHERE id = ?');
                    $stmt->execute([$model, $brand, $plate_number, $seats, $daily_rate, $availability_status, $image_url, $car_id]);
                    $message = 'Car updated successfully.';
                }
            }
        } catch (Exception $e) {
            $error = 'Error saving car: ' . $e->getMessage();
        }
    } else {
        $error = 'Please fill in all required fields.';
    }
}

// Get car for editing
$edit_car = null;
if (isset($_GET['edit'])) {
    try {
        $pdo = get_db_connection();
        $stmt = $pdo->prepare('SELECT * FROM rental_cars WHERE id = ?');
        $stmt->execute([intval($_GET['edit'])]);
        $edit_car = $stmt->fetch();
    } catch (Exception $e) {
        $error = 'Error loading car: ' . $e->getMessage();
    }
}

// Get all cars
try {
    $pdo = get_db_connection();
    $search = $_GET['search'] ?? '';
    $status_filter = $_GET['status'] ?? '';
    $query = 'SELECT rc.*, 
              (SELECT COUNT(*) FROM booking_items WHERE item_type = "car" AND item_id = rc.id) as booking_count
              FROM rental_cars rc';
    
    $conditions = [];
    $params = [];
    
    if ($search) {
        $conditions[] = '(rc.model LIKE ? OR rc.brand LIKE ? OR rc.plate_number LIKE ?)';
        $search_term = "%$search%";
        $params = array_merge($params, [$search_term, $search_term, $search_term]);
    }
    
    if ($status_filter) {
        $conditions[] = 'rc.availability_status = ?';
        $params[] = $status_filter;
    }
    
    if (!empty($conditions)) {
        $query .= ' WHERE ' . implode(' AND ', $conditions);
    }
    
    $query .= ' ORDER BY rc.created_at DESC';
    
    if (!empty($params)) {
        $stmt = $pdo->prepare($query);
        $stmt->execute($params);
    } else {
        $stmt = $pdo->query($query);
    }
    
    $cars = $stmt->fetchAll();
} catch (Exception $e) {
    $error = 'Error loading cars: ' . $e->getMessage();
    $cars = [];
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Manage Cars - Admin</title>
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
            <h1><i class="bi bi-car-front"></i> Manage Cars</h1>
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
                    <h4><?php echo $edit_car ? 'Edit Car' : 'Add New Car'; ?></h4>
                    <form method="POST" class="mt-3" enctype="multipart/form-data">
                        <input type="hidden" name="action" value="<?php echo $edit_car ? 'edit' : 'add'; ?>">
                        <?php if ($edit_car): ?>
                            <input type="hidden" name="car_id" value="<?php echo $edit_car['id']; ?>">
                            <input type="hidden" name="keep_existing_image" value="1">
                        <?php endif; ?>
                        
                        <div class="row">
                            <div class="col-md-6 mb-3">
                                <label class="form-label">Brand *</label>
                                <input type="text" name="brand" class="form-control" required value="<?php echo htmlspecialchars($edit_car['brand'] ?? ''); ?>">
                            </div>
                            <div class="col-md-6 mb-3">
                                <label class="form-label">Model *</label>
                                <input type="text" name="model" class="form-control" required value="<?php echo htmlspecialchars($edit_car['model'] ?? ''); ?>">
                            </div>
                        </div>
                        
                        <div class="row">
                            <div class="col-md-6 mb-3">
                                <label class="form-label">Plate Number *</label>
                                <input type="text" name="plate_number" class="form-control" required value="<?php echo htmlspecialchars($edit_car['plate_number'] ?? ''); ?>">
                            </div>
                            <div class="col-md-6 mb-3">
                                <label class="form-label">Seats</label>
                                <input type="number" name="seats" class="form-control" value="<?php echo $edit_car['seats'] ?? 5; ?>">
                            </div>
                        </div>
                        
                        <div class="row">
                            <div class="col-md-6 mb-3">
                                <label class="form-label">Daily Rate (₹) *</label>
                                <input type="number" name="daily_rate" class="form-control" step="0.01" required value="<?php echo $edit_car['daily_rate'] ?? ''; ?>">
                            </div>
                            <div class="col-md-6 mb-3">
                                <label class="form-label">Availability Status</label>
                                <select name="availability_status" class="form-select">
                                    <option value="available" <?php echo ($edit_car['availability_status'] ?? '') === 'available' ? 'selected' : ''; ?>>Available</option>
                                    <option value="rented" <?php echo ($edit_car['availability_status'] ?? '') === 'rented' ? 'selected' : ''; ?>>Rented</option>
                                    <option value="maintenance" <?php echo ($edit_car['availability_status'] ?? '') === 'maintenance' ? 'selected' : ''; ?>>Maintenance</option>
                                </select>
                            </div>
                        </div>
                        
                        <div class="mb-3">
                            <label class="form-label">Image URL</label>
                            <input type="url" name="image_url" class="form-control" value="<?php echo htmlspecialchars($edit_car['image_url'] ?? ''); ?>" placeholder="Or upload image below">
                        </div>
                        
                        <div class="mb-3">
                            <label class="form-label">Upload Image File</label>
                            <input type="file" name="image_file" class="form-control" accept="image/jpeg,image/jpg,image/png,image/gif,image/webp">
                            <small class="text-muted">Upload an image file (JPG, PNG, GIF, WEBP) or provide an image URL above. Max size: 5MB</small>
                            <?php if ($edit_car && !empty($edit_car['image_url'])): ?>
                                <div class="mt-2">
                                    <small class="text-muted">Current image:</small><br>
                                    <img src="<?php echo htmlspecialchars($edit_car['image_url']); ?>" alt="Current car image" style="max-width: 200px; max-height: 150px; border-radius: 8px; margin-top: 8px; border: 1px solid #ddd;">
                                </div>
                            <?php endif; ?>
                        </div>
                        
                        <div class="save-button-section">
                            <div class="d-flex gap-3 align-items-center flex-wrap">
                                <button type="submit" class="btn btn-save-primary btn-lg px-5 text-white">
                                    <i class="bi bi-save"></i> <strong>SAVE</strong> <?php echo $edit_car ? 'CHANGES' : 'CAR'; ?>
                                </button>
                                <?php if ($edit_car): ?>
                                    <a href="manage-cars.php" class="btn btn-secondary btn-lg">Cancel</a>
                                <?php endif; ?>
                                <div class="ms-auto text-muted">
                                    <i class="bi bi-info-circle"></i> <small>Fields marked with * are required</small>
                                </div>
                            </div>
                        </div>
                    </form>
                </div>

                <!-- Cars List -->
                <div class="content-card">
                    <div class="d-flex justify-content-between align-items-center mb-4">
                        <h4>All Cars (<?php echo count($cars); ?>)</h4>
                        <div class="d-flex gap-2">
                            <div class="btn-group">
                                <a href="manage-cars.php" class="btn btn-sm <?php echo !$status_filter ? 'btn-primary' : 'btn-outline-primary'; ?>">All</a>
                                <a href="manage-cars.php?status=available" class="btn btn-sm <?php echo $status_filter === 'available' ? 'btn-primary' : 'btn-outline-primary'; ?>">Available</a>
                                <a href="manage-cars.php?status=rented" class="btn btn-sm <?php echo $status_filter === 'rented' ? 'btn-primary' : 'btn-outline-primary'; ?>">Rented</a>
                                <a href="manage-cars.php?status=maintenance" class="btn btn-sm <?php echo $status_filter === 'maintenance' ? 'btn-primary' : 'btn-outline-primary'; ?>">Maintenance</a>
                            </div>
                            <form method="GET" class="d-flex gap-2">
                                <input type="text" name="search" class="form-control form-control-sm" placeholder="Search..." value="<?php echo htmlspecialchars($search ?? ''); ?>">
                                <?php if ($status_filter): ?>
                                    <input type="hidden" name="status" value="<?php echo htmlspecialchars($status_filter); ?>">
                                <?php endif; ?>
                                <button type="submit" class="btn btn-sm btn-primary"><i class="bi bi-search"></i></button>
                                <a href="manage-cars.php" class="btn btn-sm btn-secondary"><i class="bi bi-arrow-clockwise"></i></a>
                            </form>
                        </div>
                    </div>

                    <?php if (empty($cars)): ?>
                        <div class="alert alert-info">No cars found.</div>
                    <?php else: ?>
                        <div class="table-responsive">
                            <table class="table table-hover">
                                <thead>
                                    <tr>
                                        <th>ID</th>
                                        <th>Brand & Model</th>
                                        <th>Plate Number</th>
                                        <th>Seats</th>
                                        <th>Daily Rate</th>
                                        <th>Status</th>
                                        <th>Bookings</th>
                                        <th>Actions</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    <?php foreach ($cars as $car): ?>
                                        <tr>
                                            <td><?php echo $car['id']; ?></td>
                                            <td>
                                                <strong><?php echo htmlspecialchars($car['brand']); ?> <?php echo htmlspecialchars($car['model']); ?></strong>
                                            </td>
                                            <td><?php echo htmlspecialchars($car['plate_number']); ?></td>
                                            <td><?php echo $car['seats']; ?></td>
                                            <td><?php echo format_currency($car['daily_rate']); ?></td>
                                            <td>
                                                <?php
                                                $status_class = [
                                                    'available' => 'success',
                                                    'rented' => 'warning',
                                                    'maintenance' => 'danger'
                                                ];
                                                $class = $status_class[$car['availability_status']] ?? 'secondary';
                                                ?>
                                                <span class="badge bg-<?php echo $class; ?>">
                                                    <?php echo ucfirst($car['availability_status']); ?>
                                                </span>
                                            </td>
                                            <td><?php echo $car['booking_count']; ?></td>
                                            <td>
                                                <a href="manage-cars.php?edit=<?php echo $car['id']; ?>" class="btn btn-sm btn-warning" title="Edit">
                                                    <i class="bi bi-pencil"></i>
                                                </a>
                                                <a href="/tourism/cars/car-details.php?id=<?php echo $car['id']; ?>" class="btn btn-sm btn-info" title="View" target="_blank">
                                                    <i class="bi bi-eye"></i>
                                                </a>
                                                <form method="POST" style="display: inline;" onsubmit="return confirm('Are you sure you want to delete this car? This action cannot be undone.');">
                                                    <input type="hidden" name="action" value="delete">
                                                    <input type="hidden" name="car_id" value="<?php echo $car['id']; ?>">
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

