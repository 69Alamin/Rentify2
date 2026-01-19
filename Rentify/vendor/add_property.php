<?php
session_start();
require_once '../db_conn.php';

// Only allow vendors to access this page
if ($_SESSION['user_type'] !== 'vendor') {
    header('Location: /Rentify/home.php');
    exit();
}

include '../includes/header.php';
include '../includes/navbar.php';

$error = '';
$success = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $name = sanitize($_POST['name']);
    $address = sanitize($_POST['address']);
    $type = sanitize($_POST['property_type']);
    $latitude = isset($_POST['latitude']) ? floatval($_POST['latitude']) : null;
    $longitude = isset($_POST['longitude']) ? floatval($_POST['longitude']) : null;
    $vendor_id = $_SESSION['user_id'];
    
    // Room details
    $room_name = sanitize($_POST['room_name']);
    $room_capacity = isset($_POST['room_capacity']) ? (int)$_POST['room_capacity'] : 0;
    $base_price = isset($_POST['base_price']) ? (float)$_POST['base_price'] : 0;
    
    // Services
    $services = isset($_POST['services']) ? $_POST['services'] : [];

    if (empty($name) || empty($address)) {
        $error = "Property name and address are required.";
    } else if ($latitude === null || $longitude === null) {
        $error = "Please select a location on the map.";
    } else if (empty($room_name) || $room_capacity <= 0 || $base_price <= 0) {
        $error = "Please fill in room details (name, capacity, price).";
    } else {
        // Insert property
        $sql = "INSERT INTO properties (name, address, property_type, vendor_id, is_verified, latitude, longitude) VALUES (?, ?, ?, ?, 0, ?, ?)";
        if (db_query($sql, 'sssiss', [$name, $address, $type, $vendor_id, $latitude, $longitude])) {
            $property_id = $conn->insert_id;
            
            // Insert room type
            $room_sql = "INSERT INTO room_types (property_id, name, base_price_per_hour, capacity) VALUES (?, ?, ?, ?)";
            if (db_query($room_sql, 'isdi', [$property_id, $room_name, $base_price, $room_capacity])) {
                $room_type_id = $conn->insert_id;
                
                // Insert services if any selected
                if (!empty($services)) {
                    foreach ($services as $service) {
                        $service = sanitize($service);
                        $service_sql = "INSERT INTO room_amenities (room_type_id, amenity_name) VALUES (?, ?)";
                        db_query($service_sql, 'is', [$room_type_id, $service]);
                    }
                }
                
                $success = "Property and room added! It will appear publicly once verified by an Admin.";
            } else {
                $error = "Property added but failed to add room type.";
            }
        } else {
            $dberr = mysqli_error($conn);
            error_log("Add property failed: " . $dberr);
            $error = "Database error. Could not add property." . ($dberr ? " DB: $dberr" : '');
        }
    }
}

