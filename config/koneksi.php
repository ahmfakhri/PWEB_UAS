<?php
$host = "localhost";
$user = "root";
$pass = ""; // Default Laragon kosong
$db   = "db_mulungin";

$conn = mysqli_connect($host, $user, $pass, $db);

if (!$conn) {
    die("Koneksi database gagal: " . mysqli_connect_error());
}
?>
