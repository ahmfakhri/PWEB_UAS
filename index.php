<?php
include 'config/auth.php';
include 'config/koneksi.php';

$jml_kat   = mysqli_fetch_row(mysqli_query($conn, "SELECT COUNT(*) FROM waste_categories"))[0];
$jml_batch = mysqli_fetch_row(mysqli_query($conn, "SELECT COUNT(*) FROM batches"))[0];
$jml_book  = mysqli_fetch_row(mysqli_query($conn, "SELECT COUNT(*) FROM bookings"))[0];
$jml_user  = mysqli_fetch_row(mysqli_query($conn, "SELECT COUNT(*) FROM users"))[0];
?>
<!DOCTYPE html>
<html lang="id">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>Dashboard - Mulungin</title>
  <link rel="stylesheet" href="assets/style.css">
</head>
<body>
  <div class="app-layout">
    <?php include 'components/sidebar.php'; ?>
    <main class="content">
      <div class="page-header">
        <h1>Dashboard</h1>
        <span>Halo, <strong><?= htmlspecialchars($_SESSION['admin_name']) ?></strong></span>
      </div>
      <div class="stats-grid">
        <div class="stat-card"><span>Kategori Sampah</span><strong><?= $jml_kat ?></strong></div>
        <div class="stat-card"><span>Batch Penjemputan</span><strong><?= $jml_batch ?></strong></div>
        <div class="stat-card"><span>Total Booking</span><strong><?= $jml_book ?></strong></div>
        <div class="stat-card"><span>Total Akun</span><strong><?= $jml_user ?></strong></div>
      </div>
    </main>
  </div>
</body>
</html>
