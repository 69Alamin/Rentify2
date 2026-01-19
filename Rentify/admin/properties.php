<?php
session_start();
require_once '../db_conn.php';
require_admin();

$success = '';
$error = '';

// Handle property actions
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!verify_csrf_token($_POST['csrf_token'] ?? '')) {
        $error = 'Invalid request';
    } else {
        $action = $_POST['action'] ?? '';
        $property_id = (int)($_POST['property_id'] ?? 0);
        
        if ($property_id > 0) {
            switch ($action) {
                case 'verify':
                    $sql = "UPDATE properties SET is_verified = 1 WHERE id = ?";
                    if (db_query($sql, 'i', [$property_id])) {
                        $success = 'Property verified successfully';
                    } else {
                        $error = 'Failed to verify property';
                    }
                    break;
                    
                case 'unverify':
                    $sql = "UPDATE properties SET is_verified = 0 WHERE id = ?";
                    if (db_query($sql, 'i', [$property_id])) {
                        $success = 'Property unverified';
                    } else {
                        $error = 'Failed to unverify property';
                    }
                    break;
                    
                case 'delete':
                    // First check if property has bookings
                    $check_sql = "SELECT COUNT(*) as cnt FROM bookings b
                                 JOIN rooms r ON b.room_id = r.id
                                 JOIN room_types rt ON r.room_type_id = rt.id
                                 WHERE rt.property_id = ?";
                    $check_result = db_query($check_sql, 'i', [$property_id]);
                    $check = mysqli_fetch_assoc($check_result);
                    
                    if ($check['cnt'] > 0) {
                        $error = 'Cannot delete property with existing bookings';
                    } else {
                        $sql = "DELETE FROM properties WHERE id = ?";
                        if (db_query($sql, 'i', [$property_id])) {
                            $success = 'Property deleted successfully';
                        } else {
                            $error = 'Failed to delete property';
                        }
                    }
                    break;
            }
        }
    }
}

// Fetch all properties with stats
$props_sql = "SELECT p.*, u.full_name as vendor_name,
              COUNT(DISTINCT rt.id) as room_types,
              COUNT(DISTINCT r.id) as total_rooms,
              COUNT(DISTINCT b.id) as total_bookings
              FROM properties p
              LEFT JOIN users u ON p.vendor_id = u.id
              LEFT JOIN room_types rt ON rt.property_id = p.id
              LEFT JOIN rooms r ON r.room_type_id = rt.id
              LEFT JOIN bookings b ON b.room_id = r.id
              GROUP BY p.id
              ORDER BY p.id DESC";
$properties = mysqli_query($conn, $props_sql);

