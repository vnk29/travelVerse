<?php
include '../config/google-maps-config.php';

header('Content-Type: application/json');

$lat = $_GET['lat'] ?? 28.7041;
$lng = $_GET['lng'] ?? 77.1025;

try {
    $places = searchNearbyPlaces($lat, $lng, 'tourist_attraction', 5000);
    
    echo json_encode([
        'success' => true,
        'places' => array_map(function($place) {
            return [
                'name' => $place['name'] ?? '',
                'address' => $place['vicinity'] ?? '',
                'rating' => $place['rating'] ?? null,
                'lat' => $place['geometry']['location']['lat'] ?? null,
                'lng' => $place['geometry']['location']['lng'] ?? null,
                'place_id' => $place['place_id'] ?? null
            ];
        }, $places)
    ]);
} catch (Exception $e) {
    echo json_encode([
        'success' => false,
        'error' => $e->getMessage()
    ]);
}
?>
