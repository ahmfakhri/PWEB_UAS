<?php
// Hapus sesi login administrator lalu arahkan kembali ke halaman login
session_start();
session_destroy();
header("Location: login.php");
exit;
?>
