<?php
header("Access-Control-Allow-Origin: *");
header("Content-Type: application/json");

$mysqli = new mysqli("sql206.infinityfree.com", "if0_42058399", "uuWd5aRGpG5", "if0_42058399_lostfounddb");
if ($mysqli->connect_error) {
    echo json_encode(['success' => false]); exit;
}

$id = intval($_GET['id'] ?? 0);
if ($id > 0) {
    $mysqli->query("UPDATE items SET status='matched' WHERE id=$id");
    echo json_encode(['success' => true]);
} else {
    echo json_encode(['success' => false]);
}
$mysqli->close();
?>