<?php
// Konfigurasi koneksi database MySQL untuk panel Web Admin Mulungin
$host = "localhost";
$user = "root";
$pass = "";            // Default Laragon kosong
$db   = "db_mulungin"; // Nama database di phpMyAdmin

$conn = mysqli_connect($host, $user, $pass, $db);

if (!$conn) {
    die("Koneksi database gagal: " . mysqli_connect_error());
}

mysqli_set_charset($conn, "utf8mb4");

// Mengembalikan [label Bahasa Indonesia, class badge CSS] untuk status booking
function label_booking_status($status) {
    $map = [
        'pending'   => ['Menunggu', 'badge-warning'],
        'assigned'  => ['Ditugaskan', 'badge-info'],
        'completed' => ['Selesai', 'badge-success'],
        'cancelled' => ['Dibatalkan', 'badge-danger'],
    ];
    return $map[$status] ?? [$status, 'badge-info'];
}

// Mengembalikan [label Bahasa Indonesia, class badge CSS] untuk status batch rute
function label_batch_status($status) {
    $map = [
        'open'        => ['Terbuka', 'badge-warning'],
        'on_progress' => ['Berjalan', 'badge-info'],
        'completed'   => ['Selesai', 'badge-success'],
    ];
    return $map[$status] ?? [$status, 'badge-info'];
}

// Mengembalikan label Bahasa Indonesia untuk peran pengguna
function label_role($role) {
    $map = [
        'admin'     => 'Administrator',
        'customer'  => 'Pelanggan',
        'collector' => 'Pengepul',
    ];
    return $map[$role] ?? $role;
}

// Helper query singkat: ambil banyak baris sebagai array asosiatif
function db_all($conn, $sql) {
    $res = mysqli_query($conn, $sql);
    return $res ? mysqli_fetch_all($res, MYSQLI_ASSOC) : [];
}

// Helper query singkat: ambil satu nilai skalar (mis. hasil COUNT(*))
function db_val($conn, $sql, $default = 0) {
    $res = mysqli_query($conn, $sql);
    $row = $res ? mysqli_fetch_row($res) : null;
    return $row ? $row[0] : $default;
}

// Shorthand escape HTML untuk mencegah XSS saat mencetak teks dari database
function e($val) {
    return htmlspecialchars((string)($val ?? ''), ENT_QUOTES, 'UTF-8');
}
?>
