<?php
// Header partial - include from pages using correct relative path
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}
require_once __DIR__ . '/../functions.php';

$user_display = '';
if (is_logged_in()) {
    // Prefer session-stored name; fall back to email
    $user_display = $_SESSION['user_name'] ?? $_SESSION['user_email'] ?? 'Account';
}

// Detect current page for adaptive header styling
$current_page = 'default';
$current_script = $_SERVER['SCRIPT_NAME'] ?? '';
$current_path = parse_url($current_script, PHP_URL_PATH);

// Determine page type
if (strpos($current_path, 'index.php') !== false || $current_path === '/' || $current_path === '/tourism/' || $current_path === '/tourism/index.php') {
    $current_page = 'home';
} elseif (strpos($current_path, 'tour') !== false || strpos($current_path, 'tours/') !== false) {
    $current_page = 'tours';
} elseif (strpos($current_path, 'place') !== false || strpos($current_path, 'places/') !== false || strpos($current_path, 'destination') !== false) {
    $current_page = 'places';
} elseif (strpos($current_path, 'about') !== false) {
    $current_page = 'about';
} elseif (strpos($current_path, 'user/') !== false && strpos($current_path, 'login') === false && strpos($current_path, 'register') === false) {
    $current_page = 'user';
} elseif (strpos($current_path, 'admin/') !== false) {
    $current_page = 'admin';
} elseif (strpos($current_path, 'checkout') !== false) {
    $current_page = 'checkout';
} elseif (strpos($current_path, 'login') !== false || strpos($current_path, 'register') !== false) {
    $current_page = 'auth'; // Special class for auth pages
}

// Get current URL for active link detection
$current_url = $_SERVER['REQUEST_URI'] ?? '';
?>

<!-- Google Fonts -->
<link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
<link href="https://fonts.googleapis.com/css2?family=Inter:wght@300;400;600;800&family=Playfair+Display:wght@700&display=swap" rel="stylesheet">

<!-- Boxicons -->
<link href="https://cdnjs.cloudflare.com/ajax/libs/boxicons/2.1.4/css/boxicons.min.css" rel="stylesheet">

<!-- AOS - Scroll Animations -->
<link href="https://cdnjs.cloudflare.com/ajax/libs/aos/2.3.4/aos.css" rel="stylesheet">

<!-- Adaptive Header Styles -->
<style>
<?php if ($current_page !== 'home'): ?>
/* Global Header Styling for Dark Pages (NOT home page) */
.navbar {
    background: rgba(7, 16, 38, 0.95) !important;
    backdrop-filter: blur(10px);
    -webkit-backdrop-filter: blur(10px);
    border-bottom: 1px solid rgba(255, 255, 255, 0.1);
    box-shadow: 0 2px 20px rgba(0, 0, 0, 0.3);
    transition: all 0.3s ease;
}

.navbar.scrolled {
    background: rgba(7, 16, 38, 0.98) !important;
    box-shadow: 0 4px 30px rgba(0, 0, 0, 0.4);
}
<?php endif; ?>

/* Common header styles for all pages */
.navbar .navbar-brand span {
    color: rgba(255, 255, 255, 0.95) !important;
    text-shadow: 0 2px 4px rgba(0, 0, 0, 0.3);
}

.navbar .nav-link {
    color: rgba(255, 255, 255, 0.9) !important;
    font-weight: 500;
    transition: all 0.3s ease;
    position: relative;
}

.navbar .nav-link:hover,
.navbar .nav-link.active {
    color: #764ba2 !important;
}

.navbar .nav-link.active::after {
    content: '';
    position: absolute;
    bottom: 0;
    left: 50%;
    transform: translateX(-50%);
    width: 30px;
    height: 2px;
    background: #764ba2;
    border-radius: 2px;
}

.navbar .btn-primary {
    background: #764ba2 !important;
    border-color: #764ba2 !important;
    color: #fff !important;
}

.navbar .btn-primary:hover {
    background: #8a5fb8 !important;
    border-color: #8a5fb8 !important;
}

.navbar .dropdown-toggle {
    color: rgba(255, 255, 255, 0.9) !important;
}

.navbar .dropdown-menu {
    background: rgba(7, 16, 38, 0.98) !important;
    border: 1px solid rgba(255, 255, 255, 0.1);
    backdrop-filter: blur(10px);
    -webkit-backdrop-filter: blur(10px);
}

.navbar .dropdown-item {
    color: rgba(255, 255, 255, 0.9) !important;
}

.navbar .dropdown-item:hover {
    background: rgba(118, 75, 162, 0.2) !important;
    color: #fff !important;
}

.navbar-toggler {
    border-color: rgba(255, 255, 255, 0.3);
}

.navbar-toggler-icon {
    background-image: url("data:image/svg+xml,%3csvg xmlns='http://www.w3.org/2000/svg' viewBox='0 0 30 30'%3e%3cpath stroke='rgba(255, 255, 255, 0.9)' stroke-linecap='round' stroke-miterlimit='10' stroke-width='2' d='M4 7h22M4 15h22M4 23h22'/%3e%3c/svg%3e");
}

.navbar .btn-icon {
    color: rgba(255, 255, 255, 0.9) !important;
    border: 1px solid rgba(255, 255, 255, 0.3);
}

.navbar .btn-icon:hover {
    background: rgba(118, 75, 162, 0.2) !important;
    border-color: #764ba2;
}

/* Global fix for content being cropped by fixed header */
/* This ensures content is not hidden behind the fixed header */
body:not(.page-home):not(.page-index):not(.page-auth) {
    padding-top: 80px !important;
}

