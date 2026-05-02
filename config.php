<?php
error_reporting(E_ALL);
ini_set('display_errors', 1);

$servername = "localhost";
$username = "root";      // default te XAMPP
$password = "";          // zakonisht bosh ne localhost
$dbname = "online_shop"; // emri i databazës që e ke kriju lokalisht

$conn = mysqli_connect($servername, $username, $password, $dbname);

if (!$conn) {
    die("Lidhja dështoi: " . mysqli_connect_error());
}

echo "Lidhja u krye me sukses!";
?>