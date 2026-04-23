<?php
session_start();
include '../includes/header.php';
include '../includes/db.php';
include '../config/payment-config.php';

// Check if user is logged in
if (!isset($_SESSION['user_id'])) {
    header('Location: ../user/login.php');
    exit;
}

// Get booking details from session or POST
$bookingData = $_SESSION['booking'] ?? null;
if (!$bookingData) {
    header('Location: ../tours/tour-listing.php');
    exit;
}

// Calculate total amount
$totalAmount = $bookingData['price'] * $bookingData['quantity'];

// Get user details
$userId = $_SESSION['user_id'];
$userQuery = "SELECT email, phone, first_name, last_name FROM users WHERE id = ?";
$stmt = $conn->prepare($userQuery);
$stmt->bind_param("i", $userId);
$stmt->execute();
$user = $stmt->get_result()->fetch_assoc();
?>

<main class="container my-5">
    <div class="row">
        <div class="col-lg-8">
            <div class="card shadow-md rounded-lg mb-4">
                <div class="card-body p-4">
                    <h2 class="text-primary mb-4">Checkout</h2>
                    
                    <!-- Order Summary -->
                    <div class="bg-light p-4 rounded-lg mb-4">
                        <h4 class="mb-3">Order Summary</h4>
                        <table class="w-100">
                            <tr>
                                <td><strong>Tour:</strong></td>
                                <td class="text-end"><?php echo htmlspecialchars($bookingData['tour_name']); ?></td>
                            </tr>
                            <tr>
                                <td><strong>Quantity:</strong></td>
                                <td class="text-end"><?php echo $bookingData['quantity']; ?> persons</td>
                            </tr>
                            <tr>
                                <td><strong>Price per person:</strong></td>
                                <td class="text-end">₹<?php echo number_format($bookingData['price']); ?></td>
                            </tr>
                            <tr>
                                <td><strong>Tax (18%):</strong></td>
                                <td class="text-end">₹<?php echo number_format($totalAmount * 0.18); ?></td>
                            </tr>
                            <tr class="border-top">
                                <td><strong>Total:</strong></td>
                                <td class="text-end"><strong class="text-primary">₹<?php echo number_format($totalAmount * 1.18); ?></strong></td>
                            </tr>
                        </table>
                    </div>
                    
                    <!-- Payment Method Selection -->
                    <h4 class="mb-3">Select Payment Method</h4>
                    <div class="mb-4">
                        <div class="form-check mb-3">
                            <input class="form-check-input" type="radio" name="payment_method" id="razorpay_method" value="razorpay" checked>
                            <label class="form-check-label" for="razorpay_method">
                                <strong>Razorpay</strong> - Secure payment gateway
                            </label>
                        </div>
                        <div class="form-check">
                            <input class="form-check-input" type="radio" name="payment_method" id="stripe_method" value="stripe">
                            <label class="form-check-label" for="stripe_method">
                                <strong>Stripe</strong> - International payments
                            </label>
                        </div>
                    </div>
                    
                    <!-- Razorpay Payment Form -->
                    <form id="razorpay-form" method="POST" action="../api/process-payment.php">
                        <input type="hidden" name="payment_method" value="razorpay">
                        <input type="hidden" name="tour_id" value="<?php echo htmlspecialchars($bookingData['tour_id']); ?>">
                        <input type="hidden" name="quantity" value="<?php echo htmlspecialchars($bookingData['quantity']); ?>">
                        <input type="hidden" name="amount" value="<?php echo $totalAmount * 1.18; ?>">
                        
                        <button type="button" class="btn btn-primary btn-lg w-100" id="pay-btn" onclick="initiateRazorpayPayment()">
                            Pay ₹<?php echo number_format($totalAmount * 1.18); ?> with Razorpay
                        </button>
                    </form>
                    
                    <!-- Stripe Payment Form -->
                    <form id="stripe-form" method="POST" action="../api/process-payment.php" style="display: none;">
                        <input type="hidden" name="payment_method" value="stripe">
                        <input type="hidden" name="tour_id" value="<?php echo htmlspecialchars($bookingData['tour_id']); ?>">
                        <input type="hidden" name="quantity" value="<?php echo htmlspecialchars($bookingData['quantity']); ?>">
                        <input type="hidden" name="amount" value="<?php echo $totalAmount * 1.18; ?>">
                        
                        <div class="mb-3">
                            <label class="form-label">Card Details</label>
                            <div id="card-element" class="form-control" style="height: 40px; padding-top: 10px;"></div>
                        </div>
                        
                        <button type="submit" class="btn btn-primary btn-lg w-100">
                            Pay ₹<?php echo number_format($totalAmount * 1.18); ?> with Stripe
                        </button>
                    </form>
                </div>
            </div>
        </div>
        
        <!-- User Details Summary -->
        <div class="col-lg-4">
            <div class="card shadow-md rounded-lg mb-4">
                <div class="card-body p-4">
                    <h4 class="text-primary mb-3">Billing Details</h4>
                    <p><strong>Name:</strong> <?php echo htmlspecialchars($user['first_name'] . ' ' . $user['last_name']); ?></p>
                    <p><strong>Email:</strong> <?php echo htmlspecialchars($user['email']); ?></p>
                    <p><strong>Phone:</strong> <?php echo htmlspecialchars($user['phone']); ?></p>
                </div>
            </div>
            
            <div class="card shadow-md rounded-lg">
                <div class="card-body p-4">
                    <h4 class="text-primary mb-3">Payment Security</h4>
                    <ul class="list-unstyled">
                        <li class="mb-2">✓ 256-bit SSL encryption</li>
                        <li class="mb-2">✓ PCI DSS compliant</li>
                        <li class="mb-2">✓ Secure payment gateway</li>
                        <li class="mb-2">✓ Money-back guarantee</li>
                    </ul>
                </div>
            </div>
        </div>
    </div>
