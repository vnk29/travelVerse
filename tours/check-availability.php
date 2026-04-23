<?php
require_once __DIR__ . '/../functions.php';
header('Content-Type: application/json');

$tour_id = isset($_GET['tour_id']) ? (int)$_GET['tour_id'] : 0;
$start_date = isset($_GET['start_date']) ? $_GET['start_date'] : '';

try {
    $pdo = get_db_connection();
    $stmt = $pdo->prepare('SELECT available_seats FROM tour_dates WHERE tour_id = ? AND start_date = ?');
    $stmt->execute([$tour_id, $start_date]);
    $result = $stmt->fetch();
    
    if ($result) {
        echo json_encode([
            'available' => true,
            'available_seats' => $result['available_seats']
        ]);
    } else {
        echo json_encode([
            'available' => true,
            'available_seats' => 999
        ]);
    }
} catch (Exception $e) {
    echo json_encode([
        'available' => false,
        'error' => $e->getMessage()
    ]);
}
?>
