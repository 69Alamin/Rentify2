<?php
session_start();
require_once '../db_conn.php';

// Check if user is logged in
require_login();

// Check if there's a pending booking
if (!isset($_SESSION['pending_booking'])) {
    header('Location: /Rentify/index.php');
    exit();
}

include '../includes/header.php';
include '../includes/navbar.php';

$booking = $_SESSION['pending_booking'];
$user_id = $_SESSION['user_id'];

// Fetch property and room details using prepared statement
$query = "
    SELECT p.name as property_name, p.address,
           rt.name as room_name
    FROM properties p
    JOIN room_types rt ON rt.property_id = p.id
    WHERE p.id = ? AND rt.id = ?
    LIMIT 1
";
$stmt = mysqli_prepare($conn, $query);
mysqli_stmt_bind_param($stmt, 'ii', $booking['property_id'], $booking['room_type_id']);
mysqli_stmt_execute($stmt);
$result = mysqli_stmt_get_result($stmt);
$details = mysqli_fetch_assoc($result);

$error = '';
$success = false;

// Handle booking confirmation
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['confirm_booking'])) {
    // Start transaction
    mysqli_begin_transaction($conn);
    
    try {
        // Find an available room using prepared statement
        $room_query = "SELECT id FROM rooms WHERE room_type_id = ? AND status = 'available' LIMIT 1";
        $stmt_room = mysqli_prepare($conn, $room_query);
        mysqli_stmt_bind_param($stmt_room, 'i', $booking['room_type_id']);
        mysqli_stmt_execute($stmt_room);
        $room_result = mysqli_stmt_get_result($stmt_room);
        
        if (!$room_result || mysqli_num_rows($room_result) === 0) {
            throw new Exception('No rooms available. Please try another room type.');
        }
        
        $room = mysqli_fetch_assoc($room_result);
        $room_id = $room['id'];
        mysqli_stmt_close($stmt_room);
        
        // Insert booking with PENDING status for vendor approval
        $insert_booking = "
            INSERT INTO bookings (
                user_id, room_id, check_in_time, check_out_time,
                total_hours, total_price, booking_status, payment_status, created_at
            ) VALUES (?, ?, ?, ?, ?, ?, 'pending', 'pending', NOW())
        ";
        
        $stmt_insert = mysqli_prepare($conn, $insert_booking);
        if (!$stmt_insert) {
            throw new Exception('Prepare failed: ' . mysqli_error($conn));
        }
        
        $bind_types = 'iissdd';
        mysqli_stmt_bind_param($stmt_insert, $bind_types, 
            $user_id, $room_id,
            $booking['check_in_time'], $booking['check_out_time'],
            $booking['total_hours'], $booking['total_price']
        );
        
        if (!mysqli_stmt_execute($stmt_insert)) {
            throw new Exception('Failed to create booking: ' . mysqli_stmt_error($stmt_insert));
        }
        
        $booking_id = mysqli_insert_id($conn);
        mysqli_stmt_close($stmt_insert);
        
        // NOTE: Don't update room status yet - room stays available until vendor approves booking
        // Room status will be updated to 'occupied' when vendor confirms the booking
        
        // Commit transaction
        mysqli_commit($conn);
        
        // Clear pending booking from session
        unset($_SESSION['pending_booking']);
        
        $success = true;
        $confirmation_id = $booking_id;
        
    } catch (Exception $e) {
        mysqli_rollback($conn);
        $error = $e->getMessage();
        // Log the error for debugging
        error_log("Booking error: " . $error);
    }
}

?>

