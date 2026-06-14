<?php
$host = "localhost";
$username = "root";
$password = "";
$database = "smart_planning_system";

$conn = mysqli_connect($host, $username, $password, $database);

if (!$conn) {
    die("Koneksi gagal: " . mysqli_connect_error());
}
?>