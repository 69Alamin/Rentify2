<?php
session_start();
require_once '../db_conn.php';
require_admin();

include '../includes/header.php';
include '../includes/navbar.php';

// quick stats
$stats = [
    'total_users'        => 0,
    'total_properties'   => 0,
    'total_bookings'     => 0,
    'total_revenue'      => 0.00,
    'pending_bookings'   => 0,
    'verified_properties' => 0,
];

$q = mysqli_query($conn, "SELECT COUNT(*) AS c FROM users");
$stats['total_users'] = (int) mysqli_fetch_assoc($q)['c'];

$q = mysqli_query($conn, "SELECT COUNT(*) AS c FROM properties");
$stats['total_properties'] = (int) mysqli_fetch_assoc($q)['c'];

$q = mysqli_query($conn, "SELECT COUNT(*) AS c FROM properties WHERE is_verified = 1");
$stats['verified_properties'] = (int) mysqli_fetch_assoc($q)['c'];

$q = mysqli_query($conn, "SELECT COUNT(*) AS c FROM bookings");
$stats['total_bookings'] = (int) mysqli_fetch_assoc($q)['c'];

$q = mysqli_query($conn,
    "SELECT COALESCE(SUM(total_price),0) AS s FROM bookings WHERE payment_status = 'paid'"
);
$stats['total_revenue'] = (float) mysqli_fetch_assoc($q)['s'];

$q = mysqli_query($conn,
    "SELECT COUNT(*) AS c FROM bookings 
     WHERE booking_status IN ('confirmed','active')"
);
$stats['pending_bookings'] = (int) mysqli_fetch_assoc($q)['c'];

// Latest activity
$latest_bookings = mysqli_query($conn,
    "SELECT b.*, u.full_name, p.name AS property_name
     FROM bookings b
     LEFT JOIN users u      ON b.user_id = u.id
     LEFT JOIN rooms r      ON b.room_id = r.id
     LEFT JOIN room_types t ON r.room_type_id = t.id
     LEFT JOIN properties p ON t.property_id = p.id
     ORDER BY b.created_at DESC
     LIMIT 5"
);

$latest_users = mysqli_query($conn,
    "SELECT id, full_name, email, user_type, created_at
     FROM users ORDER BY id DESC LIMIT 5"
);

