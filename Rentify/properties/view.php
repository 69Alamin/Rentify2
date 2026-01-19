<?php
session_start();
require_once '../db_conn.php';

include '../includes/header.php';
include '../includes/navbar.php';

// REMOVED: Login requirement - guests can view properties
// Get property ID from URL
$property_id = isset($_GET['id']) ? (int)$_GET['id'] : 0;

if ($property_id <= 0) {
    header('Location: /Rentify/index.php');
    exit();
}

// Fetch property details using prepared statement
$property_query = "
    SELECT p.* 
    FROM properties p
    WHERE p.id = ? AND p.is_verified = 1
    LIMIT 1
";
$stmt = mysqli_prepare($conn, $property_query);
mysqli_stmt_bind_param($stmt, 'i', $property_id);
mysqli_stmt_execute($stmt);
$property_result = mysqli_stmt_get_result($stmt);

if (!$property_result || mysqli_num_rows($property_result) === 0) {
    header('Location: /Rentify/index.php');
    exit();
}

$property = mysqli_fetch_assoc($property_result);

// Fetch room types for this property using prepared statement
$rooms_query = "
    SELECT rt.*, 
           (SELECT COUNT(*) FROM rooms r 
            WHERE r.room_type_id = rt.id AND r.status = 'available') as available_count
    FROM room_types rt
    WHERE rt.property_id = ?
    ORDER BY rt.base_price_per_hour ASC
";
$stmt2 = mysqli_prepare($conn, $rooms_query);
mysqli_stmt_bind_param($stmt2, 'i', $property_id);
mysqli_stmt_execute($stmt2);
$rooms_result = mysqli_stmt_get_result($stmt2);

include '../includes/header.php';
?>

<style>
    .property-hero {
        background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
        color: white;
        padding: 3rem 20px;
    }
    
    .property-hero .container {
        max-width: 1200px;
        margin: 0 auto;
    }
    
    .breadcrumb {
        margin-bottom: 1rem;
        font-size: 0.9rem;
    }
    
    .breadcrumb a {
        color: rgba(255,255,255,0.8);
        text-decoration: none;
    }
    
    .breadcrumb a:hover {
        color: white;
    }
    
    .property-title {
        font-size: 2.5rem;
        margin-bottom: 1rem;
    }
    
    .property-meta {
        display: flex;
        gap: 2rem;
        align-items: center;
        flex-wrap: wrap;
    }
    
    .meta-item {
        display: flex;
        align-items: center;
        gap: 0.5rem;
    }
    
    .property-content {
        max-width: 1200px;
        margin: 3rem auto;
        padding: 0 20px;
    }
    
    .property-info {
        background: white;
        padding: 2rem;
        border-radius: 12px;
        box-shadow: 0 2px 10px rgba(0,0,0,0.1);
        margin-bottom: 2rem;
    }
    
    .info-grid {
        display: grid;
        grid-template-columns: repeat(auto-fit, minmax(200px, 1fr));
        gap: 1.5rem;
        margin-top: 1.5rem;
    }
    
    .info-item {
        display: flex;
        align-items: center;
        gap: 1rem;
    }
    
    .info-icon {
        background: #e3f2fd;
        color: #1976d2;
        width: 50px;
        height: 50px;
        border-radius: 50%;
        display: flex;
        align-items: center;
        justify-content: center;
        font-size: 1.5rem;
    }
    
    .room-types-section {
        margin-top: 3rem;
    }
    
    .section-title {
        font-size: 2rem;
        color: #2c3e50;
        margin-bottom: 2rem;
    }
    
    .room-card {
        background: white;
        padding: 2rem;
        border-radius: 12px;
        box-shadow: 0 2px 10px rgba(0,0,0,0.1);
        margin-bottom: 1.5rem;
        display: grid;
        grid-template-columns: 1fr auto;
        gap: 2rem;
        align-items: center;
    }
    
    .room-details h3 {
        color: #2c3e50;
        font-size: 1.5rem;
        margin-bottom: 1rem;
    }
    
    .room-features {
        display: flex;
        gap: 1.5rem;
        flex-wrap: wrap;
        margin-bottom: 1rem;
    }
    
    .feature {
        display: flex;
        align-items: center;
        gap: 0.5rem;
        color: #666;
    }
    
    .room-pricing {
        text-align: right;
    }
    
    .price-tag {
        font-size: 2rem;
        color: #ff6b35;
        font-weight: bold;
        margin-bottom: 0.5rem;
    }
    
    .price-label {
        color: #666;
        font-size: 0.9rem;
        margin-bottom: 1rem;
    }
    
    .availability {
        display: inline-block;
        background: #dcfce7;
        color: #166534;
        padding: 0.3rem 0.8rem;
        border-radius: 20px;
        font-size: 0.85rem;
        margin-bottom: 1rem;
    }
    
    .btn-book {
        background: #ff6b35;
        color: white;
        padding: 1rem 2rem;
        border: none;
        border-radius: 8px;
        font-size: 1rem;
        font-weight: 600;
        cursor: pointer;
        text-decoration: none;
        display: inline-block;
        transition: all 0.3s;
    }
    
    .btn-book:hover {
        background: #ff8555;
        transform: translateY(-2px);
    }
    
    .btn-book:disabled {
        background: #ccc;
        cursor: not-allowed;
        transform: none;
    }

    .guest-notice {
        background: #fff3cd;
        border-left: 4px solid #ffc107;
        padding: 1rem;
        margin-bottom: 1.5rem;
        border-radius: 4px;
    }

    .guest-notice p {
        margin: 0;
        color: #856404;
        display: flex;
        align-items: center;
        gap: 0.5rem;
    }
    
    @media (max-width: 768px) {
        .property-title {
            font-size: 1.8rem;
        }
        
        .room-card {
            grid-template-columns: 1fr;
        }
        
        .room-pricing {
            text-align: left;
        }
    }
