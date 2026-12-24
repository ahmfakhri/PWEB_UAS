<?php
include 'config/auth.php';
include 'config/koneksi.php';

// Toggle Status Aktif/Nonaktif
if (isset($_GET['toggle'])) {
    $id = (int) $_GET['toggle'];
    mysqli_query($conn, "UPDATE users SET is_active = IF(is_active=1, 0, 1) WHERE id=$id");
    header("Location: akun.php");
    exit;
}

$data = mysqli_query($conn, "SELECT id, name, email, role, is_active FROM users ORDER BY id DESC");
?>
<!DOCTYPE html>
<html lang="id">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>Kelola Akun - Mulungin</title>
  <link rel="stylesheet" href="assets/style.css">
</head>
<body>
  <div class="app-layout">
    <?php include 'components/sidebar.php'; ?>
    <main class="content">
      <div class="page-header">
        <h1>Kelola Akun</h1>
        <input type="text" id="search-user" class="search-input" placeholder="Cari akun..." onkeyup="filterTable('search-user', 'tbl-user')">
      </div>
      <table id="tbl-user">
        <thead><tr><th>Nama</th><th>Email</th><th>Role</th><th>Status</th><th>Aksi</th></tr></thead>
        <tbody>
          <?php while ($row = mysqli_fetch_assoc($data)): ?>
          <tr>
            <td><?= htmlspecialchars($row['name']) ?></td>
            <td><?= htmlspecialchars($row['email']) ?></td>
            <td><?= $row['role'] ?></td>
            <td><?= $row['is_active'] == 1 ? 'Aktif' : 'Nonaktif' ?></td>
            <td><a href="?toggle=<?= $row['id'] ?>" class="btn-small">Ubah Status</a></td>
          </tr>
          <?php endwhile; ?>
        </tbody>
      </table>
    </main>
  </div>
  <script src="assets/script.js"></script>
</body>
</html>
