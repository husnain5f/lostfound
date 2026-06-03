<?php
session_start();

// 1. If the admin is NOT logged in, instantly bounce them to the login form page
if (!isset($_SESSION['admin'])) {
    header("Location: admin_login.php");
    exit;
}

$mysqli = new mysqli("sql206.infinityfree.com", "if0_42058399", "uuWd5aRGpG5", "if0_42058399_lostfounddb");
if ($mysqli->connect_error) {
    die("Database connection failed");
}

// 2. Clear out Action Hooks: When you click "Mark Recovered", update the item status
if (isset($_GET['match_id'])) {
    $id = intval($_GET['match_id']);
    $mysqli->query("UPDATE items SET status='matched' WHERE id=$id");
    
    // Smoothly redirect right back into your active React Admin View session
    header("Location: http://localhost:3000/?view=admin");
    exit;
}

// 3. Direct Navigation fallback: If an authenticated admin opens this file, 
// carry their active session variables right over to the React view matrix!
header("Location: http://localhost:3000/?view=admin");
exit;
?>