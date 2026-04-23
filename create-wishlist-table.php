<?php
/**
 * Standalone Migration Script - Create Wishlist Table
 * Run this file once to create the wishlist table in your database
 * 
 * Access via browser: http://localhost/tourism/create-wishlist-table.php
 * Or via command line: php create-wishlist-table.php
 */

require_once __DIR__ . '/config.php';

// Simple security check - remove this file after running
$run_key = $_GET['run'] ?? '';
if ($run_key !== 'create' && php_sapi_name() !== 'cli') {
    die('
    <!DOCTYPE html>
    <html>
    <head>
        <title>Wishlist Migration</title>
        <style>
            body { font-family: Arial, sans-serif; max-width: 600px; margin: 50px auto; padding: 20px; }
            .warning { background: #fff3cd; border: 1px solid #ffc107; padding: 15px; border-radius: 5px; margin: 20px 0; }
            .success { background: #d4edda; border: 1px solid #28a745; padding: 15px; border-radius: 5px; margin: 20px 0; }
            .error { background: #f8d7da; border: 1px solid #dc3545; padding: 15px; border-radius: 5px; margin: 20px 0; }
            .btn { display: inline-block; padding: 10px 20px; background: #007bff; color: white; text-decoration: none; border-radius: 5px; margin: 10px 5px; }
            .btn:hover { background: #0056b3; }
        </style>
    </head>
    <body>
        <h1>Wishlist Table Migration</h1>
        <div class="warning">
            <strong>⚠️ Security Notice:</strong> This script should only be run once. Delete this file after running the migration.
        </div>
        <p>Click the button below to create the wishlist table:</p>
        <a href="?run=create" class="btn">Create Wishlist Table</a>
        <p style="margin-top: 30px; color: #666;">
            <small>Or run via command line: <code>php create-wishlist-table.php</code></small>
        </p>
    </body>
    </html>
    ');
}

echo "=== Wishlist Table Migration ===\n\n";

try {
    $pdo = get_db_connection();
    
    // Check if wishlist table exists
    $stmt = $pdo->query("SHOW TABLES LIKE 'wishlist'");
    if ($stmt->rowCount() > 0) {
        echo "✓ Wishlist table already exists.\n";
        echo "\nMigration not needed. Your database is ready!\n";
        exit(0);
    }
    
    echo "Creating wishlist table...\n";
    
    // Create wishlist table
    $pdo->exec("CREATE TABLE wishlist (
        id INT AUTO_INCREMENT PRIMARY KEY,
        user_id INT NOT NULL,
        destination_type ENUM('tour', 'place') NOT NULL,
        destination_id INT NOT NULL,
        created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
        UNIQUE KEY unique_wishlist (user_id, destination_type, destination_id),
        FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE,
        INDEX idx_user_id (user_id),
        INDEX idx_destination (destination_type, destination_id)
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci");
    
    echo "✓ Wishlist table created successfully!\n\n";
    
    // Verify the table was created
    $stmt = $pdo->query("SHOW TABLES LIKE 'wishlist'");
    if ($stmt->rowCount() > 0) {
        echo "✓ Verification: Table exists and is ready to use.\n\n";
        echo "=== Migration Complete ===\n";
        echo "Your wishlist feature is now ready!\n";
        
        if (php_sapi_name() !== 'cli') {
            echo "\n\n";
            echo '<div class="success">';
            echo '<h2>✓ Success!</h2>';
            echo '<p>The wishlist table has been created successfully.</p>';
            echo '<p><strong>Important:</strong> For security, please delete this file (create-wishlist-table.php) after running the migration.</p>';
            echo '<a href="../user/wishlist.php" class="btn">Go to Wishlist</a>';
            echo '</div>';
        }
    } else {
        throw new Exception("Table creation verification failed");
    }
    
} catch (PDOException $e) {
    $error_msg = $e->getMessage();
    echo "❌ Error: " . $error_msg . "\n\n";
    
    // Check for common errors
    if (strpos($error_msg, 'users') !== false && strpos($error_msg, 'doesn\'t exist') !== false) {
        echo "⚠️  The 'users' table does not exist. Please create it first.\n";
    } elseif (strpos($error_msg, 'Duplicate') !== false) {
        echo "⚠️  The table might already exist. Checking...\n";
    } else {
        echo "Please check your database connection and permissions.\n";
    }
    
    if (php_sapi_name() !== 'cli') {
        echo "\n\n";
        echo '<div class="error">';
        echo '<h2>❌ Error</h2>';
        echo '<p>' . htmlspecialchars($error_msg) . '</p>';
        echo '<p>Please check your database connection in config.php</p>';
        echo '</div>';
    }
    
    exit(1);
} catch (Exception $e) {
    echo "❌ Error: " . $e->getMessage() . "\n";
    exit(1);
}
?>





