<?php
// Middleware autentikasi Web Admin: paksa redirect ke login.php jika sesi admin belum ada
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

if (!isset($_SESSION['admin_id'])) {
    header("Location: login.php");
    exit;
}
?>
