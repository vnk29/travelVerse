<?php
require_once __DIR__ . '/../../functions.php';
require_login();

$booking_id = $_GET['booking_id'] ?? null;

if (!$booking_id) {
    die('Booking ID required');
}

try {
    $pdo = get_db_connection();
    $user_id = $_SESSION['user_id'];
    
    // Get booking details
    $stmt = $pdo->prepare('SELECT b.*, u.name as user_name, u.email, u.phone, u.address
        FROM bookings b
        JOIN users u ON b.user_id = u.id
        WHERE b.id = ? AND b.user_id = ?');
    $stmt->execute([$booking_id, $user_id]);
    $booking = $stmt->fetch();
    
    if (!$booking) {
        die('Booking not found');
    }
    
    // Get booking items
    $stmt = $pdo->prepare('SELECT * FROM booking_items WHERE booking_id = ?');
    $stmt->execute([$booking_id]);
    $items = $stmt->fetchAll();
    
    // Generate simple HTML invoice
    header('Content-Type: text/html');
    ?>
    <!DOCTYPE html>
    <html>
    <head>
        <title>Invoice #<?php echo $booking_id; ?></title>
        <style>
            body { font-family: Arial, sans-serif; padding: 2rem; max-width: 800px; margin: 0 auto; }
            .header { text-align: center; margin-bottom: 2rem; }
            .invoice-details { display: flex; justify-content: space-between; margin-bottom: 2rem; }
            table { width: 100%; border-collapse: collapse; margin-bottom: 2rem; }
            th, td { padding: 0.75rem; text-align: left; border-bottom: 1px solid #ddd; }
            th { background: #f97316; color: white; }
            .total { text-align: right; font-size: 1.25rem; font-weight: bold; }
        </style>
    </head>
    <body>
        <div class="header">
            <h1>TravelVerse</h1>
            <h2>Invoice #<?php echo $booking_id; ?></h2>
        </div>
        
        <div class="invoice-details">
            <div>
                <h3>Bill To:</h3>
                <p><?php echo htmlspecialchars($booking['user_name']); ?><br>
                <?php echo htmlspecialchars($booking['email']); ?><br>
                <?php echo htmlspecialchars($booking['phone'] ?? ''); ?></p>
            </div>
            <div>
                <p><strong>Date:</strong> <?php echo date('M d, Y', strtotime($booking['created_at'])); ?></p>
                <p><strong>Status:</strong> <?php echo ucfirst($booking['status']); ?></p>
            </div>
        </div>
        
        <table>
            <thead>
                <tr>
                    <th>Item</th>
                    <th>Quantity</th>
                    <th>Unit Price</th>
                    <th>Total</th>
                </tr>
            </thead>
            <tbody>
                <?php foreach ($items as $item): ?>
                    <tr>
                        <td><?php echo htmlspecialchars($item['item_name']); ?></td>
                        <td><?php echo $item['quantity']; ?></td>
                        <td><?php echo format_currency($item['unit_price']); ?></td>
                        <td><?php echo format_currency($item['subtotal']); ?></td>
                    </tr>
                <?php endforeach; ?>
            </tbody>
        </table>
        
        <div class="total">
            <p>Total Amount: <?php echo format_currency($booking['total_amount']); ?></p>
            <p>Payment Status: <?php echo ucfirst($booking['payment_status']); ?></p>
        </div>
        
        <div style="margin-top: 3rem; text-align: center; color: #666;">
            <p>Thank you for choosing TravelVerse!</p>
        </div>
    </body>
    </html>
    <?php
} catch (Exception $e) {
    die('Error generating invoice: ' . $e->getMessage());
}
?>

