<?php
session_start();
session_unset();
session_destroy();
// Redirect to login with a logout parameter for a "signed out" message if you want
header("Location: admin_login.php?logout=success");
exit();
?>