<?php
/**
 * Email Integration Helper for Booking Workflow
 * Use these functions to send emails at various booking stages
 */

require_once 'config/email-config.php';

/**
 * Send email after successful booking
 * Call this after booking is created in database
 */
function emailOnBookingCreated($pdo, $bookingId) {
    try {
        $stmt = $pdo->prepare('
            SELECT b.*, u.name, u.email, t.title as tour_name 
            FROM bookings b 
            JOIN users u ON b.user_id = u.id 
            JOIN tours t ON b.tour_id = t.id 
            WHERE b.id = ?
        ');
        $stmt->execute([$bookingId]);
        $booking = $stmt->fetch(PDO::FETCH_ASSOC);
        
        if ($booking) {
            $booking['user_name'] = $booking['name'];
            return sendBookingConfirmation($booking);
        }
    } catch (Exception $e) {
        error_log('Email error: ' . $e->getMessage());
    }
    return ['success' => false];
}

/**
 * Send email after payment confirmation
 * Call this after payment is verified
 */
function emailOnPaymentSuccess($pdo, $bookingId, $paymentMethod) {
    try {
        $stmt = $pdo->prepare('
            SELECT b.*, u.name, u.email, p.amount, p.payment_gateway as method, p.transaction_id, p.created_at
            FROM bookings b 
            JOIN users u ON b.user_id = u.id 
            LEFT JOIN payments p ON b.id = p.booking_id 
            WHERE b.id = ? 
            ORDER BY p.created_at DESC 
            LIMIT 1
        ');
        $stmt->execute([$bookingId]);
        $data = $stmt->fetch(PDO::FETCH_ASSOC);
        
        if ($data) {
            $booking = [
                'booking_id' => $data['id'],
                'user_name' => $data['name'],
                'email' => $data['email']
            ];
            
            $payment = [
                'amount' => $data['amount'],
                'method' => $paymentMethod,
                'transaction_id' => $data['transaction_id'],
                'created_at' => $data['created_at']
            ];
            
            return sendPaymentConfirmation($booking, $payment);
        }
    } catch (Exception $e) {
        error_log('Email error: ' . $e->getMessage());
    }
    return ['success' => false];
}

/**
 * Send email before booking cancellation
 * Call this when user cancels booking
 */
function emailOnBookingCancellation($pdo, $bookingId) {
    try {
        $stmt = $pdo->prepare('
            SELECT b.*, u.name, u.email, t.title as tour_name 
            FROM bookings b 
            JOIN users u ON b.user_id = u.id 
            JOIN tours t ON b.tour_id = t.id 
            WHERE b.id = ?
        ');
        $stmt->execute([$bookingId]);
        $booking = $stmt->fetch(PDO::FETCH_ASSOC);
        
        if ($booking) {
            $booking['user_name'] = $booking['name'];
            return sendBookingCancellation($booking);
        }
    } catch (Exception $e) {
        error_log('Email error: ' . $e->getMessage());
    }
    return ['success' => false];
}

/**
 * Send email on refund processing
 * Call this when refund is processed
 */
function emailOnRefund($pdo, $bookingId, $refundAmount) {
    try {
        $stmt = $pdo->prepare('
            SELECT b.*, u.name, u.email 
            FROM bookings b 
            JOIN users u ON b.user_id = u.id 
            WHERE b.id = ?
        ');
        $stmt->execute([$bookingId]);
        $booking = $stmt->fetch(PDO::FETCH_ASSOC);
        
        if ($booking) {
            $booking['user_name'] = $booking['name'];
            return sendRefundNotification($booking, $refundAmount);
        }
    } catch (Exception $e) {
        error_log('Email error: ' . $e->getMessage());
    }
    return ['success' => false];
}

/**
 * Send email on user registration
 * Call this after user registers
 */
function emailOnUserRegistration($user) {
    return sendRegistrationConfirmation($user);
}

/**
 * Send email for password reset
 * Call this when user requests password reset
 */
function emailOnPasswordReset($user, $resetToken) {
    return sendPasswordResetEmail($user, $resetToken);
}

/**
 * Example usage in booking creation:
 * 
 * // After creating booking in database
 * $bookingId = $pdo->lastInsertId();
 * emailOnBookingCreated($pdo, $bookingId);
 * 
 * // After payment is confirmed
 * emailOnPaymentSuccess($pdo, $bookingId, 'Razorpay');
 * 
 * // When user cancels
 * emailOnBookingCancellation($pdo, $bookingId);
 * 
 * // When processing refund
 * emailOnRefund($pdo, $bookingId, 100.00);
 */
?>
