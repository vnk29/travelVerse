<?php
require_once __DIR__ . '/../../functions.php';
require_login();

header('Content-Type: application/json');

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    http_response_code(405);
    echo json_encode(['success' => false, 'message' => 'Method not allowed']);
    exit;
}

$data = json_decode(file_get_contents('php://input'), true);
$wishlist_id = $data['wishlist_id'] ?? null;

if (!$wishlist_id) {
    http_response_code(400);
    echo json_encode(['success' => false, 'message' => 'Wishlist ID required']);
    exit;
}

try {
    $pdo = get_db_connection();
    $user_id = $_SESSION['user_id'];
    
    // Verify ownership
    $stmt = $pdo->prepare('SELECT id FROM wishlist WHERE id = ? AND user_id = ?');
    $stmt->execute([$wishlist_id, $user_id]);
    
    if (!$stmt->fetch()) {
        http_response_code(403);
        echo json_encode(['success' => false, 'message' => 'Unauthorized']);
        exit;
    }
    
    // Delete from wishlist
    $stmt = $pdo->prepare('DELETE FROM wishlist WHERE id = ? AND user_id = ?');
    $stmt->execute([$wishlist_id, $user_id]);
    
    echo json_encode(['success' => true, 'message' => 'Removed from wishlist']);
} catch (Exception $e) {
    http_response_code(500);
    echo json_encode(['success' => false, 'message' => 'Error: ' . $e->getMessage()]);
}
?>

