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
?>
