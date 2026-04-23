<?php
session_start();
require_once __DIR__ . '/functions.php';
require_once __DIR__ . '/config.php';
require_once __DIR__ . '/config/payment-config.php';

// Check if user is logged in
if (!isset($_SESSION['user_id'])) {
    header('Location: user/login.php');
    exit;
}

// Get user ID first
$userId = $_SESSION['user_id'];

// Check if accessing via booking_id (from dashboard)
$bookingId = $_GET['booking_id'] ?? null;
$orderId = $_GET['order_id'] ?? null;

if ($bookingId && $orderId) {
    // Load existing booking
    $pdo = get_db_connection();
    $stmt = $pdo->prepare('SELECT b.*, bi.item_name, bi.item_id, bi.quantity, bi.unit_price FROM bookings b LEFT JOIN booking_items bi ON b.id = bi.booking_id WHERE b.id = ? AND b.user_id = ? AND b.payment_order_id = ?');
    $stmt->execute([$bookingId, $userId, $orderId]);
    $existingBooking = $stmt->fetch();
    
    // Get full booking details including payment status
    $stmt = $pdo->prepare('SELECT payment_status, payment_submitted_at FROM bookings WHERE id = ?');
    $stmt->execute([$bookingId]);
    $paymentDetails = $stmt->fetch();
    if ($paymentDetails) {
        $existingBooking = array_merge($existingBooking, $paymentDetails);
    }
    
    if ($existingBooking) {
        // Set booking ID
        $bookingId = $existingBooking['id'];
        
        // Reconstruct booking data from database
        $bookingData = [
            'tour_id' => $existingBooking['item_id'],
            'tour_name' => $existingBooking['item_name'],
            'quantity' => $existingBooking['quantity'],
            'price' => $existingBooking['unit_price']
        ];
        $finalAmount = $existingBooking['total_amount'];
        $orderId = $existingBooking['payment_order_id'];
        $qrCodeUrl = $existingBooking['qr_code_url'];
        $qrExpiresAt = $existingBooking['qr_expires_at'];
        
        // Check if QR code expired
        if ($qrExpiresAt && strtotime($qrExpiresAt) < time()) {
            // Regenerate QR code
            $upiId = PAYMENT_UPI_ID;
            $qrData = "upi://pay?pa=" . urlencode($upiId) . "&pn=TravelVerse&am=" . number_format($finalAmount, 2, '.', '') . "&cu=INR&tn=Tour Booking - " . urlencode($bookingData['tour_name']) . "&tr=" . urlencode($orderId);
            $qrCodeUrl = "https://api.qrserver.com/v1/create-qr-code/?size=300x300&data=" . urlencode($qrData);
            $qrExpiresAt = date('Y-m-d H:i:s', strtotime('+15 minutes'));
            
            // Update booking
            $stmt = $pdo->prepare('UPDATE bookings SET qr_code_url = ?, qr_expires_at = ? WHERE id = ?');
            $stmt->execute([$qrCodeUrl, $qrExpiresAt, $bookingId]);
        }
    } else {
        header('Location: user/dashboard.php');
        exit;
    }
} else {
    // Get booking details from session
    $bookingData = $_SESSION['booking'] ?? null;
    if (!$bookingData) {
        header('Location: tours/tours.php');
        exit;
    }
}

// Get user details
$pdo = get_db_connection();
$stmt = $pdo->prepare('SELECT id, name, email, phone FROM users WHERE id = ?');
$stmt->execute([$userId]);
$user = $stmt->fetch();

// Initialize variables
$error = null;
$bookingId = null;
$orderId = null;

