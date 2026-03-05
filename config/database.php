<?php
$host = "localhost";
$user = "root";
$pass = "";
$db   = "event_db";

$conn = mysqli_connect($host, $user, $pass, $db);
// ensure utf8mb4 connection for proper character support
if ($conn) {
    mysqli_set_charset($conn, 'utf8mb4');
}

if (!$conn) {
    die("Koneksi gagal: " . mysqli_connect_error());
}
?>