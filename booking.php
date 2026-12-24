<?php
include 'config/auth.php';
include 'config/koneksi.php';

// Update Status Booking
if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    $id     = (int) $_POST['id'];
    $status = mysqli_real_escape_string($conn, $_POST['status']);
    mysqli_query($conn, "UPDATE bookings SET status='$status' WHERE id=$id");
    header("Location: booking.php");
    exit;
}

$sql = "SELECT b.*, u.name AS user_name, c.name AS category_name, bt.name AS batch_name
        FROM bookings b
        LEFT JOIN users u ON b.user_id = u.id
        LEFT JOIN waste_categories c ON b.category_id = c.id
        LEFT JOIN batches bt ON b.batch_id = bt.id
        ORDER BY b.id DESC";
$data = mysqli_query($conn, $sql);
?>
<!DOCTYPE html>
<html lang="id">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>Booking - Mulungin</title>
  <link rel="stylesheet" href="assets/style.css">
</head>
<body>
  <div class="app-layout">
    <?php include 'components/sidebar.php'; ?>
    <main class="content">
      <div class="page-header">
        <h1>Daftar Booking</h1>
        <input type="text" id="search-book" class="search-input" placeholder="Cari booking..." onkeyup="filterTable('search-book', 'tbl-book')">
      </div>
      <table id="tbl-book">
        <thead><tr><th>Pengguna</th><th>Kategori</th><th>Batch</th><th>Berat (Kg)</th><th>Alamat</th><th>Status</th></tr></thead>
        <tbody>
          <?php while ($row = mysqli_fetch_assoc($data)): ?>
          <tr>
            <td><?= htmlspecialchars($row['user_name'] ?? '-') ?></td>
            <td><?= htmlspecialchars($row['category_name'] ?? '-') ?></td>
            <td><?= htmlspecialchars($row['batch_name'] ?? '-') ?></td>
            <td><?= $row['weight_kg'] ?> Kg</td>
            <td><?= htmlspecialchars($row['address']) ?></td>
            <td>
              <form method="POST">
                <input type="hidden" name="id" value="<?= $row['id'] ?>">
                <select name="status" onchange="this.form.submit()">
                  <?php foreach (['pending','confirmed','completed','cancelled'] as $s): ?>
                    <option value="<?= $s ?>" <?= $row['status'] == $s ? 'selected' : '' ?>><?= $s ?></option>
                  <?php endforeach; ?>
                </select>
              </form>
            </td>
          </tr>
          <?php endwhile; ?>
        </tbody>
      </table>
    </main>
  </div>
  <script src="assets/script.js"></script>
</body>
</html>
