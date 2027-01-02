<?php
// Titik masuk utama Web Admin: arahkan ke dashboard jika sudah login, atau ke halaman login
session_start();

if (isset($_SESSION['admin_id'])) {
    header("Location: pages/dashboard.php");
} else {
    header("Location: pages/login.php");
}
exit;
?>
