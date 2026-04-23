<?php
// Common helper functions
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

require_once __DIR__ . '/config.php';

function sanitize($value) {
    return htmlspecialchars(trim($value), ENT_QUOTES, 'UTF-8');
}

function is_logged_in() {
    return !empty($_SESSION['user_id']);
}

function require_login() {
    if (!is_logged_in()) {
        header('Location: /tourism/user/login.php');
        exit;
    }
}

function redirect($path) {
    header('Location: ' . $path);
    exit;
}

/**
 * Format currency for display in site-wide format (INR)
 * @param float $amount
 * @return string
 */
function format_currency($amount) {
    // Ensure numeric
    $num = is_numeric($amount) ? (float)$amount : 0.0;
    return '₹' . number_format($num, 2);
}

function is_admin() {
    if (!is_logged_in()) {
        return false;
    }
    try {
        $pdo = get_db_connection();
        $stmt = $pdo->prepare('SELECT role FROM users WHERE id = ?');
        $stmt->execute([$_SESSION['user_id']]);
        $user = $stmt->fetch();
        return $user && $user['role'] === 'admin';
    } catch (Exception $e) {
        return false;
    }
}

function require_admin() {
    if (!is_admin()) {
        header('Location: /tourism/admin/index.php');
        exit;
    }
}

/**
 * Get car image URL based on brand and model
 * Returns appropriate image for the car
 * @param string $brand Car brand
 * @param string $model Car model
 * @param string|null $default_image Default image URL if provided
 * @param int|null $seats Number of seats (optional, for fallback logic)
 */
