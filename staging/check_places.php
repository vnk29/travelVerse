<?php
require_once 'config.php';
try {
    $pdo = get_db_connection();
    $stmt = $pdo->query('SELECT COUNT(*) as count FROM places');
    $result = $stmt->fetch();
    echo 'Places in database: ' . $result['count'] . PHP_EOL;

    // Show first few places
    $stmt = $pdo->query('SELECT id, name, location FROM places LIMIT 5');
    $places = $stmt->fetchAll();
    echo PHP_EOL . 'Sample places:' . PHP_EOL;
    foreach ($places as $place) {
        echo "- {$place['name']} ({$place['location']})" . PHP_EOL;
    }
} catch (Exception $e) {
    echo 'Error: ' . $e->getMessage() . PHP_EOL;
}
?>
