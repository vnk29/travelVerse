<?php
require_once __DIR__ . '/../functions.php';
require_admin();

$message = '';
$error = '';

// Handle delete place
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action']) && $_POST['action'] === 'delete') {
    $place_id = intval($_POST['place_id'] ?? 0);
    
    if ($place_id) {
        try {
            $pdo = get_db_connection();
            $stmt = $pdo->prepare('DELETE FROM places WHERE id = ?');
            $stmt->execute([$place_id]);
            $message = 'Destination deleted successfully.';
        } catch (Exception $e) {
            $error = 'Error deleting destination: ' . $e->getMessage();
        }
    }
}

// Handle add/edit place
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action']) && ($_POST['action'] === 'add' || $_POST['action'] === 'edit')) {
    $name = sanitize($_POST['name'] ?? '');
    $short_desc = sanitize($_POST['short_desc'] ?? '');
    $description = sanitize($_POST['description'] ?? '');
    $location = sanitize($_POST['location'] ?? '');
    $latitude = floatval($_POST['latitude'] ?? 0);
    $longitude = floatval($_POST['longitude'] ?? 0);
    $image_url = sanitize($_POST['image_url'] ?? '');
    $entry_fee = floatval($_POST['entry_fee'] ?? 0);
    $best_season = sanitize($_POST['best_season'] ?? '');
    $category = sanitize($_POST['category'] ?? 'historical');
    $difficulty = sanitize($_POST['difficulty'] ?? 'easy');
    $duration_hours = intval($_POST['duration_hours'] ?? 2);
    $highlights = sanitize($_POST['highlights'] ?? '');
    $tips = sanitize($_POST['tips'] ?? '');
    
    // Handle image file upload
    if (isset($_FILES['image_file']) && $_FILES['image_file']['error'] === UPLOAD_ERR_OK) {
        $upload_dir = __DIR__ . '/../uploads/places/';
        if (!is_dir($upload_dir)) {
            mkdir($upload_dir, 0755, true);
        }
        
        $file_ext = strtolower(pathinfo($_FILES['image_file']['name'], PATHINFO_EXTENSION));
        $allowed_exts = ['jpg', 'jpeg', 'png', 'gif', 'webp'];
        
        if (in_array($file_ext, $allowed_exts)) {
            $new_filename = 'place_' . ($_POST['action'] === 'edit' ? intval($_POST['place_id'] ?? 0) : time()) . '_' . time() . '.' . $file_ext;
            $upload_path = $upload_dir . $new_filename;
            
            if (move_uploaded_file($_FILES['image_file']['tmp_name'], $upload_path)) {
                $image_url = '/tourism/uploads/places/' . $new_filename;
            } else {
                $error = 'Failed to upload image file.';
            }
        } else {
            $error = 'Invalid image file type. Allowed: ' . implode(', ', $allowed_exts);
        }
    }
    
    if ($name) {
        try {
            $pdo = get_db_connection();
            
            if ($_POST['action'] === 'add') {
                $stmt = $pdo->prepare('INSERT INTO places (name, short_desc, description, location, latitude, longitude, image_url, entry_fee, best_season, category, difficulty, duration_hours, highlights, tips) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)');
                $stmt->execute([$name, $short_desc, $description, $location, $latitude, $longitude, $image_url, $entry_fee, $best_season, $category, $difficulty, $duration_hours, $highlights, $tips]);
                $message = 'Destination added successfully.';
            } else {
                $place_id = intval($_POST['place_id'] ?? 0);
                if ($place_id) {
                    // If no new image uploaded and no URL provided, keep existing image
                    if (empty($image_url) && isset($_POST['keep_existing_image'])) {
                        $stmt = $pdo->prepare('SELECT image_url FROM places WHERE id = ?');
                        $stmt->execute([$place_id]);
                        $existing = $stmt->fetch();
                        $image_url = $existing['image_url'] ?? '';
                    }
                    
                    $stmt = $pdo->prepare('UPDATE places SET name = ?, short_desc = ?, description = ?, location = ?, latitude = ?, longitude = ?, image_url = ?, entry_fee = ?, best_season = ?, category = ?, difficulty = ?, duration_hours = ?, highlights = ?, tips = ? WHERE id = ?');
                    $stmt->execute([$name, $short_desc, $description, $location, $latitude, $longitude, $image_url, $entry_fee, $best_season, $category, $difficulty, $duration_hours, $highlights, $tips, $place_id]);
                    $message = 'Destination updated successfully.';
                }
            }
        } catch (Exception $e) {
            $error = 'Error saving destination: ' . $e->getMessage();
        }
    } else {
        $error = 'Please fill in all required fields.';
    }
}

