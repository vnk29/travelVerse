<?php
session_start();
require_once __DIR__ . '/../config.php';
require_once __DIR__ . '/../config/payment-config.php';

header('Content-Type: application/json');

$orderId = $_GET['order_id'] ?? null;
$userId = $_SESSION['user_id'] ?? null;

if (!$orderId || !$userId) {
    echo json_encode(['success' => false, 'error' => 'Missing parameters']);
    exit;
}

try {
    $pdo = get_db_connection();
    
    // Get booking with payment status
    $stmt = $pdo->prepare('SELECT id, payment_status, payment_order_id, qr_expires_at FROM bookings WHERE payment_order_id = ? AND user_id = ?');
    $stmt->execute([$orderId, $userId]);
    $booking = $stmt->fetch();
    
    if (!$booking) {
        echo json_encode(['success' => false, 'error' => 'Booking not found']);
        exit;
    }
    
    // Check if QR code expired
    if ($booking['qr_expires_at'] && strtotime($booking['qr_expires_at']) < time()) {
        echo json_encode(['success' => true, 'paid' => false, 'expired' => true]);
        exit;
    }
    
    // If already paid, return success
    if ($booking['payment_status'] === 'paid') {
        echo json_encode(['success' => true, 'paid' => true, 'booking_id' => $booking['id']]);
        exit;
    }
    
    // For real-time verification, you would check with payment gateway
    // For now, we'll simulate by checking if payment was made
    // In production, integrate with Razorpay webhook or UPI payment gateway API
    
    // Example: Check with Razorpay (if using Razorpay order)
    if (strpos($orderId, 'RAZ') !== false) {
        // Verify with Razorpay API
        // This is a placeholder - implement actual Razorpay verification
    }
    
    // For UPI payments, you would typically:
    // 1. Use webhook from payment gateway
    // 2. Poll payment gateway API
    // 3. Use payment gateway's status check API
    
    // Placeholder: Check if payment was manually verified (for demo)
    // In production, replace this with actual payment gateway verification
    $stmt = $pdo->prepare('SELECT payment_status FROM bookings WHERE payment_order_id = ?');
    $stmt->execute([$orderId]);
    $currentStatus = $stmt->fetchColumn();
    
    if ($currentStatus === 'paid') {
        echo json_encode(['success' => true, 'paid' => true, 'booking_id' => $booking['id']]);
    } else {
        echo json_encode(['success' => true, 'paid' => false]);
    }
    
} catch (Exception $e) {
    echo json_encode(['success' => false, 'error' => $e->getMessage()]);
}
?>

