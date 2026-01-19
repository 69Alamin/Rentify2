<?php
session_start();
require_once '../db_conn.php';
require_admin();

// Fetch all transactions (bookings with payment info)
$transactions_sql = "SELECT b.id, b.total_price, b.payment_status, b.created_at,
                     u.full_name as customer_name,
                     p.name as property_name,
                     b.check_in_time, b.check_out_time
                     FROM bookings b
                     LEFT JOIN users u ON b.user_id = u.id
                     LEFT JOIN rooms r ON b.room_id = r.id
                     LEFT JOIN room_types rt ON r.room_type_id = rt.id
                     LEFT JOIN properties p ON rt.property_id = p.id
                     ORDER BY b.created_at DESC";
$transactions = mysqli_query($conn, $transactions_sql);

// Calculate totals
$totals = [
    'total' => 0,
    'paid' => 0,
    'pending' => 0,
    'refunded' => 0
];

$totals_sql = "SELECT 
               SUM(total_price) as total,
               SUM(CASE WHEN payment_status = 'paid' THEN total_price ELSE 0 END) as paid,
               SUM(CASE WHEN payment_status = 'pending' THEN total_price ELSE 0 END) as pending,
               SUM(CASE WHEN payment_status = 'refunded' THEN total_price ELSE 0 END) as refunded
               FROM bookings";
$result = mysqli_query($conn, $totals_sql);
if ($result) {
    $totals = mysqli_fetch_assoc($result);
}

include '../includes/header.php';
include '../includes/navbar.php';
?>
<style>
.admin-layout{display:grid;grid-template-columns:240px 1fr;min-height:100vh;}
.admin-sidebar{background:#111827;color:#f9fafb;padding:1.5rem;}
.admin-sidebar a{color:#e5e7eb;text-decoration:none;display:block;margin:.5rem 0;padding:.5rem;border-radius:4px;}
.admin-sidebar a:hover{background:#1f2937;}
.admin-main{background:#f3f4f6;padding:2rem;}
.stats-row{display:grid;grid-template-columns:repeat(auto-fit,minmax(200px,1fr));gap:1rem;margin-bottom:2rem;}
.stat-box{background:white;padding:1.5rem;border-radius:8px;box-shadow:0 1px 3px rgba(0,0,0,.1);}
.stat-box h3{margin:0 0 .5rem;font-size:.9rem;color:#6b7280;}
.stat-box .amount{font-size:1.5rem;font-weight:bold;color:#1f2937;}
</style>

<div class="admin-layout">
    <aside class="admin-sidebar">
        <h2>Rentify Admin</h2>
        <p style="font-size:.9rem;margin:.5rem 0 1rem;">
            <?php echo htmlspecialchars($_SESSION['name']); ?>
        </p>
        <nav>
            <a href="/Rentify/admin/dashboard.php">📊 Dashboard</a>
            <a href="/Rentify/admin/users.php">👥 Users</a>
            <a href="/Rentify/admin/properties.php">🏢 Properties</a>
            <a href="/Rentify/admin/bookings.php">📅 Bookings</a>
            <a href="/Rentify/admin/transactions.php" style="background:#1f2937;">💰 Transactions</a>
            <a href="/Rentify/auth/logout.php">🚪 Logout</a>
        </nav>
    </aside>
    
    <main class="admin-main">
        <h1>Transaction Overview</h1>
        
        <div class="stats-row">
            <div class="stat-box">
                <h3>Total Transactions</h3>
                <div class="amount">৳<?php echo number_format($totals['total'] ?? 0, 2); ?></div>
            </div>
            <div class="stat-box">
                <h3>Paid</h3>
                <div class="amount" style="color:#16a34a;">৳<?php echo number_format($totals['paid'] ?? 0, 2); ?></div>
            </div>
            <div class="stat-box">
                <h3>Pending</h3>
                <div class="amount" style="color:#f59e0b;">৳<?php echo number_format($totals['pending'] ?? 0, 2); ?></div>
            </div>
            <div class="stat-box">
                <h3>Refunded</h3>
                <div class="amount" style="color:#dc2626;">৳<?php echo number_format($totals['refunded'] ?? 0, 2); ?></div>
            </div>
        </div>
        
        <div style="background:white;padding:1.5rem;border-radius:8px;margin-top:1rem;">
            <h2>All Transactions</h2>
            <table class="table">
                <thead>
                    <tr>
                        <th>Transaction ID</th>
                        <th>Date</th>
                        <th>Customer</th>
                        <th>Property</th>
                        <th>Period</th>
                        <th>Amount</th>
                        <th>Payment Status</th>
                    </tr>
                </thead>
                <tbody>
                    <?php if ($transactions && mysqli_num_rows($transactions) > 0): ?>
                        <?php while ($trans = mysqli_fetch_assoc($transactions)): ?>
                            <tr>
                                <td>#<?php echo (int)$trans['id']; ?></td>
                                <td><?php echo date('M d, Y', strtotime($trans['created_at'])); ?></td>
                                <td><?php echo htmlspecialchars($trans['customer_name'] ?? 'N/A'); ?></td>
                                <td><?php echo htmlspecialchars($trans['property_name'] ?? 'N/A'); ?></td>
                                <td>
                                    <?php 
                                    $checkin = new DateTime($trans['check_in_time']);
                                    $checkout = new DateTime($trans['check_out_time']);
                                    $diff = $checkin->diff($checkout);
                                    $hours = ($diff->days * 24) + $diff->h;
                                    echo $hours . ' hours';
                                    ?>
                                </td>
                                <td>৳<?php echo number_format($trans['total_price'], 2); ?></td>
                                <td>
                                    <span class="badge badge-<?php 
                                        echo $trans['payment_status'] === 'paid' ? 'success' : 
                                            ($trans['payment_status'] === 'refunded' ? 'danger' : 'warning'); 
                                    ?>">
                                        <?php echo htmlspecialchars($trans['payment_status']); ?>
                                    </span>
                                </td>
                            </tr>
                        <?php endwhile; ?>
                    <?php else: ?>
                        <tr><td colspan="7">No transactions found</td></tr>
                    <?php endif; ?>
                </tbody>
            </table>
        </div>
    </main>
</div>

<?php include '../includes/footer.php'; ?>