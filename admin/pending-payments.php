<?php
require_once __DIR__ . '/../functions.php';
require_admin();

$message = '';
$error = '';

// Handle approve payment
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action']) && $_POST['action'] === 'approve_payment') {
    $booking_id = intval($_POST['booking_id'] ?? 0);
    
    if ($booking_id) {
        try {
            $pdo = get_db_connection();
            // Update payment status to paid and booking status to confirmed
            $stmt = $pdo->prepare('UPDATE bookings SET payment_status = "paid", status = "confirmed" WHERE id = ?');
            $stmt->execute([$booking_id]);
            $message = 'Payment approved successfully. Booking is now confirmed.';
        } catch (Exception $e) {
            $error = 'Error approving payment: ' . $e->getMessage();
        }
    }
}

// Handle reject payment
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action']) && $_POST['action'] === 'reject_payment') {
    $booking_id = intval($_POST['booking_id'] ?? 0);
    
    if ($booking_id) {
        try {
            $pdo = get_db_connection();
            // Reset payment status to unpaid and clear transaction details
            $stmt = $pdo->prepare('UPDATE bookings SET payment_status = "unpaid", transaction_id = NULL, transaction_screenshot = NULL, payment_submitted_at = NULL, payment_notes = NULL WHERE id = ?');
            $stmt->execute([$booking_id]);
            $message = 'Payment rejected. User can resubmit payment details.';
        } catch (Exception $e) {
            $error = 'Error rejecting payment: ' . $e->getMessage();
        }
    }
}

