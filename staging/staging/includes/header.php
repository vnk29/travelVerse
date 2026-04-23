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
?>

<!-- Google Fonts -->
<link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
<link href="https://fonts.googleapis.com/css2?family=Inter:wght@300;400;600;800&family=Playfair+Display:wght@700&display=swap" rel="stylesheet">

<!-- Boxicons -->
<link href="https://cdnjs.cloudflare.com/ajax/libs/boxicons/2.1.4/css/boxicons.min.css" rel="stylesheet">

<!-- AOS - Scroll Animations -->
<link href="https://cdnjs.cloudflare.com/ajax/libs/aos/2.3.4/aos.css" rel="stylesheet">

<nav class="navbar navbar-expand-lg bg-white shadow-sm">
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
                <li class="nav-item"><a class="nav-link" href="/tourism/index.php">Home</a></li>
                <li class="nav-item"><a class="nav-link" href="/tourism/tours/tour-listing.php">Tours</a></li>
                <li class="nav-item"><a class="nav-link" href="/tourism/places/search-places.php">Destinations</a></li>
                <li class="nav-item"><a class="nav-link" href="/tourism/about.php">About</a></li>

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
                            <li><a class="dropdown-item" href="/tourism/user/dashboard.php">Dashboard</a></li>
                            <li><a class="dropdown-item" href="/tourism/user/my-bookings.php">My Bookings</a></li>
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
