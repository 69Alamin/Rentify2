<?php
session_start();
require_once '../db_conn.php';
// Only allow drivers
if ($_SESSION['user_type'] !== 'driver') die('Access Denied');

include '../includes/header.php';
include '../includes/navbar.php';

$driver_id = $_SESSION['user_id'];
$sql = "SELECT r.*, b.check_in_time, u.full_name as customer 
        FROM rides r 
        JOIN bookings b ON r.booking_id = b.id 
        JOIN users u ON b.user_id = u.id 
        WHERE r.driver_id = ?";
$rides = db_query($sql, 'i', [$driver_id]);
?>