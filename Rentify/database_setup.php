<?php
/**
 * Database Migration & Initialization File
 * Creates all required tables and columns for Rentify
 */

require_once 'db_conn.php';

$status = [];

// 1. Ensure users table exists
$check_users = mysqli_query($conn, "SHOW TABLES LIKE 'users'");
if (mysqli_num_rows($check_users) == 0) {
    $create_users = mysqli_query($conn, "
        CREATE TABLE users (
            id INT PRIMARY KEY AUTO_INCREMENT,
            email VARCHAR(255) UNIQUE NOT NULL,
            password_hash VARCHAR(255) NOT NULL,
            full_name VARCHAR(255) NOT NULL,
            user_type ENUM('customer', 'vendor', 'admin', 'driver') DEFAULT 'customer',
            created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
            updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
        )
    ");
    if ($create_users) {
        $status[] = "✅ Created 'users' table";
    } else {
        $status[] = "❌ Failed to create 'users' table: " . mysqli_error($conn);
    }
} else {
    $status[] = "✅ 'users' table already exists";
}

// 2. Ensure properties table exists with location columns
$check_properties = mysqli_query($conn, "SHOW TABLES LIKE 'properties'");
if (mysqli_num_rows($check_properties) == 0) {
    $create_properties = mysqli_query($conn, "
        CREATE TABLE properties (
            id INT PRIMARY KEY AUTO_INCREMENT,
            name VARCHAR(255) NOT NULL,
            address VARCHAR(255) NOT NULL,
            property_type VARCHAR(100),
            vendor_id INT NOT NULL,
            is_verified BOOLEAN DEFAULT 0,
            latitude DECIMAL(10, 8),
            longitude DECIMAL(11, 8),
            created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
            FOREIGN KEY (vendor_id) REFERENCES users(id) ON DELETE CASCADE
        )
    ");
    if ($create_properties) {
        $status[] = "✅ Created 'properties' table";
    } else {
        $status[] = "❌ Failed to create 'properties' table: " . mysqli_error($conn);
    }
} else {
    $status[] = "✅ 'properties' table already exists";
}

// Add latitude and longitude columns to properties table if they don't exist
$check_lat_column = mysqli_query($conn, "SHOW COLUMNS FROM properties LIKE 'latitude'");
if (mysqli_num_rows($check_lat_column) == 0) {
    $alter_lat = mysqli_query($conn, "ALTER TABLE properties ADD COLUMN latitude DECIMAL(10, 8) DEFAULT NULL");
    if ($alter_lat) {
        $status[] = "✅ Added 'latitude' column to properties table";
    } else {
        $status[] = "❌ Failed to add 'latitude' column: " . mysqli_error($conn);
    }
}

$check_lng_column = mysqli_query($conn, "SHOW COLUMNS FROM properties LIKE 'longitude'");
if (mysqli_num_rows($check_lng_column) == 0) {
    $alter_lng = mysqli_query($conn, "ALTER TABLE properties ADD COLUMN longitude DECIMAL(11, 8) DEFAULT NULL");
    if ($alter_lng) {
        $status[] = "✅ Added 'longitude' column to properties table";
    } else {
        $status[] = "❌ Failed to add 'longitude' column: " . mysqli_error($conn);
    }
}

// 3. Ensure room_types table exists
$check_room_types = mysqli_query($conn, "SHOW TABLES LIKE 'room_types'");
if (mysqli_num_rows($check_room_types) == 0) {
    $create_room_types = mysqli_query($conn, "
        CREATE TABLE room_types (
            id INT PRIMARY KEY AUTO_INCREMENT,
            property_id INT NOT NULL,
            name VARCHAR(255) NOT NULL,
            base_price_per_hour DECIMAL(10, 2) NOT NULL,
            capacity INT DEFAULT 1,
            created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
            FOREIGN KEY (property_id) REFERENCES properties(id) ON DELETE CASCADE
        )
    ");
    if ($create_room_types) {
        $status[] = "✅ Created 'room_types' table";
    } else {
        $status[] = "❌ Failed to create 'room_types' table: " . mysqli_error($conn);
    }
} else {
    $status[] = "✅ 'room_types' table already exists";
}

// 4. CREATE room_amenities table if it doesn't exist
$check_room_amenities = mysqli_query($conn, "SHOW TABLES LIKE 'room_amenities'");
if (mysqli_num_rows($check_room_amenities) == 0) {
    $create_room_amenities = mysqli_query($conn, "
        CREATE TABLE room_amenities (
            id INT PRIMARY KEY AUTO_INCREMENT,
            room_type_id INT NOT NULL,
            amenity_name VARCHAR(255) NOT NULL,
            created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
            FOREIGN KEY (room_type_id) REFERENCES room_types(id) ON DELETE CASCADE
        )
    ");
    if ($create_room_amenities) {
        $status[] = "✅ Created 'room_amenities' table";
    } else {
        $status[] = "❌ Failed to create 'room_amenities' table: " . mysqli_error($conn);
    }
} else {
    $status[] = "✅ 'room_amenities' table already exists";
}

// 5. Ensure bookings table exists
$check_bookings = mysqli_query($conn, "SHOW TABLES LIKE 'bookings'");
if (mysqli_num_rows($check_bookings) == 0) {
    $create_bookings = mysqli_query($conn, "
        CREATE TABLE bookings (
            id INT PRIMARY KEY AUTO_INCREMENT,
            user_id INT,
            room_id INT,
            check_in_time DATETIME NOT NULL,
            check_out_time DATETIME NOT NULL,
            total_hours DECIMAL(5, 2) DEFAULT 0,
            total_price DECIMAL(10, 2) NOT NULL,
            booking_status ENUM('pending', 'confirmed', 'active', 'completed', 'cancelled') DEFAULT 'pending',
            payment_status ENUM('pending', 'paid', 'failed', 'refunded') DEFAULT 'pending',
            created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
            FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE SET NULL,
            FOREIGN KEY (room_id) REFERENCES rooms(id) ON DELETE SET NULL
        )
    ");
    if ($create_bookings) {
        $status[] = "✅ Created 'bookings' table";
    } else {
        $status[] = "❌ Failed to create 'bookings' table: " . mysqli_error($conn);
    }
} else {
    $status[] = "✅ 'bookings' table already exists";
}

// 6. Ensure rooms table exists
$check_rooms = mysqli_query($conn, "SHOW TABLES LIKE 'rooms'");
if (mysqli_num_rows($check_rooms) == 0) {
    $create_rooms = mysqli_query($conn, "
        CREATE TABLE rooms (
            id INT PRIMARY KEY AUTO_INCREMENT,
            room_type_id INT NOT NULL,
            room_number VARCHAR(50),
            status ENUM('available', 'occupied', 'maintenance') DEFAULT 'available',
            created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
            FOREIGN KEY (room_type_id) REFERENCES room_types(id) ON DELETE CASCADE
        )
    ");
    if ($create_rooms) {
        $status[] = "✅ Created 'rooms' table";
    } else {
        $status[] = "❌ Failed to create 'rooms' table: " . mysqli_error($conn);
    }
} else {
    $status[] = "✅ 'rooms' table already exists";
}

?>
<!DOCTYPE html>
<html>
<head>
    <title>Database Setup - Rentify</title>
    <style>
        body { font-family: Arial, sans-serif; max-width: 800px; margin: 40px auto; }
        .status { padding: 15px; margin: 10px 0; border-radius: 5px; }
        h1 { color: #333; }
        p { color: #666; }
    </style>
</head>
<body>
    <h1>🔧 Database Initialization</h1>
    <div class="status">
        <?php foreach ($status as $msg) echo $msg . "<br>"; ?>
    </div>
    <h3>✅ Database Setup Complete!</h3>
    <p>All required tables and columns have been created or verified.</p>
    <p><a href="index.php">← Back to Home</a></p>
</body>
</html>
