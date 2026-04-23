<?php
session_start();
require_once __DIR__ . '/../config.php';
require_once __DIR__ . '/../config/payment-config.php';

header('Content-Type: application/json');

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    echo json_encode(['success' => false, 'error' => 'Invalid request method']);
    exit;
}

$orderId = $_POST['order_id'] ?? null;
$paymentId = $_POST['payment_id'] ?? null;
$userId = $_SESSION['user_id'] ?? null;

if (!$orderId || !$userId) {
    echo json_encode(['success' => false, 'error' => 'Missing required parameters']);
    exit;
}

try {
    $pdo = get_db_connection();
    
    // Get booking
    $stmt = $pdo->prepare('SELECT id, total_amount, payment_status FROM bookings WHERE payment_order_id = ? AND user_id = ?');
    $stmt->execute([$orderId, $userId]);
    $booking = $stmt->fetch();
    
    if (!$booking) {
        echo json_encode(['success' => false, 'error' => 'Booking not found']);
        exit;
    }
    
    if ($booking['payment_status'] === 'paid') {
        echo json_encode(['success' => true, 'message' => 'Payment already confirmed', 'booking_id' => $booking['id']]);
        exit;
    }
    
    // Verify payment (in production, verify with payment gateway)
    // For demo purposes, we'll accept the payment
    $verified = true; // Replace with actual payment verification
    
    if ($verified) {
        // Update booking status
        $stmt = $pdo->prepare('UPDATE bookings SET payment_status = ?, status = ?, payment_method = ? WHERE id = ?');
        $stmt->execute(['paid', 'confirmed', 'upi', $booking['id']]);
        
        echo json_encode([
            'success' => true,
            'message' => 'Payment confirmed successfully',
            'booking_id' => $booking['id']
        ]);
    } else {
        echo json_encode(['success' => false, 'error' => 'Payment verification failed']);
    }
    
} catch (Exception $e) {
    echo json_encode(['success' => false, 'error' => $e->getMessage()]);
}
?>

