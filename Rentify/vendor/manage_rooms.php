<?php
session_start();
require_once '../db_conn.php';

// Security check: Only vendors allowed
if (!isset($_SESSION['user_type']) || $_SESSION['user_type'] !== 'vendor') {
    header('Location: ../auth/login.php');
    exit();
}

$vendor_id = $_SESSION['user_id'];
$success = '';
$error = '';

// Handle Adding a Room Type (Category)
if (isset($_POST['add_room_type'])) {
    $prop_id = (int)$_POST['property_id'];
    $name = sanitize($_POST['type_name']);
    $price = (float)$_POST['price'];
    $capacity = (int)$_POST['capacity'];

    $sql = "INSERT INTO room_types (property_id, name, base_price_per_hour, capacity) VALUES (?, ?, ?, ?)";
    if (db_query($sql, 'isdi', [$prop_id, $name, $price, $capacity])) {
        $success = "Room Type created successfully!";
    } else {
        //$error = "Failed to create Room Type.";
    }
}

// Handle Adding a Physical Room (Room Number)
if (isset($_POST['add_room'])) {
    $type_id = (int)$_POST['room_type_id'];
    $room_no = sanitize($_POST['room_number']);

    $sql = "INSERT INTO rooms (room_type_id, room_number, status) VALUES (?, ?, 'available')";
    if (db_query($sql, 'is', [$type_id, $room_no])) {
        $success = "Room $room_no added successfully!";
    } else {
        //$error = "Failed to add Room.";
    }
}

// Fetch Vendor's Properties for the dropdowns
$properties = db_query("SELECT id, name FROM properties WHERE vendor_id = ?", 'i', [$vendor_id]);

// Fetch existing Room Types for the room dropdown
$room_types = db_query("SELECT rt.id, rt.name, p.name as prop_name 
                        FROM room_types rt 
                        JOIN properties p ON rt.property_id = p.id 
                        WHERE p.vendor_id = ?", 'i', [$vendor_id]);

include '../includes/header.php';
include '../includes/navbar.php';
?>

<div class="admin-container">
    <main class="admin-main">
        <h2>Manage Your Rooms</h2>
        
        <?php if($success): ?><div class="alert alert-success"><?php echo $success; ?></div><?php endif; ?>
        <?php if($error): ?><div class="alert alert-error"><?php echo $error; ?></div><?php endif; ?>

        <div style="display: grid; grid-template-columns: 1fr 1fr; gap: 20px;">
            
            <div class="auth-card" style="width: 100%;">
                <h3>Step 1: Add Room Type (Category)</h3>
                <form method="POST">
                    <label>Select Property
                        <select name="property_id" required>
                            <?php while($p = mysqli_fetch_assoc($properties)): ?>
                                <option value="<?php echo $p['id']; ?>"><?php echo htmlspecialchars($p['name']); ?></option>
                            <?php endwhile; ?>
                        </select>
                    </label>
                    <label>Category Name (e.g., Luxury Suite)
                        <input type="text" name="type_name" required>
                    </label>
                    <label>Price per Hour (৳)
                        <input type="number" step="0.01" name="price" required>
                    </label>
                    <label>Max Capacity (Persons)
                        <input type="number" name="capacity" required>
                    </label>
                    <button type="submit" name="add_room_type" class="btn-primary btn-full">Create Category</button>
                </form>
            </div>

            <div class="auth-card" style="width: 100%;">
                <h3>Step 2: Add Room Numbers</h3>
                <form method="POST">
                    <label>Select Room Category
                        <select name="room_type_id" required>
                            <?php mysqli_data_seek($room_types, 0); ?>
                            <?php while($rt = mysqli_fetch_assoc($room_types)): ?>
                                <option value="<?php echo $rt['id']; ?>"><?php echo htmlspecialchars($rt['prop_name'] . " - " . $rt['name']); ?></option>
                            <?php endwhile; ?>
                        </select>
                    </label>
                    <label>Room Number (e.g., 101, A-5)
                        <input type="text" name="room_number" required>
                    </label>
                    <button type="submit" name="add_room" class="btn-secondary btn-full">Add Physical Room</button>
                </form>
            </div>

        </div>
    </main>
</div>

<?php include '../includes/footer.php'; ?>