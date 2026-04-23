<?php
require_once __DIR__ . '/../functions.php';

header('Content-Type: application/json');
header('Access-Control-Allow-Origin: *');
header('Access-Control-Allow-Methods: GET');
header('Access-Control-Allow-Headers: Content-Type');

try {
    $pdo = get_db_connection();

    // Get all places for autocomplete, limited to Indian destinations
    $stmt = $pdo->prepare('SELECT id, name, location FROM places WHERE location LIKE ? ORDER BY name LIMIT 50');
    $stmt->execute(['%India%']);
    $destinations = $stmt->fetchAll(PDO::FETCH_ASSOC);

    // Format for autocomplete (name + location)
    $formatted = array_map(function($dest) {
        return [
            'id' => $dest['id'],
            'name' => $dest['name'],
            'location' => $dest['location'],
            'display' => $dest['name'] . ', ' . $dest['location']
        ];
    }, $destinations);

    echo json_encode([
        'success' => true,
        'destinations' => $formatted
    ]);

} catch (Exception $e) {
    http_response_code(500);
    echo json_encode([
        'success' => false,
        'error' => 'Failed to fetch destinations'
    ]);
}
?>