// If not loading existing booking, create new one
if (!isset($existingBooking)) {
    // Calculate total amount
    $totalAmount = $bookingData['price'] * $bookingData['quantity'];
    $taxAmount = $totalAmount * 0.18;
    $finalAmount = $totalAmount + $taxAmount;

    // Generate order ID
    $orderId = 'ORD' . time() . $userId;

    // Create pending booking
    try {
        $stmt = $pdo->prepare('INSERT INTO bookings (user_id, booking_type, total_amount, status, payment_status, payment_order_id) VALUES (?, ?, ?, ?, ?, ?)');
        $stmt->execute([$userId, 'tour', $finalAmount, 'pending', 'pending', $orderId]);
        $bookingId = $pdo->lastInsertId();
        
        if (!$bookingId) {
            throw new Exception('Failed to create booking - no booking ID returned');
        }
        
        // Create booking item
        $stmt = $pdo->prepare('INSERT INTO booking_items (booking_id, item_type, item_id, item_name, quantity, unit_price, subtotal) VALUES (?, ?, ?, ?, ?, ?, ?)');
        $stmt->execute([$bookingId, 'tour', $bookingData['tour_id'], $bookingData['tour_name'], $bookingData['quantity'], $bookingData['price'], $totalAmount]);
        
        // Store booking ID in session
        $_SESSION['current_booking_id'] = $bookingId;
        $_SESSION['current_order_id'] = $orderId;

        // Generate QR code data (UPI payment)
        // Format: upi://pay?pa=YOUR_UPI_ID&pn=TravelVerse&am=AMOUNT&cu=INR&tn=TOUR_BOOKING
        // Get UPI ID from config (already included at top)
        $upiId = PAYMENT_UPI_ID;
        $qrData = "upi://pay?pa=" . urlencode($upiId) . "&pn=TravelVerse&am=" . number_format($finalAmount, 2, '.', '') . "&cu=INR&tn=Tour Booking - " . urlencode($bookingData['tour_name']) . "&tr=" . urlencode($orderId);

        // QR code API (using a free QR code generator)
        $qrCodeUrl = "https://api.qrserver.com/v1/create-qr-code/?size=300x300&data=" . urlencode($qrData);

        // Set QR expiration (15 minutes)
        $qrExpiresAt = date('Y-m-d H:i:s', strtotime('+15 minutes'));

        // Update booking with QR code info
        try {
            $stmt = $pdo->prepare('UPDATE bookings SET qr_code_url = ?, qr_expires_at = ? WHERE id = ?');
            $stmt->execute([$qrCodeUrl, $qrExpiresAt, $bookingId]);
        } catch (Exception $e) {
            // Log error but continue - QR code update is not critical
            error_log("Failed to update QR code: " . $e->getMessage());
        }
    } catch (Exception $e) {
        $error = "Error creating booking: " . $e->getMessage();
        $bookingId = null;
        $orderId = null;
        // Clear session values if booking creation failed
        unset($_SESSION['current_booking_id']);
        unset($_SESSION['current_order_id']);
    }
} else {
    // Use existing booking data
    $totalAmount = $existingBooking['unit_price'] * $existingBooking['quantity'];
    $taxAmount = $finalAmount - $totalAmount; // Already includes tax
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Checkout - Payment</title>
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.0/font/bootstrap-icons.css">
    <link rel="stylesheet" href="css/style.css">
    <style>
        .qr-container {
            background: white;
            padding: 30px;
            border-radius: 10px;
            box-shadow: 0 2px 10px rgba(0,0,0,0.1);
            text-align: center;
        }
        .payment-status {
            padding: 20px;
            border-radius: 8px;
            margin: 15px 0;
            font-size: 1.05rem;
        }
        .status-pending {
            background: #fff3cd;
            border: 2px solid #ffc107;
            color: #856404;
        }
        .status-success {
            background: #d4edda;
            border: 2px solid #28a745;
            color: #155724;
        }
        .countdown {
            font-size: 1.5rem;
            font-weight: bold;
            color: #dc3545;
        }
        .order-summary-table {
            font-size: 1.05rem;
        }
        .order-summary-table td {
            padding: 12px 8px;
            vertical-align: middle;
        }
        .order-summary-table td:first-child {
            color: #495057;
            font-weight: 500;
        }
        .order-summary-table td:last-child {
            color: #212529;
            font-weight: 600;
        }
        .total-row {
            background-color: #f8f9fa;
            font-size: 1.15rem;
            padding: 15px 8px !important;
        }
        .card-header h4, .card-header h5 {
            font-weight: 600;
            letter-spacing: 0.5px;
        }
        .form-label {
            font-weight: 600;
            color: #495057;
            margin-bottom: 8px;
        }
        .form-control {
            padding: 10px 15px;
            font-size: 1rem;
            border: 2px solid #dee2e6;
        }
        .form-control:focus {
            border-color: #0d6efd;
            box-shadow: 0 0 0 0.2rem rgba(13, 110, 253, 0.25);
        }
        .btn-lg {
            padding: 12px 30px;
            font-size: 1.1rem;
            font-weight: 600;
        }
        .billing-details p {
            margin-bottom: 12px;
            font-size: 1.05rem;
        }
        .billing-details strong {
            color: #495057;
            min-width: 80px;
            display: inline-block;
        }
        .payment-instructions {
            background: #f8f9fa;
            padding: 20px;
            border-radius: 8px;
            margin-top: 20px;
        }
        .payment-instructions h6 {
            font-weight: 600;
            color: #495057;
            margin-bottom: 15px;
        }
        .payment-instructions ol {
            margin-bottom: 0;
            padding-left: 20px;
        }
        .payment-instructions li {
            margin-bottom: 8px;
            line-height: 1.6;
        }
    </style>
</head>
<body>
    <?php include 'includes/header.php'; ?>

    <main class="container my-5">
        <?php if ($error || (empty($bookingId) && empty($orderId) && !isset($existingBooking))): ?>
            <div class="alert alert-danger">
                <h4><i class="bi bi-exclamation-circle"></i> Booking Error</h4>
                <?php if ($error): ?>
                    <p><?php echo htmlspecialchars($error); ?></p>
                <?php else: ?>
                    <p>Unable to load booking details. Please try booking again.</p>
                <?php endif; ?>
                <p><a href="tours/tours.php" class="btn btn-primary">Go to Tours</a></p>
            </div>
        <?php else: ?>
        <div class="row">
            <div class="col-lg-8">
                <!-- Order Summary -->
                <div class="card shadow-sm mb-4">
                    <div class="card-header bg-primary text-white">
                        <h4 class="mb-0"><i class="bi bi-receipt"></i> Order Summary</h4>
                    </div>
                    <div class="card-body">
                        <table class="table table-borderless order-summary-table">
                            <tr>
                                <td><strong><i class="bi bi-map"></i> Tour Name:</strong></td>
                                <td class="text-end"><?php echo htmlspecialchars($bookingData['tour_name']); ?></td>
                            </tr>
                            <tr>
                                <td><strong><i class="bi bi-people"></i> Number of Travelers:</strong></td>
                                <td class="text-end"><?php echo $bookingData['quantity']; ?> person<?php echo $bookingData['quantity'] > 1 ? 's' : ''; ?></td>
                            </tr>
                            <tr>
                                <td><strong><i class="bi bi-currency-dollar"></i> Price per Person:</strong></td>
                                <td class="text-end"><?php echo format_currency($bookingData['price']); ?></td>
                            </tr>
                            <tr class="border-top">
                                <td><strong><i class="bi bi-calculator"></i> Subtotal:</strong></td>
                                <td class="text-end"><?php echo format_currency($totalAmount); ?></td>
                            </tr>
                            <tr>
                                <td><strong><i class="bi bi-percent"></i> Tax (18% GST):</strong></td>
                                <td class="text-end"><?php echo format_currency($taxAmount); ?></td>
                            </tr>
                            <tr class="border-top total-row">
                                <td><strong><i class="bi bi-wallet2"></i> Total Amount:</strong></td>
                                <td class="text-end"><strong class="text-primary" style="font-size: 1.4rem;"><?php echo format_currency($finalAmount); ?></strong></td>
                            </tr>
                        </table>
                    </div>
                </div>

                <!-- Payment Status -->
                <div id="paymentStatus" class="payment-status status-pending">
                    <div class="d-flex align-items-center justify-content-between">
                        <div>
                            <i class="bi bi-clock-history"></i> <strong>Waiting for Payment</strong>
                            <p class="mb-0 mt-1">Please scan the QR code and complete the payment</p>
                        </div>
                        <div class="countdown" id="countdown">15:00</div>
                    </div>
                </div>

                <!-- QR Code Section -->
                <div class="card shadow-sm mb-4">
                    <div class="card-header bg-success text-white">
                        <h5 class="mb-0"><i class="bi bi-qr-code-scan"></i> Scan QR Code to Pay</h5>
                    </div>
                    <div class="card-body">
                        <div class="qr-container">
                            <img src="<?php echo htmlspecialchars($qrCodeUrl); ?>" alt="Payment QR Code" class="img-fluid mb-4" style="max-width: 300px; border: 3px solid #28a745; border-radius: 10px; padding: 10px;">
                            <div class="mb-3">
                                <p class="mb-2" style="font-size: 1.1rem;"><strong><i class="bi bi-receipt"></i> Order ID:</strong> <span class="text-primary"><?php echo htmlspecialchars($orderId); ?></span></p>
                                <p class="mb-2" style="font-size: 1.1rem;"><strong><i class="bi bi-currency-rupee"></i> Amount to Pay:</strong> <span class="text-success" style="font-size: 1.3rem; font-weight: bold;"><?php echo format_currency($finalAmount); ?></span></p>
                            </div>
                            <p class="text-muted mb-0" style="font-size: 0.95rem;"><i class="bi bi-info-circle"></i> Scan with any UPI app (PhonePe, Google Pay, Paytm, etc.)</p>
                        </div>
                        
                        <div class="payment-instructions">
                            <h6><i class="bi bi-list-check"></i> Payment Instructions:</h6>
                            <ol class="text-start">
                                <li><strong>Open your UPI app</strong> (PhonePe, Google Pay, Paytm, BHIM, etc.)</li>
                                <li><strong>Tap on "Scan QR"</strong> or use the QR scanner in your app</li>
                                <li><strong>Scan the QR code</strong> displayed above</li>
                                <li><strong>Verify the details:</strong> Amount (<?php echo format_currency($finalAmount); ?>) and Merchant name (TravelVerse)</li>
                                <li><strong>Enter your UPI PIN</strong> to complete the payment</li>
                                <li><strong>Submit payment details</strong> below after payment is successful</li>
                            </ol>
                        </div>
                    </div>
                </div>

                <!-- Payment Submission Form -->
                <?php
                // Ensure bookingId and orderId are set (fallback to session)
                if (empty($bookingId) && isset($_SESSION['current_booking_id'])) {
                    $bookingId = $_SESSION['current_booking_id'];
                }
                if (empty($orderId) && isset($_SESSION['current_order_id'])) {
                    $orderId = $_SESSION['current_order_id'];
                }
                
                // Check if payment is already submitted
                $pdo = get_db_connection();
                $currentBooking = null;
                $paymentSubmitted = false;
                $migrationNeeded = false;
                
                // Only check payment status if bookingId is available
                if (!empty($bookingId)) {
                    // Check if columns exist first
                    try {
                        $stmt = $pdo->prepare('SELECT payment_status, transaction_id, payment_submitted_at FROM bookings WHERE id = ?');
                        $stmt->execute([$bookingId]);
                        $currentBooking = $stmt->fetch();
                        $paymentSubmitted = ($currentBooking && $currentBooking['payment_status'] === 'pending' && !empty($currentBooking['payment_submitted_at']));
                    } catch (PDOException $e) {
                        // Columns don't exist yet - show migration message
                        $currentBooking = null;
                        $paymentSubmitted = false;
                        $migrationNeeded = true;
                    }
                }
                ?>
                
                <div class="card shadow-sm mb-4">
                    <div class="card-header bg-primary text-white">
                        <h5 class="mb-0"><i class="bi bi-upload"></i> Submit Payment Details</h5>
                    </div>
                    <div class="card-body">
                        <?php if ($error): ?>
                            <div class="alert alert-danger">
                                <i class="bi bi-exclamation-circle"></i> <strong>Booking Error</strong>
                                <p class="mb-0 mt-2"><?php echo htmlspecialchars($error); ?></p>
                                <p class="mb-0 mt-2"><a href="tours/tours.php" class="btn btn-sm btn-primary">Try Booking Again</a></p>
                            </div>
                        <?php elseif (empty($bookingId) || empty($orderId)): ?>
                            <div class="alert alert-danger">
                                <i class="bi bi-exclamation-circle"></i> <strong>Missing Booking Information</strong>
                                <p class="mb-0 mt-2">Unable to load booking details. Please try booking again or contact support.</p>
                                <p class="mb-0 mt-2"><a href="tours/tours.php" class="btn btn-sm btn-primary">Go to Tours</a></p>
                            </div>
                        <?php elseif (isset($migrationNeeded) && $migrationNeeded): ?>
                            <div class="alert alert-warning">
                                <i class="bi bi-exclamation-triangle"></i> <strong>Database Migration Required</strong>
                                <p class="mb-2 mt-2">Please run the database migration first to enable payment submission.</p>
                                <p class="mb-0"><small>Run: <code>migrations/add_payment_approval_fields.sql</code> in phpMyAdmin</small></p>
                            </div>
                        <?php elseif ($paymentSubmitted): ?>
                            <div class="alert alert-info">
                                <i class="bi bi-info-circle"></i> <strong>Payment Submitted</strong>
                                <p class="mb-0">Submitted on: <?php echo date('M d, Y h:i A', strtotime($currentBooking['payment_submitted_at'])); ?></p>
                                <p class="mb-0 mt-2"><small>Your payment is under review. Admin will approve it shortly.</small></p>
                            </div>
                        <?php else: ?>
                            <p class="text-muted mb-3">After making the payment, please submit your transaction details below for admin approval.</p>
                            
                            <form id="paymentSubmissionForm" enctype="multipart/form-data">
                                <input type="hidden" name="booking_id" value="<?php echo htmlspecialchars($bookingId); ?>">
                                <input type="hidden" name="order_id" value="<?php echo htmlspecialchars($orderId); ?>">
                                
                                <div class="mb-3">
                                    <label for="transaction_id" class="form-label"><strong>Transaction ID / Reference Number <span class="text-danger">*</span></strong></label>
                                    <input type="text" class="form-control" id="transaction_id" name="transaction_id" required 
                                           placeholder="Enter your UPI transaction ID or payment reference number">
                                    <small class="form-text text-muted">You can find this in your payment app after completing the transaction</small>
                                </div>
                                
                                <div class="mb-3">
                                    <label for="transaction_screenshot" class="form-label"><strong>Payment Screenshot (Optional)</strong></label>
                                    <input type="file" class="form-control" id="transaction_screenshot" name="transaction_screenshot" 
                                           accept="image/*">
                                    <small class="form-text text-muted">Upload a screenshot of your payment confirmation (JPG, PNG, max 5MB)</small>
                                </div>
                                
                                <div class="mb-3">
                                    <label for="payment_notes" class="form-label"><strong>Additional Notes (Optional)</strong></label>
                                    <textarea class="form-control" id="payment_notes" name="payment_notes" rows="3" 
                                              placeholder="Any additional information about your payment..."></textarea>
                                </div>
                                
                                <button type="submit" class="btn btn-success btn-lg w-100">
                                    <i class="bi bi-check-circle"></i> Submit Payment Details
                                </button>
                            </form>
                            
                            <div id="submitMessage" class="mt-3"></div>
                        <?php endif; ?>
                    </div>
                </div>

                <!-- Alternative Payment Methods -->
                <div class="card shadow-sm">
                    <div class="card-header">
                        <h5 class="mb-0">Alternative Payment Methods</h5>
                    </div>
                    <div class="card-body">
                        <button class="btn btn-outline-primary w-100 mb-2" onclick="window.location.href='checkout-razorpay.php?order_id=<?php echo $orderId; ?>'">
                            <i class="bi bi-credit-card"></i> Pay with Razorpay (Card/Net Banking)
                        </button>
                        <button class="btn btn-outline-secondary w-100" onclick="window.location.href='tours/tours.php'">
                            <i class="bi bi-arrow-left"></i> Cancel & Return to Tours
                        </button>
                    </div>
                </div>
            </div>

            <!-- Sidebar -->
            <div class="col-lg-4">
                <div class="card shadow-sm mb-4">
                    <div class="card-header bg-info text-white">
                        <h5 class="mb-0"><i class="bi bi-person"></i> Billing Details</h5>
                    </div>
                    <div class="card-body billing-details">
                        <p><strong><i class="bi bi-person"></i> Name:</strong> <?php echo htmlspecialchars($user['name']); ?></p>
                        <p><strong><i class="bi bi-envelope"></i> Email:</strong> <?php echo htmlspecialchars($user['email']); ?></p>
                        <p><strong><i class="bi bi-telephone"></i> Phone:</strong> <?php echo htmlspecialchars($user['phone'] ?? 'Not provided'); ?></p>
                    </div>
                </div>

                <div class="card shadow-sm">
                    <div class="card-header bg-warning text-dark">
                        <h5 class="mb-0"><i class="bi bi-shield-check"></i> Payment Security</h5>
                    </div>
                    <div class="card-body">
                        <ul class="list-unstyled mb-0">
                            <li class="mb-2"><i class="bi bi-check-circle text-success"></i> Secure UPI Payment</li>
                            <li class="mb-2"><i class="bi bi-check-circle text-success"></i> SSL Encrypted</li>
                            <li class="mb-2"><i class="bi bi-check-circle text-success"></i> Instant Verification</li>
                            <li class="mb-0"><i class="bi bi-check-circle text-success"></i> Money-back Guarantee</li>
                        </ul>
                    </div>
                </div>
            </div>
        </div>
        <?php endif; ?>
    </main>

    <?php include 'includes/footer.php'; ?>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
    <script>
        // Payment verification polling
        let countdownSeconds = 900; // 15 minutes
        let checkInterval;
        
        function updateCountdown() {
            const minutes = Math.floor(countdownSeconds / 60);
            const seconds = countdownSeconds % 60;
            document.getElementById('countdown').textContent = 
                String(minutes).padStart(2, '0') + ':' + String(seconds).padStart(2, '0');
            
            if (countdownSeconds <= 0) {
                clearInterval(checkInterval);
                document.getElementById('paymentStatus').innerHTML = 
                    '<div class="text-danger"><i class="bi bi-x-circle"></i> <strong>QR Code Expired</strong><p class="mb-0 mt-1">Please refresh the page to generate a new QR code</p></div>';
                return;
            }
            countdownSeconds--;
        }
        
        // Start countdown
        setInterval(updateCountdown, 1000);
        
        // Check payment status every 3 seconds
        function checkPaymentStatus() {
            fetch('api/verify-payment.php?order_id=<?php echo $orderId; ?>')
                .then(response => response.json())
                .then(data => {
                    if (data.success && data.paid) {
                        clearInterval(checkInterval);
                        document.getElementById('paymentStatus').className = 'payment-status status-success';
                        document.getElementById('paymentStatus').innerHTML = 
                            '<div><i class="bi bi-check-circle"></i> <strong>Payment Successful!</strong><p class="mb-0 mt-1">Redirecting to booking confirmation...</p></div>';
                        
                        setTimeout(() => {
                            window.location.href = 'user/my-bookings.php?booking_id=<?php echo $bookingId; ?>&success=1';
                        }, 2000);
                    }
                })
                .catch(error => {
                    console.error('Payment check error:', error);
                });
        }
        
        // Start checking payment status
        checkInterval = setInterval(checkPaymentStatus, 3000);
        
        // Initial check
        checkPaymentStatus();
        
        // Handle payment submission form
        const paymentForm = document.getElementById('paymentSubmissionForm');
        if (paymentForm) {
            paymentForm.addEventListener('submit', async function(e) {
                e.preventDefault();
                
                const formData = new FormData(paymentForm);
                const submitBtn = paymentForm.querySelector('button[type="submit"]');
                const originalBtnText = submitBtn.innerHTML;
                const messageDiv = document.getElementById('submitMessage');
                
                // Validate required fields before submission
                const bookingId = formData.get('booking_id');
                const orderId = formData.get('order_id');
                const transactionId = formData.get('transaction_id');
                
                if (!bookingId || !orderId) {
                    messageDiv.innerHTML = '<div class="alert alert-danger"><i class="bi bi-exclamation-circle"></i> Missing booking information. Please refresh the page and try again.</div>';
                    return;
                }
                
                if (!transactionId || transactionId.trim() === '') {
                    messageDiv.innerHTML = '<div class="alert alert-danger"><i class="bi bi-exclamation-circle"></i> Please enter your Transaction ID.</div>';
                    return;
                }
                
                submitBtn.disabled = true;
                submitBtn.innerHTML = '<span class="spinner-border spinner-border-sm me-2"></span>Submitting...';
                
                try {
                    const response = await fetch('api/submit-payment.php', {
                        method: 'POST',
                        body: formData
                    });
                    
                    const data = await response.json();
                    
                    if (data.success) {
                        messageDiv.innerHTML = '<div class="alert alert-success"><i class="bi bi-check-circle"></i> ' + data.message + '</div>';
                        setTimeout(() => {
                            location.reload();
                        }, 2000);
                    } else {
                        messageDiv.innerHTML = '<div class="alert alert-danger"><i class="bi bi-exclamation-circle"></i> ' + (data.error || 'Failed to submit payment details') + '</div>';
                        submitBtn.disabled = false;
                        submitBtn.innerHTML = originalBtnText;
                    }
                } catch (error) {
                    document.getElementById('submitMessage').innerHTML = 
                        '<div class="alert alert-danger"><i class="bi bi-exclamation-circle"></i> An error occurred. Please try again.</div>';
                    submitBtn.disabled = false;
                    submitBtn.innerHTML = originalBtnText;
                }
            });
        }
    </script>
</body>
</html>
