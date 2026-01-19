<?php
session_start();
require_once '../db_conn.php';

// Only vendors can access
if ($_SESSION['user_type'] !== 'vendor') {
    header('Location: /Rentify/home.php');
    exit();
}

$vendor_id = (int)$_SESSION['user_id'];
$success = '';
$error = '';

// Handle booking actions (approve/reject)
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action'])) {
    $booking_id = (int)$_POST['booking_id'];
    $action = $_POST['action'];
    
    // Verify this booking belongs to vendor's property
    $verify_query = "
        SELECT b.id FROM bookings b
        JOIN rooms r ON b.room_id = r.id
        JOIN room_types rt ON r.room_type_id = rt.id
        JOIN properties p ON rt.property_id = p.id
        WHERE b.id = ? AND p.vendor_id = ?
    ";
    $stmt_verify = mysqli_prepare($conn, $verify_query);
    mysqli_stmt_bind_param($stmt_verify, 'ii', $booking_id, $vendor_id);
    mysqli_stmt_execute($stmt_verify);
    $verify_result = mysqli_stmt_get_result($stmt_verify);
    
    if (mysqli_num_rows($verify_result) === 0) {
        $error = 'Booking not found or unauthorized access';
    } else {
        if ($action === 'approve') {
            // Update booking status to confirmed
            $update_query = "UPDATE bookings SET booking_status = 'confirmed' WHERE id = ?";
            $stmt_update = mysqli_prepare($conn, $update_query);
            mysqli_stmt_bind_param($stmt_update, 'i', $booking_id);
            
            if (mysqli_stmt_execute($stmt_update)) {
                // Update room status to occupied
                $room_update = "
                    UPDATE rooms SET status = 'occupied' 
                    WHERE id = (SELECT room_id FROM bookings WHERE id = ?)
                ";
                $stmt_room = mysqli_prepare($conn, $room_update);
                mysqli_stmt_bind_param($stmt_room, 'i', $booking_id);
                mysqli_stmt_execute($stmt_room);
                mysqli_stmt_close($stmt_room);
                
                $success = 'Booking approved successfully!';
            } else {
                $error = 'Failed to approve booking';
            }
            mysqli_stmt_close($stmt_update);
            
        } elseif ($action === 'reject') {
            // Update booking status to cancelled
            $update_query = "UPDATE bookings SET booking_status = 'cancelled' WHERE id = ?";
            $stmt_update = mysqli_prepare($conn, $update_query);
            mysqli_stmt_bind_param($stmt_update, 'i', $booking_id);
            
            if (mysqli_stmt_execute($stmt_update)) {
                // Keep room available
                $room_update = "
                    UPDATE rooms SET status = 'available' 
                    WHERE id = (SELECT room_id FROM bookings WHERE id = ?)
                ";
                $stmt_room = mysqli_prepare($conn, $room_update);
                mysqli_stmt_bind_param($stmt_room, 'i', $booking_id);
                mysqli_stmt_execute($stmt_room);
                mysqli_stmt_close($stmt_room);
                
                $success = 'Booking rejected';
            } else {
                $error = 'Failed to reject booking';
            }
            mysqli_stmt_close($stmt_update);
        }
    }
    mysqli_stmt_close($stmt_verify);
}

// Fetch pending bookings for vendor's properties
$pending_query = "
    SELECT b.*, u.full_name as guest_name, u.email as guest_email,
           p.name as property_name, rt.name as room_type,
           r.room_number
    FROM bookings b
    JOIN users u ON b.user_id = u.id
    JOIN rooms r ON b.room_id = r.id
    JOIN room_types rt ON r.room_type_id = rt.id
    JOIN properties p ON rt.property_id = p.id
    WHERE p.vendor_id = ? AND b.booking_status = 'pending'
    ORDER BY b.created_at DESC
";
$stmt_pending = mysqli_prepare($conn, $pending_query);
mysqli_stmt_bind_param($stmt_pending, 'i', $vendor_id);
mysqli_stmt_execute($stmt_pending);
$pending_bookings = mysqli_stmt_get_result($stmt_pending);

