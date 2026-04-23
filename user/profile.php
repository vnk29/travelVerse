<?php
require_once __DIR__ . '/../functions.php';
require_login();

$action = $_GET['action'] ?? 'view';
$success = null;
$error = null;

// Handle form submission
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['update_profile'])) {
    $name = isset($_POST['name']) ? trim($_POST['name']) : '';
    $phone = isset($_POST['phone']) ? trim($_POST['phone']) : '';
    $address = isset($_POST['address']) ? trim($_POST['address']) : '';
    
    if (empty($name)) {
        $error = 'Name is required';
    } else {
        try {
            $pdo = get_db_connection();
            $user_id = $_SESSION['user_id'];
            
            // Check if profile_pic column exists
            $stmt = $pdo->query("SHOW COLUMNS FROM users LIKE 'profile_pic'");
            $has_profile_pic = $stmt->rowCount() > 0;
            
            // Handle profile picture upload
            $profile_pic = null;
            if ($has_profile_pic && isset($_FILES['profile_pic']) && $_FILES['profile_pic']['error'] === UPLOAD_ERR_OK) {
                $upload_dir = __DIR__ . '/../uploads/profiles/';
                if (!is_dir($upload_dir)) {
                    mkdir($upload_dir, 0755, true);
                }
                
                $file_ext = strtolower(pathinfo($_FILES['profile_pic']['name'], PATHINFO_EXTENSION));
                $allowed_exts = ['jpg', 'jpeg', 'png', 'gif'];
                
                if (in_array($file_ext, $allowed_exts)) {
                    $new_filename = 'user_' . $user_id . '_' . time() . '.' . $file_ext;
                    $upload_path = $upload_dir . $new_filename;
                    
                    if (move_uploaded_file($_FILES['profile_pic']['tmp_name'], $upload_path)) {
                        $profile_pic = '/tourism/uploads/profiles/' . $new_filename;
                    }
                }
            }
            
            // Update user profile
            if ($has_profile_pic && $profile_pic) {
                $stmt = $pdo->prepare('UPDATE users SET name = ?, phone = ?, address = ?, profile_pic = ?, updated_at = NOW() WHERE id = ?');
                $stmt->execute([$name, $phone, $address, $profile_pic, $user_id]);
            } else {
                $stmt = $pdo->prepare('UPDATE users SET name = ?, phone = ?, address = ?, updated_at = NOW() WHERE id = ?');
                $stmt->execute([$name, $phone, $address, $user_id]);
            }
            
            // Update session
            $_SESSION['user_name'] = $name;
            
            $success = 'Profile updated successfully!';
            $action = 'view';
        } catch (Exception $e) {
            $error = 'Error updating profile: ' . $e->getMessage();
        }
    }
}

// Handle password change
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['change_password'])) {
    $current_password = $_POST['current_password'] ?? '';
    $new_password = $_POST['new_password'] ?? '';
    $confirm_password = $_POST['confirm_password'] ?? '';
    
    if (empty($current_password) || empty($new_password) || empty($confirm_password)) {
        $error = 'All password fields are required';
    } elseif ($new_password !== $confirm_password) {
        $error = 'New passwords do not match';
    } elseif (strlen($new_password) < 6) {
        $error = 'Password must be at least 6 characters';
    } else {
        try {
            $pdo = get_db_connection();
            $user_id = $_SESSION['user_id'];
            
            // Verify current password
            $stmt = $pdo->prepare('SELECT password FROM users WHERE id = ?');
            $stmt->execute([$user_id]);
            $user = $stmt->fetch();
            
            if ($user && password_verify($current_password, $user['password'])) {
                $hashed_password = password_hash($new_password, PASSWORD_DEFAULT);
                $stmt = $pdo->prepare('UPDATE users SET password = ?, updated_at = NOW() WHERE id = ?');
                $stmt->execute([$hashed_password, $user_id]);
                $success = 'Password changed successfully!';
            } else {
                $error = 'Current password is incorrect';
            }
        } catch (Exception $e) {
            $error = 'Error changing password: ' . $e->getMessage();
        }
    }
}

