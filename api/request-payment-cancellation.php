<?php
session_start();
require_once __DIR__ . '/../config.php';

header('Content-Type: application/json');

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    echo json_encode(['success' => false, 'error' => 'Invalid request method']);
    exit;
}

$bookingId = $_POST['booking_id'] ?? null;
$upiId = $_POST['upi_id'] ?? null;
$reason = $_POST['reason'] ?? null;
$userId = $_SESSION['user_id'] ?? null;

if (!$bookingId || !$upiId || !$userId) {
    echo json_encode(['success' => false, 'error' => 'Missing required parameters']);
    exit;
}

// Validate UPI ID format (basic validation)
if (!preg_match('/^[a-zA-Z0-9.\-_]{2,256}@[a-zA-Z]{2,64}$/', $upiId)) {
    echo json_encode(['success' => false, 'error' => 'Invalid UPI ID format. Please enter a valid UPI ID (e.g., yourname@paytm)']);
    exit;
}

try {
    $pdo = get_db_connection();
    
    // Get booking details
    $stmt = $pdo->prepare('
        SELECT b.*, u.name as user_name, u.email as user_email 
        FROM bookings b 
        JOIN users u ON b.user_id = u.id 
        WHERE b.id = ? AND b.user_id = ?
    ');
    $stmt->execute([$bookingId, $userId]);
    $booking = $stmt->fetch();
    
    if (!$booking) {
        echo json_encode(['success' => false, 'error' => 'Booking not found']);
        exit;
    }
    
    // Check if booking is already paid
    if ($booking['payment_status'] !== 'paid') {
        echo json_encode(['success' => false, 'error' => 'Only paid bookings can be cancelled for refund']);
        exit;
    }
    
    // Check if cancellation already requested
    if ($booking['cancellation_requested_at'] !== null) {
        echo json_encode(['success' => false, 'error' => 'Cancellation already requested for this booking']);
        exit;
    }
    
    // Check if already refunded
    if ($booking['refund_status'] === 'completed') {
        echo json_encode(['success' => false, 'error' => 'Refund already processed for this booking']);
        exit;
    }
    
    // Update booking with cancellation request
    $stmt = $pdo->prepare('
        UPDATE bookings 
        SET cancellation_requested_at = NOW(),
            user_upi_id = ?,
            cancellation_reason = ?,
            refund_status = ?,
            refund_amount = ?,
            status = ?
        WHERE id = ?
    ');
    $stmt->execute([
        $upiId,
        $reason,
        'pending',
        $booking['total_amount'],
        'cancelled',
        $bookingId
    ]);
    
    // Send notification to admin
    try {
        require_once __DIR__ . '/../config/email-config.php';
        
        // Get admin email from config or use default
        $adminEmail = defined('ADMIN_EMAIL') ? ADMIN_EMAIL : 'admin@example.com';
        
        $subject = "Payment Cancellation Request - Booking #{$bookingId}";
        $message = "
        <html>
        <head>
            <style>
                body { font-family: Arial, sans-serif; }
                .container { max-width: 600px; margin: 0 auto; padding: 20px; }
                .header { background: #dc3545; color: white; padding: 15px; border-radius: 5px 5px 0 0; }
                .content { background: #f8f9fa; padding: 20px; border: 1px solid #dee2e6; }
                .info-row { margin: 10px 0; }
                .label { font-weight: bold; color: #495057; }
                .footer { text-align: center; padding: 10px; color: #6c757d; font-size: 12px; }
            </style>
        </head>
        <body>
            <div class='container'>
                <div class='header'>
                    <h2>Payment Cancellation Request</h2>
                </div>
                <div class='content'>
                    <p>A user has requested payment cancellation and refund.</p>
                    <div class='info-row'>
                        <span class='label'>Booking ID:</span> #{$bookingId}
                    </div>
                    <div class='info-row'>
                        <span class='label'>User Name:</span> {$booking['user_name']}
                    </div>
                    <div class='info-row'>
                        <span class='label'>User Email:</span> {$booking['user_email']}
                    </div>
                    <div class='info-row'>
                        <span class='label'>Refund Amount:</span> ₹" . number_format($booking['total_amount'], 2) . "
                    </div>
                    <div class='info-row'>
                        <span class='label'>User UPI ID:</span> {$upiId}
                    </div>
                    " . ($reason ? "<div class='info-row'><span class='label'>Reason:</span> " . htmlspecialchars($reason) . "</div>" : "") . "
                    <div class='info-row'>
                        <span class='label'>Requested At:</span> " . date('Y-m-d H:i:s') . "
                    </div>
                    <p style='margin-top: 20px;'>
                        <a href='" . (isset($_SERVER['HTTPS']) && $_SERVER['HTTPS'] === 'on' ? 'https' : 'http') . "://" . $_SERVER['HTTP_HOST'] . "/tourism/admin/manage-cancellations.php' 
                           style='background: #007bff; color: white; padding: 10px 20px; text-decoration: none; border-radius: 5px; display: inline-block;'>
                            Process Refund Request
                        </a>
                    </p>
                </div>
                <div class='footer'>
                    This is an automated notification from the Tourism Booking System.
                </div>
            </div>
        </body>
        </html>
        ";
        
        $headers = "MIME-Version: 1.0" . "\r\n";
        $headers .= "Content-type:text/html;charset=UTF-8" . "\r\n";
        $headers .= "From: Tourism Booking System <noreply@tourism.com>" . "\r\n";
        
        @mail($adminEmail, $subject, $message, $headers);
    } catch (Exception $emailError) {
        // Log email error but don't fail the cancellation request
        error_log("Failed to send cancellation notification email: " . $emailError->getMessage());
    }
    
    error_log("Payment cancellation requested: Booking ID {$bookingId}, User: {$booking['user_name']}, Amount: {$booking['total_amount']}, UPI: {$upiId}");
    
    echo json_encode([
        'success' => true,
        'message' => 'Cancellation request submitted successfully. Admin will process your refund via UPI.',
        'booking_id' => $bookingId
    ]);
    
} catch (Exception $e) {
    echo json_encode(['success' => false, 'error' => $e->getMessage()]);
}
?>