</main>

<!-- Razorpay Script -->
<script src="https://checkout.razorpay.com/v1/checkout.js"></script>

<!-- Stripe Script -->
<script src="https://js.stripe.com/v3/"></script>

<script>
    // Payment method toggle
    document.querySelectorAll('input[name="payment_method"]').forEach(el => {
        el.addEventListener('change', function() {
            document.getElementById('razorpay-form').style.display = this.value === 'razorpay' ? 'block' : 'none';
            document.getElementById('stripe-form').style.display = this.value === 'stripe' ? 'block' : 'none';
        });
    });
    
    // Razorpay Payment
    function initiateRazorpayPayment() {
        const options = {
            key: '<?php echo RAZORPAY_KEY_ID; ?>',
            amount: <?php echo ($totalAmount * 1.18 * 100); ?>, // Amount in paise
            currency: 'INR',
            name: 'TravelVerse',
            description: 'Tour Booking - <?php echo htmlspecialchars($bookingData['tour_name']); ?>',
            order_id: '', // Will be generated by backend
            handler: function(response) {
                document.getElementById('razorpay-form').submit();
            },
            prefill: {
                name: '<?php echo htmlspecialchars($user['first_name'] . ' ' . $user['last_name']); ?>',
                email: '<?php echo htmlspecialchars($user['email']); ?>',
                contact: '<?php echo htmlspecialchars($user['phone']); ?>'
            },
            theme: {
                color: '#1a237e'
            }
        };
        
        const rzp = new Razorpay(options);
        rzp.open();
    }
    
    // Stripe Payment
    const stripe = Stripe('<?php echo STRIPE_PUBLIC_KEY; ?>');
    const elements = stripe.elements();
    const cardElement = elements.create('card');
    
    if (document.getElementById('card-element')) {
        cardElement.mount('#card-element');
    }
</script>

<?php include '../includes/footer.php'; ?>
