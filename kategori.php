<?php
include 'config/auth.php';
include 'config/koneksi.php';

// Tambah Kategori
if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    $name  = mysqli_real_escape_string($conn, $_POST['name']);
    $price = (int) $_POST['price_per_kg'];
    $desc  = mysqli_real_escape_string($conn, $_POST['description']);
    mysqli_query($conn, "INSERT INTO waste_categories (name, price_per_kg, description) VALUES ('$name', $price, '$desc')");
    header("Location: kategori.php");
    exit;
}

// Hapus Kategori
if (isset($_GET['hapus'])) {
    $id = (int) $_GET['hapus'];
    mysqli_query($conn, "DELETE FROM waste_categories WHERE id=$id");
    header("Location: kategori.php");
    exit;
}

$data = mysqli_query($conn, "SELECT * FROM waste_categories ORDER BY id DESC");
?>
<!DOCTYPE html>
<html lang="id">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>Kategori Sampah - Mulungin</title>
  <link rel="stylesheet" href="assets/style.css">
</head>
<body>
  <div class="app-layout">
    <?php include 'components/sidebar.php'; ?>
    <main class="content">
      <div class="page-header">
        <h1>Kategori Sampah</h1>
        <input type="text" id="search-kat" class="search-input" placeholder="Cari kategori..." onkeyup="filterTable('search-kat', 'tbl-kat')">
      </div>
      <form method="POST" class="inline-form">
        <input type="text" name="name" placeholder="Nama Kategori" required>
        <input type="number" name="price_per_kg" placeholder="Harga/Kg (Rp)" required>
        <input type="text" name="description" placeholder="Deskripsi">
        <button type="submit" class="btn-primary">Tambah</button>
      </form>
      <table id="tbl-kat">
        <thead><tr><th>Nama</th><th>Harga/Kg</th><th>Deskripsi</th><th>Aksi</th></tr></thead>
        <tbody>
          <?php while ($row = mysqli_fetch_assoc($data)): ?>
          <tr>
            <td><?= htmlspecialchars($row['name']) ?></td>
            <td>Rp <?= number_format($row['price_per_kg'], 0, ',', '.') ?></td>
            <td><?= htmlspecialchars($row['description']) ?></td>
            <td><a href="?hapus=<?= $row['id'] ?>" class="btn-danger" onclick="return confirm('Hapus kategori ini?')">Hapus</a></td>
          </tr>
          <?php endwhile; ?>
        </tbody>
      </table>
    </main>
  </div>
  <script src="assets/script.js"></script>
</body>
</html>