try {
    $pdo = get_db_connection();
    
    // Check if profile_pic column exists
    $stmt = $pdo->query("SHOW COLUMNS FROM users LIKE 'profile_pic'");
    $has_profile_pic = $stmt->rowCount() > 0;
    
    // Build query based on available columns
    $select_fields = ['id', 'name', 'email', 'phone', 'address', 'created_at'];
    if ($has_profile_pic) {
        $select_fields[] = 'profile_pic';
    }
    
    $stmt = $pdo->prepare('SELECT ' . implode(', ', $select_fields) . ' FROM users WHERE id = ?');
    $stmt->execute([$_SESSION['user_id']]);
    $user = $stmt->fetch();
    
    // Set default profile_pic if column doesn't exist
    if (!$has_profile_pic) {
        $user['profile_pic'] = null;
    }
    
    // Get user stats
    $user_id = $_SESSION['user_id'];
    
    // Bookings count
    $stmt = $pdo->query("SHOW TABLES LIKE 'bookings'");
    if ($stmt->rowCount() > 0) {
        $stmt = $pdo->prepare('SELECT COUNT(*) as total FROM bookings WHERE user_id = ?');
        $stmt->execute([$user_id]);
        $total_bookings = $stmt->fetch()['total'] ?? 0;
    } else {
        $total_bookings = 0;
    }
    
    // Wishlist count
    $stmt = $pdo->query("SHOW TABLES LIKE 'wishlist'");
    if ($stmt->rowCount() > 0) {
        $stmt = $pdo->prepare('SELECT COUNT(*) as total FROM wishlist WHERE user_id = ?');
        $stmt->execute([$user_id]);
        $total_wishlist = $stmt->fetch()['total'] ?? 0;
    } else {
        $total_wishlist = 0;
    }
    
    // Reviews count
    $stmt = $pdo->query("SHOW TABLES LIKE 'reviews'");
    if ($stmt->rowCount() > 0) {
        $stmt = $pdo->prepare('SELECT COUNT(*) as total FROM reviews WHERE user_id = ?');
        $stmt->execute([$user_id]);
        $total_reviews = $stmt->fetch()['total'] ?? 0;
    } else {
        $total_reviews = 0;
    }
} catch (Exception $e) {
    $user = null;
    $error = $e->getMessage();
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>My Profile - TravelVerse</title>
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
        
        .profile-card {
            background: var(--card-bg);
            border-radius: 20px;
            padding: 2rem;
            border: 1px solid rgba(255, 255, 255, 0.1);
            margin-bottom: 2rem;
        }
        
        .profile-header {
            text-align: center;
            margin-bottom: 2rem;
        }
        
        .profile-avatar {
            width: 150px;
            height: 150px;
            border-radius: 50%;
            object-fit: cover;
            border: 4px solid rgba(249, 115, 22, 0.3);
            margin-bottom: 1rem;
            background: var(--primary-gradient);
        }
        
        .profile-name {
            font-size: 2rem;
            font-weight: 700;
            margin-bottom: 0.5rem;
        }
        
        .profile-email {
            color: var(--text-secondary);
            font-size: 1.1rem;
        }
        
        .stats-grid {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(200px, 1fr));
            gap: 1rem;
            margin-bottom: 2rem;
        }
        
        .stat-card {
            background: rgba(255, 255, 255, 0.05);
            border-radius: 12px;
            padding: 1.5rem;
            text-align: center;
            border: 1px solid rgba(255, 255, 255, 0.1);
        }
        
        .stat-value {
            font-size: 2rem;
            font-weight: 700;
            background: var(--primary-gradient);
            -webkit-background-clip: text;
            -webkit-text-fill-color: transparent;
        }
        
        .stat-label {
            color: var(--text-secondary);
            font-size: 0.9rem;
            margin-top: 0.5rem;
        }
        
        .form-control, .form-select {
            background: rgba(255, 255, 255, 0.1);
            border: 1px solid rgba(255, 255, 255, 0.2);
            color: var(--text-primary);
        }
        
        .form-control:focus, .form-select:focus {
            background: rgba(255, 255, 255, 0.15);
            border-color: #f97316;
            color: var(--text-primary);
            box-shadow: 0 0 0 0.2rem rgba(249, 115, 22, 0.25);
        }
        
        .form-label {
            color: var(--text-primary);
            font-weight: 600;
        }
        
        .nav-pills .nav-link {
            color: var(--text-secondary);
            border-radius: 10px;
            margin-right: 0.5rem;
        }
        
        .nav-pills .nav-link.active {
            background: var(--primary-gradient);
            color: white;
        }
    </style>
