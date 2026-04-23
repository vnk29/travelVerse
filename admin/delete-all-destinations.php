<?php
/**
 * Delete All Destinations
 * 
 * This script deletes ALL destinations from the places table.
 * Use with caution - this action cannot be undone!
 * 
 * Access: http://localhost/tourism/admin/delete-all-destinations.php
 */

require_once __DIR__ . '/../functions.php';
require_admin();

$message = '';
$error = '';
$deleted_count = 0;

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['confirm_delete'])) {
    $confirm_text = $_POST['confirm_text'] ?? '';
    
    if ($confirm_text === 'DELETE ALL') {
        try {
            $pdo = get_db_connection();
            
            // Get count before deletion
            $stmt = $pdo->query("SELECT COUNT(*) FROM places");
            $deleted_count = $stmt->fetchColumn();
            
            // Delete all destinations
            $pdo->exec("DELETE FROM places");
            
            $message = "Successfully deleted {$deleted_count} destination(s) from the database.";
        } catch (Exception $e) {
            $error = 'Error deleting destinations: ' . $e->getMessage();
        }
    } else {
        $error = 'Confirmation text does not match. Please type "DELETE ALL" exactly.';
    }
}

// Get current count
try {
    $pdo = get_db_connection();
    $stmt = $pdo->query("SELECT COUNT(*) FROM places");
    $current_count = $stmt->fetchColumn();
} catch (Exception $e) {
    $current_count = 0;
    $error = $e->getMessage();
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Delete All Destinations - Admin</title>
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.0/font/bootstrap-icons.css">
    <link rel="stylesheet" href="/tourism/css/header-adaptive.css">
    <style>
        body { background: #f5f7fa; }
        .admin-header {
            background: linear-gradient(135deg, #ef4444 0%, #dc2626 100%);
            color: white;
            padding: 2rem 0;
            margin-bottom: 2rem;
        }
        .danger-zone {
            background: white;
            border-radius: 10px;
            padding: 2rem;
            box-shadow: 0 2px 10px rgba(0,0,0,0.1);
            border: 2px solid #ef4444;
        }
        .warning-box {
            background: #fef2f2;
            border-left: 4px solid #ef4444;
            padding: 1rem;
            margin: 1rem 0;
            border-radius: 5px;
        }
    </style>
</head>
<body class="page-admin">
    <?php include __DIR__ . '/../includes/header.php'; ?>

    <div class="admin-header">
        <div class="container">
            <h1><i class="bi bi-exclamation-triangle-fill"></i> Delete All Destinations</h1>
            <p class="mb-0">Danger Zone - This action cannot be undone!</p>
        </div>
    </div>

    <div class="container mb-5">
        <?php if ($message): ?>
            <div class="alert alert-success alert-dismissible fade show">
                <i class="bi bi-check-circle-fill"></i> <?php echo htmlspecialchars($message); ?>
                <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
            </div>
        <?php endif; ?>

        <?php if ($error): ?>
            <div class="alert alert-danger alert-dismissible fade show">
                <i class="bi bi-exclamation-triangle-fill"></i> <?php echo htmlspecialchars($error); ?>
                <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
            </div>
        <?php endif; ?>

        <div class="danger-zone">
            <h3 class="text-danger mb-4">
                <i class="bi bi-exclamation-triangle-fill"></i> Warning: Destructive Action
            </h3>
            
            <div class="warning-box">
                <h5><i class="bi bi-exclamation-circle"></i> This will permanently delete:</h5>
                <ul class="mb-0">
                    <li><strong><?php echo $current_count; ?> destination(s)</strong> from the database</li>
                    <li>All associated data (descriptions, images, coordinates, etc.)</li>
                    <li>This action <strong>CANNOT BE UNDONE</strong></li>
                </ul>
            </div>

            <?php if ($current_count > 0): ?>
                <form method="POST" class="mt-4">
                    <div class="mb-3">
                        <label for="confirm_text" class="form-label">
                            <strong>Type "DELETE ALL" to confirm:</strong>
                        </label>
                        <input 
                            type="text" 
                            class="form-control" 
                            id="confirm_text" 
                            name="confirm_text" 
                            placeholder="DELETE ALL"
                            required
                            autocomplete="off"
                        >
                        <small class="form-text text-muted">
                            You must type exactly "DELETE ALL" (in uppercase) to proceed.
                        </small>
                    </div>
                    
                    <div class="d-flex gap-2">
                        <button type="submit" name="confirm_delete" class="btn btn-danger btn-lg">
                            <i class="bi bi-trash-fill"></i> Delete All Destinations
                        </button>
                        <a href="manage-places.php" class="btn btn-secondary btn-lg">
                            <i class="bi bi-arrow-left"></i> Cancel
                        </a>
                    </div>
                </form>
            <?php else: ?>
                <div class="alert alert-info">
                    <i class="bi bi-info-circle"></i> No destinations found in the database. Nothing to delete.
                </div>
                <a href="manage-places.php" class="btn btn-secondary">
                    <i class="bi bi-arrow-left"></i> Back to Manage Destinations
                </a>
            <?php endif; ?>
        </div>

        <div class="mt-4">
            <a href="manage-places.php" class="btn btn-outline-secondary">
                <i class="bi bi-arrow-left"></i> Back to Manage Destinations
            </a>
        </div>
    </div>

    <?php include __DIR__ . '/../includes/footer.php'; ?>
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>

