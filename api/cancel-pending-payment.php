<?php
session_start();
require_once __DIR__ . '/../config.php';

header('Content-Type: application/json');

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    echo json_encode(['success' => false, 'error' => 'Invalid request method']);
    exit;
}

$userId = $_SESSION['user_id'] ?? null;
$input = json_decode(file_get_contents('php://input'), true);
$bookingId = $input['booking_id'] ?? null;

if (!$userId || !$bookingId) {
    echo json_encode(['success' => false, 'error' => 'Missing required parameters']);
    exit;
}

try {
    $pdo = get_db_connection();
    
    // Get booking details
    $stmt = $pdo->prepare('SELECT * FROM bookings WHERE id = ? AND user_id = ?');
    $stmt->execute([$bookingId, $userId]);
    $booking = $stmt->fetch();
    
    if (!$booking) {
        echo json_encode(['success' => false, 'error' => 'Booking not found']);
        exit;
    }
    
    // Check if booking is unpaid and can be cancelled
    if ($booking['payment_status'] !== 'unpaid') {
        echo json_encode(['success' => false, 'error' => 'Only unpaid bookings can be cancelled']);
        exit;
    }
    
    // Check if QR code has expired (more than 15 minutes old)
    $createdAt = strtotime($booking['created_at']);
    $now = time();
    $minutesElapsed = ($now - $createdAt) / 60;
    
    // Cancel the booking
    $stmt = $pdo->prepare('UPDATE bookings SET status = ?, payment_status = ? WHERE id = ?');
    $stmt->execute(['cancelled', 'unpaid', $bookingId]);
    
    echo json_encode([
        'success' => true,
        'message' => 'Pending payment cancelled successfully',
        'booking_id' => $bookingId
    ]);
    
} catch (Exception $e) {
    echo json_encode(['success' => false, 'error' => $e->getMessage()]);
}
?>

