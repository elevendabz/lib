<?php
$host = "localhost";
$user = "root";
$pass = ""; // Default is empty for XAMPP
$dbname = "lib";

$conn = new mysqli($host, $user, $pass, $dbname);

if ($conn->connect_error) {
    die("Connection failed: " . $conn->connect_error);
}
?>
