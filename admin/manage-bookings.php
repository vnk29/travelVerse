<?php
require_once __DIR__ . '/../functions.php';
require_admin();

$message = '';
$error = '';

// Handle cancel booking
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action']) && $_POST['action'] === 'cancel') {
    $booking_id = intval($_POST['booking_id'] ?? 0);
    
    if ($booking_id) {
        try {
            $pdo = get_db_connection();
            $stmt = $pdo->prepare('UPDATE bookings SET status = "cancelled", payment_status = "refunded" WHERE id = ?');
            $stmt->execute([$booking_id]);
            $message = 'Booking cancelled successfully.';
        } catch (Exception $e) {
            $error = 'Error cancelling booking: ' . $e->getMessage();
        }
    }
}

// Handle confirm booking
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action']) && $_POST['action'] === 'confirm') {
    $booking_id = intval($_POST['booking_id'] ?? 0);
    
    if ($booking_id) {
        try {
            $pdo = get_db_connection();
            $stmt = $pdo->prepare('UPDATE bookings SET status = "confirmed" WHERE id = ?');
            $stmt->execute([$booking_id]);
            $message = 'Booking confirmed successfully.';
        } catch (Exception $e) {
            $error = 'Error confirming booking: ' . $e->getMessage();
        }
    }
}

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

