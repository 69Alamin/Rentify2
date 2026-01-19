<?php
session_start();
require_once 'db_conn.php';

// Redirect to home if already logged in
if (isset($_SESSION['user_id'])) {
    header('Location: home.php');
    exit();
}

// Fetch verified properties/hotels from database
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

// If no properties in database, use sample data
if (empty($hotels_json)) {
    $hotels_json = [
        ['id' => 1, 'name' => 'Airport Rest Inn', 'lat' => 23.8103, 'lng' => 90.4125, 'type' => 'Airport Stay', 'price' => 15, 'address' => 'Hazrat Shahjalal Airport Area', 'rating' => 4.5],
        ['id' => 2, 'name' => 'Hospital Comfort Lodge', 'lat' => 23.7465, 'lng' => 90.3763, 'type' => 'Medical Stay', 'price' => 12, 'address' => 'National Hospital Zone', 'rating' => 4.7],
        ['id' => 3, 'name' => 'Transit Hub Hotel', 'lat' => 23.8059, 'lng' => 90.3688, 'type' => 'Transit Hub', 'price' => 10, 'address' => 'Mohakhali Bus Terminal', 'rating' => 4.3],
        ['id' => 4, 'name' => 'Express Rest Pods', 'lat' => 23.7808, 'lng' => 90.4217, 'type' => 'Quick Rest', 'price' => 8, 'address' => 'Gulshan Commercial', 'rating' => 4.6],
        ['id' => 5, 'name' => 'Railway Comfort Rooms', 'lat' => 23.7269, 'lng' => 90.3971, 'type' => 'Station Stay', 'price' => 11, 'address' => 'Kamalapur Railway Station', 'rating' => 4.4],
    ];
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Rentify - Rest When You Need It, Pay by the Hour</title>
    <link rel="stylesheet" href="https://unpkg.com/leaflet@1.9.4/dist/leaflet.css" />
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css">
    <style>
        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
        }

        body {
            font-family: -apple-system, BlinkMacSystemFont, 'Segoe UI', Roboto, 'Oxygen', Ubuntu, sans-serif;
            color: #333;
            line-height: 1.6;
        }

        /* Header/Navbar */
        .top-header {
            background: #2c3e50;
            color: white;
            padding: 0.8rem 0;
            position: sticky;
            top: 0;
            z-index: 1000;
            box-shadow: 0 2px 10px rgba(0,0,0,0.1);
        }

        .top-header .container {
            max-width: 1200px;
            margin: 0 auto;
            padding: 0 20px;
            display: flex;
            justify-content: space-between;
            align-items: center;
        }

        .logo {
            font-size: 1.8rem;
            font-weight: bold;
            color: #ff6b35;
            display: flex;
            align-items: center;
            gap: 8px;
            text-decoration: none;
        }

        .logo i {
            background: #ff6b35;
            color: white;
            padding: 8px;
            border-radius: 8px;
            font-size: 1.2rem;
        }

        .nav-links {
            display: flex;
            gap: 2rem;
            list-style: none;
            align-items: center;
        }

        .nav-links a {
            color: white;
            text-decoration: none;
            transition: color 0.3s;
            font-weight: 500;
        }

        .nav-links a:hover {
            color: #ff6b35;
        }

        .btn-nav {
            background: #ff6b35;
            padding: 0.6rem 1.5rem;
            border-radius: 6px;
            font-weight: 600;
        }

        .btn-nav:hover {
            background: #ff8555;
            color: white !important;
        }

        /* Mobile Menu Toggle */
        .menu-toggle {
            display: none;
            background: none;
            border: none;
            color: white;
            font-size: 1.5rem;
            cursor: pointer;
        }

        /* Hero Section */
        .hero {
            background: linear-gradient(135deg, #2c3e50 0%, #34495e 100%);
            min-height: 85vh;
            display: flex;
            align-items: center;
            justify-content: center;
            text-align: center;
            color: white;
            padding: 4rem 20px;
            position: relative;
            overflow: hidden;
        }

        .hero::before {
            content: '';
            position: absolute;
            top: 0;
            left: 0;
            right: 0;
            bottom: 0;
            background: url('data:image/svg+xml,<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 1440 320"><path fill="%23ffffff" fill-opacity="0.05" d="M0,96L48,112C96,128,192,160,288,160C384,160,480,128,576,122.7C672,117,768,139,864,144C960,149,1056,139,1152,122.7C1248,107,1344,85,1392,74.7L1440,64L1440,320L1392,320C1344,320,1248,320,1152,320C1056,320,960,320,864,320C768,320,672,320,576,320C480,320,384,320,288,320C192,320,96,320,48,320L0,320Z"></path></svg>') bottom/cover no-repeat;
        }

        .hero-content {
            position: relative;
            z-index: 1;
            max-width: 900px;
        }

        .availability-badge {
            display: inline-block;
            background: rgba(255, 107, 53, 0.2);
            color: #ff6b35;
            padding: 0.5rem 1.5rem;
            border-radius: 50px;
            font-size: 0.9rem;
            margin-bottom: 1.5rem;
            border: 1px solid rgba(255, 107, 53, 0.3);
        }

        .hero h1 {
            font-size: 3.5rem;
            margin-bottom: 1.5rem;
            line-height: 1.2;
        }

        .hero h1 span {
            color: #ff6b35;
        }

        .hero p {
            font-size: 1.2rem;
            margin-bottom: 2.5rem;
            opacity: 0.9;
        }

        .hero-buttons {
            display: flex;
            gap: 1rem;
            justify-content: center;
            flex-wrap: wrap;
        }

        .btn-primary {
            background: #ff6b35;
            color: white;
            padding: 1rem 2.5rem;
            border: none;
            border-radius: 8px;
            font-size: 1rem;
            font-weight: 600;
            cursor: pointer;
            text-decoration: none;
            display: inline-flex;
            align-items: center;
            gap: 8px;
            transition: all 0.3s;
        }

        .btn-primary:hover {
            background: #ff8555;
            transform: translateY(-2px);
            box-shadow: 0 8px 20px rgba(255, 107, 53, 0.3);
        }

        .btn-secondary {
            background: transparent;
            color: white;
            padding: 1rem 2.5rem;
            border: 2px solid white;
            border-radius: 8px;
            font-size: 1rem;
            font-weight: 600;
            cursor: pointer;
            text-decoration: none;
            transition: all 0.3s;
        }

        .btn-secondary:hover {
            background: white;
            color: #2c3e50;
        }

        .quick-access {
            display: flex;
            gap: 1rem;
            justify-content: center;
            margin-top: 2rem;
            flex-wrap: wrap;
        }

        .quick-btn {
            background: rgba(255, 255, 255, 0.1);
            color: white;
            padding: 0.6rem 1.2rem;
            border-radius: 50px;
            border: 1px solid rgba(255, 255, 255, 0.2);
            font-size: 0.9rem;
            display: inline-flex;
            align-items: center;
            gap: 8px;
            transition: all 0.3s;
        }

        .quick-btn:hover {
            background: rgba(255, 255, 255, 0.2);
        }

        /* Map Section */
        .map-section {
            padding: 5rem 20px;
            background: white;
        }

        .container {
            max-width: 1200px;
            margin: 0 auto;
        }

        .section-header {
            text-align: center;
            margin-bottom: 3rem;
        }

        .section-header h2 {
            font-size: 2.5rem;
            color: #2c3e50;
            margin-bottom: 0.5rem;
        }

        .section-header h2 span {
            color: #ff6b35;
        }

        .section-header p {
            font-size: 1.1rem;
            color: #666;
        }

        .map-wrapper {
            display: grid;
            grid-template-columns: 1fr 400px;
            gap: 2rem;
            background: white;
            border-radius: 16px;
            box-shadow: 0 10px 40px rgba(0,0,0,0.1);
            overflow: hidden;
        }

        #map {
            height: 600px;
            width: 100%;
        }

        .hotels-list {
            padding: 2rem;
            background: #f8f9fa;
            overflow-y: auto;
            max-height: 600px;
        }

        .hotels-list::-webkit-scrollbar {
            width: 8px;
        }

        .hotels-list::-webkit-scrollbar-thumb {
            background: #cbd5e0;
            border-radius: 4px;
        }

        .hotels-list h3 {
            font-size: 1.3rem;
            margin-bottom: 1.5rem;
            color: #2c3e50;
        }

        .hotel-card {
            background: white;
            padding: 1.2rem;
            border-radius: 12px;
            margin-bottom: 1rem;
            box-shadow: 0 2px 10px rgba(0,0,0,0.05);
            transition: all 0.3s;
            cursor: pointer;
        }

        .hotel-card:hover {
            transform: translateY(-3px);
            box-shadow: 0 5px 20px rgba(0,0,0,0.1);
        }

        .hotel-card h4 {
            color: #2c3e50;
            margin-bottom: 0.5rem;
            font-size: 1.1rem;
        }

        .hotel-type {
            display: inline-block;
            background: #e3f2fd;
            color: #1976d2;
            padding: 0.2rem 0.6rem;
            border-radius: 4px;
            font-size: 0.8rem;
            margin-bottom: 0.5rem;
        }

        .hotel-info {
            display: flex;
            align-items: center;
            gap: 1rem;
            margin-top: 0.8rem;
            font-size: 0.9rem;
        }

        .hotel-price {
            color: #ff6b35;
            font-weight: bold;
            font-size: 1.1rem;
        }

        .hotel-distance {
            color: #666;
            display: flex;
            align-items: center;
            gap: 4px;
        }

        .book-btn {
            background: #ff6b35;
            color: white;
            padding: 0.5rem 1rem;
            border: none;
            border-radius: 6px;
            font-size: 0.9rem;
            cursor: pointer;
            margin-top: 0.8rem;
            width: 100%;
            font-weight: 600;
            transition: all 0.3s;
        }

        .book-btn:hover {
            background: #ff8555;
        }

        .location-btn {
            background: #2c3e50;
            color: white;
            padding: 1rem 2rem;
            border: none;
            border-radius: 8px;
            font-size: 1rem;
            font-weight: 600;
            cursor: pointer;
            display: flex;
            align-items: center;
            gap: 10px;
            margin: 0 auto 2rem;
            transition: all 0.3s;
        }

        .location-btn:hover {
            background: #34495e;
            transform: translateY(-2px);
        }

        .location-btn:disabled {
            opacity: 0.6;
            cursor: not-allowed;
        }

        /* How It Works */
        .how-it-works {
            padding: 5rem 20px;
            background: #f8f9fa;
        }

        .steps-grid {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(250px, 1fr));
            gap: 2rem;
            margin-top: 3rem;
        }

        .step-card {
            background: white;
            padding: 2rem;
            border-radius: 12px;
            text-align: center;
            box-shadow: 0 4px 15px rgba(0,0,0,0.08);
            position: relative;
            transition: transform 0.3s;
        }

        .step-card:hover {
            transform: translateY(-5px);
        }

        .step-number {
            position: absolute;
            top: -15px;
            left: 50%;
            transform: translateX(-50%);
            background: #ff6b35;
            color: white;
            width: 40px;
            height: 40px;
            border-radius: 50%;
            display: flex;
            align-items: center;
            justify-content: center;
            font-weight: bold;
            font-size: 1.2rem;
        }

        .step-icon {
            font-size: 3rem;
            margin: 1rem 0;
        }

        .step-card h3 {
            color: #2c3e50;
            margin-bottom: 1rem;
        }

        .step-card p {
            color: #666;
            line-height: 1.6;
        }

        /* Services Section */
        .services {
            padding: 5rem 20px;
            background: white;
        }

        .services-grid {
            display: grid;
            grid-template-columns: 1fr 1fr;
            gap: 2rem;
            margin-top: 3rem;
        }

        .service-card {
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            color: white;
            padding: 3rem;
            border-radius: 16px;
            position: relative;
            overflow: hidden;
        }

        .service-card::before {
            content: '';
            position: absolute;
            top: -50px;
            right: -50px;
            width: 200px;
            height: 200px;
            background: rgba(255, 255, 255, 0.1);
            border-radius: 50%;
        }

        .service-card h3 {
            font-size: 1.8rem;
            margin-bottom: 1rem;
            position: relative;
        }

        .service-card p {
            margin-bottom: 1.5rem;
            opacity: 0.9;
            position: relative;
        }

        .service-features {
            list-style: none;
            margin-bottom: 1.5rem;
            position: relative;
        }

        .service-features li {
            padding: 0.5rem 0;
            display: flex;
            align-items: center;
            gap: 10px;
        }

        .service-features li i {
            color: #4ade80;
        }

        .service-card.alt {
            background: linear-gradient(135deg, #f093fb 0%, #f5576c 100%);
        }

        /* Footer */
        footer {
            background: #1a252f;
            color: white;
            padding: 3rem 20px 1rem;
        }

        .footer-grid {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(200px, 1fr));
            gap: 2rem;
            margin-bottom: 2rem;
        }

        .footer-col h4 {
            margin-bottom: 1rem;
            color: #ff6b35;
        }

        .footer-col ul {
            list-style: none;
        }

        .footer-col ul li {
            margin-bottom: 0.5rem;
        }

        .footer-col a {
            color: #aaa;
            text-decoration: none;
            transition: color 0.3s;
        }

        .footer-col a:hover {
            color: #ff6b35;
        }

        .footer-bottom {
            border-top: 1px solid rgba(255, 255, 255, 0.1);
            padding-top: 1.5rem;
            text-align: center;
            color: #aaa;
        }

        /* Responsive */
        @media (max-width: 968px) {
            .map-wrapper {
                grid-template-columns: 1fr;
            }

            .hotels-list {
                max-height: 400px;
            }

            .services-grid {
                grid-template-columns: 1fr;
            }

            .hero h1 {
                font-size: 2.5rem;
            }

            .nav-links {
                display: none;
                position: absolute;
                top: 100%;
                left: 0;
                right: 0;
                background: #2c3e50;
                flex-direction: column;
                padding: 1rem;
                gap: 0.5rem;
            }

            .nav-links.active {
                display: flex;
            }

            .menu-toggle {
                display: block;
            }
        }

        @media (max-width: 640px) {
            .hero h1 {
                font-size: 2rem;
            }

            .hero p {
                font-size: 1rem;
            }

            .hero-buttons {
                flex-direction: column;
            }

            .steps-grid {
                grid-template-columns: 1fr;
            }

            .section-header h2 {
                font-size: 2rem;
            }
        }

        @keyframes pulse {
            0% {
                box-shadow: 0 0 20px rgba(76, 175, 80, 0.6);
            }
            50% {
                box-shadow: 0 0 30px rgba(76, 175, 80, 0.9);
            }
            100% {
                box-shadow: 0 0 20px rgba(76, 175, 80, 0.6);
            }
        }
    </style>