/* Override for pages that have their own hero sections with padding */
body.page-tours,
body.page-places,
body.page-destinations,
body.page-about,
body.page-checkout {
    padding-top: 0 !important;
}

/* Ensure main content containers have proper spacing */
body:not(.page-home):not(.page-index) > main:first-child,
body:not(.page-home):not(.page-index) > .container:first-of-type:not(.navbar .container),
body:not(.page-home):not(.page-index) > section:first-child:not(.hero),
body:not(.page-home):not(.page-index) > header:first-of-type:not(.hero) {
    padding-top: 20px !important;
}

/* User and Admin pages specific fixes */
body.page-user > main,
body.page-user > .container:first-of-type,
body.page-user > header:first-of-type {
    padding-top: 20px !important;
}

body.page-admin > main,
body.page-admin > .container:first-of-type,
body.page-admin > .admin-header:first-of-type {
    padding-top: 20px !important;
}
</style>

<script>
// Add page class to body for adaptive styling (skip for auth pages - they have their own styling)
document.addEventListener('DOMContentLoaded', function() {
    <?php if ($current_page !== 'auth'): ?>
    document.body.classList.add('page-<?php echo $current_page; ?>');
    <?php endif; ?>
    
    // Add scroll effect to navbar (only if not auth page)
    <?php if ($current_page !== 'auth'): ?>
    const navbar = document.querySelector('.navbar');
    if (navbar) {
        window.addEventListener('scroll', function() {
            if (window.scrollY > 50) {
                navbar.classList.add('scrolled');
            } else {
                navbar.classList.remove('scrolled');
            }
        });
        
        // Check initial scroll position
        if (window.scrollY > 50) {
            navbar.classList.add('scrolled');
        }
    }
    <?php endif; ?>
});
</script>

<nav class="navbar navbar-expand-lg <?php echo ($current_page === 'home') ? '' : 'fixed-top'; ?>">
    <div class="container-fluid">
        <a class="navbar-brand d-flex align-items-center" href="/tourism/index.php">
            <img src="/tourism/images/general/logo.svg" alt="TravelVerse" width="40" height="40" style="margin-right:10px;" />
            <span style="color:var(--purple-accent);font-weight:800;letter-spacing:0.2px;">TravelVerse</span>
        </a>
        <button class="navbar-toggler" type="button" data-bs-toggle="collapse" data-bs-target="#navbarNav" aria-controls="#navbarNav" aria-expanded="false" aria-label="Toggle navigation">
            <span class="navbar-toggler-icon"></span>
        </button>
        <div class="collapse navbar-collapse" id="navbarNav">
            <ul class="navbar-nav ms-auto align-items-center">
                <li class="nav-item">
                    <a class="nav-link <?php echo (strpos($current_url, 'index.php') !== false || $current_path === '/' || $current_path === '/tourism/') ? 'active' : ''; ?>" href="/tourism/index.php">Home</a>
                </li>
                <li class="nav-item">
                    <a class="nav-link <?php echo (strpos($current_url, 'tour') !== false || strpos($current_url, 'tours/') !== false) ? 'active' : ''; ?>" href="/tourism/tours/tours.php">Tours</a>
                </li>
                <li class="nav-item">
                    <a class="nav-link <?php echo (strpos($current_url, 'place') !== false || strpos($current_url, 'places/') !== false || strpos($current_url, 'destination') !== false) ? 'active' : ''; ?>" href="/tourism/places/search-places.php">Destinations</a>
                </li>
                <li class="nav-item">
                    <a class="nav-link <?php echo (strpos($current_url, 'about') !== false) ? 'active' : ''; ?>" href="/tourism/about.php">About</a>
                </li>
                <li class="nav-item">
                    <a class="nav-link <?php echo (strpos($current_url, 'cars/') !== false || strpos($current_url, 'car') !== false) ? 'active' : ''; ?>" href="/tourism/cars/list.php">Rent Cars</a>
                </li>

                <?php if (!is_logged_in()): ?>
                    <li class="nav-item ms-3"><a class="btn btn-primary" href="/tourism/user/login.php">Sign In</a></li>
                    <li class="nav-item ms-2 d-none d-lg-block"><a class="btn btn-icon" href="/tourism/user/register.php" title="Create account"><i class="bi bi-person-plus" aria-hidden="true"></i></a></li>
                <?php else: ?>
                    <li class="nav-item dropdown">
                        <a class="nav-link dropdown-toggle d-flex align-items-center" href="#" id="userMenu" role="button" data-bs-toggle="dropdown" aria-expanded="false">
                            <i class="bi bi-person-circle" style="font-size:1.2rem; margin-right:6px;" aria-hidden="true"></i>
                            <span><?php echo htmlspecialchars($user_display); ?></span>
                        </a>
                        <ul class="dropdown-menu dropdown-menu-end" aria-labelledby="userMenu">
                            <?php if (is_admin()): ?>
                                <li><a class="dropdown-item" href="/tourism/admin/dashboard.php"><i class="bi bi-speedometer2"></i> Admin Panel</a></li>
                                <li><hr class="dropdown-divider"></li>
                            <?php else: ?>
                                <li><a class="dropdown-item" href="/tourism/user/dashboard.php">Dashboard</a></li>
                                <li><a class="dropdown-item" href="/tourism/user/my-bookings.php">My Bookings</a></li>
                            <?php endif; ?>
                            <li><a class="dropdown-item" href="/tourism/user/settings.php">Settings</a></li>
                            <li><hr class="dropdown-divider"></li>
                            <li><a class="dropdown-item text-danger" href="/tourism/user/logout.php">Logout</a></li>
                        </ul>
                    </li>
                <?php endif; ?>

            </ul>
        </div>
    </div>
</nav>
