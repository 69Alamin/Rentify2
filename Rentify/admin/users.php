<?php
session_start();
require_once '../db_conn.php';
require_admin();

$success = '';
$error = '';

// Handle user actions
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!verify_csrf_token($_POST['csrf_token'] ?? '')) {
        $error = 'Invalid request';
    } else {
        $action = $_POST['action'] ?? '';
        $user_id = (int)($_POST['user_id'] ?? 0);
        
        if ($user_id > 0) {
            switch ($action) {
                case 'delete':
                    $sql = "DELETE FROM users WHERE id = ? AND user_type != 'admin'";
                    if (db_query($sql, 'i', [$user_id])) {
                        $success = 'User deleted successfully';
                    } else {
                        $error = 'Failed to delete user';
                    }
                    break;
                    
                case 'change_type':
                    $new_type = $_POST['new_type'] ?? '';
                    if (in_array($new_type, ['customer', 'vendor', 'driver', 'admin'])) {
                        $sql = "UPDATE users SET user_type = ? WHERE id = ?";
                        if (db_query($sql, 'si', [$new_type, $user_id])) {
                            $success = 'User type updated successfully';
                        } else {
                            $error = 'Failed to update user type';
                        }
                    }
                    break;
                    
                case 'toggle_status':
                    $sql = "UPDATE users SET is_active = NOT is_active WHERE id = ?";
                    if (db_query($sql, 'i', [$user_id])) {
                        $success = 'User status updated';
                    } else {
                        $error = 'Failed to update status';
                    }
                    break;
            }
        }
    }
}

// Fetch all users
$users_sql = "SELECT u.*, 
              COUNT(DISTINCT b.id) as total_bookings,
              COALESCE(SUM(b.total_price), 0) as total_spent
              FROM users u
              LEFT JOIN bookings b ON u.id = b.user_id
              GROUP BY u.id
              ORDER BY u.created_at DESC";
$users = mysqli_query($conn, $users_sql);

include '../includes/header.php';
include '../includes/navbar.php';
?>
<style>
.admin-layout{display:grid;grid-template-columns:240px 1fr;min-height:100vh;}
.admin-sidebar{background:#111827;color:#f9fafb;padding:1.5rem;}
.admin-sidebar a{color:#e5e7eb;text-decoration:none;display:block;margin:.5rem 0;padding:.5rem;border-radius:4px;}
.admin-sidebar a:hover{background:#1f2937;}
.admin-main{background:#f3f4f6;padding:2rem;}
.action-btns{display:flex;gap:.5rem;}
.btn-sm{padding:.25rem .75rem;font-size:.875rem;border:none;border-radius:4px;cursor:pointer;}
.btn-danger{background:#dc2626;color:white;}
.btn-warning{background:#f59e0b;color:white;}
.btn-info{background:#0891b2;color:white;}
.modal{display:none;position:fixed;top:0;left:0;width:100%;height:100%;background:rgba(0,0,0,0.5);align-items:center;justify-content:center;}
.modal.active{display:flex;}
.modal-content{background:white;padding:2rem;border-radius:8px;max-width:500px;width:90%;}
</style>

<div class="admin-layout">
    <aside class="admin-sidebar">
        <h2>Rentify Admin</h2>
        <p style="font-size:.9rem;margin:.5rem 0 1rem;">
            <?php echo htmlspecialchars($_SESSION['name']); ?>
        </p>
        <nav>
            <a href="/Rentify/admin/dashboard.php">📊 Dashboard</a>
            <a href="/Rentify/admin/users.php" style="background:#1f2937;">👥 Users</a>
            <a href="/Rentify/admin/properties.php">🏢 Properties</a>
            <a href="/Rentify/admin/bookings.php">📅 Bookings</a>
            <a href="/Rentify/admin/transactions.php">💰 Transactions</a>
            <a href="/Rentify/auth/logout.php">🚪 Logout</a>
        </nav>
    </aside>
    
    <main class="admin-main">
        <h1>User Management</h1>
        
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
                        <th>Name</th>
                        <th>Email</th>
                        <th>Phone</th>
                        <th>Type</th>
                        <th>Bookings</th>
                        <th>Total Spent</th>
                        <th>Joined</th>
                        <th>Actions</th>
                    </tr>
                </thead>
                <tbody>
                    <?php if ($users && mysqli_num_rows($users) > 0): ?>
                        <?php while ($user = mysqli_fetch_assoc($users)): ?>
                            <tr>
                                <td><?php echo (int)$user['id']; ?></td>
                                <td><?php echo htmlspecialchars($user['full_name']); ?></td>
                                <td><?php echo htmlspecialchars($user['email']); ?></td>
                                <td><?php echo htmlspecialchars($user['phone']); ?></td>
                                <td>
                                    <span class="badge badge-<?php 
                                        echo $user['user_type'] === 'admin' ? 'danger' : 
                                            ($user['user_type'] === 'vendor' ? 'warning' : 'success'); 
                                    ?>">
                                        <?php echo htmlspecialchars($user['user_type']); ?>
                                    </span>
                                </td>
                                <td><?php echo (int)$user['total_bookings']; ?></td>
                                <td>৳<?php echo number_format($user['total_spent'], 2); ?></td>
                                <td><?php echo date('M d, Y', strtotime($user['created_at'])); ?></td>
                                <td>
                                    <div class="action-btns">
                                        <button class="btn-sm btn-info" onclick="openChangeTypeModal(<?php echo $user['id']; ?>, '<?php echo htmlspecialchars($user['user_type']); ?>')">
                                            Change Type
                                        </button>
                                        <?php if ($user['user_type'] !== 'admin'): ?>
                                            <form method="post" style="display:inline;" onsubmit="return confirm('Delete this user?');">
                                                <input type="hidden" name="csrf_token" value="<?php echo generate_csrf_token(); ?>">
                                                <input type="hidden" name="action" value="delete">
                                                <input type="hidden" name="user_id" value="<?php echo $user['id']; ?>">
                                                <button type="submit" class="btn-sm btn-danger">Delete</button>
                                            </form>
                                        <?php endif; ?>
                                    </div>
                                </td>
                            </tr>
                        <?php endwhile; ?>
                    <?php else: ?>
                        <tr><td colspan="9">No users found</td></tr>
                    <?php endif; ?>
                </tbody>
            </table>
        </div>
    </main>
</div>

<!-- Change Type Modal -->
<div id="changeTypeModal" class="modal">
    <div class="modal-content">
        <h2>Change User Type</h2>
        <form method="post">
            <input type="hidden" name="csrf_token" value="<?php echo generate_csrf_token(); ?>">
            <input type="hidden" name="action" value="change_type">
            <input type="hidden" name="user_id" id="modalUserId">
            
            <label>New User Type
                <select name="new_type" id="modalUserType" required>
                    <option value="customer">Customer</option>
                    <option value="vendor">Vendor</option>
                    <option value="driver">Driver</option>
                    <option value="admin">Admin</option>
                </select>
            </label>
            
            <div style="display:flex;gap:1rem;margin-top:1rem;">
                <button type="submit" class="btn-primary">Update</button>
                <button type="button" class="btn-secondary" onclick="closeChangeTypeModal()">Cancel</button>
            </div>
        </form>
    </div>
</div>

<script>
function openChangeTypeModal(userId, currentType) {
    document.getElementById('modalUserId').value = userId;
    document.getElementById('modalUserType').value = currentType;
    document.getElementById('changeTypeModal').classList.add('active');
}

function closeChangeTypeModal() {
    document.getElementById('changeTypeModal').classList.remove('active');
}
</script>

<?php include '../includes/footer.php'; ?>