</head>
<body>
    <!-- Header -->
    <header class="top-header">
        <div class="container">
            <a href="index.php" class="logo">
                <i class="fas fa-bed"></i>
                <span>Rentify</span>
            </a>
            <button class="menu-toggle" onclick="toggleMenu()">
                <i class="fas fa-bars"></i>
            </button>
            <ul class="nav-links" id="navLinks">
                <li><a href="#find-hotels">Find Hotels</a></li>
                <li><a href="#how-it-works">How It Works</a></li>
                <li><a href="#services">Transport</a></li>
                <li><a href="auth/login.php" class="btn-nav">Sign In</a></li>
            </ul>
        </div>
    </header>

    <!-- Hero Section -->
    <section class="hero">
        <div class="hero-content">
            <div class="availability-badge">
                <i class="fas fa-clock"></i> Available 24/7 in your city
            </div>
            <h1>
                Rest When You Need It,<br>
                <span>Pay by the Hour</span>
            </h1>
            <p>
                Stranded after a flight delay? Hospital waiting? Missed your bus?<br>
                Book comfortable hourly stays with instant vehicle pickup — anytime, anywhere.
            </p>
            <div class="hero-buttons">
                <a href="#find-hotels" class="btn-primary">
                    <i class="fas fa-search"></i> Find Hotels Near Me
                </a>
                <a href="auth/register.php" class="btn-secondary">Get Started</a>
            </div>
            <div class="quick-access">
                <span class="quick-btn"><i class="fas fa-plane"></i> Airport Hotels</span>
                <span class="quick-btn"><i class="fas fa-hospital"></i> Hospital Stays</span>
                <span class="quick-btn"><i class="fas fa-bus"></i> Transit Hubs</span>
                <span class="quick-btn"><i class="fas fa-moon"></i> Late & Shower</span>
            </div>
        </div>
    </section>

    <!-- Map Section -->
    <section class="map-section" id="find-hotels">
        <div class="container">
            <div class="section-header">
                <h2>Find Hotels <span>Near You</span></h2>
                <p>Allow location access to see all available hourly hotels in your area</p>
            </div>

            <button id="getLocationBtn" class="location-btn">
                <i class="fas fa-location-crosshairs"></i>
                <span>Show Nearby Hotels</span>
            </button>

            <div class="map-wrapper">
                <div id="map"></div>
                <div class="hotels-list">
                    <h3>Nearby Hotels (<span id="hotelCount">0</span>)</h3>
                    <div id="hotelsList"></div>
                </div>
            </div>
        </div>
    </section>

    <!-- How It Works -->
    <section class="how-it-works" id="how-it-works">
        <div class="container">
            <div class="section-header">
                <h2>How <span>Rentify</span> Works</h2>
                <p>Book your hourly stay in minutes — no hassle, just comfort</p>
            </div>

            <div class="steps-grid">
                <div class="step-card">
                    <div class="step-number">1</div>
                    <div class="step-icon">🔍</div>
                    <h3>Find Nearby Hotels</h3>
                    <p>Search by your location or browse verified hotels near airports, hospitals, and transit hubs.</p>
                </div>
                <div class="step-card">
                    <div class="step-number">2</div>
                    <div class="step-icon">⏰</div>
                    <h3>Choose Your Hours</h3>
                    <p>Select flexible check-in and check-out times. Pay only for the hours you need — minimum 2 hours.</p>
                </div>
                <div class="step-card">
                    <div class="step-number">3</div>
                    <div class="step-icon">🚗</div>
                    <h3>Book Transport</h3>
                    <p>Add complimentary or paid pickup service from your current location to the hotel entrance.</p>
                </div>
                <div class="step-card">
                    <div class="step-number">4</div>
                    <div class="step-icon">✅</div>
                    <h3>Check In & Rest</h3>
                    <p>Show your booking confirmation at reception. Enjoy clean rooms, Wi-Fi, and shower facilities.</p>
                </div>
            </div>
        </div>
    </section>

    <!-- Services -->
    <section class="services" id="services">
        <div class="container">
            <div class="section-header">
                <h2>Pick & Drop <span>Service</span></h2>
                <p>Don't worry about transportation — we'll pick you up and drop you at the hotel</p>
            </div>

            <div class="services-grid">
                <div class="service-card">
                    <h3><i class="fas fa-motorcycle"></i> Motorbike</h3>
                    <p>Quick and affordable ride for solo travelers</p>
                    <ul class="service-features">
                        <li><i class="fas fa-check-circle"></i> From ৳5/km</li>
                        <li><i class="fas fa-check-circle"></i> Helmet provided</li>
                        <li><i class="fas fa-check-circle"></i> Luggage straps</li>
                        <li><i class="fas fa-check-circle"></i> Average 10 mins arrival</li>
                    </ul>
                    <a href="auth/register.php" class="btn-secondary">Book Motorbike</a>
                </div>

                <div class="service-card alt">
                    <h3><i class="fas fa-car"></i> Car / Sedan</h3>
                    <p>Comfortable ride for families or groups</p>
                    <ul class="service-features">
                        <li><i class="fas fa-check-circle"></i> From ৳15/km</li>
                        <li><i class="fas fa-check-circle"></i> AC available</li>
                        <li><i class="fas fa-check-circle"></i> 4-5 passengers</li>
                        <li><i class="fas fa-check-circle"></i> Luggage space</li>
                    </ul>
                    <a href="auth/register.php" class="btn-secondary">Book Car</a>
                </div>
            </div>
        </div>
    </section>

    <!-- Footer -->
    <footer>
        <div class="container">
            <div class="footer-grid">
                <div class="footer-col">
                    <h4><i class="fas fa-bed"></i> Rentify</h4>
                    <p>Your safety net for travel delays and transit emergencies.</p>
                </div>
                <div class="footer-col">
                    <h4>Quick Links</h4>
                    <ul>
                        <li><a href="#find-hotels">Book Hotels</a></li>
                        <li><a href="#how-it-works">How It Works</a></li>
                        <li><a href="#services">Transport</a></li>
                        <li><a href="auth/register.php">Partner With Us</a></li>
                    </ul>
                </div>
                <div class="footer-col">
                    <h4>Follow For</h4>
                    <ul>
                        <li><a href="auth/register.php">Become A Partner</a></li>
                        <li><a href="#">About & Support</a></li>
                        <li><a href="#">Hour/Day Rent</a></li>
                        <li><a href="#">Partner Hotels</a></li>
                    </ul>
                </div>
                <div class="footer-col">
                    <h4>24/7 Support</h4>
                    <ul>
                        <li><a href="#"><i class="fas fa-phone"></i> +880 1234-567890</a></li>
                        <li><a href="#"><i class="fas fa-envelope"></i> support@rentify.com</a></li>
                        <li><a href="#"><i class="fas fa-map-marker-alt"></i> Available in major cities</a></li>
                    </ul>
                </div>
            </div>
            <div class="footer-bottom">
                <p>&copy; 2024 Rentify. Travel stress-free.</p>
            </div>
        </div>
    </footer>

    <script src="https://unpkg.com/leaflet@1.9.4/dist/leaflet.js"></script>
    <script>
        // Hotels data from PHP
        const hotelsData = <?php echo json_encode($hotels_json); ?>;
        
        let map;
        let userMarker;
        let hotelMarkers = [];
        let autoRefreshInterval = null;
        let isAutoRefreshEnabled = false;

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
                    
                    // Enable auto-refresh after first manual location request
                    if (!isAutoRefreshEnabled) {
                        isAutoRefreshEnabled = true;
                        btn.innerHTML = '<i class="fas fa-sync"></i> Auto-Refresh ON (5s)';
                        startAutoRefresh();
                    } else {
                        btn.innerHTML = '<i class="fas fa-sync"></i> Auto-Refresh ON (5s)';
                    }
                },
                error => {
                    let message = 'Unable to get your location. Showing default hotels.';
                    if (error.code === 1) {
                        message = 'Location access denied. Please enable location to see nearby hotels.';
                    }
                    alert(message);
                    displayHotels(23.8103, 90.4125);
                    btn.disabled = false;
                    btn.innerHTML = '<i class="fas fa-location-crosshairs"></i> Show Nearby Hotels';
                }
            );
        }

        function startAutoRefresh() {
            // Clear any existing interval
            if (autoRefreshInterval) {
                clearInterval(autoRefreshInterval);
            }

            // Set up new interval to refresh every 5 seconds
            autoRefreshInterval = setInterval(() => {
                if (!isAutoRefreshEnabled) {
                    clearInterval(autoRefreshInterval);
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
                                animation: pulse 2s infinite;
                            "></div>`,
                            iconSize: [20, 20],
                            iconAnchor: [10, 10]
                        });

                        userMarker = L.marker([lat, lng], { icon: userIcon }).addTo(map);
                        userMarker.bindPopup('<strong>📍 You are here</strong>');

                        displayHotels(lat, lng);

                        // Update button text with timestamp
                        const now = new Date();
                        const timeStr = now.toLocaleTimeString('en-US', { hour: '2-digit', minute: '2-digit', second: '2-digit' });
                        const btn = document.getElementById('getLocationBtn');
                        btn.innerHTML = `<i class="fas fa-sync fa-spin"></i> Updated: ${timeStr}`;
                        
                        // Remove spin after 1 second
                        setTimeout(() => {
                            btn.innerHTML = `<i class="fas fa-sync"></i> Updated: ${timeStr}`;
                        }, 1000);
                    },
                    error => {
                        console.error('Auto-refresh location error:', error);
                    }
                );
            }, 5000); // 5 seconds
        }

        function toggleAutoRefresh() {
            isAutoRefreshEnabled = !isAutoRefreshEnabled;
            const btn = document.getElementById('getLocationBtn');
            
            if (isAutoRefreshEnabled) {
                getUserLocation();
            } else {
                if (autoRefreshInterval) {
                    clearInterval(autoRefreshInterval);
                }
                btn.innerHTML = '<i class="fas fa-location-crosshairs"></i> Show Nearby Hotels';
            }
        }

        function toggleMenu() {
            const navLinks = document.getElementById('navLinks');
            navLinks.classList.toggle('active');
        }

        document.addEventListener('DOMContentLoaded', () => {
            initMap();
            displayHotels(23.8103, 90.4125);
            document.getElementById('getLocationBtn').addEventListener('click', getUserLocation);
            
            // Smooth scroll
            document.querySelectorAll('a[href^="#"]').forEach(anchor => {
                anchor.addEventListener('click', function (e) {
                    e.preventDefault();
                    const target = document.querySelector(this.getAttribute('href'));
                    if (target) {
                        target.scrollIntoView({ behavior: 'smooth', block: 'start' });
                    }
                });
            });
        });
    </script>
</body>
</html>