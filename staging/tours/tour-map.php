<?php
include '../includes/header.php';
include '../config/google-maps-config.php';

// Get tour ID from URL
$tourId = $_GET['tour_id'] ?? null;

// Fetch tour details from database
$tour = null;
if ($tourId) {
    include '../includes/db.php';
    $query = "SELECT * FROM tours WHERE id = ?";
    $stmt = $conn->prepare($query);
    $stmt->bind_param("i", $tourId);
    $stmt->execute();
    $tour = $stmt->get_result()->fetch_assoc();
}
?>

<main class="container my-5">
    <div class="row">
        <div class="col-lg-8">
            <h1 class="mb-4">Tour Map</h1>
            
            <!-- Map Container -->
            <div id="tour-map" style="width: 100%; height: 500px; border-radius: 12px; box-shadow: 0 4px 12px rgba(0,0,0,0.12); margin-bottom: 30px;">
            </div>
            
            <?php if ($tour): ?>
                <div class="card shadow-md rounded-lg mb-4">
                    <div class="card-body p-4">
                        <h3 class="text-primary mb-3"><?php echo htmlspecialchars($tour['name']); ?></h3>
                        <p class="text-muted"><?php echo htmlspecialchars($tour['description']); ?></p>
                        <div class="row">
                            <div class="col-md-6">
                                <p><strong>Duration:</strong> <?php echo $tour['duration']; ?> days</p>
                            </div>
                            <div class="col-md-6">
                                <p><strong>Price:</strong> <?php echo format_currency($tour['price']); ?></p>
                            </div>
                        </div>
                    </div>
                </div>
            <?php endif; ?>
        </div>
        
        <div class="col-lg-4">
            <div class="card shadow-md rounded-lg">
                <div class="card-body p-4">
                    <h4 class="text-primary mb-3">Tourist Places Nearby</h4>
                    <div id="nearby-places" style="max-height: 400px; overflow-y: auto;">
                        <p class="text-muted">Loading nearby places...</p>
                    </div>
                </div>
            </div>
        </div>
    </div>
</main>

<script>
    // Initialize map
    let map;
    
    function initMap() {
        const mapElement = document.getElementById('tour-map');
        
        const defaultCenter = {
            lat: 28.7041,
            lng: 77.1025
        };
        
        map = new google.maps.Map(mapElement, {
            zoom: 8,
            center: defaultCenter,
            mapTypeId: 'roadmap'
        });
        
        // Add marker for tour location (if available)
        <?php if ($tour): ?>
            const tourMarker = new google.maps.Marker({
                position: { lat: <?php echo $tour['latitude'] ?? 28.7041; ?>, lng: <?php echo $tour['longitude'] ?? 77.1025; ?> },
                map: map,
                title: '<?php echo htmlspecialchars($tour['name']); ?>',
                animation: google.maps.Animation.DROP
            });
            
            const infoWindow = new google.maps.InfoWindow({
                content: '<div style="padding: 10px;"><strong><?php echo htmlspecialchars($tour['name']); ?></strong></div>'
            });
            
            tourMarker.addListener('click', function() {
                infoWindow.open(map, tourMarker);
            });
        <?php endif; ?>
        
        // Load nearby places
        loadNearbyPlaces(defaultCenter.lat, defaultCenter.lng);
    }
    
    function loadNearbyPlaces(lat, lng) {
        const placesContainer = document.getElementById('nearby-places');
        
        // This would call your PHP backend to get nearby places using Google Places API
        fetch('../api/nearby-places.php?lat=' + lat + '&lng=' + lng)
            .then(response => response.json())
            .then(data => {
                if (data.success && data.places.length > 0) {
                    let html = '';
                    data.places.slice(0, 10).forEach(place => {
                        html += `
                            <div class="border-bottom pb-3 mb-3">
                                <h6 class="text-dark mb-1">${place.name}</h6>
                                <p class="small text-muted mb-2">${place.vicinity || place.address}</p>
                                <small class="text-warning">⭐ ${place.rating || 'N/A'}</small>
                            </div>
                        `;
                    });
                    placesContainer.innerHTML = html;
                } else {
                    placesContainer.innerHTML = '<p class="text-muted">No nearby places found.</p>';
                }
            })
            .catch(error => {
                console.error('Error:', error);
                placesContainer.innerHTML = '<p class="text-danger">Error loading places.</p>';
            });
    }
    
    // Initialize map when page loads
    window.addEventListener('load', initMap);
</script>

<?php include '../includes/footer.php'; ?>
