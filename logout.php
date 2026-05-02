<?php
session_start();
session_unset();
session_destroy();

// Optional: Add a goodbye message
session_start();
$_SESSION['message'] = "You have been successfully logged out!";
$_SESSION['msg_type'] = "success";

header("Location: login.php");
exit();
?>