include '../includes/header.php';
?>
<style>
.admin-layout{display:grid;grid-template-columns:240px 1fr;min-height:100vh;}
.admin-sidebar{background:#111827;color:#f9fafb;padding:1.5rem;}
.admin-sidebar a{color:#e5e7eb;text-decoration:none;display:block;margin:.5rem 0;padding:.5rem;border-radius:4px;transition:background .2s;}
.admin-sidebar a:hover{background:#1f2937;text-decoration:none;}
.admin-main{background:#f3f4f6;padding:2rem;}
.cards{display:grid;grid-template-columns:repeat(auto-fit,minmax(180px,1fr));gap:1rem;margin-bottom:2rem;}
.card{background:#fff;border-radius:.5rem;padding:1.5rem;box-shadow:0 1px 3px rgba(0,0,0,.1);cursor:pointer;transition:transform .2s;}
.card:hover{transform:translateY(-2px);box-shadow:0 4px 8px rgba(0,0,0,.15);}
.card h3{margin:0 0 .5rem;font-size:.9rem;color:#6b7280;}
.card .value{font-size:2rem;font-weight:bold;color:#1f2937;}
.section{background:#fff;border-radius:.5rem;padding:1.5rem;margin-bottom:1.5rem;box-shadow:0 1px 3px rgba(0,0,0,.1);}
</style>

<div class="admin-layout">
    <aside class="admin-sidebar">
        <h2>Rentify Admin</h2>
        <p style="font-size:.9rem;margin:.5rem 0 1rem;">
            <?php echo htmlspecialchars($_SESSION['name']); ?>
        </p>
        <nav>
            <a href="/Rentify/admin/dashboard.php" style="background:#1f2937;">📊 Dashboard</a>
            <a href="/Rentify/admin/users.php">👥 Users</a>
            <a href="/Rentify/admin/properties.php">🏢 Properties</a>
            <a href="/Rentify/admin/bookings.php">📅 Bookings</a>
            <a href="/Rentify/admin/transactions.php">💰 Transactions</a>
            <a href="/Rentify/auth/logout.php">🚪 Logout</a>
        </nav>
    </aside>
    
    <main class="admin-main">
        <h1>Admin Dashboard</h1>
        
        <div class="cards">
            <a href="/Rentify/admin/users.php" style="text-decoration:none;">
                <div class="card">
                    <h3>Total Users</h3>
                    <div class="value"><?php echo $stats['total_users']; ?></div>
                </div>
            </a>
            
            <a href="/Rentify/admin/properties.php" style="text-decoration:none;">
                <div class="card">
                    <h3>Total Properties</h3>
                    <div class="value"><?php echo $stats['total_properties']; ?></div>
                </div>
            </a>
            
            <div class="card">
                <h3>Verified Properties</h3>
                <div class="value"><?php echo $stats['verified_properties']; ?></div>
            </div>
            
            <a href="/Rentify/admin/bookings.php" style="text-decoration:none;">
                <div class="card">
                    <h3>Total Bookings</h3>
                    <div class="value"><?php echo $stats['total_bookings']; ?></div>
                </div>
            </a>
            
            <div class="card">
                <h3>Active Bookings</h3>
                <div class="value"><?php echo $stats['pending_bookings']; ?></div>
            </div>
            
            <div class="card">
                <h3>Total Revenue</h3>
                <div class="value">৳<?php echo number_format($stats['total_revenue'],0); ?></div>
            </div>
        </div>

        <div class="section">
            <h2>Recent Bookings</h2>
            <table class="table">
                <thead>
                    <tr>
                        <th>ID</th>
                        <th>Customer</th>
                        <th>Property</th>
                        <th>Check-in</th>
                        <th>Status</th>
                        <th>Payment</th>
                        <th>Total</th>
                    </tr>
                </thead>
                <tbody>
                <?php if ($latest_bookings && mysqli_num_rows($latest_bookings) > 0): ?>
                    <?php while ($b = mysqli_fetch_assoc($latest_bookings)): ?>
                        <tr>
                            <td><?php echo (int) $b['id']; ?></td>
                            <td><?php echo htmlspecialchars($b['full_name'] ?? 'N/A'); ?></td>
                            <td><?php echo htmlspecialchars($b['property_name'] ?? 'N/A'); ?></td>
                            <td><?php echo date('M d, h:i A', strtotime($b['check_in_time'])); ?></td>
                            <td>
                                <span class="badge badge-<?php 
                                    echo $b['booking_status'] === 'completed' ? 'success' : 
                                        ($b['booking_status'] === 'cancelled' ? 'danger' : 'warning'); 
                                ?>">
                                    <?php echo htmlspecialchars($b['booking_status']); ?>
                                </span>
                            </td>
                            <td><?php echo htmlspecialchars($b['payment_status']); ?></td>
                            <td>৳<?php echo number_format($b['total_price'],2); ?></td>
                        </tr>
                    <?php endwhile; ?>
                <?php else: ?>
                    <tr><td colspan="7">No bookings yet.</td></tr>
                <?php endif; ?>
                </tbody>
            </table>
            <a href="/Rentify/admin/bookings.php" class="btn-primary" style="margin-top:1rem;display:inline-block;">View All Bookings</a>
        </div>

        <div class="section">
            <h2>Newest Users</h2>
            <table class="table">
                <thead>
                    <tr>
                        <th>ID</th>
                        <th>Name</th>
                        <th>Email</th>
                        <th>Type</th>
                        <th>Joined</th>
                    </tr>
                </thead>
                <tbody>
                <?php if ($latest_users && mysqli_num_rows($latest_users) > 0): ?>
                    <?php while ($u = mysqli_fetch_assoc($latest_users)): ?>
                        <tr>
                            <td><?php echo (int) $u['id']; ?></td>
                            <td><?php echo htmlspecialchars($u['full_name']); ?></td>
                            <td><?php echo htmlspecialchars($u['email']); ?></td>
                            <td>
                                <span class="badge badge-<?php 
                                    echo $u['user_type'] === 'admin' ? 'danger' : 
                                        ($u['user_type'] === 'vendor' ? 'warning' : 'success'); 
                                ?>">
                                    <?php echo htmlspecialchars($u['user_type']); ?>
                                </span>
                            </td>
                            <td><?php echo date('M d, Y', strtotime($u['created_at'])); ?></td>
                        </tr>
                    <?php endwhile; ?>
                <?php else: ?>
                    <tr><td colspan="5">No users yet.</td></tr>
                <?php endif; ?>
                </tbody>
            </table>
            <a href="/Rentify/admin/users.php" class="btn-primary" style="margin-top:1rem;display:inline-block;">View All Users</a>
        </div>
    </main>
</div>

<?php include '../includes/footer.php'; ?>