?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Add Property - Rentify</title>
    <link rel="stylesheet" href="https://unpkg.com/leaflet@1.9.4/dist/leaflet.css" />
    <style>
        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
        }

        .page {
            min-height: 90vh;
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            padding: 40px 20px;
        }

        .add-property-container {
            max-width: 1000px;
            margin: 0 auto;
            background: white;
            border-radius: 12px;
            box-shadow: 0 10px 40px rgba(0, 0, 0, 0.2);
            overflow: hidden;
        }

        .property-header {
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            color: white;
            padding: 30px;
            text-align: center;
        }

        .property-header h2 {
            font-size: 2rem;
            margin-bottom: 10px;
        }

        .property-header p {
            font-size: 0.95rem;
            opacity: 0.9;
        }

        .property-content {
            display: grid;
            grid-template-columns: 1fr;
            gap: 30px;
            padding: 30px;
        }

        .form-wrapper {
            display: grid;
            grid-template-columns: 1fr 1fr;
            gap: 20px;
        }

        .form-wrapper .form-section {
            grid-column: auto;
        }

        .form-wrapper .form-actions {
            grid-column: 1 / -1;
        }

        .map-section {
            display: block;
            width: 100%;
            padding: 20px;
            background: #f9f9f9;
            border-radius: 8px;
            margin-top: 20px;
        }

        .form-section label {
            display: block;
            margin-bottom: 15px;
            font-weight: 600;
            color: #333;
        }

        .form-section input,
        .form-section select {
            width: 100%;
            padding: 12px;
            margin-top: 8px;
            border: 2px solid #e0e0e0;
            border-radius: 6px;
            font-size: 1rem;
            transition: border-color 0.3s;
            font-family: inherit;
        }

        .form-section input:focus,
        .form-section select:focus {
            outline: none;
            border-color: #667eea;
            box-shadow: 0 0 0 3px rgba(102, 126, 234, 0.1);
        }

        .services-grid {
            display: grid;
            grid-template-columns: 1fr 1fr;
            gap: 15px;
            padding: 15px;
            background: #f9f9f9;
            border-radius: 6px;
        }

        .services-grid label {
            display: flex !important;
            align-items: center;
            gap: 8px;
            margin-bottom: 0 !important;
            font-weight: normal !important;
            cursor: pointer;
        }

        .services-grid label input[type="checkbox"] {
            width: 18px;
            height: 18px;
            cursor: pointer;
            accent-color: #667eea;
            margin: 0;
        }

        .map-section {
            display: block;
            width: 100%;
            padding: 20px;
            background: #f9f9f9;
            border-radius: 8px;
            margin-top: 20px;
        }

        .map-section h3 {
            color: #333;
            margin-bottom: 15px;
            font-size: 1.1rem;
            margin-top: 0;
        }

        #map {
            width: 100% !important;
            height: 450px !important;
            border-radius: 8px;
            border: 2px solid #e0e0e0;
            margin-bottom: 15px;
            display: block !important;
            position: relative !important;
        }

        .leaflet-container {
            width: 100% !important;
            height: 450px !important;
        }

        .location-info {
            background: #f5f5f5;
            padding: 15px;
            border-radius: 6px;
            font-size: 0.9rem;
            color: #666;
        }

        .location-info p {
            margin-bottom: 8px;
        }

        .location-info strong {
            color: #333;
        }

        .location-info .lat-lng {
            color: #667eea;
            font-weight: 600;
        }

        .form-actions {
            display: flex;
            gap: 15px;
            padding-top: 20px;
            border-top: 2px solid #e0e0e0;
            grid-column: 1 / -1;
        }

        .btn-primary,
        .btn-secondary {
            flex: 1;
            padding: 14px 24px;
            font-size: 1rem;
            border: none;
            border-radius: 6px;
            cursor: pointer;
            font-weight: 600;
            transition: all 0.3s;
        }

        .btn-primary {
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            color: white;
        }

        .btn-primary:hover {
            transform: translateY(-2px);
            box-shadow: 0 5px 20px rgba(102, 126, 234, 0.4);
        }

        .btn-secondary {
            background: #f0f0f0;
            color: #333;
        }

        .btn-secondary:hover {
            background: #e0e0e0;
        }

        .alert {
            grid-column: 1 / -1;
            padding: 15px;
            border-radius: 6px;
            margin-bottom: 20px;
            font-weight: 500;
        }

        .alert-error {
            background: #fee;
            color: #c33;
            border-left: 4px solid #c33;
        }

        .alert-success {
            background: #efe;
            color: #3c3;
            border-left: 4px solid #3c3;
        }

        @media (max-width: 768px) {
            .property-content {
                grid-template-columns: 1fr;
                gap: 20px;
                padding: 20px;
            }

            #map {
                height: 300px;
            }

            .form-actions {
                flex-direction: column;
            }

            .property-header h2 {
                font-size: 1.5rem;
            }
        }
    </style>
