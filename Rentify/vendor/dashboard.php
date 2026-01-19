<?php
session_start();
require_once '../db_conn.php';
if ($_SESSION['user_type'] !== 'vendor') die('Access Denied');

$vendor_id = (int)$_SESSION['user_id'];

// Stats for this specific vendor
$prop_count = mysqli_fetch_assoc(mysqli_query($conn, "SELECT COUNT(*) as c FROM properties WHERE vendor_id = $vendor_id"))['c'];
$earnings = mysqli_fetch_assoc(mysqli_query($conn, "SELECT SUM(total_price) as s FROM bookings b JOIN rooms r ON b.room_id = r.id JOIN room_types rt ON r.room_type_id = rt.id JOIN properties p ON rt.property_id = p.id WHERE p.vendor_id = $vendor_id AND b.payment_status = 'paid'"))['s'];

// Pending bookings count
$pending_query = "
    SELECT COUNT(*) as cnt FROM bookings b
    JOIN rooms r ON b.room_id = r.id
    JOIN room_types rt ON r.room_type_id = rt.id
    JOIN properties p ON rt.property_id = p.id
    WHERE p.vendor_id = ? AND b.booking_status = 'pending'
";
$stmt_pending = mysqli_prepare($conn, $pending_query);
mysqli_stmt_bind_param($stmt_pending, 'i', $vendor_id);
mysqli_stmt_execute($stmt_pending);
$pending_count = mysqli_fetch_assoc(mysqli_stmt_get_result($stmt_pending))['cnt'];
mysqli_stmt_close($stmt_pending);

include '../includes/header.php';
include '../includes/navbar.php';
?>
<main class="admin-main">
    <div class="stats-grid">
        <div class="stat-card"><h3>Properties</h3><p><?php echo $prop_count; ?></p></div>
        <div class="stat-card"><h3>Total Earnings</h3><p>৳<?php echo number_format($earnings, 2); ?></p></div>
        <div class="stat-card" style="background: <?php echo $pending_count > 0 ? '#ffc107' : '#28a745'; ?>;">
            <h3>⏳ Pending Approvals</h3>
            <p style="font-size: 2rem; color: white;"><?php echo $pending_count; ?></p>
        </div>
    </div>
    
    <div style="margin-top: 2rem;">
        <a href="add_property.php" class="btn-primary">Add New Property</a>
        <a href="/Rentify/properties/list.php?mine=1" class="btn-secondary">Manage Existing</a>
        <?php if ($pending_count > 0): ?>
            <a href="bookings.php" class="btn-warning" style="background: #ffc107; color: #333;">📦 Review <?php echo $pending_count; ?> Pending Booking<?php echo $pending_count !== 1 ? 's' : ''; ?></a>
        <?php else: ?>
            <a href="bookings.php" class="btn-secondary">📦 View All Bookings</a>
        <?php endif; ?>
    </div>
</main>