include '../includes/header.php';
include '../includes/navbar.php';
?>
<style>
.admin-layout{display:grid;grid-template-columns:240px 1fr;min-height:100vh;}
.admin-sidebar{background:#111827;color:#f9fafb;padding:1.5rem;}
.admin-sidebar a{color:#e5e7eb;text-decoration:none;display:block;margin:.5rem 0;padding:.5rem;border-radius:4px;}
.admin-sidebar a:hover{background:#1f2937;}
.admin-main{background:#f3f4f6;padding:2rem;}
.action-btns{display:flex;gap:.5rem;flex-wrap:wrap;}
.btn-sm{padding:.25rem .75rem;font-size:.875rem;border:none;border-radius:4px;cursor:pointer;}
.btn-success{background:#16a34a;color:white;}
.btn-danger{background:#dc2626;color:white;}
.btn-warning{background:#f59e0b;color:white;}
.verified{color:#16a34a;font-weight:bold;}
.unverified{color:#dc2626;font-weight:bold;}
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
            <a href="/Rentify/admin/properties.php" style="background:#1f2937;">🏢 Properties</a>
            <a href="/Rentify/admin/bookings.php">📅 Bookings</a>
            <a href="/Rentify/admin/transactions.php">💰 Transactions</a>
            <a href="/Rentify/auth/logout.php">🚪 Logout</a>
        </nav>
    </aside>
    
    <main class="admin-main">
        <h1>Property Management</h1>
        
        <?php if ($success): ?>
            <div class="alert alert-success"><?php echo htmlspecialchars($success); ?></div>
        <?php endif; ?>
        <?php if ($error): ?>
            <div class="alert alert-error"><?php echo htmlspecialchars($error); ?></div>
        <?php endif; ?>
        
        <div style="background:white;padding:1.5rem;border-radius:8px;margin-top:1rem;">
            <table class="table">
                <thead>
                    <tr>
                        <th>ID</th>
                        <th>Property Name</th>
                        <th>Type</th>
                        <th>Vendor</th>
                        <th>Address</th>
                        <th>Room Types</th>
                        <th>Total Rooms</th>
                        <th>Bookings</th>
                        <th>Status</th>
                        <th>Actions</th>
                    </tr>
                </thead>
                <tbody>
                    <?php if ($properties && mysqli_num_rows($properties) > 0): ?>
                        <?php while ($prop = mysqli_fetch_assoc($properties)): ?>
                            <tr>
                                <td><?php echo (int)$prop['id']; ?></td>
                                <td><?php echo htmlspecialchars($prop['name']); ?></td>
                                <td><?php echo htmlspecialchars($prop['property_type']); ?></td>
                                <td><?php echo htmlspecialchars($prop['vendor_name'] ?? 'N/A'); ?></td>
                                <td><?php echo htmlspecialchars(substr($prop['address'], 0, 30)); ?>...</td>
                                <td><?php echo (int)$prop['room_types']; ?></td>
                                <td><?php echo (int)$prop['total_rooms']; ?></td>
                                <td><?php echo (int)$prop['total_bookings']; ?></td>
                                <td>
                                    <?php if ($prop['is_verified']): ?>
                                        <span class="verified">✓ Verified</span>
                                    <?php else: ?>
                                        <span class="unverified">✗ Unverified</span>
                                    <?php endif; ?>
                                </td>
                                <td>
                                    <div class="action-btns">
                                        <a href="/Rentify/properties/view.php?id=<?php echo $prop['id']; ?>" 
                                           class="btn-sm btn-info" target="_blank">View</a>
                                        
                                        <?php if (!$prop['is_verified']): ?>
                                            <form method="post" style="display:inline;">
                                                <input type="hidden" name="csrf_token" value="<?php echo generate_csrf_token(); ?>">
                                                <input type="hidden" name="action" value="verify">
                                                <input type="hidden" name="property_id" value="<?php echo $prop['id']; ?>">
                                                <button type="submit" class="btn-sm btn-success">Verify</button>
                                            </form>
                                        <?php else: ?>
                                            <form method="post" style="display:inline;">
                                                <input type="hidden" name="csrf_token" value="<?php echo generate_csrf_token(); ?>">
                                                <input type="hidden" name="action" value="unverify">
                                                <input type="hidden" name="property_id" value="<?php echo $prop['id']; ?>">
                                                <button type="submit" class="btn-sm btn-warning">Unverify</button>
                                            </form>
                                        <?php endif; ?>
                                        
                                        <form method="post" style="display:inline;" 
                                              onsubmit="return confirm('Delete this property? This cannot be undone!');">
                                            <input type="hidden" name="csrf_token" value="<?php echo generate_csrf_token(); ?>">
                                            <input type="hidden" name="action" value="delete">
                                            <input type="hidden" name="property_id" value="<?php echo $prop['id']; ?>">
                                            <button type="submit" class="btn-sm btn-danger">Delete</button>
                                        </form>
                                    </div>
                                </td>
                            </tr>
                        <?php endwhile; ?>
                    <?php else: ?>
                        <tr><td colspan="10">No properties found</td></tr>
                    <?php endif; ?>
                </tbody>
            </table>
        </div>
    </main>
</div>

<?php include '../includes/footer.php'; ?>