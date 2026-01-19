<?php
session_start();
require_once '../db_conn.php';
require_admin();

$success = '';
$error = '';

// Handle Booking Actions
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!verify_csrf_token($_POST['csrf_token'] ?? '')) {
        $error = 'Invalid request';
    } else {
        $action = $_POST['action'] ?? '';
        $booking_id = (int)($_POST['booking_id'] ?? 0);
        
        if ($booking_id > 0) {
            if ($action === 'confirm') {
                $sql = "UPDATE bookings SET booking_status = 'confirmed' WHERE id = ?";
                db_query($sql, 'i', [$booking_id]) ? $success = 'Booking confirmed' : $error = 'Update failed';
            } elseif ($action === 'mark_paid') {
                $sql = "UPDATE bookings SET payment_status = 'paid' WHERE id = ?";
                db_query($sql, 'i', [$booking_id]) ? $success = 'Payment marked as paid' : $error = 'Update failed';
            }
        }
    }
}

// Fetch Bookings with Customer and Property info
$sql = "SELECT b.*, u.full_name as customer_name, p.name as property_name 
        FROM bookings b
        JOIN users u ON b.user_id = u.id
        JOIN rooms r ON b.room_id = r.id
        JOIN room_types rt ON r.room_type_id = rt.id
        JOIN properties p ON rt.property_id = p.id
        ORDER BY b.created_at DESC";
$bookings = mysqli_query($conn, $sql);

include '../includes/header.php';
include '../includes/navbar.php';
?>

<div class="admin-container">
    <aside class="sidebar">
        <nav>
            <a href="dashboard.php">Dashboard</a>
            <a href="users.php">Users</a>
            <a href="properties.php">Properties</a>
            <a href="bookings.php" class="active">Bookings</a>
            <a href="transactions.php">Transactions</a>
        </nav>
    </aside>

    <main class="admin-main">
        <h2>Manage Bookings</h2>
        <?php if($success): ?><div class="alert alert-success"><?php echo $success; ?></div><?php endif; ?>
        
        <div class="table-container">
            <table class="table">
                <thead>
                    <tr>
                        <th>ID</th>
                        <th>Customer</th>
                        <th>Property</th>
                        <th>Stay Duration</th>
                        <th>Total</th>
                        <th>Status</th>
                        <th>Payment</th>
                        <th>Actions</th>
                    </tr>
                </thead>
                <tbody>
                    <?php while($b = mysqli_fetch_assoc($bookings)): ?>
                    <tr>
                        <td>#<?php echo $b['id']; ?></td>
                        <td><?php echo htmlspecialchars($b['customer_name']); ?></td>
                        <td><?php echo htmlspecialchars($b['property_name']); ?></td>
                        <td><?php echo $b['check_in_time']; ?> to <?php echo $b['check_out_time']; ?></td>
                        <td>৳<?php echo number_format($b['total_price'], 2); ?></td>
                        <td><span class="badge"><?php echo $b['booking_status']; ?></span></td>
                        <td><span class="badge badge-<?php echo $b['payment_status']=='paid'?'success':'warning'; ?>">
                            <?php echo $b['payment_status']; ?></span></td>
                        <td>
                            <form method="post" style="display:inline;">
                                <input type="hidden" name="csrf_token" value="<?php echo generate_csrf_token(); ?>">
                                <input type="hidden" name="booking_id" value="<?php echo $b['id']; ?>">
                                <?php if($b['booking_status'] == 'pending'): ?>
                                    <button name="action" value="confirm" class="btn-sm btn-primary">Confirm</button>
                                <?php endif; ?>
                                <?php if($b['payment_status'] == 'pending'): ?>
                                    <button name="action" value="mark_paid" class="btn-sm btn-success">Mark Paid</button>
                                <?php endif; ?>
                            </form>
                        </td>
                    </tr>
                    <?php endwhile; ?>
                </tbody>
            </table>
        </div>
    </main>
</div>

<?php include '../includes/footer.php'; ?>