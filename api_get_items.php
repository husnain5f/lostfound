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
    echo json_encode([]);
    exit();
}

$result = $mysqli->query("SELECT * FROM items ORDER BY id DESC");
$items = [];

while ($row = $result->fetch_assoc()) {
    if (!empty($row['photo']) && $row['photo'] !== 'null') {
        $filename = basename($row['photo']);
        $row['photo'] = "https://lostfounduaf.great-site.net/lostfound/uploads/" . $filename;
    } else {
        $row['photo'] = null;
    }

    $items[] = $row;
}

echo json_encode($items);
$mysqli->close();
?>