<?php
/**
 * Auto-cancel expired pending payments
 * This script should be run via cron job every minute
 * Add to crontab: * * * * * /usr/bin/php /path/to/api/auto-cancel-expired-payments.php
 */

require_once __DIR__ . '/../config.php';

try {
    $pdo = get_db_connection();
    
    // Find all unpaid bookings that expired more than 15 minutes ago
    $stmt = $pdo->prepare('
        SELECT id, created_at, qr_expires_at 
        FROM bookings 
        WHERE payment_status = "unpaid" 
        AND status = "pending"
        AND (
            (qr_expires_at IS NOT NULL AND qr_expires_at < NOW())
            OR (created_at < DATE_SUB(NOW(), INTERVAL 15 MINUTE) AND qr_expires_at IS NULL)
        )
    ');
    $stmt->execute();
    $expiredBookings = $stmt->fetchAll();
    
    $cancelledCount = 0;
    
    foreach ($expiredBookings as $booking) {
        // Cancel the booking
        $stmt = $pdo->prepare('UPDATE bookings SET status = ? WHERE id = ?');
        $stmt->execute(['cancelled', $booking['id']]);
        $cancelledCount++;
        
        error_log("Auto-cancelled expired payment: Booking ID {$booking['id']}");
    }
    
    if ($cancelledCount > 0) {
        error_log("Auto-cancelled {$cancelledCount} expired payment(s)");
    }
    
    // Return JSON for API calls
    if (php_sapi_name() !== 'cli') {
        header('Content-Type: application/json');
        echo json_encode([
            'success' => true,
            'cancelled_count' => $cancelledCount,
            'message' => "Cancelled {$cancelledCount} expired payment(s)"
        ]);
    }
    
} catch (Exception $e) {
    error_log("Error in auto-cancel-expired-payments: " . $e->getMessage());
    
    if (php_sapi_name() !== 'cli') {
        header('Content-Type: application/json');
        echo json_encode([
            'success' => false,
            'error' => $e->getMessage()
        ]);
    }
}
?>

