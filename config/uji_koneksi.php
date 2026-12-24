<?php
include 'koneksi.php';

$tables = ['users', 'waste_categories', 'batches', 'bookings'];
?>
<!DOCTYPE html>
<html lang="id">
<head>
  <meta charset="UTF-8">
  <title>Uji Koneksi - Mulungin</title>
  <style>
    body { font-family: 'Segoe UI', sans-serif; background: #f6f8f5; padding: 40px; color: #1f2937; }
    .box { max-width: 520px; margin: 0 auto; background: #fff; border: 1px solid #e5ece5; border-radius: 16px; padding: 28px; box-shadow: 0 4px 16px rgba(0,0,0,0.04); }
    h2 { color: #124734; margin-top: 0; }
    ul { padding-left: 20px; line-height: 1.8; }
    a.btn { display: inline-block; margin-top: 16px; background: #124734; color: #fff; padding: 10px 18px; border-radius: 8px; text-decoration: none; font-weight: 600; }
  </style>
</head>
<body>
  <div class="box">
    <h2>Koneksi Database Berhasil!</h2>
    <p>Terhubung ke database <strong><?= htmlspecialchars($db) ?></strong>.</p>
    <ul>
      <?php foreach ($tables as $t):
        $res = mysqli_query($conn, "SELECT COUNT(*) AS total FROM `$t`");
        $row = $res ? mysqli_fetch_assoc($res) : ['total' => 'Error'];
      ?>
        <li>Tabel <strong><?= $t ?></strong>: <?= $row['total'] ?> baris data</li>
      <?php endforeach; ?>
    </ul>
    <a href="../pages/login.php" class="btn">Masuk ke Panel Admin &rarr;</a>
  </div>
</body>
</html>
