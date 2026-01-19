<?php
session_start();
require_once 'db_conn.php';
require_login();

$user_id   = (int) $_SESSION['user_id'];
$user_type = $_SESSION['user_type'];

// Fetch verified properties with coordinates for map
$properties_query = "
    SELECT p.*, 
           (SELECT MIN(base_price_per_hour) 
            FROM room_types rt 
            WHERE rt.property_id = p.id) AS min_price,
           p.latitude, p.longitude
    FROM properties p
    WHERE p.is_verified = 1
    ORDER BY p.id DESC
    LIMIT 20
";
$properties_result = mysqli_query($conn, $properties_query);

$hotels_json = [];
if ($properties_result) {
    while ($prop = mysqli_fetch_assoc($properties_result)) {
        $hotels_json[] = [
            'id' => $prop['id'],
            'name' => $prop['name'],
            'lat' => $prop['latitude'] ?? (23.8103 + (rand(-100, 100) / 1000)),
            'lng' => $prop['longitude'] ?? (90.4125 + (rand(-100, 100) / 1000)),
            'type' => $prop['property_type'],
            'price' => $prop['min_price'] ?? 10,
            'address' => $prop['address'],
            'rating' => 4.5
        ];
    }
}

// If no properties, use sample data
if (empty($hotels_json)) {
    $hotels_json = [
        ['id' => 1, 'name' => 'Airport Rest Inn', 'lat' => 23.8103, 'lng' => 90.4125, 'type' => 'Airport Stay', 'price' => 15, 'address' => 'Hazrat Shahjalal Airport Area', 'rating' => 4.5],
        ['id' => 2, 'name' => 'Hospital Comfort Lodge', 'lat' => 23.7465, 'lng' => 90.3763, 'type' => 'Medical Stay', 'price' => 12, 'address' => 'National Hospital Zone', 'rating' => 4.7],
        ['id' => 3, 'name' => 'Transit Hub Hotel', 'lat' => 23.8059, 'lng' => 90.3688, 'type' => 'Transit Hub', 'price' => 10, 'address' => 'Mohakhali Bus Terminal', 'rating' => 4.3],
    ];
}

// stats for current user
$stats = [
    'total_bookings'   => 0,
    'active_bookings'  => 0,
    'completed_stays'  => 0,
    'total_spent'      => 0.00,
];

// customer stats
if ($user_type === 'customer') {
    $q1 = mysqli_query($conn,
        "SELECT COUNT(*) AS c FROM bookings WHERE user_id = $user_id"
    );
    $stats['total_bookings'] = (int) mysqli_fetch_assoc($q1)['c'];

    $q2 = mysqli_query($conn,
        "SELECT COUNT(*) AS c FROM bookings 
         WHERE user_id = $user_id 
           AND booking_status IN ('confirmed','active')"
    );
    $stats['active_bookings'] = (int) mysqli_fetch_assoc($q2)['c'];

    $q3 = mysqli_query($conn,
        "SELECT COUNT(*) AS c FROM bookings 
         WHERE user_id = $user_id 
           AND booking_status = 'completed'"
    );
    $stats['completed_stays'] = (int) mysqli_fetch_assoc($q3)['c'];

    $q4 = mysqli_query($conn,
        "SELECT COALESCE(SUM(total_price),0) AS s 
         FROM bookings WHERE user_id = $user_id"
    );
    $stats['total_spent'] = (float) mysqli_fetch_assoc($q4)['s'];
}

// fetch recent bookings for the user
$bookings_sql = "
    SELECT b.*, r.room_number,
           rt.name AS room_type,
           p.name  AS property_name
    FROM bookings b
    LEFT JOIN rooms r       ON b.room_id = r.id
    LEFT JOIN room_types rt ON r.room_type_id = rt.id
    LEFT JOIN properties p  ON rt.property_id = p.id
    WHERE b.user_id = $user_id
    ORDER BY b.created_at DESC
    LIMIT 5
";
$bookings = mysqli_query($conn, $bookings_sql);

// recommended properties (simple: latest verified)
$props_sql = "
    SELECT p.*, 
           (SELECT MIN(base_price_per_hour) 
            FROM room_types rt 
            WHERE rt.property_id = p.id) AS min_price
    FROM properties p
    WHERE p.is_verified = 1
    ORDER BY p.id DESC
    LIMIT 6
";
$properties = mysqli_query($conn, $props_sql);