<style>
    .confirm-container {
        max-width: 800px;
        margin: 3rem auto;
        padding: 0 20px;
    }
    
    <?php if ($success): ?>
    .success-animation {
        text-align: center;
        padding: 3rem;
        background: white;
        border-radius: 12px;
        box-shadow: 0 4px 20px rgba(0,0,0,0.1);
    }
    
    .success-icon {
        width: 100px;
        height: 100px;
        background: #4CAF50;
        border-radius: 50%;
        display: flex;
        align-items: center;
        justify-content: center;
        margin: 0 auto 2rem;
        animation: successPulse 0.6s ease-out;
    }
    
    .success-icon i {
        color: white;
        font-size: 3rem;
    }
    
    @keyframes successPulse {
        0% { transform: scale(0); }
        50% { transform: scale(1.1); }
        100% { transform: scale(1); }
    }
    
    .booking-details-card {
        background: #f8f9fa;
        padding: 2rem;
        border-radius: 8px;
        margin: 2rem 0;
        text-align: left;
    }
    
    .detail-row {
        display: flex;
        justify-content: space-between;
        padding: 0.8rem 0;
        border-bottom: 1px solid #e0e0e0;
    }
    
    .detail-row:last-child {
        border-bottom: none;
    }
    
    .action-buttons {
        display: flex;
        gap: 1rem;
        margin-top: 2rem;
        flex-wrap: wrap;
    }
    
    .action-buttons a {
        flex: 1;
        min-width: 200px;
    }
    <?php else: ?>
    .confirm-card {
        background: white;
        border-radius: 12px;
        box-shadow: 0 4px 20px rgba(0,0,0,0.1);
        overflow: hidden;
    }
    
    .confirm-header {
        background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
        color: white;
        padding: 2rem;
        text-align: center;
    }
    
    .confirm-header h1 {
        margin-bottom: 0.5rem;
    }
    
    .confirm-body {
        padding: 2rem;
    }
    
    .booking-summary {
        background: #f8f9fa;
        padding: 1.5rem;
        border-radius: 8px;
        margin-bottom: 2rem;
    }
    
    .summary-item {
        display: flex;
        justify-content: space-between;
        padding: 0.8rem 0;
        border-bottom: 1px solid #e0e0e0;
    }
    
    .summary-item:last-child {
        border-bottom: none;
        font-weight: bold;
        font-size: 1.2rem;
        margin-top: 0.5rem;
        padding-top: 1rem;
        border-top: 2px solid #ddd;
    }
    
    .summary-item .value {
        color: #ff6b35;
    }
    
    .terms-section {
        background: #fff3cd;
        padding: 1.5rem;
        border-radius: 8px;
        margin: 2rem 0;
    }
    
    .terms-section h3 {
        color: #856404;
        margin-bottom: 1rem;
    }
    
    .terms-section ul {
        margin-left: 1.5rem;
        color: #856404;
    }
    
    .terms-section li {
        margin-bottom: 0.5rem;
    }
    
    .btn-confirm {
        width: 100%;
        background: #4CAF50;
        color: white;
        padding: 1.2rem;
        border: none;
        border-radius: 8px;
        font-size: 1.1rem;
        font-weight: 600;
        cursor: pointer;
        transition: all 0.3s;
    }
    
    .btn-confirm:hover {
        background: #45a049;
        transform: translateY(-2px);
    }
    
    .btn-cancel {
        width: 100%;
        background: #6c757d;
        color: white;
        padding: 1rem;
        border: none;
        border-radius: 8px;
        font-size: 1rem;
        font-weight: 600;
        cursor: pointer;
        text-decoration: none;
        display: block;
        text-align: center;
        margin-top: 1rem;
        transition: all 0.3s;
    }
    
    .btn-cancel:hover {
        background: #5a6268;
    }
    <?php endif; ?>
    
    .alert {
        padding: 1rem;
        border-radius: 6px;
        margin-bottom: 1rem;
    }
    
    .alert-error {
        background: #fee2e2;
        color: #991b1b;
        border: 1px solid #fecaca;
    }
</style>

