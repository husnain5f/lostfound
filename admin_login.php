<?php
session_start();
$mysqli = new mysqli("localhost","root","","lost_found_db");

if(isset($_POST['login'])){
    $username = $mysqli->real_escape_string($_POST['username']);
    $password = md5($_POST['password']);
    
    $res = $mysqli->query("SELECT * FROM admin WHERE username='$username' AND password='$password'");
    if($res->num_rows > 0){
        $_SESSION['admin'] = $username;
        header("Location: admin.php");
    } else {
        $error = "Access Denied: Invalid Credentials";
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>Admin Portal | LostFound AI</title>
    <link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@400;700&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="style.css"> <style>
        body { display: flex; align-items: center; justify-content: center; min-height: 100vh; }
        .login-card { background: var(--card); padding: 50px; border-radius: 32px; border: 1px solid var(--border); width: 100%; max-width: 400px; text-align: center; }
        .login-card h1 { margin-bottom: 30px; font-size: 28px; }
        .error-msg { background: rgba(239, 68, 68, 0.1); color: #ef4444; padding: 10px; border-radius: 10px; margin-bottom: 20px; font-size: 14px; }
    </style>
</head>
<body>
    <div class="login-card">
        <h1>Admin Portal</h1>
        <?php if(isset($error)) echo "<div class='error-msg'>$error</div>"; ?>
        <form method="POST">
            <input type="text" name="username" placeholder="Oracle ID" required>
            <input type="password" name="password" placeholder="Security Passkey" required>
            <button type="submit" name="login" class="btn-shiny" style="margin-top: 20px; width: 100%;">Authorize Access</button>
        </form>
    </div>
</body>
</html>