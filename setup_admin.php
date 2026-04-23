<?php
/**
 * Setup Admin User Script
 * Run this file once to create the admin user with username "admin" and password "admin"
 * Access: http://localhost/tourism/setup_admin.php
 */

require_once __DIR__ . '/config.php';
require_once __DIR__ . '/functions.php';

// Security: Only allow this to run in development/local environment
// Remove or comment out this check if you need to run it in production
if (php_sapi_name() !== 'cli' && $_SERVER['HTTP_HOST'] !== 'localhost' && strpos($_SERVER['HTTP_HOST'], '127.0.0.1') === false) {
    die('This script can only be run on localhost for security reasons.');
}

$message = '';
$error = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['setup'])) {
    try {
        $pdo = get_db_connection();
        
        // Ensure role column exists
        try {
            $pdo->exec("ALTER TABLE users ADD COLUMN role ENUM('user', 'admin') DEFAULT 'user' AFTER password");
        } catch (PDOException $e) {
            // Column might already exist, ignore
        }
        
        // Create index if it doesn't exist
        try {
            $pdo->exec("CREATE INDEX idx_user_role ON users(role)");
        } catch (PDOException $e) {
            // Index might already exist, ignore
        }
        
        // Delete existing admin user if exists
        $stmt = $pdo->prepare("DELETE FROM users WHERE name = 'admin' OR email = 'admin@admin.com'");
        $stmt->execute();
        
        // Create new admin user
        // Password hash for "admin" - using PHP's password_hash
        $hashed_password = password_hash('admin', PASSWORD_DEFAULT);
        
        $stmt = $pdo->prepare("INSERT INTO users (name, email, password, role) VALUES (?, ?, ?, ?)");
        $stmt->execute(['admin', 'admin@admin.com', $hashed_password, 'admin']);
        
        $message = 'Admin user created successfully! Username: admin, Password: admin';
    } catch (Exception $e) {
        $error = 'Error: ' . $e->getMessage();
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Setup Admin User</title>
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css">
    <style>
        body {
            background: #f5f7fa;
            padding: 50px 0;
        }
        .setup-card {
            max-width: 600px;
            margin: 0 auto;
        }
    </style>
</head>
<body>
    <div class="container">
        <div class="setup-card">
            <div class="card">
                <div class="card-header bg-primary text-white">
                    <h4 class="mb-0">Setup Admin User</h4>
                </div>
                <div class="card-body">
                    <?php if ($message): ?>
                        <div class="alert alert-success">
                            <?php echo htmlspecialchars($message); ?>
                            <br><br>
                            <a href="/tourism/admin/index.php" class="btn btn-success">Go to Admin Login</a>
                        </div>
                    <?php endif; ?>
                    
                    <?php if ($error): ?>
                        <div class="alert alert-danger">
                            <?php echo htmlspecialchars($error); ?>
                        </div>
                    <?php endif; ?>
                    
                    <?php if (!$message): ?>
                        <p>This script will create an admin user with the following credentials:</p>
                        <ul>
                            <li><strong>Username:</strong> admin</li>
                            <li><strong>Password:</strong> admin</li>
                            <li><strong>Email:</strong> admin@admin.com</li>
                        </ul>
                        
                        <form method="POST">
                            <input type="hidden" name="setup" value="1">
                            <button type="submit" class="btn btn-primary">Create Admin User</button>
                        </form>
                    <?php endif; ?>
                </div>
            </div>
        </div>
    </div>
</body>
</html>

