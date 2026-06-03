<?php
header("Access-Control-Allow-Origin: *");
header("Access-Control-Allow-Methods: GET, POST, OPTIONS");
header("Access-Control-Allow-Headers: Content-Type, Authorization, X-Requested-With");
header("Content-Type: application/json");

if ($_SERVER['REQUEST_METHOD'] == 'OPTIONS') {
    http_response_code(200);
    exit();
}

use PHPMailer\PHPMailer\PHPMailer;
use PHPMailer\PHPMailer\Exception;

require 'PHPMailer/Exception.php';
require 'PHPMailer/PHPMailer.php';
require 'PHPMailer/SMTP.php';

$mysqli = new mysqli("sql206.infinityfree.com", "if0_42058399", "uuWd5aRGpG5", "if0_42058399_lostfounddb");

if ($mysqli->connect_error) {
    echo json_encode(["success" => false, "message" => "Database connection failed"]);
    exit();
}

$item_name = $mysqli->real_escape_string($_POST['item_name'] ?? '');
$description = $mysqli->real_escape_string($_POST['description'] ?? '');
$status = $mysqli->real_escape_string($_POST['status'] ?? 'lost');
$location = $mysqli->real_escape_string($_POST['location'] ?? '');
$date_reported = $mysqli->real_escape_string($_POST['date_reported'] ?? date("Y-m-d"));
$reporter_name = $mysqli->real_escape_string($_POST['reporter_name'] ?? '');
$reporter_phone = $mysqli->real_escape_string($_POST['reporter_phone'] ?? '');
$reporter_email = $mysqli->real_escape_string($_POST['reporter_email'] ?? '');

if ($item_name == "" || $reporter_name == "" || $reporter_phone == "") {
    echo json_encode(["success" => false, "message" => "Required fields missing"]);
    exit();
}

$photo = "";

if (isset($_FILES['photo']) && $_FILES['photo']['error'] == 0) {
    $targetDir = "uploads/";

    if (!file_exists($targetDir)) {
        mkdir($targetDir, 0777, true);
    }

    $photo = time() . "_" . basename($_FILES["photo"]["name"]);
    move_uploaded_file($_FILES["photo"]["tmp_name"], $targetDir . $photo);
}

$sql = "INSERT INTO items 
(item_name, description, status, location, date_reported, reporter_name, reporter_phone, reporter_email, photo)
VALUES
('$item_name', '$description', '$status', '$location', '$date_reported', '$reporter_name', '$reporter_phone', '$reporter_email', '$photo')";

if ($mysqli->query($sql)) {

    try {
       require 'config.php';

        $mail = new PHPMailer(true);
        $mail->isSMTP();
        $mail->Host = "smtp.gmail.com";
        $mail->SMTPAuth = true;
        $mail->Username = $gmail;
        $mail->Password = $appPassword;
        $mail->SMTPSecure = "tls";
        $mail->Port = 587;

        $mail->setFrom($gmail, "UAF Lost & Found System");
        $mail->addAddress($gmail);

        $mail->isHTML(true);
        $mail->Subject = "New Lost & Found Report - " . $item_name;
        $mail->Body = "
            <h2>New Report Submitted</h2>
            <p><b>Item:</b> $item_name</p>
            <p><b>Status:</b> $status</p>
            <p><b>Location:</b> $location</p>
            <p><b>Date:</b> $date_reported</p>
            <p><b>Description:</b> $description</p>
            <hr>
            <h3>Reporter Information</h3>
            <p><b>Name:</b> $reporter_name</p>
            <p><b>Phone:</b> $reporter_phone</p>
            <p><b>Email:</b> $reporter_email</p>
        ";

        $mail->send();

        if (!empty($reporter_email)) {
            $userMail = new PHPMailer(true);
            $userMail->isSMTP();
            $userMail->Host = "smtp.gmail.com";
            $userMail->SMTPAuth = true;
            $userMail->Username = $gmail;
            $userMail->Password = $appPassword;
            $userMail->SMTPSecure = "tls";
            $userMail->Port = 587;

            $userMail->setFrom($gmail, "UAF Lost & Found System");
            $userMail->addAddress($reporter_email);

            $userMail->isHTML(true);
            $userMail->Subject = "Your Lost & Found Report Submitted";
            $userMail->Body = "
                <h2>Report Submitted Successfully</h2>
                <p>Hello <b>$reporter_name</b>,</p>
                <p>Your report for <b>$item_name</b> has been submitted successfully.</p>
                <p>We will contact you if there is a match.</p>
                <br>
                <p>Thank you,<br>UAF Lost & Found System</p>
            ";

            $userMail->send();
        }

        echo json_encode([
            "success" => true,
            "message" => "Report submitted and email sent successfully"
        ]);

    } catch (Exception $e) {
        echo json_encode([
            "success" => true,
            "message" => "Report saved, but email failed"
        ]);
    }

} else {
    echo json_encode(["success" => false, "message" => "Database error"]);
}

$mysqli->close();
?>

