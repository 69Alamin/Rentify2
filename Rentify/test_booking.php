<?php
session_start();
require_once 'db_conn.php';

echo "<h2>🔍 Booking System Diagnostic</h2>";

// Test 1: Database connection
echo "<h3>1. Database Connection</h3>";
if ($conn) {
    echo "✅ Connected to: " . DB_NAME . "<br>";
} else {
    echo "❌ Connection failed: " . mysqli_connect_error() . "<br>";
    exit;
}

// Test 2: Check tables exist
echo "<h3>2. Database Tables</h3>";
$tables = ['properties', 'room_types', 'rooms', 'bookings', 'room_amenities'];
foreach ($tables as $table) {
    $result = mysqli_query($conn, "SHOW TABLES LIKE '$table'");
    if (mysqli_num_rows($result) > 0) {
        echo "✅ Table '$table' exists<br>";
    } else {
        echo "❌ Table '$table' NOT FOUND<br>";
    }
}

// Test 3: Check properties exist
echo "<h3>3. Sample Data</h3>";
$props = mysqli_query($conn, "SELECT * FROM properties LIMIT 1");
if ($props && mysqli_num_rows($props) > 0) {
    $prop = mysqli_fetch_assoc($props);
    echo "✅ Properties exist. Example: " . htmlspecialchars($prop['name']) . "<br>";
    
    // Test 4: Check room types for this property
    $rooms = mysqli_query($conn, "SELECT * FROM room_types WHERE property_id = " . $prop['id'] . " LIMIT 1");
    if ($rooms && mysqli_num_rows($rooms) > 0) {
        $room = mysqli_fetch_assoc($rooms);
        echo "✅ Room types exist. Example: " . htmlspecialchars($room['name']) . " (Capacity: " . $room['capacity'] . ")<br>";
        
        // Test 5: Try booking create page
        echo "<h3>4. Test Booking Page</h3>";
        echo "📝 <a href='bookings/create.php?property_id=" . $prop['id'] . "&room_type_id=" . $room['id'] . "'>Test Booking Form</a><br>";
        
    } else {
        echo "❌ No room types found for property. Need to add room types first!<br>";
    }
} else {
    echo "❌ No properties found. Need to add properties first!<br>";
    echo "📝 <a href='vendor/add_property.php'>Add a Property</a><br>";
}

// Test 6: Check users
echo "<h3>5. Test Users</h3>";
$users = mysqli_query($conn, "SELECT COUNT(*) as cnt FROM users");
$user_count = mysqli_fetch_assoc($users)['cnt'];
echo "Found $user_count users<br>";

if ($user_count > 0) {
    echo "✅ Users exist - you can test booking<br>";
    echo "📝 <a href='auth/login.php'>Login to test</a><br>";
} else {
    echo "❌ No users found. Need to register first<br>";
    echo "📝 <a href='auth/register.php'>Create an account</a><br>";
}

// Test 7: Session info
echo "<h3>6. Current Session</h3>";
if (isset($_SESSION['user_id'])) {
    echo "✅ Logged in as: " . htmlspecialchars($_SESSION['name']) . " (" . $_SESSION['user_type'] . ")<br>";
} else {
    echo "⚠️ Not logged in<br>";
}

// Test 8: PHP Info
echo "<h3>7. PHP Configuration</h3>";
echo "PHP Version: " . phpversion() . "<br>";
echo "MySQLi: " . (function_exists('mysqli_connect') ? '✅' : '❌') . "<br>";
?>

<style>
    body { font-family: Arial; max-width: 800px; margin: 40px auto; }
    h2 { color: #667eea; }
    h3 { color: #333; margin-top: 1.5rem; }
    a { color: #667eea; text-decoration: none; }
</style>