// Get place for editing
$edit_place = null;
if (isset($_GET['edit'])) {
    try {
        $pdo = get_db_connection();
        $stmt = $pdo->prepare('SELECT * FROM places WHERE id = ?');
        $stmt->execute([intval($_GET['edit'])]);
        $edit_place = $stmt->fetch();
    } catch (Exception $e) {
        $error = 'Error loading destination: ' . $e->getMessage();
    }
}

// Get all places
try {
    $pdo = get_db_connection();
    $search = $_GET['search'] ?? '';
    $query = 'SELECT * FROM places';
    
    if ($search) {
        $query .= ' WHERE name LIKE ? OR location LIKE ? OR short_desc LIKE ?';
        $query .= ' ORDER BY created_at DESC';
        $stmt = $pdo->prepare($query);
        $search_term = "%$search%";
        $stmt->execute([$search_term, $search_term, $search_term]);
    } else {
        $query .= ' ORDER BY created_at DESC';
        $stmt = $pdo->query($query);
    }
    
    $places = $stmt->fetchAll();
} catch (Exception $e) {
    $error = 'Error loading destinations: ' . $e->getMessage();
    $places = [];
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Manage Destinations - Admin</title>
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
            <h1><i class="bi bi-geo-alt"></i> Manage Destinations</h1>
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
                    <h4><?php echo $edit_place ? 'Edit Destination' : 'Add New Destination'; ?></h4>
                    <form method="POST" class="mt-3" enctype="multipart/form-data">
                        <input type="hidden" name="action" value="<?php echo $edit_place ? 'edit' : 'add'; ?>">
                        <?php if ($edit_place): ?>
                            <input type="hidden" name="place_id" value="<?php echo $edit_place['id']; ?>">
                            <input type="hidden" name="keep_existing_image" value="1">
                        <?php endif; ?>
                        
                        <div class="row">
                            <div class="col-md-6 mb-3">
                                <label class="form-label">Name *</label>
                                <input type="text" name="name" class="form-control" required value="<?php echo htmlspecialchars($edit_place['name'] ?? ''); ?>">
                            </div>
                            <div class="col-md-6 mb-3">
                                <label class="form-label">Location</label>
                                <input type="text" name="location" class="form-control" value="<?php echo htmlspecialchars($edit_place['location'] ?? ''); ?>">
                            </div>
                        </div>
                        
                        <div class="mb-3">
                            <label class="form-label">Short Description</label>
                            <input type="text" name="short_desc" class="form-control" value="<?php echo htmlspecialchars($edit_place['short_desc'] ?? ''); ?>">
                        </div>
                        
                        <div class="mb-3">
                            <label class="form-label">Description</label>
                            <textarea name="description" class="form-control" rows="4"><?php echo htmlspecialchars($edit_place['description'] ?? ''); ?></textarea>
                        </div>
                        
                        <div class="row">
                            <div class="col-md-4 mb-3">
                                <label class="form-label">Latitude</label>
                                <input type="number" name="latitude" class="form-control" step="0.00000001" value="<?php echo $edit_place['latitude'] ?? ''; ?>">
                            </div>
                            <div class="col-md-4 mb-3">
                                <label class="form-label">Longitude</label>
                                <input type="number" name="longitude" class="form-control" step="0.00000001" value="<?php echo $edit_place['longitude'] ?? ''; ?>">
                            </div>
                            <div class="col-md-4 mb-3">
                                <label class="form-label">Entry Fee (₹)</label>
                                <input type="number" name="entry_fee" class="form-control" step="0.01" value="<?php echo $edit_place['entry_fee'] ?? ''; ?>">
                            </div>
                        </div>
                        
                        <div class="row">
                            <div class="col-md-4 mb-3">
                                <label class="form-label">Category</label>
                                <select name="category" class="form-select">
                                    <option value="historical" <?php echo ($edit_place['category'] ?? '') === 'historical' ? 'selected' : ''; ?>>Historical</option>
                                    <option value="religious" <?php echo ($edit_place['category'] ?? '') === 'religious' ? 'selected' : ''; ?>>Religious</option>
                                    <option value="natural" <?php echo ($edit_place['category'] ?? '') === 'natural' ? 'selected' : ''; ?>>Natural</option>
                                    <option value="adventure" <?php echo ($edit_place['category'] ?? '') === 'adventure' ? 'selected' : ''; ?>>Adventure</option>
                                    <option value="wildlife" <?php echo ($edit_place['category'] ?? '') === 'wildlife' ? 'selected' : ''; ?>>Wildlife</option>
                                    <option value="beach" <?php echo ($edit_place['category'] ?? '') === 'beach' ? 'selected' : ''; ?>>Beach</option>
                                </select>
                            </div>
                            <div class="col-md-4 mb-3">
                                <label class="form-label">Difficulty</label>
                                <select name="difficulty" class="form-select">
                                    <option value="easy" <?php echo ($edit_place['difficulty'] ?? '') === 'easy' ? 'selected' : ''; ?>>Easy</option>
                                    <option value="moderate" <?php echo ($edit_place['difficulty'] ?? '') === 'moderate' ? 'selected' : ''; ?>>Moderate</option>
                                    <option value="hard" <?php echo ($edit_place['difficulty'] ?? '') === 'hard' ? 'selected' : ''; ?>>Hard</option>
                                </select>
                            </div>
                            <div class="col-md-4 mb-3">
                                <label class="form-label">Duration (Hours)</label>
                                <input type="number" name="duration_hours" class="form-control" value="<?php echo $edit_place['duration_hours'] ?? 2; ?>">
                            </div>
                        </div>
                        
                        <div class="row">
                            <div class="col-md-6 mb-3">
                                <label class="form-label">Best Season</label>
                                <input type="text" name="best_season" class="form-control" value="<?php echo htmlspecialchars($edit_place['best_season'] ?? ''); ?>">
                            </div>
                            <div class="col-md-6 mb-3">
                                <label class="form-label">Image URL</label>
                                <input type="url" name="image_url" class="form-control" value="<?php echo htmlspecialchars($edit_place['image_url'] ?? ''); ?>" placeholder="Or upload image below">
                            </div>
                        </div>
                        
                        <div class="mb-3">
                            <label class="form-label">Upload Image File</label>
                            <input type="file" name="image_file" class="form-control" accept="image/jpeg,image/jpg,image/png,image/gif,image/webp">
                            <small class="text-muted">Upload an image file (JPG, PNG, GIF, WEBP) or provide an image URL above. Max size: 5MB</small>
                            <?php if ($edit_place && !empty($edit_place['image_url'])): ?>
                                <div class="mt-2">
                                    <small class="text-muted">Current image:</small><br>
                                    <img src="<?php echo htmlspecialchars($edit_place['image_url']); ?>" alt="Current destination image" style="max-width: 200px; max-height: 150px; border-radius: 8px; margin-top: 8px; border: 1px solid #ddd;">
                                </div>
                            <?php endif; ?>
                        </div>
                        
                        <div class="mb-3">
                            <label class="form-label">Highlights</label>
                            <textarea name="highlights" class="form-control" rows="2"><?php echo htmlspecialchars($edit_place['highlights'] ?? ''); ?></textarea>
                        </div>
                        
                        <div class="mb-3">
                            <label class="form-label">Tips</label>
                            <textarea name="tips" class="form-control" rows="2"><?php echo htmlspecialchars($edit_place['tips'] ?? ''); ?></textarea>
                        </div>
                        
                        <div class="save-button-section">
                            <div class="d-flex gap-3 align-items-center flex-wrap">
                                <button type="submit" class="btn btn-save-primary btn-lg px-5 text-white">
                                    <i class="bi bi-save"></i> <strong>SAVE</strong> <?php echo $edit_place ? 'CHANGES' : 'DESTINATION'; ?>
                                </button>
                                <?php if ($edit_place): ?>
                                    <a href="manage-places.php" class="btn btn-secondary btn-lg">Cancel</a>
                                <?php endif; ?>
                                <div class="ms-auto text-muted">
                                    <i class="bi bi-info-circle"></i> <small>Fields marked with * are required</small>
                                </div>
                            </div>
                        </div>
                    </form>
                </div>

                <!-- Places List -->
                <div class="content-card">
                    <div class="d-flex justify-content-between align-items-center mb-4">
                        <h4>All Destinations (<?php echo count($places); ?>)</h4>
                        <div class="d-flex gap-2">
                            <form method="GET" class="d-flex gap-2">
                                <input type="text" name="search" class="form-control" placeholder="Search destinations..." value="<?php echo htmlspecialchars($search ?? ''); ?>">
                                <button type="submit" class="btn btn-primary"><i class="bi bi-search"></i></button>
                                <a href="manage-places.php" class="btn btn-secondary"><i class="bi bi-arrow-clockwise"></i></a>
                            </form>
                            <a href="delete-all-destinations.php" class="btn btn-danger" onclick="return confirm('⚠️ WARNING: This will delete ALL destinations! This cannot be undone. Are you sure?');">
                                <i class="bi bi-trash-fill"></i> Delete All
                            </a>
                        </div>
                    </div>

                    <?php if (empty($places)): ?>
                        <div class="alert alert-info">No destinations found.</div>
                    <?php else: ?>
                        <div class="table-responsive">
                            <table class="table table-hover">
                                <thead>
                                    <tr>
                                        <th>ID</th>
                                        <th>Name</th>
                                        <th>Location</th>
                                        <th>Category</th>
                                        <th>Entry Fee</th>
                                        <th>Actions</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    <?php foreach ($places as $place): ?>
                                        <tr>
                                            <td><?php echo $place['id']; ?></td>
                                            <td>
                                                <div><strong><?php echo htmlspecialchars($place['name']); ?></strong></div>
                                                <small class="text-muted"><?php echo htmlspecialchars(substr($place['short_desc'] ?? '', 0, 50)); ?>...</small>
                                            </td>
                                            <td><?php echo htmlspecialchars($place['location'] ?? 'N/A'); ?></td>
                                            <td><span class="badge bg-secondary"><?php echo ucfirst($place['category']); ?></span></td>
                                            <td><?php echo format_currency($place['entry_fee'] ?? 0); ?></td>
                                            <td>
                                                <a href="manage-places.php?edit=<?php echo $place['id']; ?>" class="btn btn-sm btn-warning" title="Edit">
                                                    <i class="bi bi-pencil"></i>
                                                </a>
                                                <a href="/tourism/places/place-details.php?id=<?php echo $place['id']; ?>" class="btn btn-sm btn-info" title="View" target="_blank">
                                                    <i class="bi bi-eye"></i>
                                                </a>
                                                <form method="POST" style="display: inline;" onsubmit="return confirm('Are you sure you want to delete this destination? This action cannot be undone.');">
                                                    <input type="hidden" name="action" value="delete">
                                                    <input type="hidden" name="place_id" value="<?php echo $place['id']; ?>">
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