function get_car_image($brand, $model, $default_image = null, $seats = null) {
    // If default image is provided and not empty, use it
    if (!empty($default_image)) {
        return $default_image;
    }
    
    // Map car models to appropriate car images using brand+model combination for accuracy
    // Using different Unsplash photos that match car categories
    $car_key = strtolower($brand . '_' . $model);
    
    $car_images = [
        // Maruti Swift - Compact Hatchback - Red/White small car
        'maruti_swift' => 'https://images.unsplash.com/photo-1552519507-da3b142c6e3d?w=800&h=600&fit=crop&q=80',
        'swift' => 'https://images.unsplash.com/photo-1552519507-da3b142c6e3d?w=800&h=600&fit=crop&q=80',
        
        // Maruti Dzire - Compact Sedan - White sedan
        'maruti_dzire' => 'https://images.unsplash.com/photo-1550355291-bbee04a92027?w=800&h=600&fit=crop&q=80',
        'dzire' => 'https://images.unsplash.com/photo-1550355291-bbee04a92027?w=800&h=600&fit=crop&q=80',
        
        // Maruti Ertiga - MPV/7-seater - Silver van/MPV
        'maruti_ertiga' => 'https://images.unsplash.com/photo-1555215695-3004980ad54e?w=800&h=600&fit=crop&q=80',
        'ertiga' => 'https://images.unsplash.com/photo-1555215695-3004980ad54e?w=800&h=600&fit=crop&q=80',
        
        // Maruti Baleno - Premium Hatchback - Blue hatchback
        'maruti_baleno' => 'https://images.unsplash.com/photo-1552519507-da3b142c6e3d?w=800&h=600&fit=crop&q=80',
        'baleno' => 'https://images.unsplash.com/photo-1552519507-da3b142c6e3d?w=800&h=600&fit=crop&q=80',
        
        // Honda Civic - Sedan - Modern white sedan
        'honda_civic' => 'https://images.unsplash.com/photo-1550355291-bbee04a92027?w=800&h=600&fit=crop&q=80',
        'civic' => 'https://images.unsplash.com/photo-1550355291-bbee04a92027?w=800&h=600&fit=crop&q=80',
        
        // Honda Accord - Premium Sedan - Black luxury sedan
        'honda_accord' => 'https://images.unsplash.com/photo-1552519507-da3b142c6e3d?w=800&h=600&fit=crop&q=80',
        'accord' => 'https://images.unsplash.com/photo-1552519507-da3b142c6e3d?w=800&h=600&fit=crop&q=80',
        
        // Toyota Corolla - Sedan - Grey family sedan
        'toyota_corolla' => 'https://images.unsplash.com/photo-1550355291-bbee04a92027?w=800&h=600&fit=crop&q=80',
        'corolla' => 'https://images.unsplash.com/photo-1550355291-bbee04a92027?w=800&h=600&fit=crop&q=80',
        
        // Toyota Innova - MPV/7-seater - White MPV
        'toyota_innova' => 'https://images.unsplash.com/photo-1555215695-3004980ad54e?w=800&h=600&fit=crop&q=80',
        'innova' => 'https://images.unsplash.com/photo-1555215695-3004980ad54e?w=800&h=600&fit=crop&q=80',
        
        // Toyota Camry - Premium Sedan - Silver premium sedan
        'toyota_camry' => 'https://images.unsplash.com/photo-1552519507-da3b142c6e3d?w=800&h=600&fit=crop&q=80',
        'camry' => 'https://images.unsplash.com/photo-1552519507-da3b142c6e3d?w=800&h=600&fit=crop&q=80',
        
        // Toyota Fortuner - SUV - Black rugged SUV
        'toyota_fortuner' => 'https://images.unsplash.com/photo-1549317661-bd32c8ce0db9?w=800&h=600&fit=crop&q=80',
        'fortuner' => 'https://images.unsplash.com/photo-1549317661-bd32c8ce0db9?w=800&h=600&fit=crop&q=80',
        
        // Toyota Highlander - SUV - White large SUV
        'toyota_highlander' => 'https://images.unsplash.com/photo-1549317661-bd32c8ce0db9?w=800&h=600&fit=crop&q=80',
        'highlander' => 'https://images.unsplash.com/photo-1549317661-bd32c8ce0db9?w=800&h=600&fit=crop&q=80',
        
        // Hyundai Creta - Compact SUV - Orange/Red compact SUV
        'hyundai_creta' => 'https://images.unsplash.com/photo-1549317661-bd32c8ce0db9?w=800&h=600&fit=crop&q=80',
        'creta' => 'https://images.unsplash.com/photo-1549317661-bd32c8ce0db9?w=800&h=600&fit=crop&q=80',
        
        // Mahindra XUV500 - SUV - Dark grey SUV
        'mahindra_xuv500' => 'https://images.unsplash.com/photo-1549317661-bd32c8ce0db9?w=800&h=600&fit=crop&q=80',
        'xuv500' => 'https://images.unsplash.com/photo-1549317661-bd32c8ce0db9?w=800&h=600&fit=crop&q=80',
        
        // Ford Mustang - Sports Car - Red sports car
        'ford_mustang' => 'https://images.unsplash.com/photo-1606664515524-ed2f786a0bd6?w=800&h=600&fit=crop&q=80',
        'mustang' => 'https://images.unsplash.com/photo-1606664515524-ed2f786a0bd6?w=800&h=600&fit=crop&q=80',
    ];
    
    // Try brand_model combination first, then just model
    if (isset($car_images[$car_key])) {
        return $car_images[$car_key];
    }
    
    // Try just model name
    $model_lower = strtolower($model);
    if (isset($car_images[$model_lower])) {
        return $car_images[$model_lower];
    }
    
    // Default car image based on car type
    // If it's an SUV/MPV (7 seats), use SUV image, otherwise use sedan
    if ($seats !== null && $seats >= 7) {
        return 'https://images.unsplash.com/photo-1549317661-bd32c8ce0db9?w=800&h=600&fit=crop&q=80'; // SUV/MPV
    } else {
        return 'https://images.unsplash.com/photo-1550355291-bbee04a92027?w=800&h=600&fit=crop&q=80'; // Sedan/Hatchback
    }
}
?>
