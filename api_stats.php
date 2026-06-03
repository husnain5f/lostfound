<?php
header("Access-Control-Allow-Origin: *");
header("Access-Control-Allow-Methods: GET, POST, OPTIONS");
header("Access-Control-Allow-Headers: Content-Type, Authorization, X-Requested-With");
header("Content-Type: application/json");

if ($_SERVER['REQUEST_METHOD'] == 'OPTIONS') {
    http_response_code(200);
    exit();
}

$mysqli = new mysqli("sql206.infinityfree.com", "if0_42058399", "uuWd5aRGpG5", "if0_42058399_lostfounddb");
if ($mysqli->connect_error) {
    echo json_encode(["total" => 0, "lost" => 0, "found" => 0, "resolved" => 0]);
    exit;
}

$total = $mysqli->query("SELECT id FROM items")->num_rows;
$lost = $mysqli->query("SELECT id FROM items WHERE status='lost'")->num_rows;
$found = $mysqli->query("SELECT id FROM items WHERE status='found'")->num_rows;
$resolved = $mysqli->query("SELECT id FROM items WHERE status='matched'")->num_rows;

echo json_encode([
    "total" => intval($total),
    "lost" => intval($lost),
    "found" => intval($found),
    "resolved" => intval($resolved)
]);
?>