// Fetch confirmed/active bookings
$confirmed_query = "
    SELECT b.*, u.full_name as guest_name,
           p.name as property_name, rt.name as room_type,
           r.room_number
    FROM bookings b
    JOIN users u ON b.user_id = u.id
    JOIN rooms r ON b.room_id = r.id
    JOIN room_types rt ON r.room_type_id = rt.id
    JOIN properties p ON rt.property_id = p.id
    WHERE p.vendor_id = ? AND b.booking_status IN ('confirmed', 'active', 'completed')
    ORDER BY b.check_in_time DESC
    LIMIT 50
";
$stmt_confirmed = mysqli_prepare($conn, $confirmed_query);
mysqli_stmt_bind_param($stmt_confirmed, 'i', $vendor_id);
mysqli_stmt_execute($stmt_confirmed);
$confirmed_bookings = mysqli_stmt_get_result($stmt_confirmed);

include '../includes/header.php';
include '../includes/navbar.php';
?>

<style>
    .vendor-container {
        max-width: 1200px;
        margin: 2rem auto;
        padding: 0 20px;
    }
    
    .section {
        background: white;
        padding: 2rem;
        margin-bottom: 2rem;
        border-radius: 8px;
        box-shadow: 0 2px 10px rgba(0,0,0,0.1);
    }
    
    .section h2 {
        color: #667eea;
        margin-bottom: 1.5rem;
        border-bottom: 2px solid #667eea;
        padding-bottom: 0.5rem;
    }
    
    .booking-card {
        background: #f9f9f9;
        border-left: 4px solid #667eea;
        padding: 1.5rem;
        margin-bottom: 1rem;
        border-radius: 4px;
    }
    
    .booking-card h3 {
        margin: 0 0 0.5rem 0;
        color: #333;
    }
    
    .booking-info {
        display: grid;
        grid-template-columns: 1fr 1fr;
        gap: 1rem;
        margin: 1rem 0;
        font-size: 0.95rem;
    }
    
    .booking-info strong {
        color: #667eea;
    }
    
    .actions {
        display: flex;
        gap: 1rem;
        margin-top: 1rem;
    }
    
    .btn-approve, .btn-reject {
        padding: 0.7rem 1.5rem;
        border: none;
        border-radius: 4px;
        cursor: pointer;
        font-weight: 600;
        transition: all 0.3s;
    }
    
    .btn-approve {
        background: #28a745;
        color: white;
    }
    
    .btn-approve:hover {
        background: #218838;
        transform: translateY(-2px);
    }
    
    .btn-reject {
        background: #dc3545;
        color: white;
    }
    
    .btn-reject:hover {
        background: #c82333;
        transform: translateY(-2px);
    }
    
    .alert {
        padding: 1rem;
        border-radius: 4px;
        margin-bottom: 1.5rem;
    }
    
    .alert-success {
        background: #d4edda;
        color: #155724;
        border-left: 4px solid #28a745;
    }
    
    .alert-error {
        background: #f8d7da;
        color: #721c24;
        border-left: 4px solid #dc3545;
    }
    
    .empty-state {
        text-align: center;
        padding: 3rem;
        color: #999;
    }
    
    .empty-state p {
        font-size: 1.1rem;
    }
</style>