// Get all bookings
try {
    $pdo = get_db_connection();
    $status_filter = $_GET['status'] ?? '';
    $payment_filter = $_GET['payment_status'] ?? '';
    
    $query = 'SELECT b.*, u.name as user_name, u.email as user_email,
              (SELECT COUNT(*) FROM booking_items WHERE booking_id = b.id) as item_count
              FROM bookings b
              JOIN users u ON b.user_id = u.id';
    
    $whereConditions = [];
    $params = [];
    
    if ($status_filter) {
        $whereConditions[] = 'b.status = ?';
        $params[] = $status_filter;
    }
    
    if ($payment_filter) {
        $whereConditions[] = 'b.payment_status = ?';
        $params[] = $payment_filter;
    }
    
    if (!empty($whereConditions)) {
        $query .= ' WHERE ' . implode(' AND ', $whereConditions);
    }
    
    $query .= ' ORDER BY b.created_at DESC';
    
    if (!empty($params)) {
        $stmt = $pdo->prepare($query);
        $stmt->execute($params);
    } else {
        $stmt = $pdo->query($query);
    }
    
    $bookings = $stmt->fetchAll();
    
    // Get booking items for each booking
    foreach ($bookings as &$booking) {
        $stmt = $pdo->prepare('SELECT * FROM booking_items WHERE booking_id = ?');
        $stmt->execute([$booking['id']]);
        $booking['items'] = $stmt->fetchAll();
    }
} catch (Exception $e) {
    $error = 'Error loading bookings: ' . $e->getMessage();
    $bookings = [];
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Manage Bookings - Admin</title>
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
    </style>
</head>
<body class="page-admin">
    <?php include __DIR__ . '/../includes/header.php'; ?>

    <div class="admin-header">
        <div class="container">
            <h1><i class="bi bi-calendar-check"></i> Manage Bookings</h1>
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
                        <h4>All Bookings (<?php echo count($bookings); ?>)</h4>
                        <div class="d-flex gap-2 flex-wrap">
                            <div class="btn-group">
                                <a href="manage-bookings.php" class="btn btn-sm <?php echo !$status_filter && !$payment_filter ? 'btn-primary' : 'btn-outline-primary'; ?>">All</a>
                                <a href="manage-bookings.php?status=pending" class="btn btn-sm <?php echo $status_filter === 'pending' ? 'btn-primary' : 'btn-outline-primary'; ?>">Pending</a>
                                <a href="manage-bookings.php?status=confirmed" class="btn btn-sm <?php echo $status_filter === 'confirmed' ? 'btn-primary' : 'btn-outline-primary'; ?>">Confirmed</a>
                                <a href="manage-bookings.php?status=cancelled" class="btn btn-sm <?php echo $status_filter === 'cancelled' ? 'btn-primary' : 'btn-outline-primary'; ?>">Cancelled</a>
                            </div>
                            <div class="btn-group">
                                <a href="manage-bookings.php?payment_status=pending" class="btn btn-sm btn-warning <?php echo $payment_filter === 'pending' ? 'active' : ''; ?>">
                                    <i class="bi bi-clock-history"></i> Pending Payments
                                </a>
                            </div>
                        </div>
                    </div>

                    <?php if (empty($bookings)): ?>
                        <div class="alert alert-info">No bookings found.</div>
                    <?php else: ?>
                        <div class="table-responsive">
                            <table class="table table-hover">
                                <thead>
                                    <tr>
                                        <th>ID</th>
                                        <th>User</th>
                                        <th>Type</th>
                                        <th>Items</th>
                                        <th>Amount</th>
                                        <th>Status</th>
                                        <th>Payment</th>
                                        <th>Date</th>
                                        <th style="min-width: 150px;">Actions</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    <?php foreach ($bookings as $booking): ?>
                                        <tr>
                                            <td>#<?php echo $booking['id']; ?></td>
                                            <td>
                                                <div><?php echo htmlspecialchars($booking['user_name']); ?></div>
                                                <small class="text-muted"><?php echo htmlspecialchars($booking['user_email']); ?></small>
                                            </td>
                                            <td>
                                                <span class="badge bg-secondary">
                                                    <?php echo ucfirst(str_replace('_', ' ', $booking['booking_type'])); ?>
                                                </span>
                                            </td>
                                            <td>
                                                <?php if (!empty($booking['items'])): ?>
                                                    <button class="btn btn-sm btn-info" type="button" data-bs-toggle="collapse" data-bs-target="#items-<?php echo $booking['id']; ?>">
                                                        <?php echo count($booking['items']); ?> item(s)
                                                    </button>
                                                <?php else: ?>
                                                    0 items
                                                <?php endif; ?>
                                            </td>
                                            <td><?php echo format_currency($booking['total_amount']); ?></td>
                                            <td>
                                                <?php
                                                $status_class = [
                                                    'pending' => 'warning',
                                                    'confirmed' => 'success',
                                                    'cancelled' => 'danger',
                                                    'completed' => 'info'
                                                ];
                                                $class = $status_class[$booking['status']] ?? 'secondary';
                                                ?>
                                                <span class="badge bg-<?php echo $class; ?>">
                                                    <?php echo ucfirst($booking['status']); ?>
                                                </span>
                                            </td>
                                            <td>
                                                <?php
                                                $payment_class = [
                                                    'unpaid' => 'warning',
                                                    'pending' => 'info',
                                                    'paid' => 'success',
                                                    'refunded' => 'danger'
                                                ];
                                                $pclass = $payment_class[$booking['payment_status']] ?? 'secondary';
                                                ?>
                                                <span class="badge bg-<?php echo $pclass; ?>">
                                                    <?php echo ucfirst($booking['payment_status']); ?>
                                                </span>
                                                <?php if ($booking['payment_status'] === 'pending' && $booking['transaction_id']): ?>
                                                    <br><small class="text-muted">Transaction: <?php echo htmlspecialchars(substr($booking['transaction_id'], 0, 15)) . '...'; ?></small>
                                                <?php endif; ?>
                                            </td>
                                            <td><?php echo date('M d, Y', strtotime($booking['created_at'])); ?></td>
                                            <td>
                                                <?php if ($booking['payment_status'] === 'pending' && $booking['transaction_id']): ?>
                                                    <!-- Payment Approval Actions -->
                                                    <div class="btn-group-vertical" role="group">
                                                        <button type="button" class="btn btn-sm btn-success mb-1" 
                                                                data-bs-toggle="modal" 
                                                                data-bs-target="#paymentModal<?php echo $booking['id']; ?>"
                                                                title="Review Payment">
                                                            <i class="bi bi-eye"></i> Review
                                                        </button>
                                                        <form method="POST" style="display: inline;" onsubmit="return confirm('Approve this payment? Booking will be confirmed.');">
                                                            <input type="hidden" name="action" value="approve_payment">
                                                            <input type="hidden" name="booking_id" value="<?php echo $booking['id']; ?>">
                                                            <button type="submit" class="btn btn-sm btn-success w-100" title="Approve Payment">
                                                                <i class="bi bi-check-circle"></i> Approve
                                                            </button>
                                                        </form>
                                                        <form method="POST" style="display: inline;" onsubmit="return confirm('Reject this payment? User will need to resubmit.');">
                                                            <input type="hidden" name="action" value="reject_payment">
                                                            <input type="hidden" name="booking_id" value="<?php echo $booking['id']; ?>">
                                                            <button type="submit" class="btn btn-sm btn-danger w-100" title="Reject Payment">
                                                                <i class="bi bi-x-circle"></i> Reject
                                                            </button>
                                                        </form>
                                                    </div>
                                                    
                                                    <!-- Payment Review Modal -->
                                                    <div class="modal fade" id="paymentModal<?php echo $booking['id']; ?>" tabindex="-1">
                                                        <div class="modal-dialog modal-lg">
                                                            <div class="modal-content">
                                                                <div class="modal-header">
                                                                    <h5 class="modal-title">Payment Details - Booking #<?php echo $booking['id']; ?></h5>
                                                                    <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                                                                </div>
                                                                <div class="modal-body">
                                                                    <div class="row">
                                                                        <div class="col-md-6">
                                                                            <p><strong>User:</strong> <?php echo htmlspecialchars($booking['user_name']); ?></p>
                                                                            <p><strong>Email:</strong> <?php echo htmlspecialchars($booking['user_email']); ?></p>
                                                                            <p><strong>Amount:</strong> <?php echo format_currency($booking['total_amount']); ?></p>
                                                                            <p><strong>Order ID:</strong> <?php echo htmlspecialchars($booking['payment_order_id'] ?? 'N/A'); ?></p>
                                                                        </div>
                                                                        <div class="col-md-6">
                                                                            <p><strong>Transaction ID:</strong><br>
                                                                            <code><?php echo htmlspecialchars($booking['transaction_id']); ?></code></p>
                                                                            <p><strong>Submitted:</strong> <?php echo $booking['payment_submitted_at'] ? date('M d, Y h:i A', strtotime($booking['payment_submitted_at'])) : 'N/A'; ?></p>
                                                                            <?php if ($booking['payment_notes']): ?>
                                                                                <p><strong>Notes:</strong><br><?php echo nl2br(htmlspecialchars($booking['payment_notes'])); ?></p>
                                                                            <?php endif; ?>
                                                                        </div>
                                                                    </div>
                                                                    <?php if ($booking['transaction_screenshot']): ?>
                                                                        <div class="mt-3">
                                                                            <strong>Payment Screenshot:</strong><br>
                                                                            <img src="../<?php echo htmlspecialchars($booking['transaction_screenshot']); ?>" 
                                                                                 class="img-fluid mt-2" 
                                                                                 alt="Payment Screenshot" 
                                                                                 style="max-height: 400px; border: 1px solid #ddd; border-radius: 5px;">
                                                                        </div>
                                                                    <?php endif; ?>
                                                                </div>
                                                                <div class="modal-footer">
                                                                    <form method="POST" style="display: inline;" onsubmit="return confirm('Approve this payment?');">
                                                                        <input type="hidden" name="action" value="approve_payment">
                                                                        <input type="hidden" name="booking_id" value="<?php echo $booking['id']; ?>">
                                                                        <button type="submit" class="btn btn-success">
                                                                            <i class="bi bi-check-circle"></i> Approve Payment
                                                                        </button>
                                                                    </form>
                                                                    <form method="POST" style="display: inline;" onsubmit="return confirm('Reject this payment?');">
                                                                        <input type="hidden" name="action" value="reject_payment">
                                                                        <input type="hidden" name="booking_id" value="<?php echo $booking['id']; ?>">
                                                                        <button type="submit" class="btn btn-danger">
                                                                            <i class="bi bi-x-circle"></i> Reject Payment
                                                                        </button>
                                                                    </form>
                                                                    <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Close</button>
                                                                </div>
                                                            </div>
                                                        </div>
                                                    </div>
                                                <?php elseif ($booking['status'] !== 'cancelled' && $booking['status'] !== 'completed'): ?>
                                                    <?php if ($booking['status'] === 'pending'): ?>
                                                        <form method="POST" style="display: inline;" onsubmit="return confirm('Confirm this booking?');">
                                                            <input type="hidden" name="action" value="confirm">
                                                            <input type="hidden" name="booking_id" value="<?php echo $booking['id']; ?>">
                                                            <button type="submit" class="btn btn-sm btn-success" title="Confirm">
                                                                <i class="bi bi-check-circle"></i>
                                                            </button>
                                                        </form>
                                                    <?php endif; ?>
                                                    <form method="POST" style="display: inline;" onsubmit="return confirm('Are you sure you want to cancel this booking?');">
                                                        <input type="hidden" name="action" value="cancel">
                                                        <input type="hidden" name="booking_id" value="<?php echo $booking['id']; ?>">
                                                        <button type="submit" class="btn btn-sm btn-danger" title="Cancel">
                                                            <i class="bi bi-x-circle"></i>
                                                        </button>
                                                    </form>
                                                <?php else: ?>
                                                    <span class="text-muted">-</span>
                                                <?php endif; ?>
                                            </td>
                                        </tr>
                                        <?php if (!empty($booking['items'])): ?>
                                            <tr>
                                                <td colspan="10" class="p-0">
                                                    <div class="collapse" id="items-<?php echo $booking['id']; ?>">
                                                        <div class="card card-body m-2">
                                                            <h6>Booking Items:</h6>
                                                            <ul class="list-unstyled mb-0">
                                                                <?php foreach ($booking['items'] as $item): ?>
                                                                    <li>
                                                                        <strong><?php echo htmlspecialchars($item['item_name']); ?></strong>
                                                                        (<?php echo $item['item_type']; ?>)
                                                                        - Qty: <?php echo $item['quantity']; ?>
                                                                        - <?php echo format_currency($item['subtotal']); ?>
                                                                        <?php if ($item['start_date']): ?>
                                                                            <br><small class="text-muted">Dates: <?php echo date('M d, Y', strtotime($item['start_date'])); ?> to <?php echo date('M d, Y', strtotime($item['end_date'])); ?></small>
                                                                        <?php endif; ?>
                                                                    </li>
                                                                <?php endforeach; ?>
                                                            </ul>
                                                        </div>
                                                    </div>
                                                </td>
                                            </tr>
                                        <?php endif; ?>
                                    <?php endforeach; ?>
                                </tbody>
                            </table>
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