</head>
<body>
    <?php include __DIR__ . '/../includes/header.php'; ?>
    
    <div class="page-header">
        <div class="container">
            <h1 class="text-white mb-0"><i class="bi bi-person-circle me-2"></i>My Profile</h1>
            <p class="text-white-50 mt-2 mb-0">Manage your account settings and preferences</p>
        </div>
    </div>
    
    <main class="container">
        <?php if ($success): ?>
            <div class="alert alert-success alert-dismissible fade show">
                <?php echo htmlspecialchars($success); ?>
                <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
            </div>
        <?php endif; ?>
        
        <?php if ($error): ?>
            <div class="alert alert-danger alert-dismissible fade show">
                <?php echo htmlspecialchars($error); ?>
                <?php if (strpos($error, 'table does not exist') !== false || strpos($error, 'Column not found') !== false): ?>
                    <br><br>
                    <a href="create-missing-tables.php?run=create" class="btn btn-sm btn-warning" target="_blank">
                        <i class="bi bi-tools me-1"></i>Run Migration Script
                    </a>
                <?php endif; ?>
                <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
            </div>
        <?php endif; ?>
        
        <?php if ($user): ?>
            <div class="profile-card">
                <div class="profile-header">
                    <img src="<?php echo htmlspecialchars($user['profile_pic'] ?? '../images/default-avatar.png'); ?>" 
                         alt="Profile" 
                         class="profile-avatar"
                         onerror="this.src='data:image/svg+xml,%3Csvg xmlns=%22http://www.w3.org/2000/svg%22 width=%22150%22 height=%22150%22%3E%3Ccircle cx=%2275%22 cy=%2275%22 r=%2275%22 fill=%22%23f97316%22/%3E%3Ctext x=%2250%25%22 y=%2250%25%22 text-anchor=%22middle%22 dy=%22.3em%22 fill=%22%23fff%22 font-size=%2248%22%3E<?php echo strtoupper(substr($user['name'], 0, 1)); ?>%3C/text%3E%3C/svg%3E'">
                    <div class="profile-name"><?php echo htmlspecialchars($user['name']); ?></div>
                    <div class="profile-email"><?php echo htmlspecialchars($user['email']); ?></div>
                </div>
                
                <div class="stats-grid">
                    <div class="stat-card">
                        <div class="stat-value"><?php echo $total_bookings; ?></div>
                        <div class="stat-label">Total Bookings</div>
                    </div>
                    <div class="stat-card">
                        <div class="stat-value"><?php echo $total_wishlist; ?></div>
                        <div class="stat-label">Wishlist Items</div>
                    </div>
                    <div class="stat-card">
                        <div class="stat-value"><?php echo $total_reviews; ?></div>
                        <div class="stat-label">Reviews Written</div>
                    </div>
                </div>
                
                <ul class="nav nav-pills mb-4" role="tablist">
                    <li class="nav-item">
                        <button class="nav-link <?php echo $action === 'view' ? 'active' : ''; ?>" data-bs-toggle="pill" data-bs-target="#profile-tab">Profile</button>
                    </li>
                    <li class="nav-item">
                        <button class="nav-link <?php echo $action === 'edit' ? 'active' : ''; ?>" data-bs-toggle="pill" data-bs-target="#edit-tab">Edit Profile</button>
                    </li>
                    <li class="nav-item">
                        <button class="nav-link" data-bs-toggle="pill" data-bs-target="#password-tab">Change Password</button>
                    </li>
                </ul>
                
                <div class="tab-content">
                    <!-- View Profile Tab -->
                    <div class="tab-pane fade <?php echo $action === 'view' ? 'show active' : ''; ?>" id="profile-tab">
                        <div class="row">
                            <div class="col-md-6 mb-3">
                                <label class="form-label">Name</label>
                                <div class="form-control bg-secondary border-secondary"><?php echo htmlspecialchars($user['name']); ?></div>
                            </div>
                            <div class="col-md-6 mb-3">
                                <label class="form-label">Email</label>
                                <div class="form-control bg-secondary border-secondary"><?php echo htmlspecialchars($user['email']); ?></div>
                            </div>
                            <div class="col-md-6 mb-3">
                                <label class="form-label">Phone</label>
                                <div class="form-control bg-secondary border-secondary"><?php echo htmlspecialchars($user['phone'] ?? 'Not set'); ?></div>
                            </div>
                            <div class="col-md-6 mb-3">
                                <label class="form-label">Member Since</label>
                                <div class="form-control bg-secondary border-secondary"><?php echo date('F d, Y', strtotime($user['created_at'])); ?></div>
                            </div>
                            <div class="col-12 mb-3">
                                <label class="form-label">Address</label>
                                <div class="form-control bg-secondary border-secondary" style="min-height: 80px;"><?php echo htmlspecialchars($user['address'] ?? 'Not set'); ?></div>
                            </div>
                        </div>
                    </div>
                    
                    <!-- Edit Profile Tab -->
                    <div class="tab-pane fade <?php echo $action === 'edit' ? 'show active' : ''; ?>" id="edit-tab">
                        <form method="POST" enctype="multipart/form-data">
                            <input type="hidden" name="update_profile" value="1">
                            <div class="row">
                                <div class="col-md-6 mb-3">
                                    <label class="form-label">Name <span class="text-danger">*</span></label>
                                    <input type="text" class="form-control" name="name" value="<?php echo htmlspecialchars($user['name']); ?>" required>
                                </div>
                                <div class="col-md-6 mb-3">
                                    <label class="form-label">Email</label>
                                    <input type="email" class="form-control bg-secondary border-secondary" value="<?php echo htmlspecialchars($user['email']); ?>" disabled>
                                    <small class="text-muted">Email cannot be changed</small>
                                </div>
                                <div class="col-md-6 mb-3">
                                    <label class="form-label">Phone</label>
                                    <input type="tel" class="form-control" name="phone" value="<?php echo htmlspecialchars($user['phone'] ?? ''); ?>" placeholder="Enter your phone number">
                                </div>
                                <div class="col-md-6 mb-3">
                                    <label class="form-label">Profile Picture</label>
                                    <input type="file" class="form-control" name="profile_pic" accept="image/*">
                                    <small class="text-muted">JPG, PNG or GIF (Max 5MB)</small>
                                </div>
                                <div class="col-12 mb-3">
                                    <label class="form-label">Address</label>
                                    <textarea class="form-control" name="address" rows="3" placeholder="Enter your address"><?php echo htmlspecialchars($user['address'] ?? ''); ?></textarea>
                                </div>
                                <div class="col-12">
                                    <button type="submit" class="btn btn-primary">
                                        <i class="bi bi-check-circle me-2"></i>Update Profile
                                    </button>
                                    <a href="profile.php" class="btn btn-secondary">Cancel</a>
                                </div>
                            </div>
                        </form>
                    </div>
                    
                    <!-- Change Password Tab -->
                    <div class="tab-pane fade" id="password-tab">
                        <form method="POST">
                            <input type="hidden" name="change_password" value="1">
                            <div class="row">
                                <div class="col-md-6 mb-3">
                                    <label class="form-label">Current Password <span class="text-danger">*</span></label>
                                    <input type="password" class="form-control" name="current_password" required>
                                </div>
                                <div class="col-md-6 mb-3"></div>
                                <div class="col-md-6 mb-3">
                                    <label class="form-label">New Password <span class="text-danger">*</span></label>
                                    <input type="password" class="form-control" name="new_password" required minlength="6">
                                    <small class="text-muted">Minimum 6 characters</small>
                                </div>
                                <div class="col-md-6 mb-3">
                                    <label class="form-label">Confirm New Password <span class="text-danger">*</span></label>
                                    <input type="password" class="form-control" name="confirm_password" required minlength="6">
                                </div>
                                <div class="col-12">
                                    <button type="submit" class="btn btn-primary">
                                        <i class="bi bi-key me-2"></i>Change Password
                                    </button>
                                </div>
                            </div>
                        </form>
                    </div>
                </div>
            </div>
        <?php else: ?>
            <div class="alert alert-danger">User profile not found.</div>
        <?php endif; ?>
    </main>
    
    <?php include __DIR__ . '/../includes/footer.php'; ?>
    
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>
