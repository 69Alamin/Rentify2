<?php
session_start();
require_once '../db_conn.php';
// Only vendors can add room categories for their hotels
if ($_SESSION['user_type'] !== 'vendor') die('Access Denied');

$vendor_id = $_SESSION['user_id'];
// Fetch only properties owned by THIS vendor
$properties = db_query("SELECT id, name FROM properties WHERE vendor_id = ?", 'i', [$vendor_id]);

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $prop_id = (int)$_POST['property_id'];
    $name = sanitize($_POST['name']); // e.g., "Deluxe Double"
    $price = (float)$_POST['price'];
    $capacity = (int)$_POST['capacity'];

    $sql = "INSERT INTO room_types (property_id, name, base_price_per_hour, capacity) VALUES (?, ?, ?, ?)";
    if (db_query($sql, 'isdi', [$prop_id, $name, $price, $capacity])) {
        echo "Room category created!";
    }
}
?>