<?php
require_once __DIR__ . '/../functions.php';
require_login();

// Redirect admins to admin panel
if (is_admin()) {
    header('Location: /tourism/admin/dashboard.php');
    exit;
}

$success_message = '';
$error_message = '';

// Handle cancellation success/error messages
if (isset($_GET['cancel_success'])) {
    $success_message = 'Booking cancelled successfully.';
}
if (isset($_GET['cancel_error'])) {
    $error_message = htmlspecialchars($_GET['cancel_error']);
}

try {
    $pdo = get_db_connection();
    $user_id = $_SESSION['user_id'];
    
    // Check if bookings table exists
    $stmt = $pdo->query("SHOW TABLES LIKE 'bookings'");
    if ($stmt->rowCount() == 0) {
        $bookings = [];
        $error = 'Bookings table does not exist.';
    } else {
        // Get bookings with detailed items
        $stmt = $pdo->prepare('SELECT b.*, 
            (SELECT COUNT(*) FROM booking_items bi WHERE bi.booking_id = b.id) as item_count
            FROM bookings b 
            WHERE b.user_id = ? 
            ORDER BY b.created_at DESC');
        $stmt->execute([$user_id]);
        $bookings = $stmt->fetchAll();
        
        // Get booking items for each booking
        foreach ($bookings as &$booking) {
            $stmt = $pdo->prepare('SELECT bi.*, 
                t.image_url as tour_image, p.image_url as place_image, rc.image_url as car_image
                FROM booking_items bi
                LEFT JOIN tours t ON (bi.item_type = "tour" AND bi.item_id = t.id)
                LEFT JOIN places p ON (bi.item_type = "place" AND bi.item_id = p.id)
                LEFT JOIN rental_cars rc ON (bi.item_type = "car" AND bi.item_id = rc.id)
                WHERE bi.booking_id = ?
                ORDER BY bi.created_at ASC');
            $stmt->execute([$booking['id']]);
            $booking['items'] = $stmt->fetchAll();
        }
        unset($booking);
    }
} catch (Exception $e) {
    $bookings = [];
    $error = $e->getMessage();
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>My Bookings - TravelVerse</title>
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
        
        .booking-card {
            background: var(--card-bg);
            border-radius: 16px;
            padding: 1.5rem;
            margin-bottom: 1.5rem;
            border: 1px solid rgba(255, 255, 255, 0.1);
            transition: transform 0.3s ease, box-shadow 0.3s ease;
        }
        
        .booking-card:hover {
            transform: translateY(-4px);
            box-shadow: 0 10px 30px rgba(0, 0, 0, 0.3);
        }
        
        .booking-header {
            display: flex;
            justify-content: space-between;
            align-items: flex-start;
            margin-bottom: 1.5rem;
            padding-bottom: 1rem;
            border-bottom: 1px solid rgba(255, 255, 255, 0.1);
        }
        
        .booking-id {
            font-size: 1.5rem;
            font-weight: 700;
            background: var(--primary-gradient);
            -webkit-background-clip: text;
            -webkit-text-fill-color: transparent;
        }
        
        .booking-date {
            color: var(--text-secondary);
            font-size: 0.9rem;
        }
        
        .status-badge {
            padding: 0.5rem 1rem;
            border-radius: 20px;
            font-size: 0.85rem;
            font-weight: 600;
            display: inline-block;
        }
        
        .booking-items {
            margin-top: 1rem;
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
        
        .item-details {
            flex: 1;
        }
        
        .item-name {
            font-size: 1.1rem;
            font-weight: 600;
            margin-bottom: 0.25rem;
        }
        
        .item-meta {
            color: var(--text-secondary);
            font-size: 0.85rem;
        }
        
        .item-price {
            font-size: 1.2rem;
            font-weight: 700;
            color: #10b981;
        }
        
        .booking-summary {
            background: rgba(249, 115, 22, 0.1);
            border-radius: 12px;
            padding: 1rem;
            margin-top: 1rem;
            display: flex;
            justify-content: space-between;
            align-items: center;
        }
        
        .summary-label {
            color: var(--text-secondary);
            font-size: 0.9rem;
        }
        
        .summary-amount {
            font-size: 1.5rem;
            font-weight: 700;
            background: var(--primary-gradient);
            -webkit-background-clip: text;
            -webkit-text-fill-color: transparent;
        }
        
        .action-buttons {
            display: flex;
            gap: 0.75rem;
            margin-top: 1rem;
            flex-wrap: wrap;
        }
        
        .btn-custom {
            border-radius: 8px;
            padding: 0.6rem 1.2rem;
            font-weight: 600;
            transition: all 0.3s ease;
            border: none;
        }
        
        .btn-custom:hover {
            transform: translateY(-2px);
            box-shadow: 0 4px 12px rgba(0, 0, 0, 0.2);
        }
        
        .booking-info-grid {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(200px, 1fr));
            gap: 1rem;
            margin-top: 1rem;
            padding: 1rem;
            background: rgba(255, 255, 255, 0.03);
            border-radius: 12px;
        }
        
        .info-item {
            display: flex;
            flex-direction: column;
            gap: 0.25rem;
        }
        
        .info-label {
            font-size: 0.75rem;
            color: var(--text-secondary);
            text-transform: uppercase;
            letter-spacing: 0.5px;
        }
        
        .info-value {
            font-size: 1rem;
            font-weight: 600;
            color: var(--text-primary);
        }
        
        .cancellation-status {
            background: rgba(239, 68, 68, 0.1);
            border: 1px solid rgba(239, 68, 68, 0.3);
            border-radius: 8px;
            padding: 0.75rem;
            margin-top: 1rem;
            display: flex;
            align-items: center;
            gap: 0.5rem;
        }
        
        .cancellation-status i {
            color: #ef4444;
            font-size: 1.2rem;
        }
        
        .empty-state {
            text-align: center;
            padding: 4rem 2rem;
        }
        
        .empty-state i {
            font-size: 5rem;
            opacity: 0.3;
            margin-bottom: 1rem;
        }
        
        .alert-custom {
            border-radius: 12px;
            border: none;
            padding: 1rem 1.5rem;
            margin-bottom: 2rem;
        }
        
        .booking-card.cancelled {
            opacity: 0.7;
            border-color: rgba(239, 68, 68, 0.3);
        }
        
        .booking-card.cancelled .booking-id {
            text-decoration: line-through;
        }
        
        /* Modal styles - minimal to prevent flickering */
        .form-control:focus {
            box-shadow: 0 0 0 0.2rem rgba(249, 115, 22, 0.25);
            border-color: #f97316;
            outline: none;
        }
        
        /* Lock backdrop to prevent mouse interaction issues */
        .modal-backdrop.show {
            pointer-events: auto;
            will-change: auto !important;
        }
        
        /* Prevent any layout recalculations on mouse move */
        .modal.show,
        .modal.show * {
            backface-visibility: hidden;
            -webkit-backface-visibility: hidden;
            perspective: 1000px;
            -webkit-perspective: 1000px;
        }
        
        @media (max-width: 768px) {
            .booking-header {
                flex-direction: column;
                gap: 1rem;
            }
            
            .booking-item {
                flex-direction: column;
                text-align: center;
            }
            
            .item-image {
                width: 100%;
                height: 200px;
            }
            
            .booking-info-grid {
                grid-template-columns: 1fr;
            }
            
            .action-buttons {
                flex-direction: column;
            }
            
            .action-buttons .btn {
                width: 100%;
            }
        }
    </style>
</head>
<body>
    <?php include __DIR__ . '/../includes/header.php'; ?>
    
    <div class="page-header">
        <div class="container">
            <h1 class="text-white mb-0"><i class="bi bi-calendar-check me-2"></i>My Bookings</h1>
            <p class="text-white-50 mt-2 mb-0">View and manage all your bookings</p>
        </div>
    </div>
    
    <main class="container">
        <?php if (isset($error)): ?>
            <div class="alert alert-danger alert-custom">
                <i class="bi bi-exclamation-triangle-fill me-2"></i>
                <?php echo htmlspecialchars($error); ?>
            </div>
        <?php endif; ?>
        
        <?php if ($success_message): ?>
            <div class="alert alert-success alert-custom">
                <i class="bi bi-check-circle-fill me-2"></i>
                <?php echo htmlspecialchars($success_message); ?>
            </div>
        <?php endif; ?>
        
        <?php if ($error_message): ?>
            <div class="alert alert-danger alert-custom">
                <i class="bi bi-exclamation-triangle-fill me-2"></i>
                <?php echo $error_message; ?>
            </div>
        <?php endif; ?>
        
        <?php if (empty($bookings)): ?>
            <div class="empty-state">
                <i class="bi bi-calendar-x"></i>
                <h3>No Bookings Yet</h3>
                <p class="text-muted">You haven't made any bookings yet. Start exploring amazing destinations!</p>
                <a href="../tours/tours.php" class="btn btn-primary btn-lg mt-3">
                    <i class="bi bi-compass me-2"></i>Explore Tours
                </a>
            </div>
        <?php else: ?>
            <?php foreach ($bookings as $booking): 
                $status = $booking['status'];
                $payment_status = $booking['payment_status'] ?? 'unpaid';
                $is_cancelled = ($status === 'cancelled');
                $is_paid = ($payment_status === 'paid');
                $is_unpaid = ($payment_status === 'unpaid');
                $is_pending = ($payment_status === 'pending');
                $can_cancel_paid = !$is_cancelled && $is_paid;
                $can_cancel_unpaid = !$is_cancelled && $is_unpaid;
                $has_cancellation_request = !empty($booking['cancellation_requested_at']);
            ?>
                <div class="booking-card <?php echo $is_cancelled ? 'cancelled' : ''; ?>">
                    <div class="booking-header">
                        <div>
                            <div class="booking-id">Booking #<?php echo $booking['id']; ?></div>
                            <div class="booking-date mt-1">
                                <i class="bi bi-calendar3 me-1"></i>
                                Booked on <?php echo date('F d, Y', strtotime($booking['created_at'])); ?>
                            </div>
                        </div>
                        <div class="text-end">
                            <?php
                            $status_label = '';
                            $status_class = '';
                            
                            if ($status == 'pending' && ($payment_status == 'pending' || $payment_status == 'unpaid')) {
                                $status_label = 'Pending Payment';
                                $status_class = 'warning';
                            } elseif ($status == 'pending') {
                                $status_label = 'Pending';
                                $status_class = 'warning';
                            } elseif ($status == 'confirmed') {
                                $status_label = 'Confirmed';
                                $status_class = 'success';
                            } elseif ($status == 'completed') {
                                $status_label = 'Completed';
                                $status_class = 'info';
                            } elseif ($status == 'cancelled') {
                                $status_label = 'Cancelled';
                                $status_class = 'danger';
                            } else {
                                $status_label = ucfirst($status);
                                $status_class = 'secondary';
                            }
                            ?>
                            <span class="status-badge bg-<?php echo $status_class; ?>">
                                <i class="bi bi-<?php echo $status_class === 'success' ? 'check-circle' : ($status_class === 'danger' ? 'x-circle' : 'clock'); ?> me-1"></i>
                                <?php echo htmlspecialchars($status_label); ?>
                            </span>
                            <div class="mt-2">
                                <?php
                                $payment_badge_class = match($payment_status) {
                                    'paid' => 'success',
                                    'pending' => 'info',
                                    'refunded' => 'secondary',
                                    default => 'warning'
                                };
                                $payment_icon = match($payment_status) {
                                    'paid' => 'check-circle',
                                    'pending' => 'clock-history',
                                    'refunded' => 'arrow-counterclockwise',
                                    default => 'clock'
                                };
                                ?>
                                <span class="status-badge bg-<?php echo $payment_badge_class; ?>">
                                    <i class="bi bi-<?php echo $payment_icon; ?> me-1"></i>
                                    <?php 
                                    if ($payment_status === 'pending' && $booking['payment_submitted_at']): 
                                        echo 'Under Review';
                                    elseif ($payment_status === 'pending'): 
                                        echo 'Payment Pending';
                                    elseif ($payment_status === 'refunded'):
                                        echo 'Refunded';
                                    else: 
                                        echo htmlspecialchars(ucfirst($payment_status)); 
                                    endif; 
                                    ?>
                                </span>
                                <?php if ($is_unpaid && !$is_cancelled): ?>
                                    <br><small class="text-muted mt-1 d-block">Complete payment to confirm</small>
                                    <br><a href="../checkout.php?booking_id=<?php echo $booking['id']; ?>&order_id=<?php echo htmlspecialchars($booking['payment_order_id'] ?? ''); ?>" class="btn btn-sm btn-primary mt-2">
                                        <i class="bi bi-credit-card me-1"></i> Complete Payment
                                    </a>
                                <?php elseif ($is_pending && $booking['payment_submitted_at']): ?>
                                    <br><small class="text-muted mt-1 d-block">Waiting for admin approval</small>
                                <?php endif; ?>
                            </div>
                        </div>
                    </div>
                    
                    <?php if ($has_cancellation_request): ?>
                        <div class="cancellation-status">
                            <i class="bi bi-info-circle-fill"></i>
                            <div>
                                <strong>Cancellation Requested</strong>
                                <?php if ($booking['refund_status'] === 'pending'): ?>
                                    <div class="small">Your refund request is being processed. Admin will contact you soon.</div>
                                <?php elseif ($booking['refund_status'] === 'processing'): ?>
                                    <div class="small">Refund is being processed. Please check your UPI account.</div>
                                <?php elseif ($booking['refund_status'] === 'completed'): ?>
                                    <div class="small">Refund has been completed. Check your UPI account.</div>
                                <?php endif; ?>
                            </div>
                        </div>
                    <?php endif; ?>
                    
                    <div class="booking-info-grid">
                        <div class="info-item">
                            <span class="info-label">Total Items</span>
                            <span class="info-value"><?php echo count($booking['items'] ?? []); ?> item(s)</span>
                        </div>
                        <div class="info-item">
                            <span class="info-label">Total Amount</span>
                            <span class="info-value" style="color: #10b981; font-size: 1.2rem;">
                                <?php echo format_currency($booking['total_amount']); ?>
                            </span>
                        </div>
                        <?php if ($booking['payment_order_id']): ?>
                        <div class="info-item">
                            <span class="info-label">Order ID</span>
                            <span class="info-value"><?php echo htmlspecialchars($booking['payment_order_id']); ?></span>
                        </div>
                        <?php endif; ?>
                    </div>
                    
                    <?php if (!empty($booking['items'])): ?>
                        <div class="booking-items">
                            <h6 class="mb-3" style="color: var(--text-primary); font-weight: 600;">
                                <i class="bi bi-list-ul me-2"></i>Booking Items
                            </h6>
                            <?php foreach ($booking['items'] as $item): 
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
                                    <div class="item-details">
                                        <div class="item-name">
                                            <i class="bi <?php echo $type_icon; ?> me-2"></i>
                                            <?php echo htmlspecialchars($item['item_name']); ?>
                                        </div>
                                        <div class="item-meta">
                                            <?php if ($item['start_date']): ?>
                                                <i class="bi bi-calendar me-1"></i>
                                                <?php echo date('M d, Y', strtotime($item['start_date'])); ?>
                                                <?php if ($item['end_date']): ?>
                                                    - <?php echo date('M d, Y', strtotime($item['end_date'])); ?>
                                                <?php endif; ?>
                                            <?php endif; ?>
                                            <span class="ms-2">
                                                <i class="bi bi-x-circle me-1"></i>
                                                Quantity: <?php echo $item['quantity']; ?>
                                            </span>
                                        </div>
                                    </div>
                                    <div class="item-price">
                                        <?php echo format_currency($item['subtotal']); ?>
                                    </div>
                                </div>
                            <?php endforeach; ?>
                        </div>
                    <?php endif; ?>
                    
                    <div class="booking-summary">
                        <div>
                            <div class="summary-label">Total Amount</div>
                            <div class="summary-amount"><?php echo format_currency($booking['total_amount']); ?></div>
                        </div>
                        <div class="action-buttons">
                            <?php if ($can_cancel_paid && !$has_cancellation_request): ?>
                                <a href="cancel-booking.php?booking_id=<?php echo $booking['id']; ?>" class="btn btn-danger btn-custom">
                                    <i class="bi bi-x-circle me-1"></i>Cancel & Request Refund
                                </a>
                            <?php elseif ($can_cancel_unpaid && !$has_cancellation_request): ?>
                                <button type="button" class="btn btn-danger btn-custom" onclick="cancelUnpaidBooking(<?php echo $booking['id']; ?>)">
                                    <i class="bi bi-x-circle me-1"></i>Cancel Booking
                                </button>
                            <?php endif; ?>
                            <?php if ($is_paid || $is_cancelled): ?>
                                <a href="api/download-invoice.php?booking_id=<?php echo $booking['id']; ?>" class="btn btn-outline-primary btn-custom" target="_blank">
                                    <i class="bi bi-download me-1"></i>Download Invoice
                                </a>
                            <?php endif; ?>
                            <?php if ($is_unpaid && !$is_cancelled): ?>
                                <a href="../checkout.php?booking_id=<?php echo $booking['id']; ?>&order_id=<?php echo htmlspecialchars($booking['payment_order_id'] ?? ''); ?>" class="btn btn-primary btn-custom">
                                    <i class="bi bi-credit-card me-1"></i>Pay Now
                                </a>
                            <?php elseif ($is_pending && !$is_cancelled): ?>
                                <a href="../checkout.php?booking_id=<?php echo $booking['id']; ?>&order_id=<?php echo htmlspecialchars($booking['payment_order_id'] ?? ''); ?>" class="btn btn-info btn-custom">
                                    <i class="bi bi-clock-history me-1"></i>View Payment Status
                                </a>
                            <?php endif; ?>
                        </div>
                    </div>
                </div>
            <?php endforeach; ?>
        <?php endif; ?>
    </main>
    
    <?php include __DIR__ . '/../includes/footer.php'; ?>
    
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
    <script>
        
        function cancelUnpaidBooking(bookingId) {
            if (!confirm('Are you sure you want to cancel this unpaid booking? This action cannot be undone.')) {
                return;
            }
            
            const cancelBtn = event.target.closest('button');
            const originalText = cancelBtn.innerHTML;
            cancelBtn.disabled = true;
            cancelBtn.innerHTML = '<span class="spinner-border spinner-border-sm me-1"></span>Cancelling...';
            
            fetch('../api/cancel-pending-payment.php', {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/json',
                },
                body: JSON.stringify({
                    booking_id: bookingId
                })
            })
            .then(response => response.json())
            .then(data => {
                if (data.success) {
                    // Show success message
                    const alertDiv = document.createElement('div');
                    alertDiv.className = 'alert alert-success alert-custom alert-dismissible fade show';
                    alertDiv.innerHTML = `
                        <i class="bi bi-check-circle-fill me-2"></i>
                        ${data.message}
                        <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
                    `;
                    document.querySelector('main.container').insertBefore(alertDiv, document.querySelector('main.container').firstChild);
                    
                    // Reload after 1.5 seconds
                    setTimeout(() => {
                        location.reload();
                    }, 1500);
                } else {
                    alert('Error: ' + (data.error || data.message));
                    cancelBtn.disabled = false;
                    cancelBtn.innerHTML = originalText;
                }
            })
            .catch(error => {
                console.error('Error:', error);
                alert('An error occurred. Please try again.');
                cancelBtn.disabled = false;
                cancelBtn.innerHTML = originalText;
            });
        }
    </script>
</body>
</html>
