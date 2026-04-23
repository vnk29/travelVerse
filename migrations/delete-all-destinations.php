<?php
/**
 * Quick Script: Delete All Destinations
 * 
 * Run this in your browser: http://localhost/tourism/migrations/delete-all-destinations.php
 * 
 * This will delete ALL destinations from the places table.
 */

require_once __DIR__ . '/../config.php';

?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Delete All Destinations</title>
    <style>
        body {
            font-family: Arial, sans-serif;
            max-width: 600px;
            margin: 50px auto;
            padding: 20px;
            background: #f5f5f5;
        }
        .container {
            background: white;
            padding: 30px;
            border-radius: 10px;
            box-shadow: 0 2px 10px rgba(0,0,0,0.1);
            border: 2px solid #ef4444;
        }
        h1 {
            color: #ef4444;
            border-bottom: 3px solid #ef4444;
            padding-bottom: 10px;
        }
        .success { color: #10b981; font-weight: bold; }
        .error { color: #ef4444; font-weight: bold; }
        .warning { 
            background: #fef2f2;
            border-left: 4px solid #ef4444;
            padding: 15px;
            margin: 20px 0;
        }
        .btn {
            display: inline-block;
            padding: 12px 24px;
            background: #ef4444;
            color: white;
            text-decoration: none;
            border-radius: 5px;
            border: none;
            cursor: pointer;
            font-size: 16px;
            margin-top: 20px;
        }
        .btn:hover {
            background: #dc2626;
        }
        .btn-secondary {
            background: #6b7280;
        }
        .btn-secondary:hover {
            background: #4b5563;
        }
        input[type="text"] {
            width: 100%;
            padding: 10px;
            margin: 10px 0;
            border: 2px solid #e5e7eb;
            border-radius: 5px;
            font-size: 16px;
        }
        input[type="text"]:focus {
            border-color: #ef4444;
            outline: none;
        }
    </style>
</head>
<body>
    <div class="container">
        <h1>🗑️ Delete All Destinations</h1>
        
        <?php
        if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['confirm_delete'])) {
            $confirm_text = $_POST['confirm_text'] ?? '';
            
            if ($confirm_text === 'DELETE ALL') {
                try {
                    $pdo = get_db_connection();
                    
                    // Get count before deletion
                    $stmt = $pdo->query("SELECT COUNT(*) FROM places");
                    $count = $stmt->fetchColumn();
                    
                    if ($count > 0) {
                        // Delete all destinations
                        $pdo->exec("DELETE FROM places");
                        
                        echo "<div class='success'>";
                        echo "✅ Successfully deleted <strong>$count destination(s)</strong> from the database!<br>";
                        echo "</div>";
                        echo "<p><a href='../places/search-places.php' class='btn btn-secondary'>View Destinations Page</a></p>";
                    } else {
                        echo "<div class='warning'>";
                        echo "ℹ️ No destinations found in the database. Nothing to delete.";
                        echo "</div>";
                    }
                    
                } catch (Exception $e) {
                    echo "<div class='error'>";
                    echo "❌ Error: " . htmlspecialchars($e->getMessage());
                    echo "</div>";
                }
            } else {
                echo "<div class='error'>";
                echo "❌ Confirmation text does not match. Please type 'DELETE ALL' exactly (in uppercase).";
                echo "</div>";
            }
        } else {
            // Get current count
            try {
                $pdo = get_db_connection();
                $stmt = $pdo->query("SELECT COUNT(*) FROM places");
                $count = $stmt->fetchColumn();
            } catch (Exception $e) {
                $count = 0;
            }
            ?>
            
            <div class="warning">
                <strong>⚠️ WARNING: This action cannot be undone!</strong><br><br>
                This will permanently delete <strong><?php echo $count; ?> destination(s)</strong> from the database.
            </div>
            
            <?php if ($count > 0): ?>
                <form method="POST">
                    <label for="confirm_text">
                        <strong>Type "DELETE ALL" to confirm:</strong>
                    </label>
                    <input 
                        type="text" 
                        id="confirm_text" 
                        name="confirm_text" 
                        placeholder="DELETE ALL"
                        required
                        autocomplete="off"
                    >
                    <br>
                    <button type="submit" name="confirm_delete" class="btn">
                        Delete All Destinations
                    </button>
                </form>
            <?php else: ?>
                <p>No destinations found in the database.</p>
            <?php endif; ?>
            
            <p style="margin-top: 30px;">
                <a href="../places/search-places.php" class="btn btn-secondary">Back to Destinations</a>
            </p>
            <?php
        }
        ?>
    </div>
</body>
</html>

