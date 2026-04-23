<?php
require_once __DIR__ . '/../functions.php';
require_admin();

$message = '';
$error = '';

// Handle refund processing
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action'])) {
    $booking_id = intval($_POST['booking_id'] ?? 0);
    
    if ($_POST['action'] === 'process_refund') {
        $qr_url = $_POST['qr_url'] ?? null;
        
        if ($booking_id && $qr_url) {
            try {
                $pdo = get_db_connection();
                $stmt = $pdo->prepare('
                    UPDATE bookings 
                    SET refund_status = ?,
                        admin_refund_qr_url = ?,
                        refund_processed_at = NOW()
                    WHERE id = ?
                ');
                $stmt->execute(['processing', $qr_url, $booking_id]);
                $message = 'Refund marked as processing. QR code saved.';
            } catch (Exception $e) {
                $error = 'Error processing refund: ' . $e->getMessage();
            }
        }
    } elseif ($_POST['action'] === 'complete_refund') {
        if ($booking_id) {
            try {
                $pdo = get_db_connection();
                $stmt = $pdo->prepare('
                    UPDATE bookings 
                    SET refund_status = ?,
                        payment_status = ?,
                        refund_processed_at = NOW()
                    WHERE id = ?
                ');
                $stmt->execute(['completed', 'refunded', $booking_id]);
                $message = 'Refund marked as completed.';
            } catch (Exception $e) {
                $error = 'Error completing refund: ' . $e->getMessage();
            }
        }
    } elseif ($_POST['action'] === 'reject_refund') {
        if ($booking_id) {
            try {
                $pdo = get_db_connection();
                $stmt = $pdo->prepare('
                    UPDATE bookings 
                    SET refund_status = ?
                    WHERE id = ?
                ');
                $stmt->execute(['rejected', $booking_id]);
                $message = 'Refund request rejected.';
            } catch (Exception $e) {
                $error = 'Error rejecting refund: ' . $e->getMessage();
            }
        }
    }
}

// Get all cancellation requests
try {
    $pdo = get_db_connection();
    $status_filter = $_GET['status'] ?? '';
    
    $query = 'SELECT b.*, u.name as user_name, u.email as user_email, u.phone as user_phone
              FROM bookings b
              JOIN users u ON b.user_id = u.id
              WHERE b.cancellation_requested_at IS NOT NULL';
    
    if ($status_filter) {
        $query .= ' AND b.refund_status = ?';
    }
    
    $query .= ' ORDER BY b.cancellation_requested_at DESC';
    
    if ($status_filter) {
        $stmt = $pdo->prepare($query);
        $stmt->execute([$status_filter]);
    } else {
        $stmt = $pdo->query($query);
    }
    
    $cancellations = $stmt->fetchAll();
    
    // Count by status
    $stmt = $pdo->query('
        SELECT refund_status, COUNT(*) as count 
        FROM bookings 
        WHERE cancellation_requested_at IS NOT NULL 
        GROUP BY refund_status
    ');
    $status_counts = [];
    while ($row = $stmt->fetch()) {
        $status_counts[$row['refund_status']] = $row['count'];
    }
    
} catch (Exception $e) {
    $error = 'Error loading cancellations: ' . $e->getMessage();
    $cancellations = [];
    $status_counts = [];
}

function format_currency($amount) {
    return '₹' . number_format($amount, 2);
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Manage Payment Cancellations - Admin</title>
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.0/font/bootstrap-icons.css">
    <link rel="stylesheet" href="/tourism/css/header-adaptive.css">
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
        .admin-sidebar {
            background: white;
            border-radius: 10px;
            padding: 1.5rem;
            box-shadow: 0 2px 10px rgba(0,0,0,0.1);
            height: fit-content;
            position: sticky;
            top: 20px;
        }
        .admin-sidebar .nav-link {
            color: #333;
            padding: 0.75rem 1rem;
            border-radius: 5px;
            margin-bottom: 0.5rem;
            transition: all 0.2s;
        }
        .admin-sidebar .nav-link:hover,
        .admin-sidebar .nav-link.active {
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            color: white;
        }
        .badge-notification {
            position: absolute;
            top: -5px;
            right: -5px;
            background: #dc3545;
            color: white;
            border-radius: 50%;
            width: 20px;
            height: 20px;
            font-size: 12px;
            display: flex;
            align-items: center;
            justify-content: center;
        }
        .qr-preview {
            max-width: 200px;
            margin: 10px 0;
        }
    </style>
</head>
<body class="page-admin">
    <?php include __DIR__ . '/../includes/header.php'; ?>

    <div class="admin-header">
        <div class="container">
            <h1><i class="bi bi-x-circle"></i> Manage Payment Cancellations</h1>
            <p class="mb-0">Process refund requests and manage payment cancellations</p>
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
                <div class="admin-sidebar">
                    <h5 class="mb-3">Admin Menu</h5>
                    <nav class="nav flex-column">
                        <a class="nav-link" href="manage-users.php">
                            <i class="bi bi-people"></i> Manage Users
                        </a>
                        <a class="nav-link" href="manage-bookings.php">
                            <i class="bi bi-calendar-check"></i> Manage Bookings
                        </a>
                        <a class="nav-link active position-relative" href="manage-cancellations.php">
                            <i class="bi bi-x-circle"></i> Payment Cancellations
                            <?php if (isset($status_counts['pending']) && $status_counts['pending'] > 0): ?>
                                <span class="badge-notification"><?php echo $status_counts['pending']; ?></span>
                            <?php endif; ?>
                        </a>
                        <a class="nav-link" href="manage-tours.php">
                            <i class="bi bi-map"></i> Manage Tours
                        </a>
                        <a class="nav-link" href="manage-places.php">
                            <i class="bi bi-geo-alt"></i> Manage Destinations
                        </a>
                        <a class="nav-link" href="manage-cars.php">
                            <i class="bi bi-car-front"></i> Manage Cars
                        </a>
                        <hr>
                        <a class="nav-link text-danger" href="/tourism/user/logout.php">
                            <i class="bi bi-box-arrow-right"></i> Logout
                        </a>
                    </nav>
                </div>
            </div>

            <div class="col-md-9">
                <div class="content-card">
                    <div class="d-flex justify-content-between align-items-center mb-4">
                        <h4>Payment Cancellation Requests (<?php echo count($cancellations); ?>)</h4>
                        <div class="btn-group">
                            <a href="manage-cancellations.php" class="btn btn-sm <?php echo !$status_filter ? 'btn-primary' : 'btn-outline-primary'; ?>">All</a>
                            <a href="manage-cancellations.php?status=pending" class="btn btn-sm <?php echo $status_filter === 'pending' ? 'btn-primary' : 'btn-outline-primary'; ?>">
                                Pending 
                                <?php if (isset($status_counts['pending']) && $status_counts['pending'] > 0): ?>
                                    <span class="badge bg-danger"><?php echo $status_counts['pending']; ?></span>
                                <?php endif; ?>
                            </a>
                            <a href="manage-cancellations.php?status=processing" class="btn btn-sm <?php echo $status_filter === 'processing' ? 'btn-primary' : 'btn-outline-primary'; ?>">Processing</a>
                            <a href="manage-cancellations.php?status=completed" class="btn btn-sm <?php echo $status_filter === 'completed' ? 'btn-primary' : 'btn-outline-primary'; ?>">Completed</a>
                            <a href="manage-cancellations.php?status=rejected" class="btn btn-sm <?php echo $status_filter === 'rejected' ? 'btn-primary' : 'btn-outline-primary'; ?>">Rejected</a>
                        </div>
                    </div>

                    <?php if (empty($cancellations)): ?>
                        <div class="alert alert-info">No cancellation requests found.</div>
                    <?php else: ?>
                        <div class="table-responsive">
                            <table class="table table-hover">
                                <thead>
                                    <tr>
                                        <th>Booking ID</th>
                                        <th>User</th>
                                        <th>Amount</th>
                                        <th>UPI ID</th>
                                        <th>Requested</th>
                                        <th>Status</th>
                                        <th>Actions</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    <?php foreach ($cancellations as $cancel): ?>
                                        <tr>
                                            <td>#<?php echo $cancel['id']; ?></td>
                                            <td>
                                                <div><strong><?php echo htmlspecialchars($cancel['user_name']); ?></strong></div>
                                                <small class="text-muted"><?php echo htmlspecialchars($cancel['user_email']); ?></small>
                                                <?php if ($cancel['user_phone']): ?>
                                                    <br><small class="text-muted"><?php echo htmlspecialchars($cancel['user_phone']); ?></small>
                                                <?php endif; ?>
                                            </td>
                                            <td class="text-success fw-bold"><?php echo format_currency($cancel['refund_amount'] ?? $cancel['total_amount']); ?></td>
                                            <td>
                                                <code><?php echo htmlspecialchars($cancel['user_upi_id']); ?></code>
                                            </td>
                                            <td>
                                                <?php echo date('M d, Y H:i', strtotime($cancel['cancellation_requested_at'])); ?>
                                            </td>
                                            <td>
                                                <?php
                                                $status_class = [
                                                    'pending' => 'warning',
                                                    'processing' => 'info',
                                                    'completed' => 'success',
                                                    'rejected' => 'danger'
                                                ];
                                                $class = $status_class[$cancel['refund_status']] ?? 'secondary';
                                                ?>
                                                <span class="badge bg-<?php echo $class; ?>">
                                                    <?php echo ucfirst($cancel['refund_status']); ?>
                                                </span>
                                            </td>
                                            <td>
                                                <?php if ($cancel['refund_status'] === 'pending'): ?>
                                                    <button type="button" class="btn btn-sm btn-primary" data-bs-toggle="modal" data-bs-target="#processModal<?php echo $cancel['id']; ?>">
                                                        <i class="bi bi-qr-code"></i> Process Refund
                                                    </button>
                                                <?php elseif ($cancel['refund_status'] === 'processing'): ?>
                                                    <button type="button" class="btn btn-sm btn-success" data-bs-toggle="modal" data-bs-target="#completeModal<?php echo $cancel['id']; ?>">
                                                        <i class="bi bi-check-circle"></i> Mark Complete
                                                    </button>
                                                    <?php if ($cancel['admin_refund_qr_url']): ?>
                                                        <br><small class="text-muted">QR Code Added</small>
                                                    <?php endif; ?>
                                                <?php elseif ($cancel['refund_status'] === 'completed'): ?>
                                                    <span class="text-success"><i class="bi bi-check-circle"></i> Completed</span>
                                                    <?php if ($cancel['refund_processed_at']): ?>
                                                        <br><small class="text-muted"><?php echo date('M d, Y', strtotime($cancel['refund_processed_at'])); ?></small>
                                                    <?php endif; ?>
                                                <?php else: ?>
                                                    <span class="text-muted">-</span>
                                                <?php endif; ?>
                                                
                                                <?php if ($cancel['cancellation_reason']): ?>
                                                    <br><button type="button" class="btn btn-sm btn-outline-info mt-1" data-bs-toggle="modal" data-bs-target="#reasonModal<?php echo $cancel['id']; ?>">
                                                        View Reason
                                                    </button>
                                                <?php endif; ?>
                                            </td>
                                        </tr>
                                        
                                        <!-- Process Refund Modal -->
                                        <?php if ($cancel['refund_status'] === 'pending'): ?>
                                        <div class="modal fade" id="processModal<?php echo $cancel['id']; ?>" tabindex="-1">
                                            <div class="modal-dialog">
                                                <div class="modal-content">
                                                    <div class="modal-header">
                                                        <h5 class="modal-title">Process Refund via QR Code</h5>
                                                        <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                                                    </div>
                                                    <div class="modal-body">
                                                        <p><strong>Booking ID:</strong> #<?php echo $cancel['id']; ?></p>
                                                        <p><strong>User:</strong> <?php echo htmlspecialchars($cancel['user_name']); ?></p>
                                                        <p><strong>Refund Amount:</strong> <?php echo format_currency($cancel['refund_amount'] ?? $cancel['total_amount']); ?></p>
                                                        <p><strong>UPI ID:</strong> <code><?php echo htmlspecialchars($cancel['user_upi_id']); ?></code></p>
                                                        
                                                        <form id="processForm<?php echo $cancel['id']; ?>">
                                                            <input type="hidden" name="action" value="process_refund">
                                                            <input type="hidden" name="booking_id" value="<?php echo $cancel['id']; ?>">
                                                            
                                                            <div class="mb-3">
                                                                <label for="qr_url<?php echo $cancel['id']; ?>" class="form-label">QR Code URL or Image URL <span class="text-danger">*</span></label>
                                                                <input type="url" class="form-control" id="qr_url<?php echo $cancel['id']; ?>" name="qr_url" 
                                                                       placeholder="https://example.com/qr-code.png" required>
                                                                <small class="form-text text-muted">Enter the URL of the QR code for UPI payment. You can generate this using any UPI QR code generator with the user's UPI ID and amount.</small>
                                                            </div>
                                                            
                                                            <div class="alert alert-info">
                                                                <strong>Instructions:</strong>
                                                                <ol class="mb-0">
                                                                    <li>Generate a UPI QR code with the user's UPI ID: <code><?php echo htmlspecialchars($cancel['user_upi_id']); ?></code></li>
                                                                    <li>Set the amount to: <strong><?php echo format_currency($cancel['refund_amount'] ?? $cancel['total_amount']); ?></strong></li>
                                                                    <li>Upload the QR code image and enter its URL above</li>
                                                                    <li>After marking as processing, you can scan and pay via your UPI app</li>
                                                                    <li>Once payment is done, mark the refund as completed</li>
                                                                </ol>
                                                            </div>
                                                            
                                                            <div id="qrPreview<?php echo $cancel['id']; ?>" class="qr-preview" style="display: none;">
                                                                <img id="qrImg<?php echo $cancel['id']; ?>" src="" alt="QR Code Preview" class="img-fluid">
                                                            </div>
                                                        </form>
                                                    </div>
                                                    <div class="modal-footer">
                                                        <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Close</button>
                                                        <button type="button" class="btn btn-primary" onclick="submitProcessRefund(<?php echo $cancel['id']; ?>)">Mark as Processing</button>
                                                    </div>
                                                </div>
                                            </div>
                                        </div>
                                        <?php endif; ?>
                                        
                                        <!-- Complete Refund Modal -->
                                        <?php if ($cancel['refund_status'] === 'processing'): ?>
                                        <div class="modal fade" id="completeModal<?php echo $cancel['id']; ?>" tabindex="-1">
                                            <div class="modal-dialog">
                                                <div class="modal-content">
                                                    <div class="modal-header">
                                                        <h5 class="modal-title">Mark Refund as Completed</h5>
                                                        <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                                                    </div>
                                                    <div class="modal-body">
                                                        <p>Have you successfully processed the refund payment via QR code?</p>
                                                        <p><strong>Booking ID:</strong> #<?php echo $cancel['id']; ?></p>
                                                        <p><strong>Amount:</strong> <?php echo format_currency($cancel['refund_amount'] ?? $cancel['total_amount']); ?></p>
                                                        <p><strong>UPI ID:</strong> <code><?php echo htmlspecialchars($cancel['user_upi_id']); ?></code></p>
                                                        
                                                        <?php if ($cancel['admin_refund_qr_url']): ?>
                                                            <div class="mb-3">
                                                                <label class="form-label">QR Code:</label>
                                                                <div>
                                                                    <img src="<?php echo htmlspecialchars($cancel['admin_refund_qr_url']); ?>" alt="Refund QR Code" class="img-fluid qr-preview">
                                                                </div>
                                                            </div>
                                                        <?php endif; ?>
                                                        
                                                        <div class="alert alert-warning">
                                                            <strong>Confirm:</strong> Make sure you have successfully sent the payment to the user's UPI ID before marking as completed.
                                                        </div>
                                                    </div>
                                                    <div class="modal-footer">
                                                        <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancel</button>
                                                        <form method="POST" style="display: inline;">
                                                            <input type="hidden" name="action" value="complete_refund">
                                                            <input type="hidden" name="booking_id" value="<?php echo $cancel['id']; ?>">
                                                            <button type="submit" class="btn btn-success" onclick="return confirm('Confirm that payment has been sent to user?');">
                                                                <i class="bi bi-check-circle"></i> Mark as Completed
                                                            </button>
                                                        </form>
                                                    </div>
                                                </div>
                                            </div>
                                        </div>
                                        <?php endif; ?>
                                        
                                        <!-- Reason Modal -->
                                        <?php if ($cancel['cancellation_reason']): ?>
                                        <div class="modal fade" id="reasonModal<?php echo $cancel['id']; ?>" tabindex="-1">
                                            <div class="modal-dialog">
                                                <div class="modal-content">
                                                    <div class="modal-header">
                                                        <h5 class="modal-title">Cancellation Reason</h5>
                                                        <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                                                    </div>
                                                    <div class="modal-body">
                                                        <p><?php echo nl2br(htmlspecialchars($cancel['cancellation_reason'])); ?></p>
                                                    </div>
                                                    <div class="modal-footer">
                                                        <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Close</button>
                                                    </div>
                                                </div>
                                            </div>
                                        </div>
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
    <script>
        function submitProcessRefund(bookingId) {
            const form = document.getElementById('processForm' + bookingId);
            const formData = new FormData(form);
            
            // Show loading state
            const submitBtn = event.target;
            const originalText = submitBtn.textContent;
            submitBtn.disabled = true;
            submitBtn.textContent = 'Processing...';
            
            fetch('manage-cancellations.php', {
                method: 'POST',
                body: formData
            })
            .then(response => {
                if (response.ok) {
                    location.reload();
                } else {
                    alert('An error occurred. Please try again.');
                    submitBtn.disabled = false;
                    submitBtn.textContent = originalText;
                }
            })
            .catch(error => {
                console.error('Error:', error);
                alert('An error occurred. Please try again.');
                submitBtn.disabled = false;
                submitBtn.textContent = originalText;
            });
        }
        
        // Preview QR code when URL is entered
        document.addEventListener('DOMContentLoaded', function() {
            const modals = document.querySelectorAll('[id^="processModal"]');
            modals.forEach(modal => {
                const bookingId = modal.id.replace('processModal', '');
                const qrInput = document.getElementById('qr_url' + bookingId);
                const qrPreview = document.getElementById('qrPreview' + bookingId);
                const qrImg = document.getElementById('qrImg' + bookingId);
                
                if (qrInput) {
                    qrInput.addEventListener('input', function() {
                        if (this.value && (this.value.endsWith('.png') || this.value.endsWith('.jpg') || this.value.endsWith('.jpeg') || this.value.endsWith('.gif'))) {
                            qrImg.src = this.value;
                            qrPreview.style.display = 'block';
                        } else {
                            qrPreview.style.display = 'none';
                        }
                    });
                }
            });
        });
    </script>
</body>
</html>