<div class="confirm-container">
    <?php if ($success): ?>
        <!-- Success Screen -->
        <div class="success-animation">
            <div class="success-icon">
                <i class="fas fa-check"></i>
            </div>
            
            <h1 style="color: #2c3e50; margin-bottom: 1rem;">Booking Confirmed!</h1>
            <p style="color: #666; font-size: 1.1rem;">Your reservation has been successfully created</p>
            
            <div class="booking-details-card">
                <h3 style="margin-bottom: 1rem; color: #2c3e50;">Booking Details</h3>
                
                <div class="detail-row">
                    <span>Confirmation ID:</span>
                    <strong>#<?php echo $confirmation_id; ?></strong>
                </div>
                <div class="detail-row">
                    <span>Property:</span>
                    <strong><?php echo htmlspecialchars($details['property_name']); ?></strong>
                </div>
                <div class="detail-row">
                    <span>Room:</span>
                    <strong><?php echo htmlspecialchars($details['room_name']); ?></strong>
                </div>
                <div class="detail-row">
                    <span>Check-in:</span>
                    <strong><?php echo date('M d, Y - h:i A', strtotime($booking['check_in_time'])); ?></strong>
                </div>
                <div class="detail-row">
                    <span>Check-out:</span>
                    <strong><?php echo date('M d, Y - h:i A', strtotime($booking['check_out_time'])); ?></strong>
                </div>
                <div class="detail-row">
                    <span>Duration:</span>
                    <strong><?php echo number_format($booking['total_hours'], 1); ?> hours</strong>
                </div>
                <div class="detail-row">
                    <span>Total Amount:</span>
                    <strong style="color: #ff6b35;">৳<?php echo number_format($booking['total_price'], 0); ?></strong>
                </div>
                <?php if ($booking['vehicle_needed']): ?>
                <div class="detail-row">
                    <span>Vehicle Service:</span>
                    <strong><?php echo ucfirst($booking['vehicle_type']); ?> (৳<?php echo $booking['vehicle_price']; ?>)</strong>
                </div>
                <?php endif; ?>
            </div>
            
            <div style="background: #e3f2fd; padding: 1rem; border-radius: 6px; margin: 1.5rem 0;">
                <p style="margin: 0; color: #1976d2;">
                    <i class="fas fa-info-circle"></i>
                    A confirmation email has been sent to <strong><?php echo htmlspecialchars($_SESSION['email']); ?></strong>
                </p>
            </div>
            
            <div class="action-buttons">
                <a href="/Rentify/bookings/view.php?id=<?php echo $confirmation_id; ?>" class="btn-primary">
                    <i class="fas fa-eye"></i> View Booking
                </a>
                <a href="/Rentify/home.php" class="btn-secondary">
                    <i class="fas fa-home"></i> Go to Dashboard
                </a>
            </div>
        </div>
    <?php else: ?>
        <!-- Confirmation Screen -->
        <div class="confirm-card">
            <div class="confirm-header">
                <h1><i class="fas fa-clipboard-check"></i> Confirm Your Booking</h1>
                <p>Review your details before confirming</p>
            </div>
            
            <div class="confirm-body">
                <?php if ($error): ?>
                    <div class="alert alert-error">
                        <i class="fas fa-exclamation-circle"></i>
                        <?php echo htmlspecialchars($error); ?>
                    </div>
                <?php endif; ?>
                
                <div class="booking-summary">
                    <h3 style="color: #2c3e50; margin-bottom: 1rem;">Booking Summary</h3>
                    
                    <div class="summary-item">
                        <span><i class="fas fa-hotel"></i> Property</span>
                        <span><?php echo htmlspecialchars($details['property_name']); ?></span>
                    </div>
                    
                    <div class="summary-item">
                        <span><i class="fas fa-door-open"></i> Room Type</span>
                        <span><?php echo htmlspecialchars($details['room_name']); ?></span>
                    </div>
                    
                    <div class="summary-item">
                        <span><i class="fas fa-map-marker-alt"></i> Location</span>
                        <span><?php echo htmlspecialchars($details['address']); ?></span>
                    </div>
                    
                    <div class="summary-item">
                        <span><i class="fas fa-calendar-check"></i> Check-in</span>
                        <span><?php echo date('M d, Y - h:i A', strtotime($booking['check_in_time'])); ?></span>
                    </div>
                    
                    <div class="summary-item">
                        <span><i class="fas fa-calendar-times"></i> Check-out</span>
                        <span><?php echo date('M d, Y - h:i A', strtotime($booking['check_out_time'])); ?></span>
                    </div>
                    
                    <div class="summary-item">
                        <span><i class="fas fa-clock"></i> Duration</span>
                        <span><?php echo number_format($booking['total_hours'], 1); ?> hours</span>
                    </div>
                    
                    <div class="summary-item">
                        <span><i class="fas fa-users"></i> Guests</span>
                        <span><?php echo $booking['guests']; ?> guest<?php echo $booking['guests'] > 1 ? 's' : ''; ?></span>
                    </div>
                    
                    <?php if ($booking['vehicle_needed']): ?>
                    <div class="summary-item">
                        <span><i class="fas fa-car"></i> Vehicle Service</span>
                        <span><?php echo ucfirst($booking['vehicle_type']); ?> - ৳<?php echo number_format($booking['vehicle_price'], 0); ?></span>
                    </div>
                    <?php endif; ?>
                    
                    <div class="summary-item">
                        <span>Total Amount</span>
                        <span class="value">৳<?php echo number_format($booking['total_price'], 0); ?></span>
                    </div>
                </div>
                
                <div class="terms-section">
                    <h3><i class="fas fa-exclamation-triangle"></i> Important Information</h3>
                    <ul>
                        <li>Please arrive within 30 minutes of your check-in time</li>
                        <li>Valid ID required at check-in</li>
                        <li>Late check-out may incur additional charges</li>
                        <li>Cancellation policy: Free cancellation up to 2 hours before check-in</li>
                        <?php if ($booking['vehicle_needed']): ?>
                        <li>Vehicle will arrive 15 minutes before your check-in time</li>
                        <?php endif; ?>
                    </ul>
                </div>
                
                <form method="POST">
                    <button type="submit" name="confirm_booking" class="btn-confirm">
                        <i class="fas fa-check-circle"></i> Confirm & Book Now
                    </button>
                </form>
                
                <a href="/Rentify/index.php" class="btn-cancel">
                    <i class="fas fa-times"></i> Cancel Booking
                </a>
            </div>
        </div>
    <?php endif; ?>
</div>

<?php include '../includes/footer.php'; ?>