</head>
<body>
<main class="page">
    <div class="add-property-container">
        <div class="property-header">
            <h2>✨ Add Your Property</h2>
            <p>List your hotel or space on Rentify and start earning</p>
        </div>

        <div class="property-content">
            <?php if($error) echo "<div class='alert alert-error'>❌ $error</div>"; ?>
            <?php if($success) echo "<div class='alert alert-success'>✅ $success</div>"; ?>
            
            <form method="POST" action="" id="propertyForm" class="form-wrapper">
                <div class="form-section">
                    <label>Hotel/Space Name
                        <input type="text" name="name" id="name" placeholder="e.g. Grand Plaza Hotel" required>
                    </label>
                </div>

                <div class="form-section">
                    <label>Full Address
                        <input type="text" name="address" id="address" placeholder="Enter complete address" required>
                    </label>
                </div>

                <div class="form-section">
                    <label>Property Type
                        <select name="property_type" required>
                            <option value="">Select Property Type</option>
                            <option value="Hotel">Hotel</option>
                            <option value="Apartment">Apartment</option>
                            <option value="Resort">Resort</option>
                        </select>
                    </label>
                </div>

                <!-- Room Details Section -->
                <div class="form-section" style="border-top: 2px solid #e0e0e0; padding-top: 20px; margin-top: 20px;">
                    <h3 style="color: #667eea; margin-bottom: 15px;">🛏️ Room Details</h3>
                    
                    <label>Room Type Name
                        <input type="text" name="room_name" placeholder="e.g. Deluxe Double, Single Bed, Suite" required>
                    </label>
                </div>

                <div class="form-section">
                    <label>Room Capacity (Persons)
                        <input type="number" name="room_capacity" min="1" max="10" placeholder="e.g. 2" required>
                    </label>
                </div>

                <div class="form-section">
                    <label>Price Per Hour (৳)
                        <input type="number" name="base_price" min="1" step="0.01" placeholder="e.g. 500" required>
                    </label>
                </div>

                <!-- Services/Amenities Section -->
                <div class="form-section" style="border-top: 2px solid #e0e0e0; padding-top: 20px; margin-top: 20px; grid-column: 1 / -1;">
                    <h3 style="color: #667eea; margin-bottom: 15px;">✨ Amenities & Services</h3>
                    
                    <div class="services-grid">
                        <label style="display: flex; align-items: center; gap: 8px; margin-bottom: 12px; font-weight: normal; cursor: pointer;">
                            <input type="checkbox" name="services[]" value="WiFi"> 
                            📶 WiFi
                        </label>
                        <label style="display: flex; align-items: center; gap: 8px; margin-bottom: 12px; font-weight: normal; cursor: pointer;">
                            <input type="checkbox" name="services[]" value="AC"> 
                            ❄️ Air Conditioning
                        </label>
                        <label style="display: flex; align-items: center; gap: 8px; margin-bottom: 12px; font-weight: normal; cursor: pointer;">
                            <input type="checkbox" name="services[]" value="Hot Water"> 
                            🚿 Hot Water
                        </label>
                        <label style="display: flex; align-items: center; gap: 8px; margin-bottom: 12px; font-weight: normal; cursor: pointer;">
                            <input type="checkbox" name="services[]" value="Television"> 
                            📺 Television
                        </label>
                        <label style="display: flex; align-items: center; gap: 8px; margin-bottom: 12px; font-weight: normal; cursor: pointer;">
                            <input type="checkbox" name="services[]" value="Shower"> 
                            🚿 Shower
                        </label>
                        <label style="display: flex; align-items: center; gap: 8px; margin-bottom: 12px; font-weight: normal; cursor: pointer;">
                            <input type="checkbox" name="services[]" value="Towels"> 
                            🛁 Towels
                        </label>
                        <label style="display: flex; align-items: center; gap: 8px; margin-bottom: 12px; font-weight: normal; cursor: pointer;">
                            <input type="checkbox" name="services[]" value="Parking"> 
                            🅿️ Parking
                        </label>
                        <label style="display: flex; align-items: center; gap: 8px; margin-bottom: 12px; font-weight: normal; cursor: pointer;">
                            <input type="checkbox" name="services[]" value="Breakfast"> 
                            🍽️ Breakfast
                        </label>
                    </div>
                </div>

                <!-- Hidden fields for latitude and longitude -->
                <input type="hidden" name="latitude" id="latitude" value="">
                <input type="hidden" name="longitude" id="longitude" value="">

                <div class="form-actions">
                    <button type="submit" class="btn-primary">Submit for Verification</button>
                    <button type="reset" class="btn-secondary">Clear Form</button>
                </div>
            </form>

            <div class="map-section">
                <h3>📍 Select Location on Map</h3>
                <div id="map"></div>
                <div class="location-info">
                    <p><strong>Instruction:</strong> Click on the map to mark your property location</p>
                    <p id="coordinatesDisplay" style="display: none;">
                        <strong>Selected:</strong> <span class="lat-lng" id="coordsText"></span>
                    </p>
                </div>
            </div>
            </div>
        </div>
    </div>