include 'includes/header.php';
include 'includes/navbar.php';
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <link rel="stylesheet" href="https://unpkg.com/leaflet@1.9.4/dist/leaflet.css" />
    <style>
        .map-section {
            margin: 40px 0;
            background: white;
            padding: 30px;
            border-radius: 10px;
            box-shadow: 0 2px 10px rgba(0,0,0,0.1);
        }

        .map-section h2 {
            margin-bottom: 20px;
            color: #2c3e50;
        }

        .map-wrapper {
            display: grid;
            grid-template-columns: 1fr 300px;
            gap: 20px;
            height: 500px;
        }

        #map {
            border-radius: 8px;
            box-shadow: 0 2px 8px rgba(0,0,0,0.1);
        }

        .hotels-list {
            border: 1px solid #e0e0e0;
            border-radius: 8px;
            overflow-y: auto;
            padding: 15px;
            background: #f9f9f9;
        }

        .hotels-list h3 {
            margin-top: 0;
            font-size: 0.95rem;
            color: #333;
        }

        .hotel-card {
            background: white;
            padding: 12px;
            margin-bottom: 10px;
            border-radius: 6px;
            cursor: pointer;
            transition: all 0.3s;
            border-left: 3px solid #ff6b35;
        }

        .hotel-card:hover {
            box-shadow: 0 2px 8px rgba(255, 107, 53, 0.3);
            transform: translateX(5px);
        }

        .hotel-card h4 {
            margin: 0 0 5px 0;
            font-size: 0.9rem;
            color: #2c3e50;
        }

        .hotel-type {
            display: inline-block;
            font-size: 0.75rem;
            background: #ff6b35;
            color: white;
            padding: 2px 6px;
            border-radius: 3px;
            margin-bottom: 5px;
        }

        .hotel-info {
            display: flex;
            justify-content: space-between;
            font-size: 0.85rem;
            margin: 8px 0;
        }

        .hotel-price {
            color: #ff6b35;
            font-weight: 600;
        }

        .hotel-distance {
            color: #666;
        }

        .book-btn {
            width: 100%;
            padding: 6px;
            background: #ff6b35;
            color: white;
            border: none;
            border-radius: 4px;
            cursor: pointer;
            font-size: 0.85rem;
            font-weight: 600;
            transition: background 0.3s;
        }

        .book-btn:hover {
            background: #e55a24;
        }

        .location-btn {
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            color: white;
            padding: 10px 20px;
            border: none;
            border-radius: 6px;
            cursor: pointer;
            font-weight: 600;
            margin-bottom: 20px;
            transition: all 0.3s;
        }

        .location-btn:hover {
            transform: translateY(-2px);
            box-shadow: 0 5px 15px rgba(102, 126, 234, 0.4);
        }

        .location-btn:disabled {
            opacity: 0.7;
            cursor: not-allowed;
        }

        @media (max-width: 768px) {
            .map-wrapper {
                grid-template-columns: 1fr;
                height: 400px;
            }

            .hotels-list {
                max-height: 200px;
            }
        }
    </style>
</head>
<body>
<main class="page">
    <section class="hero">
        <div class="hero-text">
            <h1>Find your perfect rest spot</h1>
            <p>Book sleep pods, lounges, and rooms by the hour near your location.</p>
             <a href="/Rentify/properties/list.php" class="btn-primary">Browse nearby spaces</a>        </div>
    </section>

    <!-- Map Based Hotel Booking Section -->
    <section class="map-section">
        <h2>🗺️ Find Hotels Near You</h2>
        <button id="getLocationBtn" class="location-btn">
            <i class="fas fa-location-crosshairs"></i> Show Nearby Hotels
        </button>

        <div class="map-wrapper">
            <div id="map"></div>
            <div class="hotels-list">
                <h3>Nearby Hotels (<span id="hotelCount">0</span>)</h3>
                <div id="hotelsList"></div>
            </div>
        </div>
    </section>

    <section class="dashboard">
        <h2>Your overview</h2>
        <div class="stats-grid">
            <div class="stat-card">
                <span class="stat-label">Total bookings</span>
                <span class="stat-value"><?php echo $stats['total_bookings']; ?></span>
            </div>
            <div class="stat-card">
                <span class="stat-label">Active bookings</span>
                <span class="stat-value"><?php echo $stats['active_bookings']; ?></span>
            </div>
            <div class="stat-card">
                <span class="stat-label">Completed stays</span>
                <span class="stat-value"><?php echo $stats['completed_stays']; ?></span>
            </div>
            <div class="stat-card">
                <span class="stat-label">Total spent</span>
                <span class="stat-value">
                    ৳<?php echo number_format($stats['total_spent'], 2); ?>
                </span>
            </div>
        </div>
    </section>

    <section class="section">
        <h2>Upcoming & recent bookings</h2>
        <?php if ($bookings && mysqli_num_rows($bookings) > 0): ?>
            <table class="table">
                <thead>
                    <tr>
                        <th>Property</th>
                        <th>Room</th>
                        <th>Check‑in</th>
                        <th>Check‑out</th>
                        <th>Status</th>
                        <th>Total price</th>
                    </tr>
                </thead>
                <tbody>
                <?php while ($b = mysqli_fetch_assoc($bookings)): ?>
                    <tr>
                        <td><?php echo htmlspecialchars($b['property_name'] ?? 'Unknown'); ?></td>
                        <td><?php echo htmlspecialchars($b['room_number'] ?? 'N/A'); ?></td>
                        <td><?php echo htmlspecialchars($b['check_in_time']); ?></td>
                        <td><?php echo htmlspecialchars($b['check_out_time']); ?></td>
                        <td><?php echo htmlspecialchars($b['booking_status']); ?></td>
                        <td>৳<?php echo number_format($b['total_price'], 2); ?></td>
                    </tr>
                <?php endwhile; ?>
                </tbody>
            </table>
        <?php else: ?>
