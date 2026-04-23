<?php
require_once __DIR__ . '/../functions.php';
require_login();

// Only allow admin or run once
if (!isset($_GET['run']) || $_GET['run'] !== 'create') {
    die('Access denied. Add ?run=create to URL to run migration.');
}

try {
    $pdo = get_db_connection();
    
    // Check and create reviews table
    $stmt = $pdo->query("SHOW TABLES LIKE 'reviews'");
    if ($stmt->rowCount() == 0) {
        $pdo->exec("CREATE TABLE reviews (
            id INT AUTO_INCREMENT PRIMARY KEY,
            user_id INT NOT NULL,
            tour_id INT NULL,
            place_id INT NULL,
            rating INT NOT NULL DEFAULT 5,
            comment TEXT,
            created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
            updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
            FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE,
            INDEX idx_user_id (user_id),
            INDEX idx_tour_id (tour_id),
            INDEX idx_place_id (place_id)
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci");
        echo "Created reviews table.<br>";
    } else {
        echo "Reviews table already exists.<br>";
    }
    
    // Check and create wishlist table
    $stmt = $pdo->query("SHOW TABLES LIKE 'wishlist'");
    if ($stmt->rowCount() == 0) {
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
        echo "Created wishlist table.<br>";
    } else {
        echo "Wishlist table already exists.<br>";
    }
    
    // Check and add profile_pic column to users table if it doesn't exist
    $stmt = $pdo->query("SHOW COLUMNS FROM users LIKE 'profile_pic'");
    if ($stmt->rowCount() == 0) {
        $pdo->exec("ALTER TABLE users ADD COLUMN profile_pic VARCHAR(255) NULL AFTER address");
        echo "Added profile_pic column to users table.<br>";
    } else {
        echo "Profile_pic column already exists.<br>";
    }
    
    echo "<br>Migration completed successfully!";
} catch (Exception $e) {
    echo "Error: " . $e->getMessage();
}
?>

