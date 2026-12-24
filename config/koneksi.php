<?php
$host = "localhost";
$user = "root";
$pass = "";            // Default Laragon kosong
$db   = "db_mulungin"; // Nama database di phpMyAdmin

$conn = mysqli_connect($host, $user, $pass, $db);

if (!$conn) {
    die("Koneksi database gagal: " . mysqli_connect_error());
}

mysqli_set_charset($conn, "utf8mb4");

function label_booking_status($status) {
    $map = [
        'pending'   => ['Menunggu', 'badge-warning'],
        'assigned'  => ['Ditugaskan', 'badge-info'],
        'completed' => ['Selesai', 'badge-success'],
        'cancelled' => ['Dibatalkan', 'badge-danger'],
    ];
    return $map[$status] ?? [$status, 'badge-info'];
}

function label_batch_status($status) {
    $map = [
        'open'        => ['Terbuka', 'badge-warning'],
        'on_progress' => ['Berjalan', 'badge-info'],
        'completed'   => ['Selesai', 'badge-success'],
    ];
    return $map[$status] ?? [$status, 'badge-info'];
}

function label_role($role) {
    $map = [
        'admin'     => 'Administrator',
        'customer'  => 'Pelanggan',
        'collector' => 'Pengepul',
    ];
    return $map[$role] ?? $role;
}
?>