<main class="vendor-container">
    <h1>📦 Booking Management</h1>
    
    <?php if ($success): ?>
        <div class="alert alert-success">✅ <?php echo htmlspecialchars($success); ?></div>
    <?php endif; ?>
    
    <?php if ($error): ?>
        <div class="alert alert-error">❌ <?php echo htmlspecialchars($error); ?></div>
    <?php endif; ?>
    
    <!-- Pending Bookings Section -->
    <div class="section">
        <h2>⏳ Pending Bookings (Need Your Approval)</h2>
        
        <?php if ($pending_bookings && mysqli_num_rows($pending_bookings) > 0): ?>
            <?php while ($booking = mysqli_fetch_assoc($pending_bookings)): ?>
                <div class="booking-card">
                    <h3>📍 <?php echo htmlspecialchars($booking['property_name']); ?> - <?php echo htmlspecialchars($booking['room_type']); ?></h3>
                    
                    <div class="booking-info">
                        <div>
                            <strong>Guest:</strong> <?php echo htmlspecialchars($booking['guest_name']); ?><br>
                            <strong>Email:</strong> <?php echo htmlspecialchars($booking['guest_email']); ?><br>
                            <strong>Room:</strong> <?php echo htmlspecialchars($booking['room_number']); ?>
                        </div>
                        <div>
                            <strong>Check-in:</strong> <?php echo date('M d, Y H:i', strtotime($booking['check_in_time'])); ?><br>
                            <strong>Check-out:</strong> <?php echo date('M d, Y H:i', strtotime($booking['check_out_time'])); ?><br>
                            <strong>Duration:</strong> <?php echo round($booking['total_hours']); ?> hours
                        </div>
                    </div>
                    
                    <div>
                        <strong>Total Price: ৳<?php echo number_format($booking['total_price'], 2); ?></strong>
                    </div>
                    
                    <div class="actions">
                        <form method="POST" style="display: inline;">
                            <input type="hidden" name="booking_id" value="<?php echo $booking['id']; ?>">
                            <input type="hidden" name="action" value="approve">
                            <button type="submit" class="btn-approve">✓ Approve</button>
                        </form>
                        <form method="POST" style="display: inline;">
                            <input type="hidden" name="booking_id" value="<?php echo $booking['id']; ?>">
                            <input type="hidden" name="action" value="reject">
                            <button type="submit" class="btn-reject" onclick="return confirm('Are you sure you want to reject this booking?');">✕ Reject</button>
                        </form>
                    </div>
                </div>
            <?php endwhile; ?>
        <?php else: ?>
            <div class="empty-state">
                <p>🎉 No pending bookings! All bookings have been handled.</p>
            </div>
        <?php endif; ?>
    </div>
    
    <!-- Confirmed Bookings Section -->
    <div class="section">
        <h2>✓ Confirmed & Active Bookings</h2>
        
        <?php if ($confirmed_bookings && mysqli_num_rows($confirmed_bookings) > 0): ?>
            <table style="width: 100%; border-collapse: collapse;">
                <thead>
                    <tr style="background: #f0f0f0;">
                        <th style="padding: 0.8rem; text-align: left; border-bottom: 2px solid #667eea;">Property</th>
                        <th style="padding: 0.8rem; text-align: left; border-bottom: 2px solid #667eea;">Guest</th>
                        <th style="padding: 0.8rem; text-align: left; border-bottom: 2px solid #667eea;">Check-in</th>
                        <th style="padding: 0.8rem; text-align: left; border-bottom: 2px solid #667eea;">Check-out</th>
                        <th style="padding: 0.8rem; text-align: left; border-bottom: 2px solid #667eea;">Status</th>
                        <th style="padding: 0.8rem; text-align: right; border-bottom: 2px solid #667eea;">Total</th>
                    </tr>
                </thead>
                <tbody>
                <?php while ($booking = mysqli_fetch_assoc($confirmed_bookings)): ?>
                    <tr style="border-bottom: 1px solid #eee;">
                        <td style="padding: 0.8rem;"><?php echo htmlspecialchars($booking['property_name']); ?></td>
                        <td style="padding: 0.8rem;"><?php echo htmlspecialchars($booking['guest_name']); ?></td>
                        <td style="padding: 0.8rem;"><?php echo date('M d H:i', strtotime($booking['check_in_time'])); ?></td>
                        <td style="padding: 0.8rem;"><?php echo date('M d H:i', strtotime($booking['check_out_time'])); ?></td>
                        <td style="padding: 0.8rem;">
                            <span style="background: <?php echo $booking['booking_status'] === 'confirmed' ? '#ffc107' : '#28a745'; ?>; color: white; padding: 0.3rem 0.7rem; border-radius: 3px;">
                                <?php echo ucfirst($booking['booking_status']); ?>
                            </span>
                        </td>
                        <td style="padding: 0.8rem; text-align: right;">৳<?php echo number_format($booking['total_price'], 2); ?></td>
                    </tr>
                <?php endwhile; ?>
                </tbody>
            </table>
        <?php else: ?>
            <div class="empty-state">
                <p>No confirmed or active bookings yet.</p>
            </div>
        <?php endif; ?>
    </div>
</main>

<?php include '../includes/footer.php'; ?>
