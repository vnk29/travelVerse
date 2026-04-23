<?php
session_start();
require_once __DIR__ . '/../config.php';

header('Content-Type: application/json');

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    echo json_encode(['success' => false, 'error' => 'Invalid request method']);
    exit;
}

$userId = $_SESSION['user_id'] ?? null;
$bookingId = $_POST['booking_id'] ?? null;
$orderId = $_POST['order_id'] ?? null;
$transactionId = trim($_POST['transaction_id'] ?? '');
$paymentNotes = trim($_POST['payment_notes'] ?? '');

// Check for missing parameters with specific error messages
$missingParams = [];
if (!$userId) {
    $missingParams[] = 'user session (please login again)';
}
if (empty($bookingId)) {
    $missingParams[] = 'booking_id';
}
if (empty($orderId)) {
    $missingParams[] = 'order_id';
}

if (!empty($missingParams)) {
    echo json_encode([
        'success' => false, 
        'error' => 'Missing required parameters: ' . implode(', ', $missingParams)
    ]);
    exit;
}

if (empty($transactionId)) {
    echo json_encode(['success' => false, 'error' => 'Transaction ID is required']);
    exit;
}

try {
    $pdo = get_db_connection();
    
    // Verify booking belongs to user
    $stmt = $pdo->prepare('SELECT id, payment_status, payment_order_id FROM bookings WHERE id = ? AND user_id = ? AND payment_order_id = ?');
    $stmt->execute([$bookingId, $userId, $orderId]);
    $booking = $stmt->fetch();
    
    if (!$booking) {
        echo json_encode(['success' => false, 'error' => 'Booking not found or access denied']);
        exit;
    }
    
    // Check if already submitted
    if ($booking['payment_status'] === 'pending') {
        $stmt = $pdo->prepare('SELECT payment_submitted_at FROM bookings WHERE id = ?');
        $stmt->execute([$bookingId]);
        $submitted = $stmt->fetchColumn();
        if ($submitted) {
            echo json_encode(['success' => false, 'error' => 'Payment details already submitted. Please wait for admin approval.']);
            exit;
        }
    }
    
    // Handle file upload
    $screenshotPath = null;
    if (isset($_FILES['transaction_screenshot']) && $_FILES['transaction_screenshot']['error'] === UPLOAD_ERR_OK) {
        $file = $_FILES['transaction_screenshot'];
        
        // Validate file type
        $allowedTypes = ['image/jpeg', 'image/jpg', 'image/png', 'image/gif'];
        $fileType = mime_content_type($file['tmp_name']);
        
        if (!in_array($fileType, $allowedTypes)) {
            echo json_encode(['success' => false, 'error' => 'Invalid file type. Only JPG, PNG, and GIF images are allowed.']);
            exit;
        }
        
        // Validate file size (5MB max)
        if ($file['size'] > 5 * 1024 * 1024) {
            echo json_encode(['success' => false, 'error' => 'File size too large. Maximum 5MB allowed.']);
            exit;
        }
        
        // Create uploads directory if it doesn't exist
        $uploadDir = __DIR__ . '/../uploads/payment_screenshots/';
        if (!is_dir($uploadDir)) {
            mkdir($uploadDir, 0755, true);
        }
        
        // Generate unique filename
        $fileExtension = pathinfo($file['name'], PATHINFO_EXTENSION);
        $fileName = 'payment_' . $bookingId . '_' . time() . '.' . $fileExtension;
        $filePath = $uploadDir . $fileName;
        
        // Move uploaded file
        if (move_uploaded_file($file['tmp_name'], $filePath)) {
            $screenshotPath = 'uploads/payment_screenshots/' . $fileName;
        } else {
            echo json_encode(['success' => false, 'error' => 'Failed to upload screenshot']);
            exit;
        }
    }
    
    // Update booking with payment details
    $updateQuery = "UPDATE bookings SET 
                    transaction_id = ?,
                    transaction_screenshot = ?,
                    payment_notes = ?,
                    payment_status = 'pending',
                    payment_submitted_at = NOW()
                    WHERE id = ? AND user_id = ?";
    
    $stmt = $pdo->prepare($updateQuery);
    $stmt->execute([
        $transactionId,
        $screenshotPath,
        $paymentNotes ?: null,
        $bookingId,
        $userId
    ]);
    
    echo json_encode([
        'success' => true,
        'message' => 'Payment details submitted successfully! Admin will review and approve your payment shortly.'
    ]);
    
} catch (Exception $e) {
    echo json_encode([
        'success' => false,
        'error' => 'An error occurred: ' . $e->getMessage()
    ]);
}
?>