</main>

<script src="https://unpkg.com/leaflet@1.9.4/dist/leaflet.js"></script>
<script>
    let map;
    let marker;
    const defaultLat = 23.8103;
    const defaultLng = 90.4125;
    const defaultZoom = 13;

    function initMap() {
        // Wait for DOM to be ready
        const mapDiv = document.getElementById('map');
        if (!mapDiv) {
            console.error('Map container not found');
            return;
        }

        try {
            map = L.map('map', {
                center: [defaultLat, defaultLng],
                zoom: defaultZoom,
                zoomControl: true,
                dragging: true
            });
            
            L.tileLayer('https://{s}.tile.openstreetmap.org/{z}/{x}/{y}.png', {
                attribution: '© OpenStreetMap contributors',
                maxZoom: 19
            }).addTo(map);

            // Invalidate size to ensure proper rendering
            setTimeout(() => {
                map.invalidateSize();
            }, 100);

            // Add click event to map
            map.on('click', function(e) {
                const lat = e.latlng.lat;
                const lng = e.latlng.lng;
                setLocation(lat, lng);
            });

            // Try to get user location
            if (navigator.geolocation) {
                navigator.geolocation.getCurrentPosition(
                    function(position) {
                        const lat = position.coords.latitude;
                        const lng = position.coords.longitude;
                        map.setView([lat, lng], defaultZoom);
                    },
                    function(error) {
                        console.log('Geolocation access denied, using default location');
                    }
                );
            }
        } catch(error) {
            console.error('Error initializing map:', error);
        }
    }

    function setLocation(lat, lng) {
        // Remove existing marker
        if (marker) {
            map.removeLayer(marker);
        }

        // Add new marker
        const icon = L.divIcon({
            className: 'custom-marker',
            html: `<div style="
                background: #667eea;
                width: 36px;
                height: 36px;
                border-radius: 50% 50% 50% 0;
                border: 3px solid white;
                box-shadow: 0 3px 10px rgba(0,0,0,0.3);
                transform: rotate(-45deg);
                display: flex;
                align-items: center;
                justify-content: center;
            "><span style="transform: rotate(45deg); font-size: 18px;">📍</span></div>`,
            iconSize: [36, 36],
            iconAnchor: [18, 36]
        });

        marker = L.marker([lat, lng], { icon }).addTo(map);
        marker.bindPopup(`<strong>Property Location</strong><br>Lat: ${lat.toFixed(6)}<br>Lng: ${lng.toFixed(6)}`).openPopup();

        // Update hidden fields
        document.getElementById('latitude').value = lat;
        document.getElementById('longitude').value = lng;

        // Display coordinates
        document.getElementById('coordsText').textContent = `Lat: ${lat.toFixed(6)}, Lng: ${lng.toFixed(6)}`;
        document.getElementById('coordinatesDisplay').style.display = 'block';

        // Center map on marker
        map.setView([lat, lng], defaultZoom);
    }

    // Form validation
    document.getElementById('propertyForm').addEventListener('submit', function(e) {
        const latitude = document.getElementById('latitude').value;
        const longitude = document.getElementById('longitude').value;

        if (!latitude || !longitude) {
            e.preventDefault();
            alert('⚠️ Please select a location on the map before submitting.');
            return false;
        }
    });

    // Initialize map when page loads
    window.addEventListener('load', function() {
        console.log('Page loaded, initializing map...');
        initMap();
    });

    // Backup initialization if load event doesn't fire
    if (document.readyState === 'complete' || document.readyState === 'interactive') {
        initMap();
    }
</script>

</body>
</html>
<?php include '../includes/footer.php'; ?>