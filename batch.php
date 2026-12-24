<?php
include 'config/auth.php';
include 'config/koneksi.php';

// Tambah Batch
if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    $name   = mysqli_real_escape_string($conn, $_POST['name']);
    $date   = mysqli_real_escape_string($conn, $_POST['pickup_date']);
    $status = mysqli_real_escape_string($conn, $_POST['status']);
    mysqli_query($conn, "INSERT INTO batches (name, pickup_date, status) VALUES ('$name', '$date', '$status')");
    header("Location: batch.php");
    exit;
}

// Hapus Batch
if (isset($_GET['hapus'])) {
    $id = (int) $_GET['hapus'];
    mysqli_query($conn, "DELETE FROM batches WHERE id=$id");
    header("Location: batch.php");
    exit;
}

$data = mysqli_query($conn, "SELECT * FROM batches ORDER BY pickup_date DESC");
?>
<!DOCTYPE html>
<html lang="id">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>Batch Penjemputan - Mulungin</title>
  <link rel="stylesheet" href="assets/style.css">
</head>
<body>
  <div class="app-layout">
    <?php include 'components/sidebar.php'; ?>
    <main class="content">
      <div class="page-header">
        <h1>Batch Penjemputan</h1>
        <input type="text" id="search-batch" class="search-input" placeholder="Cari batch..." onkeyup="filterTable('search-batch', 'tbl-batch')">
      </div>
      <form method="POST" class="inline-form">
        <input type="text" name="name" placeholder="Nama Batch" required>
        <input type="date" name="pickup_date" required>
        <select name="status">
          <option value="open">Open</option>
          <option value="closed">Closed</option>
          <option value="completed">Completed</option>
        </select>
        <button type="submit" class="btn-primary">Tambah</button>
      </form>
      <table id="tbl-batch">
        <thead><tr><th>Nama Batch</th><th>Tanggal Jemput</th><th>Status</th><th>Aksi</th></tr></thead>
        <tbody>
          <?php while ($row = mysqli_fetch_assoc($data)): ?>
          <tr>
            <td><?= htmlspecialchars($row['name']) ?></td>
            <td><?= $row['pickup_date'] ?></td>
            <td><?= $row['status'] ?></td>
            <td><a href="?hapus=<?= $row['id'] ?>" class="btn-danger" onclick="return confirm('Hapus batch ini?')">Hapus</a></td>
          </tr>
          <?php endwhile; ?>
        </tbody>
      </table>
    </main>
  </div>
  <script src="assets/script.js"></script>
</body>
</html>
