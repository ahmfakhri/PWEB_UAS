<?php
session_start();
include 'config/koneksi.php';

if (isset($_SESSION['admin_id'])) {
    header("Location: index.php");
    exit;
}

$error = '';
if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    $email = mysqli_real_escape_string($conn, $_POST['email']);
    $pass  = $_POST['password'];

    $q = mysqli_query($conn, "SELECT * FROM users WHERE email='$email' AND role='admin' AND is_active=1");
    $user = mysqli_fetch_assoc($q);

    if ($user && ($pass === $user['password'] || password_verify($pass, $user['password']))) {
        $_SESSION['admin_id']   = $user['id'];
        $_SESSION['admin_name'] = $user['name'];
        header("Location: index.php");
        exit;
    } else {
        $error = "Email atau password salah!";
    }
}
?>
<!DOCTYPE html>
<html lang="id">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>Login - Mulungin</title>
  <link rel="stylesheet" href="assets/style.css">
</head>
<body>
  <div class="login-wrapper">
    <div class="login-card">
      <h2>Mulungin Admin</h2>
      <p class="subtitle">Masuk untuk mengelola data</p>
      <form method="POST">
        <label>Email</label>
        <input type="email" name="email" value="admin@mulungin.com" required>
        <label>Password</label>
        <input type="password" name="password" value="admin123" required>
        <button type="submit" class="btn-primary" style="width:100%; margin-top:15px;">Masuk</button>
        <?php if ($error): ?><p class="error-text"><?= htmlspecialchars($error) ?></p><?php endif; ?>
      </form>
    </div>
  </div>
</body>
</html>