</style>

<div class="property-hero">
    <div class="container">
        <div class="breadcrumb">
            <a href="/Rentify/index.php">Home</a> / 
            <a href="/Rentify/properties/list.php">Hotels</a> / 
            <span><?php echo htmlspecialchars($property['name']); ?></span>
        </div>
        
        <h1 class="property-title"><?php echo htmlspecialchars($property['name']); ?></h1>
        
        <div class="property-meta">
            <div class="meta-item">
                <i class="fas fa-map-marker-alt"></i>
                <span><?php echo htmlspecialchars($property['address']); ?></span>
            </div>
            <div class="meta-item">
                <i class="fas fa-hotel"></i>
                <span><?php echo htmlspecialchars($property['property_type']); ?></span>
            </div>
            <div class="meta-item">
                <i class="fas fa-star"></i>
                <span>4.5 Rating</span>
            </div>
        </div>
    </div>
</div>

<div class="property-content">
    <?php if (!isset($_SESSION['user_id'])): ?>
        <div class="guest-notice">
            <p>
                <i class="fas fa-info-circle"></i>
                <strong>Browsing as guest.</strong> You can configure your booking and we'll ask you to login or create an account only at the final step.
            </p>
        </div>
    <?php endif; ?>

    <div class="property-info">
        <h2>About this property</h2>
        <p style="color: #666; line-height: 1.8; margin-top: 1rem;">
            <?php echo nl2br(htmlspecialchars($property['description'] ?? 'Comfortable hourly stays with modern amenities. Perfect for transit delays, hospital visits, or quick rest between journeys.')); ?>
        </p>
        
        <div class="info-grid">
            <div class="info-item">
                <div class="info-icon">
                    <i class="fas fa-wifi"></i>
                </div>
                <div>
                    <strong>Free Wi-Fi</strong><br>
                    <small>High-speed internet</small>
                </div>
            </div>
            <div class="info-item">
                <div class="info-icon">
                    <i class="fas fa-shower"></i>
                </div>
                <div>
                    <strong>Clean Bathrooms</strong><br>
                    <small>Hot water available</small>
                </div>
            </div>
            <div class="info-item">
                <div class="info-icon">
                    <i class="fas fa-snowflake"></i>
                </div>
                <div>
                    <strong>AC Available</strong><br>
                    <small>Climate controlled</small>
                </div>
            </div>
            <div class="info-item">
                <div class="info-icon">
                    <i class="fas fa-clock"></i>
                </div>
                <div>
                    <strong>24/7 Access</strong><br>
                    <small>Book anytime</small>
                </div>
            </div>
        </div>
    </div>
    
    <div class="room-types-section">
        <h2 class="section-title">Available Room Types</h2>
        
        <?php if ($rooms_result && mysqli_num_rows($rooms_result) > 0): ?>
            <?php while ($room = mysqli_fetch_assoc($rooms_result)): ?>
                <div class="room-card">
                    <div class="room-details">
                        <h3><?php echo htmlspecialchars($room['name']); ?></h3>
                        
                        <div class="room-features">
                            <div class="feature">
                                <i class="fas fa-users"></i>
                                <span>Max <?php echo $room['capacity']; ?> guests</span>
                            </div>
                        </div>
                        
                        <p style="color: #666; margin-top: 0.5rem;">
                            <?php echo htmlspecialchars($room['description'] ?? 'Comfortable room with modern amenities'); ?>
                        </p>
                    </div>
                    
                    <div class="room-pricing">
                        <div class="price-tag">৳<?php echo number_format($room['base_price_per_hour'], 0); ?></div>
                        <div class="price-label">per hour</div>
                        
                        <?php if ($room['available_count'] > 0): ?>
                            <div class="availability">
                                <i class="fas fa-check-circle"></i> 
                                <?php echo $room['available_count']; ?> available
                            </div>
                            <br><br>
                            <!-- NO LOGIN REQUIRED - Direct to booking config -->
                            <a href="/Rentify/booking/create.php?property_id=<?php echo $property_id; ?>&room_type_id=<?php echo $room['id']; ?>" 
                               class="btn-book">
                                <i class="fas fa-calendar-check"></i> Book Now
                            </a>
                        <?php else: ?>
                            <div class="availability" style="background: #fee2e2; color: #991b1b;">
                                <i class="fas fa-times-circle"></i> Fully booked
                            </div>
                            <br><br>
                            <button class="btn-book" disabled>Not Available</button>
                        <?php endif; ?>
                    </div>
                </div>
            <?php endwhile; ?>
        <?php else: ?>
            <div class="property-info">
                <p style="text-align: center; color: #666;">No rooms available at this property yet.</p>
            </div>
        <?php endif; ?>
    </div>
</div>

<?php include '../includes/footer.php'; ?>