// Get pending payments
try {
    $pdo = get_db_connection();
    
    // Get bookings with pending payment status
    $query = 'SELECT b.*, u.name as user_name, u.email as user_email, u.phone as user_phone,
              (SELECT COUNT(*) FROM booking_items WHERE booking_id = b.id) as item_count
              FROM bookings b
              JOIN users u ON b.user_id = u.id
              WHERE b.payment_status = "pending"
              ORDER BY 
                CASE 
                    WHEN b.payment_submitted_at IS NOT NULL THEN 0 
                    ELSE 1 
                END,
                COALESCE(b.payment_submitted_at, b.created_at) DESC';
    
    $stmt = $pdo->query($query);
    $pendingPayments = $stmt->fetchAll();
    
    // Get booking items for each booking
    foreach ($pendingPayments as &$payment) {
        $stmt = $pdo->prepare('SELECT * FROM booking_items WHERE booking_id = ?');
        $stmt->execute([$payment['id']]);
        $payment['items'] = $stmt->fetchAll();
    }
} catch (Exception $e) {
    $error = 'Error loading pending payments: ' . $e->getMessage();
    $pendingPayments = [];
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Pending Payments - Admin</title>
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.0/font/bootstrap-icons.css">
    <link rel="stylesheet" href="/tourism/css/header-adaptive.css">
    <link rel="stylesheet" href="/tourism/admin/css/admin-sidebar.css">
    <style>
        body { background: #f5f7fa; }
        .admin-header {
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            color: white;
            padding: 2rem 0;
            margin-bottom: 2rem;
        }
        .content-card {
            background: white;
            border-radius: 10px;
            padding: 1.5rem;
            box-shadow: 0 2px 10px rgba(0,0,0,0.1);
        }
        .payment-card {
            border-left: 4px solid #ffc107;
            margin-bottom: 1rem;
            transition: transform 0.2s;
        }
        .payment-card:hover {
            transform: translateX(5px);
        }
        .payment-card.submitted {
            border-left-color: #0dcaf0;
        }
        .payment-card.new {
            border-left-color: #ffc107;
        }
        .badge-pending {
            background-color: #0dcaf0;
        }
        .badge-submitted {
            background-color: #198754;
        }
    </style>
</head>
<body class="page-admin">
    <?php include __DIR__ . '/../includes/header.php'; ?>

    <div class="admin-header">
        <div class="container">
            <h1><i class="bi bi-clock-history"></i> Pending Payments</h1>
            <p class="mb-0">Review and approve pending payment transactions</p>
        </div>
    </div>

    <div class="container mb-5">
        <?php if ($message): ?>
            <div class="alert alert-success alert-dismissible fade show">
                <?php echo htmlspecialchars($message); ?>
                <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
            </div>
        <?php endif; ?>

        <?php if ($error): ?>
            <div class="alert alert-danger alert-dismissible fade show">
                <?php echo htmlspecialchars($error); ?>
                <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
            </div>
        <?php endif; ?>

        <div class="row">
            <div class="col-md-3">
                <?php include __DIR__ . '/includes/sidebar.php'; ?>
            </div>

            <div class="col-md-9">
                <div class="content-card">
                    <div class="d-flex justify-content-between align-items-center mb-4">
                        <h4>
                            <i class="bi bi-clock-history"></i> 
                            Pending Payments (<?php echo count($pendingPayments); ?>)
                        </h4>
                        <a href="manage-bookings.php?payment_status=pending" class="btn btn-sm btn-outline-primary">
                            <i class="bi bi-calendar-check"></i> View in Bookings
                        </a>
                    </div>

                    <?php if (empty($pendingPayments)): ?>
                        <div class="alert alert-info text-center">
                            <i class="bi bi-check-circle" style="font-size: 3rem; color: #0dcaf0;"></i>
                            <h5 class="mt-3">No Pending Payments</h5>
                            <p>All payments have been processed.</p>
                        </div>
                    <?php else: ?>
                        <div class="row">
                            <?php foreach ($pendingPayments as $payment): 
                                $isSubmitted = !empty($payment['payment_submitted_at']);
                                $cardClass = $isSubmitted ? 'submitted' : 'new';
                            ?>
                                <div class="col-md-6 mb-3">
                                    <div class="card payment-card <?php echo $cardClass; ?>">
                                        <div class="card-body">
                                            <div class="d-flex justify-content-between align-items-start mb-3">
                                                <div>
                                                    <h5 class="card-title mb-1">
                                                        Booking #<?php echo $payment['id']; ?>
                                                    </h5>
                                                    <p class="text-muted mb-0">
                                                        <i class="bi bi-person"></i> 
                                                        <?php echo htmlspecialchars($payment['user_name']); ?>
                                                    </p>
                                                </div>
                                                <span class="badge <?php echo $isSubmitted ? 'bg-success' : 'badge-pending'; ?>">
                                                    <?php echo $isSubmitted ? 'Submitted' : 'Payment Initiated'; ?>
                                                </span>
                                            </div>

                                            <div class="mb-3">
                                                <strong>Amount:</strong> 
                                                <span class="text-success fw-bold">
                                                    <?php echo format_currency($payment['total_amount']); ?>
                                                </span>
                                            </div>

                                            <?php if ($isSubmitted): ?>
                                                <div class="mb-3">
                                                    <strong>Transaction ID:</strong><br>
                                                    <code class="bg-light p-2 rounded d-block">
                                                        <?php echo htmlspecialchars($payment['transaction_id'] ?? 'N/A'); ?>
                                                    </code>
                                                </div>
                                                
                                                <?php if ($payment['payment_submitted_at']): ?>
                                                    <div class="mb-3">
                                                        <strong>Submitted:</strong><br>
                                                        <small class="text-muted">
                                                            <?php echo date('M d, Y h:i A', strtotime($payment['payment_submitted_at'])); ?>
                                                        </small>
                                                    </div>
                                                <?php endif; ?>

                                                <?php if ($payment['payment_notes']): ?>
                                                    <div class="mb-3">
                                                        <strong>Notes:</strong><br>
                                                        <small class="text-muted">
                                                            <?php echo nl2br(htmlspecialchars($payment['payment_notes'])); ?>
                                                        </small>
                                                    </div>
                                                <?php endif; ?>

                                                <?php if ($payment['transaction_screenshot']): ?>
                                                    <div class="mb-3">
                                                        <strong>Screenshot:</strong><br>
                                                        <img src="../<?php echo htmlspecialchars($payment['transaction_screenshot']); ?>" 
                                                             class="img-thumbnail mt-2" 
                                                             alt="Payment Screenshot" 
                                                             style="max-height: 150px; cursor: pointer;"
                                                             onclick="window.open('../<?php echo htmlspecialchars($payment['transaction_screenshot']); ?>', '_blank')">
                                                    </div>
                                                <?php endif; ?>
                                            <?php else: ?>
                                                <div class="alert alert-warning mb-3">
                                                    <i class="bi bi-info-circle"></i> 
                                                    Payment has been initiated but not yet submitted by the user.
                                                </div>
                                            <?php endif; ?>

                                            <?php if (!empty($payment['items'])): ?>
                                                <div class="mb-3">
                                                    <strong>Items:</strong>
                                                    <ul class="list-unstyled mb-0 mt-2">
                                                        <?php foreach ($payment['items'] as $item): ?>
                                                            <li>
                                                                <i class="bi bi-check-circle text-success"></i>
                                                                <?php echo htmlspecialchars($item['item_name']); ?>
                                                                (Qty: <?php echo $item['quantity']; ?>)
                                                            </li>
                                                        <?php endforeach; ?>
                                                    </ul>
                                                </div>
                                            <?php endif; ?>

                                            <div class="d-flex gap-2 mt-3">
                                                <?php if ($isSubmitted): ?>
                                                    <button type="button" 
                                                            class="btn btn-sm btn-info flex-fill" 
                                                            data-bs-toggle="modal" 
                                                            data-bs-target="#paymentModal<?php echo $payment['id']; ?>">
                                                        <i class="bi bi-eye"></i> Review Details
                                                    </button>
                                                    <form method="POST" style="display: inline; flex: 1;" 
                                                          onsubmit="return confirm('Approve this payment? Booking will be confirmed.');">
                                                        <input type="hidden" name="action" value="approve_payment">
                                                        <input type="hidden" name="booking_id" value="<?php echo $payment['id']; ?>">
                                                        <button type="submit" class="btn btn-sm btn-success w-100">
                                                            <i class="bi bi-check-circle"></i> Approve
                                                        </button>
                                                    </form>
                                                    <form method="POST" style="display: inline; flex: 1;" 
                                                          onsubmit="return confirm('Reject this payment? User will need to resubmit.');">
                                                        <input type="hidden" name="action" value="reject_payment">
                                                        <input type="hidden" name="booking_id" value="<?php echo $payment['id']; ?>">
                                                        <button type="submit" class="btn btn-sm btn-danger w-100">
                                                            <i class="bi bi-x-circle"></i> Reject
                                                        </button>
                                                    </form>
                                                <?php else: ?>
                                                    <span class="text-muted">
                                                        <i class="bi bi-clock"></i> Waiting for user to submit payment details
                                                    </span>
                                                <?php endif; ?>
                                            </div>
                                        </div>
                                    </div>
                                </div>

                                <!-- Payment Review Modal -->
                                <?php if ($isSubmitted): ?>
                                <div class="modal fade" id="paymentModal<?php echo $payment['id']; ?>" tabindex="-1">
                                    <div class="modal-dialog modal-lg">
                                        <div class="modal-content">
                                            <div class="modal-header">
                                                <h5 class="modal-title">
                                                    Payment Details - Booking #<?php echo $payment['id']; ?>
                                                </h5>
                                                <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                                            </div>
                                            <div class="modal-body">
                                                <div class="row">
                                                    <div class="col-md-6">
                                                        <h6>User Information</h6>
                                                        <p><strong>Name:</strong> <?php echo htmlspecialchars($payment['user_name']); ?></p>
                                                        <p><strong>Email:</strong> <?php echo htmlspecialchars($payment['user_email']); ?></p>
                                                        <p><strong>Phone:</strong> <?php echo htmlspecialchars($payment['user_phone'] ?? 'N/A'); ?></p>
                                                    </div>
                                                    <div class="col-md-6">
                                                        <h6>Payment Information</h6>
                                                        <p><strong>Amount:</strong> <?php echo format_currency($payment['total_amount']); ?></p>
                                                        <p><strong>Order ID:</strong> <?php echo htmlspecialchars($payment['payment_order_id'] ?? 'N/A'); ?></p>
                                                        <p><strong>Transaction ID:</strong><br>
                                                        <code><?php echo htmlspecialchars($payment['transaction_id']); ?></code></p>
                                                        <p><strong>Submitted:</strong> 
                                                        <?php echo $payment['payment_submitted_at'] ? date('M d, Y h:i A', strtotime($payment['payment_submitted_at'])) : 'N/A'; ?></p>
                                                    </div>
                                                </div>
                                                
                                                <?php if ($payment['payment_notes']): ?>
                                                    <div class="mt-3">
                                                        <h6>Additional Notes</h6>
                                                        <p class="bg-light p-3 rounded"><?php echo nl2br(htmlspecialchars($payment['payment_notes'])); ?></p>
                                                    </div>
                                                <?php endif; ?>

                                                <?php if ($payment['transaction_screenshot']): ?>
                                                    <div class="mt-3">
                                                        <h6>Payment Screenshot</h6>
                                                        <img src="../<?php echo htmlspecialchars($payment['transaction_screenshot']); ?>" 
                                                             class="img-fluid mt-2" 
                                                             alt="Payment Screenshot" 
                                                             style="max-height: 400px; border: 1px solid #ddd; border-radius: 5px;">
                                                    </div>
                                                <?php endif; ?>

                                                <?php if (!empty($payment['items'])): ?>
                                                    <div class="mt-3">
                                                        <h6>Booking Items</h6>
                                                        <ul class="list-group">
                                                            <?php foreach ($payment['items'] as $item): ?>
                                                                <li class="list-group-item">
                                                                    <strong><?php echo htmlspecialchars($item['item_name']); ?></strong>
                                                                    (<?php echo $item['item_type']; ?>)
                                                                    - Qty: <?php echo $item['quantity']; ?>
                                                                    - <?php echo format_currency($item['subtotal']); ?>
                                                                </li>
                                                            <?php endforeach; ?>
                                                        </ul>
                                                    </div>
                                                <?php endif; ?>
                                            </div>
                                            <div class="modal-footer">
                                                <form method="POST" style="display: inline;" onsubmit="return confirm('Approve this payment?');">
                                                    <input type="hidden" name="action" value="approve_payment">
                                                    <input type="hidden" name="booking_id" value="<?php echo $payment['id']; ?>">
                                                    <button type="submit" class="btn btn-success">
                                                        <i class="bi bi-check-circle"></i> Approve Payment
                                                    </button>
                                                </form>
                                                <form method="POST" style="display: inline;" onsubmit="return confirm('Reject this payment?');">
                                                    <input type="hidden" name="action" value="reject_payment">
                                                    <input type="hidden" name="booking_id" value="<?php echo $payment['id']; ?>">
                                                    <button type="submit" class="btn btn-danger">
                                                        <i class="bi bi-x-circle"></i> Reject Payment
                                                    </button>
                                                </form>
                                                <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Close</button>
                                            </div>
                                        </div>
                                    </div>
                                </div>
                                <?php endif; ?>
                            <?php endforeach; ?>
                        </div>
                    <?php endif; ?>
                </div>
            </div>
        </div>
    </div>

    <?php include __DIR__ . '/../includes/footer.php'; ?>
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>


