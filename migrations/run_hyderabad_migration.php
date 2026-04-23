<?php
/**
 * Web-accessible script to run the Hyderabad destinations migration
 * 
 * Access this via: http://localhost/tourism/migrations/run_hyderabad_migration.php
 * 
 * This script will:
 * 1. Add distance_from_hyd column if it doesn't exist
 * 2. Delete all existing places
 * 3. Insert 12 new destinations within 100km of Hyderabad
 */

// Security: Only allow if accessed directly (not via include)
if (basename($_SERVER['PHP_SELF']) !== 'run_hyderabad_migration.php') {
    die('Direct access only');
}

// Set content type for HTML output
header('Content-Type: text/html; charset=utf-8');
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Hyderabad Destinations Migration</title>
    <style>
        body {
            font-family: Arial, sans-serif;
            max-width: 800px;
            margin: 50px auto;
            padding: 20px;
            background: #f5f5f5;
        }
        .container {
            background: white;
            padding: 30px;
            border-radius: 10px;
            box-shadow: 0 2px 10px rgba(0,0,0,0.1);
        }
        h1 {
            color: #333;
            border-bottom: 3px solid #4facfe;
            padding-bottom: 10px;
        }
        .output {
            background: #1e1e1e;
            color: #d4d4d4;
            padding: 20px;
            border-radius: 5px;
            font-family: 'Courier New', monospace;
            font-size: 14px;
            line-height: 1.6;
            margin: 20px 0;
            max-height: 500px;
            overflow-y: auto;
        }
        .success {
            color: #4caf50;
            font-weight: bold;
        }
        .error {
            color: #f44336;
            font-weight: bold;
        }
        .info {
            color: #2196f3;
        }
        .warning {
            color: #ff9800;
        }
        button {
            background: #4facfe;
            color: white;
            border: none;
            padding: 12px 24px;
            font-size: 16px;
            border-radius: 5px;
            cursor: pointer;
            margin-top: 20px;
        }
        button:hover {
            background: #3d8bfe;
        }
        .note {
            background: #fff3cd;
            border-left: 4px solid #ffc107;
            padding: 15px;
            margin: 20px 0;
        }
    </style>
</head>
<body>
    <div class="container">
        <h1>🏛️ Hyderabad Destinations Migration</h1>
        
        <div class="note">
            <strong>⚠️ Important:</strong> This will delete ALL existing destinations and replace them with 12 new destinations within 100km of Hyderabad. Make sure you have a backup if needed.
        </div>
        
        <?php
        if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['run_migration'])) {
            echo '<div class="output">';
            echo '<div class="info">Starting migration...</div><br>';
            
            // Capture output from the migration script
            ob_start();
            try {
                require_once __DIR__ . '/populate_hyderabad_destinations.php';
                $output = ob_get_clean();
                echo nl2br(htmlspecialchars($output));
                echo '<br><div class="success">✅ Migration completed successfully!</div>';
            } catch (Exception $e) {
                ob_end_clean();
                echo '<div class="error">❌ Error: ' . htmlspecialchars($e->getMessage()) . '</div>';
            }
            echo '</div>';
            echo '<a href="../places/search-places.php"><button>View Destinations</button></a>';
        } else {
            ?>
            <p>This migration will:</p>
            <ul>
                <li>Add <code>distance_from_hyd</code> column to the places table (if it doesn't exist)</li>
                <li>Delete all existing destination entries</li>
                <li>Insert 12 new destinations within 100km of Hyderabad</li>
                <li>Calculate and store distances from Hyderabad center (17.3850°N, 78.4867°E)</li>
            </ul>
            
            <form method="POST">
                <button type="submit" name="run_migration" onclick="return confirm('Are you sure you want to delete all existing destinations and add new ones?');">
                    Run Migration
                </button>
            </form>
            <?php
        }
        ?>
    </div>
</body>
</html>
