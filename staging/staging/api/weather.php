<?php
header('Content-Type: application/json');
require_once '../config/weather-config.php';

$action = $_GET['action'] ?? '';
$response = ['success' => false, 'data' => null];

try {
    if ($action === 'city') {
        $city = $_GET['city'] ?? '';
        
        if (empty($city)) {
            $response['error'] = 'City name required';
            echo json_encode($response);
            exit;
        }
        
        $weather = getWeatherByCity($city);
        $formatted = formatWeatherData($weather);
        
        $response['success'] = true;
        $response['data'] = $formatted;
        
    } elseif ($action === 'coordinates') {
        $lat = $_GET['lat'] ?? '';
        $lng = $_GET['lng'] ?? '';
        
        if (empty($lat) || empty($lng)) {
            $response['error'] = 'Latitude and longitude required';
            echo json_encode($response);
            exit;
        }
        
        $weather = getWeatherByCoordinates($lat, $lng);
        $formatted = formatWeatherData($weather);
        
        $response['success'] = true;
        $response['data'] = $formatted;
        
    } elseif ($action === 'forecast') {
        $lat = $_GET['lat'] ?? '';
        $lng = $_GET['lng'] ?? '';
        
        if (empty($lat) || empty($lng)) {
            $response['error'] = 'Latitude and longitude required';
            echo json_encode($response);
            exit;
        }
        
        $forecastData = getForecastByCoordinates($lat, $lng);
        
        if ($forecastData && isset($forecastData['list'])) {
            $forecast = [];
            $currentDate = null;
            
            foreach ($forecastData['list'] as $item) {
                $date = date('Y-m-d', $item['dt']);
                
                if ($currentDate !== $date) {
                    $currentDate = $date;
                    $forecast[] = [
                        'date' => $date,
                        'day' => date('l', $item['dt']),
                        'temperature' => round($item['main']['temp']),
                        'description' => ucfirst($item['weather'][0]['description']),
                        'icon' => $item['weather'][0]['icon'],
                        'humidity' => $item['main']['humidity'],
                        'wind_speed' => round($item['wind']['speed'], 1)
                    ];
                }
            }
            
            $response['success'] = true;
            $response['data'] = array_slice($forecast, 0, 5); // 5 days
        } else {
            $response['error'] = 'Forecast data not available';
        }
        
    } else {
        $response['error'] = 'Invalid action. Use: city, coordinates, or forecast';
    }
    
} catch (Exception $e) {
    $response['error'] = $e->getMessage();
}

echo json_encode($response);
?>
