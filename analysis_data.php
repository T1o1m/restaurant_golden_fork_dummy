<?php

// Check if admin is NOT logged in
if (!isset($_SESSION['admin_logged_in']) || $_SESSION['admin_logged_in'] !== true) {
    header("Location: login.php");
    exit();
}
include('db_config.php');

// 1. Removed "LIMIT 7" to show all data
$query = mysqli_query($conn, "SELECT res_date, COUNT(*) as total FROM reservations GROUP BY res_date ORDER BY res_date ASC");

$dates = [];
$counts = [];

while($row = mysqli_fetch_assoc($query)) {
    // Formatting date to be cleaner for the graph
    $dates[] = date('d M Y', strtotime($row['res_date']));
    $counts[] = $row['total'];
}
?>