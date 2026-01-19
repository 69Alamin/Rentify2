<?php
session_start();
require_once '../db_conn.php';
require_login();

$user_id = (int)$_SESSION['user_id'];

$sql = "SELECT b.*, r.room_number, rt.name AS room_type, p.name AS property_name
        FROM bookings b
        LEFT JOIN rooms r ON b.room_id = r.id
        LEFT JOIN room_types rt ON r.room_type_id = rt.id
        LEFT JOIN properties p ON rt.property_id = p.id
        WHERE b.user_id = $user_id
        ORDER BY b.created_at DESC";

$result = mysqli_query($conn, $sql);

include '../includes/header.php';
include '../includes/navbar.php';
?>
<main class="page">
    <h2>My Bookings</h2>
    
    <?php if ($result && mysqli_num_rows($result) > 0): ?>
        <table class="table">
            <thead>
                <tr>
                    <th>Booking ID</th>
                    <th>Property</th>
                    <th>Room</th>
                    <th>Check-in</th>
                    <th>Check-out</th>
                    <th>Status</th>
                    <th>Payment</th>
                    <th>Total</th>
                </tr>
            </thead>
            <tbody>
            <?php while ($booking = mysqli_fetch_assoc($result)): ?>
                <tr>
                    <td><?php echo (int)$booking['id']; ?></td>
                    <td><?php echo htmlspecialchars($booking['property_name'] ?? 'N/A'); ?></td>
                    <td><?php echo htmlspecialchars($booking['room_number'] ?? 'N/A'); ?></td>
                    <td><?php echo htmlspecialchars($booking['check_in_time']); ?></td>
                    <td><?php echo htmlspecialchars($booking['check_out_time']); ?></td>
                    <td><?php echo htmlspecialchars($booking['booking_status']); ?></td>
                    <td><?php echo htmlspecialchars($booking['payment_status']); ?></td>
                    <td>৳<?php echo number_format($booking['total_price'], 2); ?></td>
                </tr>
            <?php endwhile; ?>
            </tbody>
        </table>
    <?php else: ?>
        <p>You haven't made any bookings yet.</p>
        <a href="/Rentify/properties/list.php" class="btn-primary">Browse Properties</a>
    <?php endif; ?>
</main>
<?php include '../includes/footer.php'; ?>