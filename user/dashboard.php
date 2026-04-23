<?php
require_once __DIR__ . '/../functions.php';
require_login();

// Redirect admins to admin panel
if (is_admin()) {
    header('Location: /tourism/admin/dashboard.php');
    exit;
}

// Fetch all dashboard data
try {
    $pdo = get_db_connection();
    $user_id = $_SESSION['user_id'];
    
    // Get user info
    $stmt = $pdo->prepare('SELECT id, name, email, profile_pic, created_at FROM users WHERE id = ?');
    $stmt->execute([$user_id]);
    $user = $stmt->fetch();
    
    // Quick Stats
    // Trips Planned (confirmed bookings)
    $stmt = $pdo->prepare('SELECT COUNT(*) as total FROM bookings WHERE user_id = ? AND status IN ("confirmed", "pending")');
    $stmt->execute([$user_id]);
    $trips_planned = $stmt->fetch()['total'] ?? 0;
    
    // Upcoming Tours (confirmed bookings with future dates)
    $stmt = $pdo->prepare('SELECT COUNT(DISTINCT b.id) as total FROM bookings b 
        JOIN booking_items bi ON b.id = bi.booking_id 
        WHERE b.user_id = ? AND b.status = "confirmed" 
        AND (bi.start_date IS NULL OR bi.start_date >= CURDATE())');
    $stmt->execute([$user_id]);
    $upcoming_tours = $stmt->fetch()['total'] ?? 0;
    
    // Places Saved (wishlist count)
    $stmt = $pdo->prepare('SELECT COUNT(*) as total FROM wishlist WHERE user_id = ?');
    $stmt->execute([$user_id]);
    $places_saved = $stmt->fetch()['total'] ?? 0;
    
    // Reviews Given
    $stmt = $pdo->prepare('SELECT COUNT(*) as total FROM reviews WHERE user_id = ?');
    $stmt->execute([$user_id]);
    $reviews_given = $stmt->fetch()['total'] ?? 0;
    
    // Upcoming Trips
    $stmt = $pdo->prepare('SELECT b.*, bi.item_name, bi.item_type, bi.start_date, bi.end_date, 
        bi.item_id, t.image_url as tour_image, p.image_url as place_image
        FROM bookings b
        JOIN booking_items bi ON b.id = bi.booking_id
        LEFT JOIN tours t ON (bi.item_type = "tour" AND bi.item_id = t.id)
        LEFT JOIN places p ON (bi.item_type = "place" AND bi.item_id = p.id)
        WHERE b.user_id = ? AND b.status IN ("confirmed", "pending")
        AND (bi.start_date IS NULL OR bi.start_date >= CURDATE())
        ORDER BY bi.start_date ASC
        LIMIT 5');
    $stmt->execute([$user_id]);
    $upcoming_trips = $stmt->fetchAll();
    
    // Booking History
    $stmt = $pdo->prepare('SELECT b.*, bi.item_name, bi.item_type, bi.start_date, bi.end_date
        FROM bookings b
        LEFT JOIN booking_items bi ON b.id = bi.booking_id
        WHERE b.user_id = ?
        ORDER BY b.created_at DESC
        LIMIT 10');
    $stmt->execute([$user_id]);
    $booking_history = $stmt->fetchAll();
    
    // Saved Destinations (Wishlist)
    $stmt = $pdo->prepare('SELECT w.*, p.name as place_name, p.image_url as place_image, p.location,
        t.title as tour_title, t.image_url as tour_image, t.id as tour_id,
        rc.brand, rc.model, rc.image_url as car_image, rc.id as car_id
        FROM wishlist w
        LEFT JOIN places p ON (w.destination_type = "place" AND w.destination_id = p.id)
        LEFT JOIN tours t ON (w.destination_type = "tour" AND w.destination_id = t.id)
        LEFT JOIN rental_cars rc ON (w.destination_type = "car" AND w.destination_id = rc.id)
        WHERE w.user_id = ?
        ORDER BY w.created_at DESC
        LIMIT 12');
    $stmt->execute([$user_id]);
    $saved_destinations = $stmt->fetchAll();
    
    // Recent Activity
    $activities = [];
    
    // Recent bookings
    $stmt = $pdo->prepare('SELECT b.id, b.created_at, "booking" as type, bi.item_name as title, b.status, b.payment_status
        FROM bookings b
        LEFT JOIN booking_items bi ON b.id = bi.booking_id
        WHERE b.user_id = ?
        ORDER BY b.created_at DESC
        LIMIT 5');
    $stmt->execute([$user_id]);
    $recent_bookings_activity = $stmt->fetchAll();
    foreach ($recent_bookings_activity as $activity) {
        $activities[] = $activity;
    }
    
    // Recent reviews
    $stmt = $pdo->prepare('SELECT id, created_at, "review" as type, 
        COALESCE((SELECT title FROM tours WHERE id = tour_id), 
                 (SELECT name FROM places WHERE id = place_id)) as title,
        rating as status
        FROM reviews
        WHERE user_id = ?
        ORDER BY created_at DESC
        LIMIT 5');
    $stmt->execute([$user_id]);
    $recent_reviews_activity = $stmt->fetchAll();
    foreach ($recent_reviews_activity as $activity) {
        $activities[] = $activity;
    }
    
    // Recent wishlist additions
    $stmt = $pdo->prepare('SELECT w.id, w.created_at, "wishlist" as type,
        COALESCE(p.name, t.title) as title, "added" as status
        FROM wishlist w
        LEFT JOIN places p ON (w.destination_type = "place" AND w.destination_id = p.id)
        LEFT JOIN tours t ON (w.destination_type = "tour" AND w.destination_id = t.id)
        WHERE w.user_id = ?
        ORDER BY w.created_at DESC
        LIMIT 5');
    $stmt->execute([$user_id]);
    $recent_wishlist_activity = $stmt->fetchAll();
    foreach ($recent_wishlist_activity as $activity) {
        $activities[] = $activity;
    }
    
    // Sort activities by date
    usort($activities, function($a, $b) {
        return strtotime($b['created_at']) - strtotime($a['created_at']);
    });
    $recent_activity = array_slice($activities, 0, 10);
    
} catch (Exception $e) {
    $user = ['name' => $_SESSION['user_name'] ?? 'User', 'email' => $_SESSION['user_email'] ?? '', 'profile_pic' => null];
    $trips_planned = 0;
    $upcoming_tours = 0;
    $places_saved = 0;
    $reviews_given = 0;
    $upcoming_trips = [];
    $booking_history = [];
    $saved_destinations = [];
    $recent_activity = [];
    $error = $e->getMessage();
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Dashboard - TravelVerse</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.10.5/font/bootstrap-icons.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/lucide@latest/dist/umd/lucide.min.js">
    
    <style>
        :root {
            --primary-orange: #f97316;
            --primary-blue: #3b82f6;
            --glass-bg: rgba(255, 255, 255, 0.1);
            --glass-border: rgba(255, 255, 255, 0.2);
            --dark-bg: #0f172a;
            --card-bg: rgba(15, 23, 42, 0.8);
            --text-primary: #f1f5f9;
            --text-secondary: #94a3b8;
        }
        
        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
        }
        
        body {
            font-family: 'Inter', -apple-system, BlinkMacSystemFont, 'Segoe UI', Roboto, sans-serif;
            background: linear-gradient(135deg, #0f172a 0%, #1e293b 100%);
            color: var(--text-primary);
            min-height: 100vh;
            overflow-x: hidden;
        }
        
        /* Sidebar Styles */
        .sidebar {
            position: fixed;
            left: 0;
            top: 70px;
            width: 280px;
            height: calc(100vh - 70px);
            background: rgba(15, 23, 42, 0.95);
            backdrop-filter: blur(20px);
            border-right: 1px solid rgba(255, 255, 255, 0.1);
            padding: 2rem 1.5rem;
            overflow-y: auto;
            z-index: 998;
            transition: transform 0.3s ease;
        }
        
        .sidebar-header {
            margin-bottom: 2rem;
            padding-bottom: 1.5rem;
            border-bottom: 1px solid rgba(255, 255, 255, 0.1);
        }
        
        .profile-section {
            display: flex;
            align-items: center;
            gap: 1rem;
            margin-bottom: 2rem;
        }
        
        .profile-pic {
            width: 60px;
            height: 60px;
            border-radius: 50%;
            object-fit: cover;
            border: 3px solid var(--primary-orange);
            background: linear-gradient(135deg, var(--primary-orange), var(--primary-blue));
        }
        
        .profile-info h4 {
            font-size: 1.1rem;
            font-weight: 600;
            margin-bottom: 0.25rem;
        }
        
        .profile-info p {
            font-size: 0.85rem;
            color: var(--text-secondary);
        }
        
        .sidebar-menu {
            list-style: none;
        }
        
        .sidebar-menu li {
            margin-bottom: 0.5rem;
        }
        
        .sidebar-menu a {
            display: flex;
            align-items: center;
            gap: 1rem;
            padding: 0.875rem 1rem;
            color: var(--text-secondary);
            text-decoration: none;
            border-radius: 12px;
            transition: all 0.3s ease;
            font-weight: 500;
        }
        
        .sidebar-menu a:hover,
        .sidebar-menu a.active {
            background: linear-gradient(135deg, rgba(249, 115, 22, 0.2), rgba(59, 130, 246, 0.2));
            color: var(--text-primary);
            transform: translateX(5px);
        }
        
        .sidebar-menu a i {
            font-size: 1.25rem;
            width: 24px;
        }
        
        /* Main Content */
        .main-content {
            margin-left: 280px;
            padding: 2rem;
            min-height: 100vh;
            padding-top: 100px;
        }
        
        /* Header Section */
        .dashboard-header {
            margin-bottom: 2rem;
        }
        
        .welcome-section h1 {
            font-size: 2.5rem;
            font-weight: 700;
            margin-bottom: 0.5rem;
            background: linear-gradient(135deg, var(--primary-orange), var(--primary-blue));
            -webkit-background-clip: text;
            -webkit-text-fill-color: transparent;
            background-clip: text;
        }
        
        .welcome-section p {
            color: var(--text-secondary);
            font-size: 1.1rem;
        }
        
        /* Stats Cards */
        .stats-grid {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(250px, 1fr));
            gap: 1.5rem;
            margin-bottom: 2rem;
        }
        
        .stat-card {
            background: var(--glass-bg);
            backdrop-filter: blur(20px);
            border: 1px solid var(--glass-border);
            border-radius: 20px;
            padding: 1.5rem;
            transition: all 0.3s ease;
            position: relative;
            overflow: hidden;
        }
        
        .stat-card::before {
            content: '';
            position: absolute;
            top: 0;
            left: 0;
            right: 0;
            height: 4px;
            background: linear-gradient(90deg, var(--primary-orange), var(--primary-blue));
        }
        
        .stat-card:hover {
            transform: translateY(-5px);
            box-shadow: 0 20px 40px rgba(0, 0, 0, 0.3);
        }
        
        .stat-card-header {
            display: flex;
            align-items: center;
            justify-content: space-between;
            margin-bottom: 1rem;
        }
        
        .stat-icon {
            width: 50px;
            height: 50px;
            border-radius: 12px;
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 1.5rem;
            background: linear-gradient(135deg, var(--primary-orange), var(--primary-blue));
        }
        
        .stat-value {
            font-size: 2.5rem;
            font-weight: 700;
            margin-bottom: 0.25rem;
        }
        
        .stat-label {
            color: var(--text-secondary);
            font-size: 0.9rem;
        }
        
        /* Section Cards */
        .section-card {
            background: var(--glass-bg);
            backdrop-filter: blur(20px);
            border: 1px solid var(--glass-border);
            border-radius: 20px;
            padding: 2rem;
            margin-bottom: 2rem;
        }
        
        .section-header {
            display: flex;
            align-items: center;
            justify-content: space-between;
            margin-bottom: 1.5rem;
        }
        
        .section-title {
            font-size: 1.5rem;
            font-weight: 700;
        }
        
        /* Upcoming Trips */
        .trips-grid {
            display: grid;
            grid-template-columns: repeat(auto-fill, minmax(300px, 1fr));
            gap: 1.5rem;
        }
        
        .trip-card {
            background: rgba(255, 255, 255, 0.05);
            border-radius: 16px;
            overflow: hidden;
            transition: all 0.3s ease;
            border: 1px solid rgba(255, 255, 255, 0.1);
        }
        
        .trip-card:hover {
            transform: translateY(-5px);
            box-shadow: 0 15px 30px rgba(0, 0, 0, 0.3);
        }
        
        .trip-image {
            width: 100%;
            height: 180px;
            object-fit: cover;
            background: linear-gradient(135deg, var(--primary-orange), var(--primary-blue));
        }
        
        .trip-content {
            padding: 1.5rem;
        }
        
        .trip-header {
            display: flex;
            justify-content: space-between;
            align-items: start;
            margin-bottom: 1rem;
        }
        
        .days-badge {
            background: linear-gradient(135deg, var(--primary-orange), var(--primary-blue));
            color: white;
            padding: 0.5rem 1rem;
            border-radius: 20px;
            font-size: 0.85rem;
            font-weight: 600;
        }
        
        /* Booking History Table */
        .booking-table {
            width: 100%;
            border-collapse: separate;
            border-spacing: 0;
        }
        
        .booking-table thead th {
            background: rgba(255, 255, 255, 0.05);
            padding: 1rem;
            text-align: left;
            font-weight: 600;
            color: var(--text-secondary);
            border-bottom: 2px solid rgba(255, 255, 255, 0.1);
        }
        
        .booking-table tbody tr {
            border-bottom: 1px solid rgba(255, 255, 255, 0.05);
            transition: background 0.2s;
        }
        
        .booking-table tbody tr:hover {
            background: rgba(255, 255, 255, 0.05);
        }
        
        .booking-table tbody td {
            padding: 1.25rem 1rem;
        }
        
        .status-badge {
            padding: 0.5rem 1rem;
            border-radius: 20px;
            font-size: 0.85rem;
            font-weight: 600;
            display: inline-block;
        }
        
        .status-confirmed {
            background: rgba(34, 197, 94, 0.2);
            color: #22c55e;
        }
        
        .status-pending {
            background: rgba(251, 191, 36, 0.2);
            color: #fbbf24;
        }
        
        .status-completed {
            background: rgba(59, 130, 246, 0.2);
            color: #3b82f6;
        }
        
        /* Wishlist Grid */
        .wishlist-grid {
            display: grid;
            grid-template-columns: repeat(auto-fill, minmax(250px, 1fr));
            gap: 1.5rem;
        }
        
        .wishlist-card {
            background: rgba(255, 255, 255, 0.05);
            border-radius: 16px;
            overflow: hidden;
            position: relative;
            transition: all 0.3s ease;
            border: 1px solid rgba(255, 255, 255, 0.1);
        }
        
        .wishlist-card:hover {
            transform: translateY(-5px);
            box-shadow: 0 15px 30px rgba(0, 0, 0, 0.3);
        }
        
        .wishlist-image {
            width: 100%;
            height: 200px;
            object-fit: cover;
            background: linear-gradient(135deg, var(--primary-orange), var(--primary-blue));
        }
        
        .wishlist-heart {
            position: absolute;
            top: 1rem;
            right: 1rem;
            width: 40px;
            height: 40px;
            background: rgba(0, 0, 0, 0.5);
            backdrop-filter: blur(10px);
            border-radius: 50%;
            display: flex;
            align-items: center;
            justify-content: center;
            color: #ef4444;
            cursor: pointer;
            transition: all 0.3s;
        }
        
        .wishlist-heart:hover {
            background: rgba(239, 68, 68, 0.2);
            transform: scale(1.1);
        }
        
        .wishlist-content {
            padding: 1.5rem;
        }
        
        /* Activity Timeline */
        .activity-timeline {
            position: relative;
            padding-left: 2rem;
        }
        
        .activity-timeline::before {
            content: '';
            position: absolute;
            left: 0.5rem;
            top: 0;
            bottom: 0;
            width: 2px;
            background: linear-gradient(180deg, var(--primary-orange), var(--primary-blue));
        }
        
        .activity-item {
            position: relative;
            padding-bottom: 2rem;
            padding-left: 2rem;
        }
        
        .activity-item::before {
            content: '';
            position: absolute;
            left: -1.75rem;
            top: 0.5rem;
            width: 12px;
            height: 12px;
            border-radius: 50%;
            background: var(--primary-orange);
            border: 3px solid var(--dark-bg);
        }
        
        .activity-content {
            background: rgba(255, 255, 255, 0.05);
            padding: 1rem;
            border-radius: 12px;
            border-left: 3px solid var(--primary-orange);
        }
        
        /* Buttons */
        .btn-primary {
            background: linear-gradient(135deg, var(--primary-orange), var(--primary-blue));
            border: none;
            padding: 0.75rem 1.5rem;
            border-radius: 12px;
            font-weight: 600;
            transition: all 0.3s;
        }
        
        .btn-primary:hover {
            transform: translateY(-2px);
            box-shadow: 0 10px 20px rgba(249, 115, 22, 0.3);
        }
        
        .btn-outline {
            background: transparent;
            border: 2px solid var(--primary-orange);
            color: var(--primary-orange);
            padding: 0.75rem 1.5rem;
            border-radius: 12px;
            font-weight: 600;
            transition: all 0.3s;
        }
        
        .btn-outline:hover {
            background: var(--primary-orange);
            color: white;
        }
        
        /* Toast Notifications */
        .toast-container {
            position: fixed;
            top: 2rem;
            right: 2rem;
            z-index: 9999;
        }
        
        .toast {
            background: var(--card-bg);
            border: 1px solid var(--glass-border);
            border-radius: 12px;
            padding: 1rem 1.5rem;
            margin-bottom: 1rem;
            backdrop-filter: blur(20px);
            box-shadow: 0 10px 30px rgba(0, 0, 0, 0.3);
            animation: slideIn 0.3s ease;
        }
        
        @keyframes slideIn {
            from {
                transform: translateX(400px);
                opacity: 0;
            }
            to {
                transform: translateX(0);
                opacity: 1;
            }
        }
        
        /* Header Integration */
        .navbar {
            position: fixed;
            top: 0;
            left: 0;
            right: 0;
            z-index: 999;
        }
        
        .main-content {
            padding-top: 80px;
        }
        
        /* Mobile Responsive */
        @media (max-width: 768px) {
            .sidebar {
                transform: translateX(-100%);
            }
            
            .sidebar.open {
                transform: translateX(0);
            }
            
            .main-content {
                margin-left: 0;
                padding: 1rem;
                padding-top: 100px;
            }
            
            .stats-grid {
                grid-template-columns: 1fr;
            }
            
            .trips-grid,
            .wishlist-grid {
                grid-template-columns: 1fr;
            }
            
            .mobile-menu-btn {
                display: block;
                position: fixed;
                top: 80px;
                left: 1rem;
                z-index: 1001;
                background: var(--primary-orange);
                color: white;
                border: none;
                width: 50px;
                height: 50px;
                border-radius: 12px;
                font-size: 1.5rem;
            }
        }
        
        .mobile-menu-btn {
            display: none;
        }
        
        /* Loading Skeleton */
        .skeleton {
            background: linear-gradient(90deg, rgba(255,255,255,0.05) 25%, rgba(255,255,255,0.1) 50%, rgba(255,255,255,0.05) 75%);
            background-size: 200% 100%;
            animation: loading 1.5s infinite;
        }
        
        @keyframes loading {
            0% { background-position: 200% 0; }
            100% { background-position: -200% 0; }
        }
        
        .empty-state {
            text-align: center;
            padding: 3rem;
            color: var(--text-secondary);
        }
        
        .empty-state-icon {
            font-size: 4rem;
            margin-bottom: 1rem;
            opacity: 0.5;
        }
    </style>
</head>
<body>
    <?php include __DIR__ . '/../includes/header.php'; ?>
    
    <!-- Mobile Menu Button -->
    <button class="mobile-menu-btn" id="mobileMenuBtn">
        <i class="bi bi-list"></i>
    </button>
    
    <!-- Sidebar -->
    <aside class="sidebar" id="sidebar">
        <div class="sidebar-header">
            <h2 style="font-size: 1.5rem; font-weight: 700; background: linear-gradient(135deg, var(--primary-orange), var(--primary-blue)); -webkit-background-clip: text; -webkit-text-fill-color: transparent;">TravelVerse</h2>
        </div>
        
        <div class="profile-section">
            <img src="<?php echo htmlspecialchars($user['profile_pic'] ?? '../images/default-avatar.png'); ?>" 
                 alt="Profile" 
                 class="profile-pic"
                 onerror="this.src='data:image/svg+xml,%3Csvg xmlns=%22http://www.w3.org/2000/svg%22 width=%2260%22 height=%2260%22%3E%3Ccircle cx=%2230%22 cy=%2230%22 r=%2230%22 fill=%22%23f97316%22/%3E%3Ctext x=%2250%25%22 y=%2250%25%22 text-anchor=%22middle%22 dy=%22.3em%22 fill=%22%23fff%22 font-size=%2224%22%3E<?php echo strtoupper(substr($user['name'], 0, 1)); ?>%3C/text%3E%3C/svg%3E'">
            <div class="profile-info">
                <h4><?php echo htmlspecialchars($user['name']); ?></h4>
                <p><?php echo htmlspecialchars($user['email']); ?></p>
            </div>
        </div>
        
        <ul class="sidebar-menu">
            <?php if (!is_admin()): ?>
                <li><a href="dashboard.php" class="active"><i class="bi bi-speedometer2"></i> Dashboard</a></li>
                <li><a href="my-trips.php"><i class="bi bi-airplane"></i> My Trips</a></li>
                <li><a href="my-bookings.php"><i class="bi bi-calendar-check"></i> Bookings</a></li>
            <?php endif; ?>
            <li><a href="wishlist.php"><i class="bi bi-heart"></i> Wishlist</a></li>
            <li><a href="reviews.php"><i class="bi bi-star"></i> Reviews</a></li>
            <li><a href="profile.php"><i class="bi bi-gear"></i> Settings</a></li>
            <li><a href="logout.php"><i class="bi bi-box-arrow-right"></i> Logout</a></li>
        </ul>
    </aside>
    
    <!-- Main Content -->
    <main class="main-content">
        <!-- Header Section -->
        <div class="dashboard-header">
            <div class="welcome-section">
                <h1>Welcome back, <?php echo htmlspecialchars(explode(' ', $user['name'])[0]); ?>! 👋</h1>
                <p>Here's what's happening with your travel plans</p>
            </div>
            
            <!-- Quick Stats -->
            <div class="stats-grid">
                <div class="stat-card">
                    <div class="stat-card-header">
                        <div>
                            <div class="stat-value"><?php echo $trips_planned; ?></div>
                            <div class="stat-label">Trips Planned</div>
                        </div>
                        <div class="stat-icon">
                            <i class="bi bi-calendar-event"></i>
                        </div>
                    </div>
                </div>
                
                <div class="stat-card">
                    <div class="stat-card-header">
                        <div>
                            <div class="stat-value"><?php echo $upcoming_tours; ?></div>
                            <div class="stat-label">Upcoming Tours</div>
                        </div>
                        <div class="stat-icon">
                            <i class="bi bi-airplane-engines"></i>
                        </div>
                    </div>
                </div>
                
                <div class="stat-card">
                    <div class="stat-card-header">
                        <div>
                            <div class="stat-value"><?php echo $places_saved; ?></div>
                            <div class="stat-label">Places Saved</div>
                        </div>
                        <div class="stat-icon">
                            <i class="bi bi-heart-fill"></i>
                        </div>
                    </div>
                </div>
                
                <div class="stat-card">
                    <div class="stat-card-header">
                        <div>
                            <div class="stat-value"><?php echo $reviews_given; ?></div>
                            <div class="stat-label">Reviews Given</div>
                        </div>
                        <div class="stat-icon">
                            <i class="bi bi-star-fill"></i>
                        </div>
                    </div>
                </div>
            </div>
        </div>
        
        <!-- Upcoming Trips Section -->
        <div class="section-card">
            <div class="section-header">
                <h3 class="section-title">Upcoming Trips</h3>
                <a href="my-trips.php" class="btn btn-outline btn-sm">View All</a>
            </div>
            
            <?php if (empty($upcoming_trips)): ?>
                <div class="empty-state">
                    <div class="empty-state-icon">✈️</div>
                    <h4>No upcoming trips</h4>
                    <p>Start planning your next adventure!</p>
                    <a href="../tours/tours.php" class="btn btn-primary mt-3">Browse Tours</a>
                </div>
            <?php else: ?>
                <div class="trips-grid">
                    <?php foreach ($upcoming_trips as $trip): 
                        $image = $trip['tour_image'] ?? $trip['place_image'] ?? '../images/default-tour.jpg';
                        $days_remaining = $trip['start_date'] ? (int)((strtotime($trip['start_date']) - time()) / 86400) : 0;
                    ?>
                        <div class="trip-card">
                            <img src="<?php echo htmlspecialchars($image); ?>" alt="<?php echo htmlspecialchars($trip['item_name']); ?>" class="trip-image" onerror="this.style.background='linear-gradient(135deg, #f97316, #3b82f6)'">
                            <div class="trip-content">
                                <div class="trip-header">
                                    <div>
                                        <h4 style="margin-bottom: 0.5rem;"><?php echo htmlspecialchars($trip['item_name']); ?></h4>
                                        <p style="color: var(--text-secondary); font-size: 0.9rem;">
                                            <i class="bi bi-calendar"></i> 
                                            <?php echo $trip['start_date'] ? date('M d, Y', strtotime($trip['start_date'])) : 'Date TBD'; ?>
                                        </p>
                                    </div>
                                    <?php if ($days_remaining > 0): ?>
                                        <span class="days-badge"><?php echo $days_remaining; ?> days</span>
                                    <?php endif; ?>
                                </div>
                                <a href="my-bookings.php?booking_id=<?php echo $trip['id']; ?>" class="btn btn-outline btn-sm w-100">View Details</a>
                            </div>
                        </div>
                    <?php endforeach; ?>
                </div>
            <?php endif; ?>
        </div>
        
        <div class="row g-4">
            <!-- Booking History -->
            <div class="col-lg-8">
                <div class="section-card">
                    <div class="section-header">
                        <h3 class="section-title">Booking History</h3>
                        <div>
                            <select id="filterStatus" class="form-select form-select-sm" style="background: rgba(255,255,255,0.1); border: 1px solid rgba(255,255,255,0.2); color: white; display: inline-block; width: auto; margin-right: 0.5rem;">
                                <option value="">All Status</option>
                                <option value="confirmed">Confirmed</option>
                                <option value="pending">Pending</option>
                                <option value="completed">Completed</option>
                            </select>
                            <input type="text" id="searchBookings" placeholder="Search..." class="form-control form-control-sm" style="background: rgba(255,255,255,0.1); border: 1px solid rgba(255,255,255,0.2); color: white; display: inline-block; width: 200px;">
                        </div>
                    </div>
                    
                    <?php if (empty($booking_history)): ?>
                        <div class="empty-state">
                            <div class="empty-state-icon">📋</div>
                            <h4>No bookings yet</h4>
                            <p>Your booking history will appear here</p>
                        </div>
                    <?php else: ?>
                        <div class="table-responsive">
                            <table class="booking-table">
                                <thead>
                                    <tr>
                                        <th>Booking ID</th>
                                        <th>Destination</th>
                                        <th>Date</th>
                                        <th>Status</th>
                                        <th>Amount</th>
                                        <th>Action</th>
                                    </tr>
                                </thead>
                                <tbody id="bookingTableBody">
                                    <?php foreach ($booking_history as $booking): ?>
                                        <tr data-status="<?php echo htmlspecialchars($booking['status']); ?>">
                                            <td>#<?php echo $booking['id']; ?></td>
                                            <td><?php echo htmlspecialchars($booking['item_name'] ?? 'N/A'); ?></td>
                                            <td><?php echo date('M d, Y', strtotime($booking['created_at'])); ?></td>
                                            <td>
                                                <span class="status-badge status-<?php echo htmlspecialchars($booking['status']); ?>">
                                                    <?php echo ucfirst($booking['status']); ?>
                                                </span>
                                            </td>
                                            <td><?php echo format_currency($booking['total_amount']); ?></td>
                                            <td>
                                                <button class="btn btn-sm btn-outline" onclick="downloadInvoice(<?php echo $booking['id']; ?>)">
                                                    <i class="bi bi-download"></i> Invoice
                                                </button>
                                            </td>
                                        </tr>
                                    <?php endforeach; ?>
                                </tbody>
                            </table>
                        </div>
                    <?php endif; ?>
                </div>
            </div>
            
            <!-- Recent Activity -->
            <div class="col-lg-4">
                <div class="section-card">
                    <div class="section-header">
                        <h3 class="section-title">Recent Activity</h3>
                    </div>
                    
                    <?php if (empty($recent_activity)): ?>
                        <div class="empty-state">
                            <div class="empty-state-icon">📊</div>
                            <p>No recent activity</p>
                        </div>
                    <?php else: ?>
                        <div class="activity-timeline">
                            <?php foreach ($recent_activity as $activity): ?>
                                <div class="activity-item">
                                    <div class="activity-content">
                                        <div style="display: flex; align-items: center; justify-content: space-between; gap: 0.5rem; margin-bottom: 0.5rem;">
                                            <div style="display: flex; align-items: center; gap: 0.5rem;">
                                                <?php if ($activity['type'] == 'booking'): ?>
                                                    <i class="bi bi-calendar-check" style="color: var(--primary-blue);"></i>
                                                <?php elseif ($activity['type'] == 'review'): ?>
                                                    <i class="bi bi-star-fill" style="color: var(--primary-orange);"></i>
                                                <?php else: ?>
                                                    <i class="bi bi-heart-fill" style="color: #ef4444;"></i>
                                                <?php endif; ?>
                                                <strong><?php echo ucfirst($activity['type']); ?></strong>
                                            </div>
                                            <?php if ($activity['type'] == 'booking' && isset($activity['status'])): ?>
                                                <?php
                                                $status = $activity['status'];
                                                $payment_status = $activity['payment_status'] ?? 'unpaid';
                                                $status_label = '';
                                                $status_class = '';
                                                
                                                if ($status == 'pending' && ($payment_status == 'pending' || $payment_status == 'unpaid')) {
                                                    $status_label = 'Pending Transaction';
                                                    $status_class = 'warning';
                                                } elseif ($status == 'pending') {
                                                    $status_label = 'Pending';
                                                    $status_class = 'warning';
                                                } elseif ($status == 'confirmed') {
                                                    $status_label = 'Confirmed';
                                                    $status_class = 'success';
                                                } elseif ($status == 'completed') {
                                                    $status_label = 'Completed';
                                                    $status_class = 'info';
                                                } elseif ($status == 'cancelled') {
                                                    $status_label = 'Cancelled';
                                                    $status_class = 'danger';
                                                } else {
                                                    $status_label = ucfirst($status);
                                                    $status_class = 'secondary';
                                                }
                                                ?>
                                                <span class="badge bg-<?php echo $status_class; ?>" style="font-size: 0.75rem;">
                                                    <?php echo htmlspecialchars($status_label); ?>
                                                </span>
                                            <?php endif; ?>
                                        </div>
                                        <p style="margin-bottom: 0.25rem; font-size: 0.9rem;"><?php echo htmlspecialchars($activity['title'] ?? 'N/A'); ?></p>
                                        <small style="color: var(--text-secondary);"><?php echo date('M d, Y H:i', strtotime($activity['created_at'])); ?></small>
                                    </div>
                                </div>
                            <?php endforeach; ?>
                        </div>
                    <?php endif; ?>
                </div>
            </div>
        </div>
        
        <!-- Saved Destinations (Wishlist) -->
        <div class="section-card">
            <div class="section-header">
                <h3 class="section-title">Saved Destinations</h3>
                <a href="wishlist.php" class="btn btn-outline btn-sm">View All</a>
            </div>
            
            <?php if (empty($saved_destinations)): ?>
                <div class="empty-state">
                    <div class="empty-state-icon">❤️</div>
                    <h4>No saved destinations</h4>
                    <p>Start saving places you'd like to visit!</p>
                    <a href="../places/" class="btn btn-primary mt-3">Explore Destinations</a>
                </div>
            <?php else: ?>
                <div class="wishlist-grid">
                    <?php foreach ($saved_destinations as $item): 
                        $destination_type = $item['destination_type'] ?? '';
                        $name = $item['place_name'] ?? $item['tour_title'] ?? ($item['brand'] . ' ' . $item['model']) ?? 'Unknown';
                        $image = $item['place_image'] ?? $item['tour_image'] ?? $item['car_image'] ?? '../images/default-place.jpg';
                        $location = $item['location'] ?? '';
                        
                        // Determine booking URL based on destination type
                        $booking_url = '';
                        $booking_id = $item['destination_id'] ?? 0;
                        if ($destination_type === 'tour') {
                            $booking_url = '../tours/book-tour.php?tour_id=' . $booking_id;
                        } elseif ($destination_type === 'car') {
                            $booking_url = '../cars/book-car.php?id=' . $booking_id;
                        } elseif ($destination_type === 'place') {
                            // Places don't have a booking page, link to details instead
                            $booking_url = '../places/place-details.php?id=' . $booking_id;
                        } else {
                            // Fallback to tours if type is unknown (for backward compatibility)
                            $booking_url = '../tours/book-tour.php?tour_id=' . $booking_id;
                        }
                    ?>
                        <div class="wishlist-card">
                            <img src="<?php echo htmlspecialchars($image); ?>" alt="<?php echo htmlspecialchars($name); ?>" class="wishlist-image" onerror="this.style.background='linear-gradient(135deg, #f97316, #3b82f6)'">
                            <div class="wishlist-heart" onclick="removeFromWishlist(<?php echo $item['id']; ?>)">
                                <i class="bi bi-heart-fill"></i>
                            </div>
                            <div class="wishlist-content">
                                <h5 style="margin-bottom: 0.5rem;"><?php echo htmlspecialchars($name); ?></h5>
                                <?php if ($location): ?>
                                    <p style="color: var(--text-secondary); font-size: 0.85rem; margin-bottom: 1rem;">
                                        <i class="bi bi-geo-alt"></i> <?php echo htmlspecialchars($location); ?>
                                    </p>
                                <?php endif; ?>
                                <?php if ($destination_type === 'place'): ?>
                                    <a href="<?php echo htmlspecialchars($booking_url); ?>" class="btn btn-primary btn-sm w-100">View Details</a>
                                <?php else: ?>
                                    <a href="<?php echo htmlspecialchars($booking_url); ?>" class="btn btn-primary btn-sm w-100">Book Now</a>
                                <?php endif; ?>
                            </div>
                        </div>
                    <?php endforeach; ?>
                </div>
            <?php endif; ?>
        </div>
    </main>
    
    <!-- Toast Container -->
    <div class="toast-container" id="toastContainer"></div>
    
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
    <script>
        // Mobile Menu Toggle
        const mobileMenuBtn = document.getElementById('mobileMenuBtn');
        const sidebar = document.getElementById('sidebar');
        
        if (mobileMenuBtn) {
            mobileMenuBtn.addEventListener('click', () => {
                sidebar.classList.toggle('open');
            });
        }
        
        // Close sidebar when clicking outside on mobile
        document.addEventListener('click', (e) => {
            if (window.innerWidth <= 768 && sidebar.classList.contains('open')) {
                if (!sidebar.contains(e.target) && !mobileMenuBtn.contains(e.target)) {
                    sidebar.classList.remove('open');
                }
            }
        });
        
        // Filter Bookings
        const filterStatus = document.getElementById('filterStatus');
        const searchBookings = document.getElementById('searchBookings');
        const bookingTableBody = document.getElementById('bookingTableBody');
        
        function filterBookings() {
            const status = filterStatus.value.toLowerCase();
            const search = searchBookings.value.toLowerCase();
            const rows = bookingTableBody.querySelectorAll('tr');
            
            rows.forEach(row => {
                const rowStatus = row.getAttribute('data-status').toLowerCase();
                const rowText = row.textContent.toLowerCase();
                
                const statusMatch = !status || rowStatus === status;
                const searchMatch = !search || rowText.includes(search);
                
                row.style.display = (statusMatch && searchMatch) ? '' : 'none';
            });
        }
        
        if (filterStatus) filterStatus.addEventListener('change', filterBookings);
        if (searchBookings) searchBookings.addEventListener('input', filterBookings);
        
        // Toast Notification
        function showToast(message, type = 'success') {
            const toast = document.createElement('div');
            toast.className = 'toast';
            toast.innerHTML = `
                <div style="display: flex; align-items: center; gap: 1rem;">
                    <i class="bi bi-${type === 'success' ? 'check-circle' : 'exclamation-circle'}" 
                       style="color: ${type === 'success' ? '#22c55e' : '#ef4444'}; font-size: 1.5rem;"></i>
                    <span>${message}</span>
                </div>
            `;
            
            const container = document.getElementById('toastContainer');
            container.appendChild(toast);
            
            setTimeout(() => {
                toast.style.animation = 'slideIn 0.3s ease reverse';
                setTimeout(() => toast.remove(), 300);
            }, 3000);
        }
        
        // Remove from Wishlist
        function removeFromWishlist(wishlistId) {
            if (confirm('Remove this destination from your wishlist?')) {
                fetch('api/remove-wishlist.php', {
                    method: 'POST',
                    headers: {
                        'Content-Type': 'application/json',
                    },
                    body: JSON.stringify({ wishlist_id: wishlistId })
                })
                .then(response => response.json())
                .then(data => {
                    if (data.success) {
                        showToast('Removed from wishlist');
                        location.reload();
                    } else {
                        showToast(data.message || 'Error removing item', 'error');
                    }
                })
                .catch(error => {
                    showToast('Error removing item', 'error');
                });
            }
        }
        
        // Download Invoice
        function downloadInvoice(bookingId) {
            window.open(`api/download-invoice.php?booking_id=${bookingId}`, '_blank');
        }
    </script>
</body>
</html>
