<?php
// save_theme.php
session_start();
include "config.php";

if(isset($_SESSION['user']) && isset($_POST['theme'])){
    $user_id = $_SESSION['user']['id'];
    $theme = mysqli_real_escape_string($conn, $_POST['theme']);
    mysqli_query($conn, "UPDATE users SET theme_preference='$theme' WHERE id=$user_id");
    $_SESSION['user']['theme'] = $theme;
}
?>