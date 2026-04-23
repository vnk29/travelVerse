<?php
/**
 * Quick Migration Runner for Payment Approval Fields
 * Run this file in your browser: http://localhost/tourism/run_payment_migration.php
 */

require_once __DIR__ . '/config.php';

?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Payment Migration - TravelVerse</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <style>
        body { padding: 2rem; background: #f5f7fa; }
        .migration-card { max-width: 800px; margin: 0 auto; }
    </style>
</head>
<body>
    <div class="container">
        <div class="card migration-card shadow">
            <div class="card-header bg-primary text-white">
                <h4 class="mb-0"><i class="bi bi-database"></i> Payment Approval Migration</h4>
            </div>
            <div class="card-body">
                <?php
                if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['run_migration'])) {
                    try {
                        $pdo = get_db_connection();
                        $errors = [];
                        $success = [];
                        
                        echo '<div class="alert alert-info">Running migration...</div>';
                        
                        // Step 1: Update payment_status enum
                        try {
                            $pdo->exec("ALTER TABLE bookings MODIFY COLUMN payment_status ENUM('unpaid', 'pending', 'paid', 'refunded') DEFAULT 'unpaid'");
                            $success[] = "Updated payment_status enum";
                        } catch (PDOException $e) {
                            if (strpos($e->getMessage(), 'Duplicate') === false) {
                                $errors[] = "payment_status: " . $e->getMessage();
                            } else {
                                $success[] = "payment_status enum already updated";
                            }
                        }
                        
                        // Step 2: Add transaction_id
                        try {
                            $pdo->exec("ALTER TABLE bookings ADD COLUMN transaction_id VARCHAR(100) DEFAULT NULL COMMENT 'Transaction ID/Reference Number from payment'");
                            $success[] = "Added transaction_id column";
                        } catch (PDOException $e) {
                            if (strpos($e->getMessage(), 'Duplicate column') !== false) {
                                $success[] = "transaction_id column already exists";
                            } else {
                                $errors[] = "transaction_id: " . $e->getMessage();
                            }
                        }
                        
                        // Step 3: Add transaction_screenshot
                        try {
                            $pdo->exec("ALTER TABLE bookings ADD COLUMN transaction_screenshot VARCHAR(500) DEFAULT NULL COMMENT 'Path to uploaded payment screenshot'");
                            $success[] = "Added transaction_screenshot column";
                        } catch (PDOException $e) {
                            if (strpos($e->getMessage(), 'Duplicate column') !== false) {
                                $success[] = "transaction_screenshot column already exists";
                            } else {
                                $errors[] = "transaction_screenshot: " . $e->getMessage();
                            }
                        }
                        
                        // Step 4: Add payment_submitted_at
                        try {
                            $pdo->exec("ALTER TABLE bookings ADD COLUMN payment_submitted_at DATETIME DEFAULT NULL COMMENT 'When user submitted payment details'");
                            $success[] = "Added payment_submitted_at column";
                        } catch (PDOException $e) {
                            if (strpos($e->getMessage(), 'Duplicate column') !== false) {
                                $success[] = "payment_submitted_at column already exists";
                            } else {
                                $errors[] = "payment_submitted_at: " . $e->getMessage();
                            }
                        }
                        
                        // Step 5: Add payment_notes
                        try {
                            $pdo->exec("ALTER TABLE bookings ADD COLUMN payment_notes TEXT DEFAULT NULL COMMENT 'Additional notes from user about payment'");
                            $success[] = "Added payment_notes column";
                        } catch (PDOException $e) {
                            if (strpos($e->getMessage(), 'Duplicate column') !== false) {
                                $success[] = "payment_notes column already exists";
                            } else {
                                $errors[] = "payment_notes: " . $e->getMessage();
                            }
                        }
                        
                        // Display results
                        if (!empty($success)) {
                            echo '<div class="alert alert-success"><strong>Success:</strong><ul class="mb-0">';
                            foreach ($success as $msg) {
                                echo '<li>' . htmlspecialchars($msg) . '</li>';
                            }
                            echo '</ul></div>';
                        }
                        
                        if (!empty($errors)) {
                            echo '<div class="alert alert-danger"><strong>Errors:</strong><ul class="mb-0">';
                            foreach ($errors as $msg) {
                                echo '<li>' . htmlspecialchars($msg) . '</li>';
                            }
                            echo '</ul></div>';
                        }
                        
                        if (empty($errors)) {
                            echo '<div class="alert alert-success mt-3"><strong>✓ Migration completed successfully!</strong><br>You can now use the payment submission feature.</div>';
                            echo '<a href="checkout.php" class="btn btn-primary">Go to Checkout Page</a>';
                        }
                        
                    } catch (Exception $e) {
                        echo '<div class="alert alert-danger">Error: ' . htmlspecialchars($e->getMessage()) . '</div>';
                    }
                } else {
                    ?>
                    <p>This migration will add the following columns to the <code>bookings</code> table:</p>
                    <ul>
                        <li><code>transaction_id</code> - Transaction ID/Reference Number</li>
                        <li><code>transaction_screenshot</code> - Path to payment screenshot</li>
                        <li><code>payment_submitted_at</code> - Submission timestamp</li>
                        <li><code>payment_notes</code> - Additional notes</li>
                    </ul>
                    <p>It will also update the <code>payment_status</code> enum to include 'pending'.</p>
                    
                    <form method="POST">
                        <button type="submit" name="run_migration" class="btn btn-primary btn-lg">
                            <i class="bi bi-play-circle"></i> Run Migration
                        </button>
                    </form>
                    <?php
                }
                ?>
            </div>
        </div>
    </div>
</body>
</html>





