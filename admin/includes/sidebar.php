<?php
// Admin Sidebar Component
// Include this in all admin pages for consistent navigation
$current_page = basename($_SERVER['PHP_SELF']);

// Get pending payments count if functions are available
$pending_count = 0;
if (function_exists('get_db_connection')) {
    try {
        $pdo = get_db_connection();
        $stmt = $pdo->query("SELECT COUNT(*) as count FROM bookings WHERE payment_status = 'pending'");
        $result = $stmt->fetch();
        $pending_count = $result['count'] ?? 0;
    } catch (Exception $e) {
        // Ignore errors
    }
}
?>
<div class="admin-sidebar">
    <div class="sidebar-header mb-4">
        <div class="d-flex align-items-center mb-2">
            <div class="admin-avatar">
                <i class="bi bi-person-circle"></i>
            </div>
            <div class="ms-2">
                <h6 class="mb-0 fw-bold"><?php echo htmlspecialchars($_SESSION['user_name'] ?? 'Admin'); ?></h6>
                <small class="text-muted">Administrator</small>
            </div>
        </div>
    </div>
    
    <nav class="sidebar-nav">
        <div class="nav-section mb-3">
            <small class="text-muted text-uppercase fw-bold px-3 d-block mb-2" style="font-size: 0.7rem; letter-spacing: 0.5px;">Management</small>
            <a class="nav-item <?php echo $current_page === 'manage-users.php' ? 'active' : ''; ?>" href="manage-users.php">
                <i class="bi bi-people"></i>
                <span>Users</span>
            </a>
            <a class="nav-item <?php echo $current_page === 'manage-bookings.php' ? 'active' : ''; ?>" href="manage-bookings.php">
                <i class="bi bi-calendar-check"></i>
                <span>Bookings</span>
            </a>
            <a class="nav-item <?php echo $current_page === 'pending-payments.php' ? 'active' : ''; ?>" href="pending-payments.php">
                <i class="bi bi-clock-history"></i>
                <span>Pending Payments</span>
                <?php if ($pending_count > 0): ?>
                    <span class="badge bg-warning ms-2"><?php echo $pending_count; ?></span>
                <?php endif; ?>
            </a>
            <?php if (file_exists(__DIR__ . '/manage-cancellations.php')): ?>
            <a class="nav-item <?php echo $current_page === 'manage-cancellations.php' ? 'active' : ''; ?>" href="manage-cancellations.php">
                <i class="bi bi-x-circle"></i>
                <span>Cancellations</span>
            </a>
            <?php endif; ?>
        </div>
        
        <div class="nav-section mb-3">
            <small class="text-muted text-uppercase fw-bold px-3 d-block mb-2" style="font-size: 0.7rem; letter-spacing: 0.5px;">Content</small>
            <a class="nav-item <?php echo $current_page === 'manage-tours.php' ? 'active' : ''; ?>" href="manage-tours.php">
                <i class="bi bi-map"></i>
                <span>Tours</span>
            </a>
            <a class="nav-item <?php echo $current_page === 'manage-places.php' ? 'active' : ''; ?>" href="manage-places.php">
                <i class="bi bi-geo-alt"></i>
                <span>Destinations</span>
            </a>
            <a class="nav-item <?php echo $current_page === 'manage-cars.php' ? 'active' : ''; ?>" href="manage-cars.php">
                <i class="bi bi-car-front"></i>
                <span>Cars</span>
            </a>
        </div>
        
        <div class="nav-section">
            <a class="nav-item text-danger" href="/tourism/user/logout.php">
                <i class="bi bi-box-arrow-right"></i>
                <span>Logout</span>
            </a>
        </div>
    </nav>
    
    <div class="sidebar-footer mt-4 pt-3 border-top">
        <a href="/tourism/index.php" class="btn btn-sm btn-outline-primary w-100">
            <i class="bi bi-house"></i> View Website
        </a>
    </div>
</div>

