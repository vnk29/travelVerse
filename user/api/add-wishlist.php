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
$destination_type = $data['destination_type'] ?? null;
$destination_id = $data['destination_id'] ?? null;

if (!$destination_type || !$destination_id) {
    http_response_code(400);
    echo json_encode(['success' => false, 'message' => 'Destination type and ID required']);
    exit;
}

if (!in_array($destination_type, ['tour', 'place'])) {
    http_response_code(400);
    echo json_encode(['success' => false, 'message' => 'Invalid destination type']);
    exit;
}

try {
    $pdo = get_db_connection();
    $user_id = $_SESSION['user_id'];
    
    // Verify wishlist table exists by attempting a simple query
    try {
        $pdo->query("SELECT 1 FROM wishlist LIMIT 1");
    } catch (PDOException $e) {
        if (strpos($e->getMessage(), "doesn't exist") !== false || 
            strpos($e->getMessage(), "Unknown table") !== false) {
            http_response_code(500);
            echo json_encode(['success' => false, 'message' => 'Wishlist table does not exist. Please run the migration script.']);
            exit;
        }
        throw $e;
    }
    
    // Check if already in wishlist
    $stmt = $pdo->prepare('SELECT id FROM wishlist WHERE user_id = ? AND destination_type = ? AND destination_id = ?');
    $stmt->execute([$user_id, $destination_type, $destination_id]);
    
    if ($stmt->fetch()) {
        echo json_encode(['success' => false, 'message' => 'Already in wishlist']);
        exit;
    }
    
    // Add to wishlist
    $stmt = $pdo->prepare('INSERT INTO wishlist (user_id, destination_type, destination_id, created_at) VALUES (?, ?, ?, NOW())');
    $stmt->execute([$user_id, $destination_type, $destination_id]);
    $wishlist_id = $pdo->lastInsertId();
    
    echo json_encode(['success' => true, 'message' => 'Added to wishlist', 'wishlist_id' => $wishlist_id]);
} catch (Exception $e) {
    http_response_code(500);
    echo json_encode(['success' => false, 'message' => 'Error: ' . $e->getMessage()]);
}
?>