<p>You have no bookings yet. <a href="/Rentify/properties/list.php">Start exploring spaces.</a></p>        <?php endif; ?>
    </section>

    <section class="section">
        <h2>Recommended spaces</h2>
        <div class="cards-grid">
            <?php if ($properties && mysqli_num_rows($properties) > 0): ?>
                <?php while ($p = mysqli_fetch_assoc($properties)): ?>
                    <article class="card">
                        <h3><?php echo htmlspecialchars($p['name']); ?></h3>
                        <p class="card-type"><?php echo htmlspecialchars($p['property_type']); ?></p>
                        <p class="card-address"><?php echo htmlspecialchars($p['address']); ?></p>
                        <?php if ($p['min_price'] !== null): ?>
                            <p class="card-price">
                                From ৳<?php echo number_format($p['min_price'], 2); ?> / hour
                            </p>
                        <?php endif; ?>
<a href="/Rentify/properties/view.php?id=<?php echo (int) $p['id']; ?>"                           class="btn-secondary">View details</a>
                    </article>
                <?php endwhile; ?>
            <?php else: ?>
                <p>No verified properties yet.</p>
            <?php endif; ?>
        </div>
    </section>
</main>
<?php include 'includes/footer.php'; ?>

<script src="https://unpkg.com/leaflet@1.9.4/dist/leaflet.js"></script>
<script>
    // Hotels data from PHP
    const hotelsData = <?php echo json_encode($hotels_json); ?>;
    
    let map;
    let userMarker;
    let hotelMarkers = [];

    function initMap() {
        map = L.map('map').setView([23.8103, 90.4125], 12);
        
        L.tileLayer('https://{s}.tile.openstreetmap.org/{z}/{x}/{y}.png', {
            attribution: '© OpenStreetMap contributors',
            maxZoom: 19
        }).addTo(map);
    }

    function calculateDistance(lat1, lon1, lat2, lon2) {
        const R = 6371;
        const dLat = (lat2 - lat1) * Math.PI / 180;
        const dLon = (lon2 - lon1) * Math.PI / 180;
        const a = Math.sin(dLat/2) * Math.sin(dLat/2) +
            Math.cos(lat1 * Math.PI / 180) * Math.cos(lat2 * Math.PI / 180) *
            Math.sin(dLon/2) * Math.sin(dLon/2);
        const c = 2 * Math.atan2(Math.sqrt(a), Math.sqrt(1-a));
        return R * c;
    }

    function displayHotels(userLat, userLng) {
        hotelMarkers.forEach(marker => map.removeLayer(marker));
        hotelMarkers = [];

        const hotelsWithDistance = hotelsData.map(hotel => ({
            ...hotel,
            distance: calculateDistance(userLat, userLng, hotel.lat, hotel.lng)
        })).sort((a, b) => a.distance - b.distance);

        document.getElementById('hotelCount').textContent = hotelsWithDistance.length;

        let listHTML = '';
        hotelsWithDistance.forEach((hotel, index) => {
            const icon = L.divIcon({
                className: 'custom-marker',
                html: `<div style="
                    background: #ff6b35;
                    width: 36px;
                    height: 36px;
                    border-radius: 50% 50% 50% 0;
                    border: 3px solid white;
                    box-shadow: 0 3px 10px rgba(0,0,0,0.3);
                    transform: rotate(-45deg);
                    display: flex;
                    align-items: center;
                    justify-content: center;
                "><span style="transform: rotate(45deg); font-size: 16px;">🏨</span></div>`,
                iconSize: [36, 36],
                iconAnchor: [18, 36]
            });

            const marker = L.marker([hotel.lat, hotel.lng], { icon }).addTo(map);
            
            const popupContent = `
                <div style="padding: 1rem; min-width: 200px;">
                    <h3 style="margin: 0 0 0.5rem 0; color: #2c3e50;">${hotel.name}</h3>
                    <p style="margin: 0.3rem 0; color: #666;"><strong>${hotel.type}</strong></p>
                    <p style="margin: 0.5rem 0; color: #ff6b35; font-weight: bold; font-size: 1.1rem;">৳${hotel.price}/hour</p>
                    <p style="margin: 0.3rem 0; font-size: 0.9rem;">
                        <i class="fas fa-star" style="color: #ffa500;"></i> ${hotel.rating} rating
                    </p>
                    <p style="margin: 0.3rem 0; font-size: 0.85rem; color: #666;">
                        <i class="fas fa-map-marker-alt"></i> ${hotel.distance.toFixed(2)} km away
                    </p>
                    <p style="margin: 0.5rem 0 0 0; font-size: 0.85rem; color: #888;">${hotel.address}</p>
                    <a href="properties/view.php?id=${hotel.id}" style="
                        display: inline-block;
                        margin-top: 0.8rem;
                        padding: 0.5rem 1rem;
                        background: #ff6b35;
                        color: white;
                        text-decoration: none;
                        border-radius: 4px;
                        font-weight: 600;
                    ">View Details</a>
                </div>
            `;
            
            marker.bindPopup(popupContent);
            hotelMarkers.push(marker);

            listHTML += `
                <div class="hotel-card" onclick="hotelMarkers[${index}].openPopup(); map.setView([${hotel.lat}, ${hotel.lng}], 15);">
                    <h4>${hotel.name}</h4>
                    <span class="hotel-type">${hotel.type}</span>
                    <div class="hotel-info">
                        <span class="hotel-price">৳${hotel.price}/hr</span>
                        <span class="hotel-distance">
                            <i class="fas fa-location-dot"></i> ${hotel.distance.toFixed(1)} km
                        </span>
                    </div>
                    <button class="book-btn" onclick="event.stopPropagation(); window.location.href='properties/view.php?id=${hotel.id}'">View Hotel</button>
                </div>
            `;
        });

        document.getElementById('hotelsList').innerHTML = listHTML;

        const bounds = L.latLngBounds(
            [[userLat, userLng]],
            hotelsWithDistance.map(h => [h.lat, h.lng])
        );
        map.fitBounds(bounds, { padding: [50, 50] });
    }

    function getUserLocation() {
        const btn = document.getElementById('getLocationBtn');
        btn.disabled = true;
        btn.innerHTML = '<i class="fas fa-spinner fa-spin"></i> Getting your location...';

        if (!navigator.geolocation) {
            alert('Geolocation is not supported by your browser');
            btn.disabled = false;
            btn.innerHTML = '<i class="fas fa-location-crosshairs"></i> Show Nearby Hotels';
            return;
        }

        navigator.geolocation.getCurrentPosition(
            position => {
                const lat = position.coords.latitude;
                const lng = position.coords.longitude;

                if (userMarker) {
                    map.removeLayer(userMarker);
                }

                const userIcon = L.divIcon({
                    className: 'user-location',
                    html: `<div style="
                        background: #4CAF50;
                        width: 20px;
                        height: 20px;
                        border-radius: 50%;
                        border: 4px solid white;
                        box-shadow: 0 0 20px rgba(76, 175, 80, 0.6);
                    "></div>`,
                    iconSize: [20, 20],
                    iconAnchor: [10, 10]
                });

                userMarker = L.marker([lat, lng], { icon: userIcon }).addTo(map);
                userMarker.bindPopup('<strong>📍 You are here</strong>').openPopup();

                displayHotels(lat, lng);

                btn.disabled = false;
                btn.innerHTML = '<i class="fas fa-check-circle"></i> Hotels Loaded';
                setTimeout(() => {
                    btn.innerHTML = '<i class="fas fa-location-crosshairs"></i> Show Nearby Hotels';
                }, 2000);
            },
            error => {
                alert('Unable to get your location. Showing all available hotels.');
                displayHotels(23.8103, 90.4125);
                btn.disabled = false;
                btn.innerHTML = '<i class="fas fa-location-crosshairs"></i> Show Nearby Hotels';
            }
        );
    }

    document.addEventListener('DOMContentLoaded', () => {
        initMap();
        displayHotels(23.8103, 90.4125);
        document.getElementById('getLocationBtn').addEventListener('click', getUserLocation);
    });
</script>

</body>
</html>
