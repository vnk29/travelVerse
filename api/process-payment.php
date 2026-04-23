<?php
session_start();
include '../includes/db.php';
include '../config/payment-config.php';

header('Content-Type: application/json');

$paymentMethod = $_POST['payment_method'] ?? 'razorpay';
$tourId = $_POST['tour_id'] ?? null;
$quantity = $_POST['quantity'] ?? 0;
$amount = $_POST['amount'] ?? 0;
$userId = $_SESSION['user_id'] ?? null;

if (!$userId || !$tourId) {
    echo json_encode(['success' => false, 'error' => 'Missing required data']);
    exit;
}

// Get user details
$userQuery = "SELECT email, phone FROM users WHERE id = ?";
$stmt = $conn->prepare($userQuery);
$stmt->bind_param("i", $userId);
$stmt->execute();
$user = $stmt->get_result()->fetch_assoc();

// Generate unique order ID
$orderId = 'ORD' . time() . $userId;

try {
    if ($paymentMethod === 'razorpay') {
        // Initialize Razorpay payment
        $razorpayOrder = initializeRazorpayPayment($amount, $orderId, $user['email'], $user['phone'], 'Tour Booking');
        
        if (!isset($razorpayOrder['id'])) {
            throw new Exception('Failed to create Razorpay order');
        }
        
        // Store order in database
        $insertQuery = "INSERT INTO bookings (user_id, tour_id, quantity, total_price, payment_method, payment_id, payment_order_id, status, payment_status) 
                       VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?)";
        $stmt = $conn->prepare($insertQuery);
        $status = 'pending';
        $paymentStatus = 'pending';
        $stmt->bind_param("iiiisssss", $userId, $tourId, $quantity, $amount, $paymentMethod, $razorpayOrder['id'], $razorpayOrder['id'], $status, $paymentStatus);
        $stmt->execute();
        
        echo json_encode([
            'success' => true,
            'message' => 'Order created, redirecting to payment...',
            'order_id' => $razorpayOrder['id'],
            'redirect' => '../checkout.php'
        ]);
        
    } elseif ($paymentMethod === 'stripe') {
        // Create Stripe customer
        $customer = createStripeCustomer($user['email'], $_SESSION['user_name'], $user['phone']);
        
        if (!isset($customer['id'])) {
            throw new Exception('Failed to create Stripe customer');
        }
        
        // Initialize Stripe payment
        $paymentIntent = initializeStripePayment($amount, $customer['id'], 'Tour Booking');
        
        if (!isset($paymentIntent['id'])) {
            throw new Exception('Failed to create Stripe payment intent');
        }
        
        // Store order in database
        $insertQuery = "INSERT INTO bookings (user_id, tour_id, quantity, total_price, payment_method, payment_id, payment_order_id, status, payment_status) 
                       VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?)";
        $stmt = $conn->prepare($insertQuery);
        $status = 'pending';
        $paymentStatus = 'pending';
        $stmt->bind_param("iiiisssss", $userId, $tourId, $quantity, $amount, $paymentMethod, $paymentIntent['id'], $paymentIntent['id'], $status, $paymentStatus);
        $stmt->execute();
        
        echo json_encode([
            'success' => true,
            'client_secret' => $paymentIntent['client_secret'],
            'payment_intent' => $paymentIntent['id']
        ]);
    } else {
        echo json_encode(['success' => false, 'error' => 'Invalid payment method']);
    }
    
} catch (Exception $e) {
    echo json_encode([
        'success' => false,
        'error' => $e->getMessage()
    ]);
}
?>
