<?php
require_once __DIR__ . '/../functions.php';
require_login();

$booking_id = $_GET['booking_id'] ?? null;
$error_message = '';
$success_message = '';

if (!$booking_id) {
    header('Location: my-bookings.php');
    exit;
}

try {
    $pdo = get_db_connection();
    $user_id = $_SESSION['user_id'];
    
    // Get booking details
    $stmt = $pdo->prepare('SELECT b.*, 
        (SELECT COUNT(*) FROM booking_items bi WHERE bi.booking_id = b.id) as item_count
        FROM bookings b 
        WHERE b.id = ? AND b.user_id = ?');
    $stmt->execute([$booking_id, $user_id]);
    $booking = $stmt->fetch();
    
    if (!$booking) {
        header('Location: my-bookings.php?error=Booking not found');
        exit;
    }
    
    // Check if booking can be cancelled
    $is_paid = ($booking['payment_status'] === 'paid');
    $is_cancelled = ($booking['status'] === 'cancelled');
    $has_cancellation_request = !empty($booking['cancellation_requested_at']);
    
    if (!$is_paid || $is_cancelled || $has_cancellation_request) {
        header('Location: my-bookings.php?error=Cannot cancel this booking');
        exit;
    }
    
    // Get booking items
    $stmt = $pdo->prepare('SELECT bi.*, 
        t.image_url as tour_image, p.image_url as place_image, rc.image_url as car_image
        FROM booking_items bi
        LEFT JOIN tours t ON (bi.item_type = "tour" AND bi.item_id = t.id)
        LEFT JOIN places p ON (bi.item_type = "place" AND bi.item_id = p.id)
        LEFT JOIN rental_cars rc ON (bi.item_type = "car" AND bi.item_id = rc.id)
        WHERE bi.booking_id = ?
        ORDER BY bi.created_at ASC');
    $stmt->execute([$booking_id]);
    $booking_items = $stmt->fetchAll();
    
} catch (Exception $e) {
    header('Location: my-bookings.php?error=' . urlencode($e->getMessage()));
    exit;
}

// Handle form submission
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $upi_id = trim($_POST['upi_id'] ?? '');
    $reason = trim($_POST['reason'] ?? '');
    
    if (empty($upi_id)) {
        $error_message = 'Please enter your UPI ID';
    } elseif (!preg_match('/^[a-zA-Z0-9.\-_]{2,256}@[a-zA-Z]{2,64}$/', $upi_id)) {
        $error_message = 'Invalid UPI ID format. Please enter a valid UPI ID (e.g., yourname@paytm)';
    } else {
        try {
            // Check if cancellation columns exist, if not, add them
            try {
                $checkStmt = $pdo->query("SHOW COLUMNS FROM bookings LIKE 'cancellation_requested_at'");
                if ($checkStmt->rowCount() == 0) {
                    // Add missing columns one by one to handle errors gracefully
                    $columns = [
                        "cancellation_requested_at" => "DATETIME DEFAULT NULL",
                        "user_upi_id" => "VARCHAR(100) DEFAULT NULL",
                        "refund_status" => "ENUM('pending', 'processing', 'completed', 'rejected') DEFAULT NULL",
                        "refund_processed_at" => "DATETIME DEFAULT NULL",
                        "refund_amount" => "DECIMAL(10, 2) DEFAULT NULL",
                        "admin_refund_qr_url" => "VARCHAR(500) DEFAULT NULL",
                        "cancellation_reason" => "TEXT DEFAULT NULL"
                    ];
                    
                    foreach ($columns as $colName => $colDef) {
                        try {
                            $checkCol = $pdo->query("SHOW COLUMNS FROM bookings LIKE '{$colName}'");
                            if ($checkCol->rowCount() == 0) {
                                $pdo->exec("ALTER TABLE bookings ADD COLUMN {$colName} {$colDef}");
                            }
                        } catch (Exception $colError) {
                            // Column might already exist or error adding, continue
                            error_log("Error adding column {$colName}: " . $colError->getMessage());
                        }
                    }
                }
            } catch (Exception $checkError) {
                // If check fails, try to add columns anyway
                error_log("Error checking columns: " . $checkError->getMessage());
            }
            
            // Process cancellation request directly
            $stmt = $pdo->prepare('
                UPDATE bookings 
                SET cancellation_requested_at = NOW(),
                    user_upi_id = ?,
                    cancellation_reason = ?,
                    refund_status = ?,
                    refund_amount = ?,
                    status = ?
                WHERE id = ? AND user_id = ?
            ');
            $stmt->execute([
                $upi_id,
                $reason ?: null,
                'pending',
                $booking['total_amount'],
                'cancelled',
                $booking_id,
                $user_id
            ]);
            
            // Send notification to admin
            try {
                require_once __DIR__ . '/../config/email-config.php';
                $adminEmail = defined('ADMIN_EMAIL') ? ADMIN_EMAIL : 'admin@tourism.com';
                
                $userName = isset($_SESSION['user_name']) ? $_SESSION['user_name'] : 'User';
                $protocol = isset($_SERVER['HTTPS']) ? 'https' : 'http';
                $host = $_SERVER['HTTP_HOST'];
                
                $subject = "Payment Cancellation Request - Booking #{$booking_id}";
                $message = "
                <html>
                <body>
                    <h2>New Payment Cancellation Request</h2>
                    <p>A user has requested payment cancellation and refund.</p>
                    <p><strong>Booking ID:</strong> #{$booking_id}</p>
                    <p><strong>User:</strong> {$userName}</p>
                    <p><strong>Refund Amount:</strong> " . format_currency($booking['total_amount']) . "</p>
                    <p><strong>UPI ID:</strong> {$upi_id}</p>
                    <p><a href='{$protocol}://{$host}/tourism/admin/manage-cancellations.php'>Process Refund Request</a></p>
                </body>
                </html>
                ";
                
                $headers = "MIME-Version: 1.0" . "\r\n";
                $headers .= "Content-type:text/html;charset=UTF-8" . "\r\n";
                $headers .= "From: Tourism Booking System <noreply@tourism.com>" . "\r\n";
                
                @mail($adminEmail, $subject, $message, $headers);
            } catch (Exception $emailError) {
                // Log but don't fail
                error_log("Failed to send cancellation notification: " . $emailError->getMessage());
            }
            
            header('Location: my-bookings.php?success=' . urlencode('Cancellation request submitted successfully. Admin will process your refund via UPI.'));
            exit;
        } catch (Exception $e) {
            $error_message = 'Failed to submit cancellation request: ' . $e->getMessage();
        }
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Cancel Booking - TravelVerse</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.10.5/font/bootstrap-icons.css" rel="stylesheet">
    <style>
        :root {
            --primary-gradient: linear-gradient(135deg, #f97316 0%, #3b82f6 100%);
            --dark-bg: #0f172a;
            --card-bg: #1e293b;
            --text-primary: #f1f5f9;
            --text-secondary: #94a3b8;
        }
        
        body {
            background: var(--dark-bg);
            color: var(--text-primary);
            min-height: 100vh;
            padding-top: 80px;
        }
        
        .page-header {
            background: var(--primary-gradient);
            padding: 3rem 0;
            margin-bottom: 3rem;
        }
        
        .cancellation-container {
            max-width: 800px;
            margin: 0 auto;
        }
        
        .booking-summary-card {
            background: var(--card-bg);
            border-radius: 16px;
            padding: 2rem;
            margin-bottom: 2rem;
            border: 1px solid rgba(255, 255, 255, 0.1);
        }
        
        .cancellation-form-card {
            background: var(--card-bg);
            border-radius: 16px;
            padding: 2rem;
            border: 1px solid rgba(255, 255, 255, 0.1);
        }
        
        .warning-box {
            background: rgba(239, 68, 68, 0.1);
            border: 2px solid rgba(239, 68, 68, 0.3);
            border-radius: 12px;
            padding: 1.5rem;
            margin-bottom: 2rem;
        }
        
        .info-box {
            background: rgba(59, 130, 246, 0.1);
            border: 2px solid rgba(59, 130, 246, 0.3);
            border-radius: 12px;
            padding: 1.5rem;
            margin-bottom: 2rem;
        }
        
        .booking-item {
            background: rgba(255, 255, 255, 0.05);
            border-radius: 12px;
            padding: 1rem;
            margin-bottom: 1rem;
            display: flex;
            gap: 1rem;
            align-items: center;
        }
        
        .item-image {
            width: 80px;
            height: 80px;
            border-radius: 10px;
            object-fit: cover;
            background: var(--primary-gradient);
        }
        
        .form-control,
        .form-select {
            background-color: #334155;
            border: 1px solid rgba(255, 255, 255, 0.1);
            color: var(--text-primary);
        }
        
        .form-control:focus,
        .form-select:focus {
            background-color: #334155;
            border-color: #f97316;
            color: var(--text-primary);
            box-shadow: 0 0 0 0.2rem rgba(249, 115, 22, 0.25);
        }
        
        .form-control::placeholder {
            color: var(--text-secondary);
        }
        
        .btn-custom {
            border-radius: 8px;
            padding: 0.75rem 2rem;
            font-weight: 600;
            transition: all 0.3s ease;
        }
        
        .btn-custom:hover {
            transform: translateY(-2px);
            box-shadow: 0 4px 12px rgba(0, 0, 0, 0.3);
        }
        
        .amount-highlight {
            font-size: 2rem;
            font-weight: 700;
            background: var(--primary-gradient);
            -webkit-background-clip: text;
            -webkit-text-fill-color: transparent;
        }
        
        .step-indicator {
            display: flex;
            justify-content: space-between;
            margin-bottom: 2rem;
            position: relative;
        }
        
        .step-indicator::before {
            content: '';
            position: absolute;
            top: 20px;
            left: 0;
            right: 0;
            height: 2px;
            background: rgba(255, 255, 255, 0.1);
            z-index: 0;
        }
        
        .step {
            background: var(--card-bg);
            border: 2px solid rgba(255, 255, 255, 0.2);
            border-radius: 50%;
            width: 40px;
            height: 40px;
            display: flex;
            align-items: center;
            justify-content: center;
            position: relative;
            z-index: 1;
        }
        
        .step.active {
            background: var(--primary-gradient);
            border-color: transparent;
        }
        
        @media (max-width: 768px) {
            .booking-item {
                flex-direction: column;
                text-align: center;
            }
            
            .item-image {
                width: 100%;
                height: 200px;
            }
        }
    </style>
</head>
<body>
    <?php include __DIR__ . '/../includes/header.php'; ?>
    
    <div class="page-header">
        <div class="container">
            <h1 class="text-white mb-0">
                <i class="bi bi-x-circle me-2"></i>Cancel Booking & Request Refund
            </h1>
            <p class="text-white-50 mt-2 mb-0">Please provide your details to process the refund</p>
        </div>
    </div>
    
    <main class="container cancellation-container">
        <?php if ($error_message): ?>
            <div class="alert alert-danger alert-dismissible fade show" role="alert">
                <i class="bi bi-exclamation-triangle-fill me-2"></i>
                <?php echo htmlspecialchars($error_message); ?>
                <button type="button" class="btn-close btn-close-white" data-bs-dismiss="alert"></button>
            </div>
        <?php endif; ?>
        
        <div class="step-indicator">
            <div class="step active">
                <i class="bi bi-1-circle-fill"></i>
            </div>
            <div class="step active">
                <i class="bi bi-2-circle-fill"></i>
            </div>
            <div class="step">
                <i class="bi bi-3-circle"></i>
            </div>
        </div>
        
        <div class="warning-box">
            <h5 class="mb-3">
                <i class="bi bi-exclamation-triangle-fill text-danger me-2"></i>
                Important Notice
            </h5>
            <ul class="mb-0">
                <li>Once cancelled, this booking cannot be restored</li>
                <li>Your refund will be processed via UPI payment</li>
                <li>Refund processing may take 2-5 business days</li>
                <li>You will receive the refund in the UPI ID you provide</li>
            </ul>
        </div>
        
        <div class="booking-summary-card">
            <h4 class="mb-4">
                <i class="bi bi-receipt me-2"></i>Booking Summary
            </h4>
            
            <div class="row mb-3">
                <div class="col-md-6">
                    <div class="mb-3">
                        <small class="text-muted d-block">Booking ID</small>
                        <strong class="fs-5">#<?php echo $booking['id']; ?></strong>
                    </div>
                </div>
                <div class="col-md-6">
                    <div class="mb-3">
                        <small class="text-muted d-block">Booking Date</small>
                        <strong class="fs-5"><?php echo date('F d, Y', strtotime($booking['created_at'])); ?></strong>
                    </div>
                </div>
            </div>
            
            <?php if (!empty($booking_items)): ?>
                <h6 class="mb-3">Booking Items:</h6>
                <?php foreach ($booking_items as $item): 
                    $image = $item['tour_image'] ?? $item['place_image'] ?? $item['car_image'] ?? '../images/default.jpg';
                    $type_icon = match($item['item_type']) {
                        'tour' => 'bi-airplane',
                        'place' => 'bi-geo-alt',
                        'car' => 'bi-car-front',
                        default => 'bi-box'
                    };
                ?>
                    <div class="booking-item">
                        <img src="<?php echo htmlspecialchars($image); ?>" 
                             alt="<?php echo htmlspecialchars($item['item_name']); ?>" 
                             class="item-image"
                             onerror="this.src='data:image/svg+xml,%3Csvg xmlns=%22http://www.w3.org/2000/svg%22 width=%2280%22 height=%2280%22%3E%3Crect width=%2280%22 height=%2280%22 fill=%22%23f97316%22/%3E%3Ctext x=%2250%25%22 y=%2250%25%22 text-anchor=%22middle%22 dy=%22.3em%22 fill=%22%23fff%22 font-size=%2220%22%3E<?php echo strtoupper(substr($item['item_name'], 0, 1)); ?>%3C/text%3E%3C/svg%3E'">
                        <div class="flex-grow-1">
                            <div class="d-flex align-items-center mb-1">
                                <i class="bi <?php echo $type_icon; ?> me-2"></i>
                                <strong><?php echo htmlspecialchars($item['item_name']); ?></strong>
                            </div>
                            <?php if ($item['start_date']): ?>
                                <small class="text-muted">
                                    <i class="bi bi-calendar me-1"></i>
                                    <?php echo date('M d, Y', strtotime($item['start_date'])); ?>
                                    <?php if ($item['end_date']): ?>
                                        - <?php echo date('M d, Y', strtotime($item['end_date'])); ?>
                                    <?php endif; ?>
                                </small>
                            <?php endif; ?>
                        </div>
                        <div class="text-end">
                            <div class="text-muted small">Quantity: <?php echo $item['quantity']; ?></div>
                            <div class="fw-bold text-success"><?php echo format_currency($item['subtotal']); ?></div>
                        </div>
                    </div>
                <?php endforeach; ?>
            <?php endif; ?>
            
            <div class="mt-4 pt-3 border-top border-secondary">
                <div class="d-flex justify-content-between align-items-center">
                    <span class="fs-5">Total Refund Amount:</span>
                    <span class="amount-highlight"><?php echo format_currency($booking['total_amount']); ?></span>
                </div>
            </div>
        </div>
        
        <div class="cancellation-form-card">
            <h4 class="mb-4">
                <i class="bi bi-wallet2 me-2"></i>Refund Details
            </h4>
            
            <div class="info-box">
                <i class="bi bi-info-circle-fill me-2"></i>
                <strong>UPI Payment:</strong> Enter your UPI ID to receive the refund. Make sure the UPI ID is correct and active.
            </div>
            
            <form method="POST" action="" id="cancellationForm">
                <input type="hidden" name="booking_id" value="<?php echo $booking_id; ?>">
                
                <div class="mb-4">
                    <label for="upi_id" class="form-label">
                        UPI ID <span class="text-danger">*</span>
                    </label>
                    <input type="text" 
                           class="form-control form-control-lg" 
                           id="upi_id" 
                           name="upi_id" 
                           placeholder="yourname@paytm" 
                           required 
                           pattern="[a-zA-Z0-9.\-_]{2,256}@[a-zA-Z]{2,64}"
                           value="<?php echo htmlspecialchars($_POST['upi_id'] ?? ''); ?>"
                           autocomplete="off">
                    <small class="text-muted mt-1 d-block">
                        <i class="bi bi-info-circle me-1"></i>
                        Examples: yourname@paytm, yourname@ybl, yourname@phonepe, yourname@upi
                    </small>
                </div>
                
                <div class="mb-4">
                    <label for="reason" class="form-label">
                        Cancellation Reason <span class="text-muted">(Optional)</span>
                    </label>
                    <textarea class="form-control" 
                              id="reason" 
                              name="reason" 
                              rows="4" 
                              placeholder="Please let us know why you're cancelling this booking..."
                              autocomplete="off"><?php echo htmlspecialchars($_POST['reason'] ?? ''); ?></textarea>
                    <small class="text-muted mt-1 d-block">
                        <i class="bi bi-info-circle me-1"></i>
                        Your feedback helps us improve our services
                    </small>
                </div>
                
                <div class="d-flex gap-3 justify-content-end mt-4">
                    <a href="my-bookings.php" class="btn btn-outline-secondary btn-custom">
                        <i class="bi bi-arrow-left me-2"></i>Go Back
                    </a>
                    <button type="submit" class="btn btn-danger btn-custom" id="submitBtn">
                        <i class="bi bi-check-circle me-2"></i>Confirm Cancellation
                    </button>
                </div>
            </form>
        </div>
    </main>
    
    <?php include __DIR__ . '/../includes/footer.php'; ?>
    
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
    <script>
        document.getElementById('cancellationForm').addEventListener('submit', function(e) {
            const submitBtn = document.getElementById('submitBtn');
            const upiInput = document.getElementById('upi_id');
            
            // Validate UPI format
            const upiPattern = /^[a-zA-Z0-9.\-_]{2,256}@[a-zA-Z]{2,64}$/;
            if (!upiPattern.test(upiInput.value.trim())) {
                e.preventDefault();
                alert('Please enter a valid UPI ID (e.g., yourname@paytm)');
                upiInput.focus();
                return false;
            }
            
            // Disable button and show loading state
            submitBtn.disabled = true;
            submitBtn.innerHTML = '<span class="spinner-border spinner-border-sm me-2"></span>Processing...';
        });
    </script>
</body>
</html>

