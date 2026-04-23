<?php
require_once __DIR__ . '/../functions.php';
require_admin();
// Dashboard removed - redirect to tours management
redirect('manage-tours.php');

try {
    $pdo = get_db_connection();
    
    // Get statistics
    $stats = [];
    
    // Total users
    $stmt = $pdo->query('SELECT COUNT(*) as count FROM users WHERE role = "user"');
    $stats['users'] = $stmt->fetch()['count'];
    
    // Total bookings
    $stmt = $pdo->query('SELECT COUNT(*) as count FROM bookings');
    $stats['bookings'] = $stmt->fetch()['count'];
    
    // Pending bookings
    $stmt = $pdo->query('SELECT COUNT(*) as count FROM bookings WHERE status = "pending"');
    $stats['pending_bookings'] = $stmt->fetch()['count'];
    
    // Pending cancellation requests
    $stmt = $pdo->query('SELECT COUNT(*) as count FROM bookings WHERE cancellation_requested_at IS NOT NULL AND refund_status = "pending"');
    $stats['pending_cancellations'] = $stmt->fetch()['count'];
    
    // Total revenue
    $stmt = $pdo->query('SELECT SUM(total_amount) as total FROM bookings WHERE payment_status = "paid"');
    $revenue = $stmt->fetch()['total'];
    $stats['revenue'] = $revenue ? $revenue : 0;
    
    // Total tours
    $stmt = $pdo->query('SELECT COUNT(*) as count FROM tours');
    $stats['tours'] = $stmt->fetch()['count'];
    
    // Total destinations
    $stmt = $pdo->query('SELECT COUNT(*) as count FROM places');
    $stats['places'] = $stmt->fetch()['count'];
    
    // Total cars
    $stmt = $pdo->query('SELECT COUNT(*) as count FROM rental_cars');
    $stats['cars'] = $stmt->fetch()['count'];
    
    // Recent bookings
    $stmt = $pdo->query('SELECT b.*, u.name as user_name, u.email as user_email 
                         FROM bookings b 
                         JOIN users u ON b.user_id = u.id 
                         ORDER BY b.created_at DESC 
                         LIMIT 10');
    $recent_bookings = $stmt->fetchAll();
    
} catch (Exception $e) {
    $error = $e->getMessage();
    $stats = ['users' => 0, 'bookings' => 0, 'pending_bookings' => 0, 'pending_cancellations' => 0, 'revenue' => 0, 'tours' => 0, 'places' => 0, 'cars' => 0];
    $recent_bookings = [];
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Admin Dashboard - TravelVerse</title>
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.0/font/bootstrap-icons.css">
    <link rel="stylesheet" href="/tourism/css/header-adaptive.css">
    <link rel="stylesheet" href="/tourism/admin/css/admin-sidebar.css">
    <style>
        body {
            background: #f5f7fa;
        }
        .admin-header {
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            color: white;
            padding: 2rem 0;
            margin-bottom: 2rem;
        }
        .stat-card {
            background: white;
            border-radius: 10px;
            padding: 1.5rem;
            box-shadow: 0 2px 10px rgba(0,0,0,0.1);
            transition: transform 0.2s;
            border-left: 4px solid;
        }
        .stat-card:hover {
            transform: translateY(-5px);
            box-shadow: 0 5px 20px rgba(0,0,0,0.15);
        }
        .stat-card.users { border-left-color: #667eea; }
        .stat-card.bookings { border-left-color: #764ba2; }
        .stat-card.revenue { border-left-color: #f093fb; }
        .stat-card.pending { border-left-color: #ff6b6b; }
        .stat-card.cancellations { border-left-color: #dc3545; }
        .stat-icon {
            font-size: 2.5rem;
            opacity: 0.8;
        }
        .content-card {
            background: white;
            border-radius: 10px;
            padding: 1.5rem;
            box-shadow: 0 2px 10px rgba(0,0,0,0.1);
        }
        .table-responsive {
            border-radius: 10px;
        }
        .badge-status {
            padding: 0.5rem 0.75rem;
            border-radius: 20px;
            font-weight: 500;
        }
    </style>
</head>
<body class="page-admin">
    <?php include __DIR__ . '/../includes/header.php'; ?>

    <div class="admin-header">
        <div class="container">
            <div class="d-flex justify-content-between align-items-center">
                <div>
                    <h1 class="mb-0"><i class="bi bi-speedometer2"></i> Admin Dashboard</h1>
                    <p class="mb-0 opacity-75">Welcome back, <?php echo htmlspecialchars($_SESSION['user_name'] ?? 'Admin'); ?>!</p>
                </div>
                <a href="/tourism/index.php" class="btn btn-light">
                    <i class="bi bi-house"></i> View Website
                </a>
            </div>
        </div>
    </div>

    <div class="container mb-5">
        <?php if (isset($error)): ?>
            <div class="alert alert-danger"><?php echo htmlspecialchars($error); ?></div>
        <?php endif; ?>

        <!-- Statistics Cards -->
        <div class="row g-4 mb-4">
            <div class="col-md-3">
                <div class="stat-card users">
                    <div class="d-flex justify-content-between align-items-center">
                        <div>
                            <h6 class="text-muted mb-1">Total Users</h6>
                            <h2 class="mb-0"><?php echo number_format($stats['users']); ?></h2>
                        </div>
                        <i class="bi bi-people stat-icon"></i>
                    </div>
                </div>
            </div>
            <div class="col-md-3">
                <div class="stat-card bookings">
                    <div class="d-flex justify-content-between align-items-center">
                        <div>
                            <h6 class="text-muted mb-1">Total Bookings</h6>
                            <h2 class="mb-0"><?php echo number_format($stats['bookings']); ?></h2>
                        </div>
                        <i class="bi bi-calendar-check stat-icon"></i>
                    </div>
                </div>
            </div>
            <div class="col-md-3">
                <div class="stat-card pending">
                    <div class="d-flex justify-content-between align-items-center">
                        <div>
                            <h6 class="text-muted mb-1">Pending Bookings</h6>
                            <h2 class="mb-0"><?php echo number_format($stats['pending_bookings']); ?></h2>
                        </div>
                        <i class="bi bi-clock-history stat-icon"></i>
                    </div>
                </div>
            </div>
            <div class="col-md-3">
                <div class="stat-card revenue">
                    <div class="d-flex justify-content-between align-items-center">
                        <div>
                            <h6 class="text-muted mb-1">Total Revenue</h6>
                            <h2 class="mb-0"><?php echo format_currency($stats['revenue']); ?></h2>
                        </div>
                        <i class="bi bi-currency-rupee stat-icon"></i>
                    </div>
                </div>
            </div>
        </div>
        
        <div class="row mt-3">
            <div class="col-md-3">
                <a href="manage-cancellations.php" class="text-decoration-none">
                    <div class="stat-card cancellations">
                        <div class="d-flex justify-content-between align-items-center">
                            <div>
                                <h6 class="text-muted mb-1">Pending Cancellations</h6>
                                <h2 class="mb-0"><?php echo number_format($stats['pending_cancellations'] ?? 0); ?></h2>
                                <?php if (($stats['pending_cancellations'] ?? 0) > 0): ?>
                                    <small class="text-danger">Action Required</small>
                                <?php endif; ?>
                            </div>
                            <i class="bi bi-x-circle stat-icon"></i>
                        </div>
                    </div>
                </a>
            </div>
        </div>

        <div class="row">
            <!-- Sidebar -->
            <div class="col-md-3">
                <?php include __DIR__ . '/includes/sidebar.php'; ?>
            </div>

            <!-- Main Content -->
            <div class="col-md-9">
                <div class="content-card">
                    <div class="d-flex justify-content-between align-items-center mb-4">
                        <h4><i class="bi bi-clock-history"></i> Recent Bookings</h4>
                        <a href="manage-bookings.php" class="btn btn-sm btn-primary">View All</a>
                    </div>

                    <?php if (empty($recent_bookings)): ?>
                        <div class="alert alert-info">No bookings found.</div>
                    <?php else: ?>
                        <div class="table-responsive">
                            <table class="table table-hover">
                                <thead>
                                    <tr>
                                        <th>ID</th>
                                        <th>User</th>
                                        <th>Type</th>
                                        <th>Amount</th>
                                        <th>Status</th>
                                        <th>Payment</th>
                                        <th>Date</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    <?php foreach ($recent_bookings as $booking): ?>
                                        <tr>
                                            <td>#<?php echo $booking['id']; ?></td>
                                            <td>
                                                <div><?php echo htmlspecialchars($booking['user_name']); ?></div>
                                                <small class="text-muted"><?php echo htmlspecialchars($booking['user_email']); ?></small>
                                            </td>
                                            <td>
                                                <span class="badge bg-secondary">
                                                    <?php echo ucfirst(str_replace('_', ' ', $booking['booking_type'])); ?>
                                                </span>
                                            </td>
                                            <td><?php echo format_currency($booking['total_amount']); ?></td>
                                            <td>
                                                <?php
                                                $status_class = [
                                                    'pending' => 'warning',
                                                    'confirmed' => 'success',
                                                    'cancelled' => 'danger',
                                                    'completed' => 'info'
                                                ];
                                                $class = $status_class[$booking['status']] ?? 'secondary';
                                                ?>
                                                <span class="badge bg-<?php echo $class; ?>">
                                                    <?php echo ucfirst($booking['status']); ?>
                                                </span>
                                            </td>
                                            <td>
                                                <?php
                                                $payment_class = [
                                                    'unpaid' => 'warning',
                                                    'paid' => 'success',
                                                    'refunded' => 'danger'
                                                ];
                                                $pclass = $payment_class[$booking['payment_status']] ?? 'secondary';
                                                ?>
                                                <span class="badge bg-<?php echo $pclass; ?>">
                                                    <?php echo ucfirst($booking['payment_status']); ?>
                                                </span>
                                            </td>
                                            <td><?php echo date('M d, Y', strtotime($booking['created_at'])); ?></td>
                                        </tr>
                                    <?php endforeach; ?>
                                </tbody>
                            </table>
                        </div>
                    <?php endif; ?>
                </div>

                <!-- Quick Stats -->
                <div class="row g-4 mt-3">
                    <div class="col-md-4">
                        <div class="content-card text-center">
                            <i class="bi bi-map" style="font-size: 2rem; color: #764ba2;"></i>
                            <h3 class="mt-2"><?php echo $stats['tours']; ?></h3>
                            <p class="text-muted mb-0">Active Tours</p>
                            <a href="manage-tours.php" class="btn btn-sm btn-outline-primary mt-2">Manage</a>
                        </div>
                    </div>
                    <div class="col-md-4">
                        <div class="content-card text-center">
                            <i class="bi bi-geo-alt" style="font-size: 2rem; color: #764ba2;"></i>
                            <h3 class="mt-2"><?php echo $stats['places']; ?></h3>
                            <p class="text-muted mb-0">Destinations</p>
                            <a href="manage-places.php" class="btn btn-sm btn-outline-primary mt-2">Manage</a>
                        </div>
                    </div>
                    <div class="col-md-4">
                        <div class="content-card text-center">
                            <i class="bi bi-car-front" style="font-size: 2rem; color: #764ba2;"></i>
                            <h3 class="mt-2"><?php echo $stats['cars']; ?></h3>
                            <p class="text-muted mb-0">Rental Cars</p>
                            <a href="manage-cars.php" class="btn btn-sm btn-outline-primary mt-2">Manage</a>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <?php include __DIR__ . '/../includes/footer.php'; ?>
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>

