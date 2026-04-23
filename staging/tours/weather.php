<?php
require_once 'config/weather-config.php';
include 'includes/header.php';

// Get weather for a tour/place
$tour_id = $_GET['tour_id'] ?? 1;
$location_city = $_GET['city'] ?? 'New York';
$lat = $_GET['lat'] ?? 40.7128;
$lng = $_GET['lng'] ?? -74.0060;

// Fetch current weather
$weather = getWeatherByCoordinates($lat, $lng);
$formatted_weather = formatWeatherData($weather);

// Fetch 5-day forecast
$forecast_data = getForecastByCoordinates($lat, $lng);
$forecast = [];
if ($forecast_data && isset($forecast_data['list'])) {
    $currentDate = null;
    foreach ($forecast_data['list'] as $item) {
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
    $forecast = array_slice($forecast, 0, 5);
}
?>

<div class="container mt-4">
    <div class="row">
        <div class="col-12">
            <h1 class="mb-4">Weather Information</h1>
        </div>
    </div>

    <!-- Current Weather -->
    <div class="row mb-4">
        <div class="col-lg-6 mb-3">
            <div class="card weather-card" style="height: 100%; background: linear-gradient(135deg, #667eea 0%, #764ba2 100%); color: white; border: none;">
                <div class="card-body">
                    <h3 class="card-title mb-3">
                        <?php echo $formatted_weather ? $formatted_weather['city'] . ', ' . $formatted_weather['country'] : $location_city; ?>
                    </h3>
                    
                    <?php if ($formatted_weather): ?>
                        <div style="display: flex; justify-content: space-between; align-items: center; margin-bottom: 20px;">
                            <div>
                                <h2 style="font-size: 48px; margin: 0;"><?php echo $formatted_weather['temperature']; ?>°C</h2>
                                <p style="margin: 5px 0; font-size: 18px;"><?php echo $formatted_weather['description']; ?></p>
                                <p style="margin: 5px 0; opacity: 0.9;">Feels like <?php echo $formatted_weather['feels_like']; ?>°C</p>
                            </div>
                            <img src="<?php echo getWeatherIconUrl($formatted_weather['icon']); ?>" style="width: 100px; height: 100px;">
                        </div>
                        
                        <div class="row">
                            <div class="col-6 mb-3">
                                <p style="margin: 0; opacity: 0.9; font-size: 14px;">Humidity</p>
                                <p style="margin: 0; font-size: 20px; font-weight: bold;"><?php echo $formatted_weather['humidity']; ?>%</p>
                            </div>
                            <div class="col-6 mb-3">
                                <p style="margin: 0; opacity: 0.9; font-size: 14px;">Wind Speed</p>
                                <p style="margin: 0; font-size: 20px; font-weight: bold;"><?php echo $formatted_weather['wind_speed']; ?> m/s</p>
                            </div>
                            <div class="col-6 mb-3">
                                <p style="margin: 0; opacity: 0.9; font-size: 14px;">Pressure</p>
                                <p style="margin: 0; font-size: 20px; font-weight: bold;"><?php echo $formatted_weather['pressure']; ?> mb</p>
                            </div>
                            <div class="col-6 mb-3">
                                <p style="margin: 0; opacity: 0.9; font-size: 14px;">Cloudiness</p>
                                <p style="margin: 0; font-size: 20px; font-weight: bold;"><?php echo $formatted_weather['clouds']; ?>%</p>
                            </div>
                        </div>
                        
                        <div style="margin-top: 15px; padding-top: 15px; border-top: 1px solid rgba(255,255,255,0.2);">
                            <p style="margin: 0; font-size: 14px;">
                                High: <strong><?php echo $formatted_weather['max_temp']; ?>°C</strong> | 
                                Low: <strong><?php echo $formatted_weather['min_temp']; ?>°C</strong>
                            </p>
                        </div>
                    <?php else: ?>
                        <div class="alert alert-warning">Weather data unavailable</div>
                    <?php endif; ?>
                </div>
            </div>
        </div>

        <!-- Weather Tips -->
        <div class="col-lg-6 mb-3">
            <div class="card" style="height: 100%;">
                <div class="card-header bg-info text-white">
                    <h5 class="mb-0">Travel Tips</h5>
                </div>
                <div class="card-body">
                    <?php if ($formatted_weather): ?>
                        <ul class="list-unstyled">
                            <?php
                            $tips = [];
                            
                            if ($formatted_weather['temperature'] > 30) {
                                $tips[] = '☀️ Very hot weather - Use sunscreen and stay hydrated';
                            } elseif ($formatted_weather['temperature'] > 25) {
                                $tips[] = '☀️ Warm weather - Wear light clothing and sun protection';
                            } elseif ($formatted_weather['temperature'] < 10) {
                                $tips[] = '❄️ Cold weather - Wear warm clothes and layers';
                            }
                            
                            if ($formatted_weather['humidity'] > 70) {
                                $tips[] = '💧 High humidity - Stay hydrated and take breaks';
                            }
                            
                            if ($formatted_weather['wind_speed'] > 5) {
                                $tips[] = '💨 Strong winds - Secure loose items and be careful';
                            }
                            
                            if ($formatted_weather['main'] === 'Rain') {
                                $tips[] = '🌧️ Rainy weather - Bring umbrella and waterproof bag';
                            }
                            
                            if ($formatted_weather['clouds'] > 80) {
                                $tips[] = '☁️ Cloudy weather - Good for outdoor activities';
                            }
                            
                            if (empty($tips)) {
                                $tips[] = '😊 Beautiful weather - Perfect for your tour!';
                            }
                            
                            foreach ($tips as $tip):
                            ?>
                                <li class="mb-2" style="font-size: 15px; line-height: 1.6;">
                                    <?php echo $tip; ?>
                                </li>
                            <?php endforeach; ?>
                        </ul>
                    <?php else: ?>
                        <p class="text-muted">Weather data unavailable for tips</p>
                    <?php endif; ?>
                </div>
            </div>
        </div>
    </div>

    <!-- 5-Day Forecast -->
    <?php if (!empty($forecast)): ?>
    <div class="row">
        <div class="col-12">
            <div class="card">
                <div class="card-header bg-primary text-white">
                    <h5 class="mb-0">5-Day Forecast</h5>
                </div>
                <div class="card-body">
                    <div class="row">
                        <?php foreach ($forecast as $day): ?>
                            <div class="col-md-2 col-sm-4 col-6 mb-3 text-center">
                                <div class="card" style="height: 100%;">
                                    <div class="card-body">
                                        <p class="mb-1 fw-bold"><?php echo date('M d', strtotime($day['date'])); ?></p>
                                        <p class="mb-2" style="font-size: 12px; color: #666;"><?php echo $day['day']; ?></p>
                                        <img src="<?php echo getWeatherIconUrl($day['icon']); ?>" style="width: 50px; height: 50px; margin: 0 auto;">
                                        <p class="mt-2 mb-2" style="font-size: 14px; font-weight: bold;">
                                            <?php echo $day['temperature']; ?>°C
                                        </p>
                                        <p class="mb-1" style="font-size: 11px; color: #666;">
                                            <?php echo $day['description']; ?>
                                        </p>
                                        <p style="font-size: 11px; color: #666;">
                                            💧 <?php echo $day['humidity']; ?>% | 💨 <?php echo $day['wind_speed']; ?> m/s
                                        </p>
                                    </div>
                                </div>
                            </div>
                        <?php endforeach; ?>
                    </div>
                </div>
            </div>
        </div>
    </div>
    <?php endif; ?>

    <!-- Tour Information -->
    <div class="row mt-4 mb-4">
        <div class="col-12">
            <div class="card">
                <div class="card-header bg-success text-white">
                    <h5 class="mb-0">About This Location</h5>
                </div>
                <div class="card-body">
                    <p>This is location with coordinates: <strong><?php echo $lat; ?>, <?php echo $lng; ?></strong></p>
                    <p>Current weather conditions are displayed above to help you plan your visit.</p>
                    <p class="mb-0">Check the 5-day forecast to plan your activities better!</p>
                </div>
            </div>
        </div>
    </div>
</div>

<style>
.weather-card {
    transition: transform 0.3s ease;
}
.weather-card:hover {
    transform: translateY(-5px);
}
</style>

<?php include 'includes/footer.php'; ?>
