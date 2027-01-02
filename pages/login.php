<?php
// Halaman login khusus Administrator Web Panel (pelanggan & pengepul menggunakan aplikasi mobile)
session_start();
include __DIR__ . '/../config/koneksi.php';
/** @var mysqli $conn */

if (isset($_SESSION['admin_id'])) {
    header("Location: dashboard.php");
    exit;
}

// Proses autentikasi form login (mendukung password plaintext dummy dan hash bcrypt)
$error = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $email = mysqli_real_escape_string($conn, trim($_POST['email'] ?? ''));
    $pass  = $_POST['password'] ?? '';

    $q = mysqli_query($conn, "SELECT * FROM users WHERE email='$email' AND role='admin' AND is_active=1 LIMIT 1");
    $user = $q ? mysqli_fetch_assoc($q) : null;

    if ($user && ($pass === $user['password'] || password_verify($pass, $user['password']))) {
        $_SESSION['admin_id']   = $user['id'];
        $_SESSION['admin_name'] = $user['name'];
        header("Location: dashboard.php");
        exit;
    } else {
        $error = "Email atau password salah, atau akun tidak memiliki akses admin.";
    }
}
?>
<!DOCTYPE html>
<html lang="id">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>Masuk Admin - Mulungin</title>
  <link rel="stylesheet" href="../assets/style.css">
</head>
<body class="login-page">
  <div class="login-card">
    <div class="login-brand">
      <div class="brand-logo">M</div>
      <h2>mulungin.admin</h2>
    </div>
    <p class="login-subtitle">Masuk untuk mengelola penjemputan, katalog harga, dan rute batch.</p>

    <?php if ($error): ?>
      <div class="alert-error"><?= htmlspecialchars($error) ?></div>
    <?php endif; ?>

    <form method="POST">
      <div class="form-group">
        <label>Email Administrator</label>
        <input type="email" name="email" value="admin@mulungin.com" required>
      </div>
      <div class="form-group">
        <label>Password</label>
        <input type="password" name="password" value="admin123" required>
      </div>
      <button type="submit" class="btn-primary" style="width:100%; margin-top:6px;">Masuk ke Panel</button>
    </form>
  </div>
</body>
</html>
