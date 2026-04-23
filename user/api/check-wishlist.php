<?php
require_once __DIR__ . '/../../functions.php';
require_login();

header('Content-Type: application/json');

$type = $_GET['type'] ?? null;

try {
    $pdo = get_db_connection();
    $user_id = $_SESSION['user_id'];
    
    // Verify wishlist table exists - if not, return empty array
    try {
        $pdo->query("SELECT 1 FROM wishlist LIMIT 1");
    } catch (PDOException $e) {
        if (strpos($e->getMessage(), "doesn't exist") !== false || 
            strpos($e->getMessage(), "Unknown table") !== false) {
            echo json_encode(['success' => true, 'items' => []]);
            exit;
        }
        throw $e;
    }
    
    $sql = 'SELECT id, destination_type, destination_id FROM wishlist WHERE user_id = ?';
    $params = [$user_id];
    
    if ($type) {
        $sql .= ' AND destination_type = ?';
        $params[] = $type;
    }
    
    $stmt = $pdo->prepare($sql);
    $stmt->execute($params);
    $items = $stmt->fetchAll(PDO::FETCH_ASSOC);
    
    echo json_encode(['success' => true, 'items' => $items]);
} catch (Exception $e) {
    http_response_code(500);
    echo json_encode(['success' => false, 'message' => 'Error: ' . $e->getMessage()]);
}
?>

