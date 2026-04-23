<?php
header('Content-Type: application/json');
require_once '../config/email-config.php';

$action = $_POST['action'] ?? '';
$response = ['success' => false, 'message' => ''];

try {
    if ($action === 'send-confirmation') {
        $booking = [
            'booking_id' => $_POST['booking_id'] ?? '',
            'user_name' => $_POST['user_name'] ?? '',
            'email' => $_POST['email'] ?? '',
            'tour_name' => $_POST['tour_name'] ?? '',
            'tour_date' => $_POST['tour_date'] ?? '',
            'number_of_people' => $_POST['number_of_people'] ?? '',
            'total_price' => $_POST['total_price'] ?? 0
        ];
        
        $result = sendBookingConfirmation($booking);
        $response = $result;
        
    } elseif ($action === 'send-cancellation') {
        $booking = [
            'booking_id' => $_POST['booking_id'] ?? '',
            'user_name' => $_POST['user_name'] ?? '',
            'email' => $_POST['email'] ?? '',
            'tour_name' => $_POST['tour_name'] ?? ''
        ];
        
        $result = sendBookingCancellation($booking);
        $response = $result;
        
    } elseif ($action === 'send-payment') {
        $booking = [
            'booking_id' => $_POST['booking_id'] ?? '',
            'user_name' => $_POST['user_name'] ?? '',
            'email' => $_POST['email'] ?? ''
        ];
        
        $payment = [
            'amount' => $_POST['amount'] ?? 0,
            'method' => $_POST['method'] ?? 'Unknown',
            'transaction_id' => $_POST['transaction_id'] ?? '',
            'created_at' => $_POST['created_at'] ?? date('Y-m-d H:i:s')
        ];
        
        $result = sendPaymentConfirmation($booking, $payment);
        $response = $result;
        
    } elseif ($action === 'send-refund') {
        $booking = [
            'booking_id' => $_POST['booking_id'] ?? '',
            'user_name' => $_POST['user_name'] ?? '',
            'email' => $_POST['email'] ?? ''
        ];
        
        $refundAmount = $_POST['refund_amount'] ?? 0;
        
        $result = sendRefundNotification($booking, $refundAmount);
        $response = $result;
        
    } elseif ($action === 'send-registration') {
        $user = [
            'name' => $_POST['user_name'] ?? '',
            'email' => $_POST['email'] ?? ''
        ];
        
        $result = sendRegistrationConfirmation($user);
        $response = $result;
        
    } elseif ($action === 'send-password-reset') {
        $user = [
            'name' => $_POST['user_name'] ?? '',
            'email' => $_POST['email'] ?? ''
        ];
        
        $resetToken = $_POST['reset_token'] ?? '';
        
        $result = sendPasswordResetEmail($user, $resetToken);
        $response = $result;
        
    } else {
        $response['message'] = 'Invalid action';
    }
    
} catch (Exception $e) {
    $response['success'] = false;
    $response['message'] = 'Error: ' . $e->getMessage();
}

echo json_encode($response);
?>
