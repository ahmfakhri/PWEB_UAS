<?php
// Halaman ringkasan operasional Web Admin: statistik pemesanan, batch, dan 6 aktivitas terbaru
include __DIR__ . '/../config/auth.php';
include __DIR__ . '/../config/koneksi.php';
/** @var mysqli $conn */

$page_title = 'Dashboard';

// Hitung metrik utama langsung dari database db_mulungin
$total_bookings  = mysqli_fetch_row(mysqli_query($conn, "SELECT COUNT(*) FROM bookings"))[0];
$total_batches   = mysqli_fetch_row(mysqli_query($conn, "SELECT COUNT(*) FROM batches"))[0];
$waiting_pickups = mysqli_fetch_row(mysqli_query($conn, "SELECT COUNT(*) FROM bookings WHERE status IN ('pending', 'assigned')"))[0];

$recent_q = mysqli_query($conn, "
    SELECT b.booking_code, b.status, u.name AS customer_name
    FROM bookings b
    LEFT JOIN users u ON b.user_id = u.id
    ORDER BY b.id DESC
    LIMIT 6
");

$first_name = explode(' ', trim($_SESSION['admin_name'] ?? 'Admin'))[0];
?>
<!DOCTYPE html>
<html lang="id">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>Dashboard - Mulungin Admin</title>
  <link rel="stylesheet" href="../assets/style.css">
</head>
<body>
  <div class="app-shell">
    <?php include '../components/sidebar.php'; ?>
    <div class="main-area">
      <?php include '../components/topbar.php'; ?>

      <main class="content">
        <div class="section-header">
          <div>
            <div class="eyebrow">Overview Operasional</div>
            <h1>Selamat datang, <?= htmlspecialchars($first_name) ?></h1>
            <p class="page-desc">Pantau aktivitas penjemputan dan pengelolaan sampah hari ini.</p>
          </div>
          <a href="dashboard.php" class="btn-outline">↻ Perbarui data</a>
        </div>

        <div class="stats-grid">
          <div class="stat-card">
            <div class="stat-top">
              <span class="stat-label">Total pemesanan</span>
              <span class="stat-icon">▤</span>
            </div>
            <div class="stat-value"><?= $total_bookings ?></div>
            <div class="stat-sub">Seluruh permintaan penjemputan</div>
          </div>

          <div class="stat-card">
            <div class="stat-top">
              <span class="stat-label">Batch penjemputan</span>
              <span class="stat-icon">⌖</span>
            </div>
            <div class="stat-value"><?= $total_batches ?></div>
            <div class="stat-sub">Rute yang sudah dikelompokkan</div>
          </div>

          <div class="stat-card">
            <div class="stat-top">
              <span class="stat-label">Dalam Proses</span>
              <span class="stat-icon">◷</span>
            </div>
            <div class="stat-value"><?= $waiting_pickups ?></div>
            <div class="stat-sub">Perlu dipantau oleh tim</div>
          </div>
        </div>

        <div class="dashboard-grid">
          <div class="card">
            <div class="card-header">
              <div>
                <div class="card-title">Pemesanan terbaru</div>
                <div class="card-sub">Aktivitas penjemputan yang tercatat di sistem</div>
              </div>
              <a href="pemesanan.php" class="btn-link">Lihat semua &rarr;</a>
            </div>
            <div class="table-wrap">
              <table>
                <thead>
                  <tr>
                    <th>Kode</th>
                    <th>Pelanggan</th>
                    <th>Status</th>
                  </tr>
                </thead>
                <tbody>
                  <?php while ($r = mysqli_fetch_assoc($recent_q)):
                    [$lbl, $cls] = label_booking_status($r['status']);
                  ?>
                  <tr>
                    <td class="code-text"><?= htmlspecialchars($r['booking_code']) ?></td>
                    <td><strong><?= htmlspecialchars($r['customer_name'] ?? '-') ?></strong></td>
                    <td><span class="badge <?= $cls ?>"><?= $lbl ?></span></td>
                  </tr>
                  <?php endwhile; ?>
                </tbody>
              </table>
            </div>
          </div>

          <div class="card">
            <div class="card-header">
              <div>
                <div class="card-title">Akses cepat</div>
                <div class="card-sub">Kelola area operasional</div>
              </div>
            </div>
            <div class="quick-links">
              <a href="akun_pengguna.php" class="quick-item">
                <div class="stat-icon">👤</div>
                <div>
                  <strong>Akun pengguna</strong>
                  <div class="sub-cell">Informasi akun yang tercatat</div>
                </div>
                <span class="arrow">&rarr;</span>
              </a>
              <a href="katalog_harga.php" class="quick-item">
                <div class="stat-icon">◈</div>
                <div>
                  <strong>Katalog harga</strong>
                  <div class="sub-cell">Tarif dan kategori sampah</div>
                </div>
                <span class="arrow">&rarr;</span>
              </a>
              <a href="batch_rute.php" class="quick-item">
                <div class="stat-icon">⌖</div>
                <div>
                  <strong>Batch &amp; rute</strong>
                  <div class="sub-cell">Pantau lokasi penjemputan</div>
                </div>
                <span class="arrow">&rarr;</span>
              </a>
            </div>
          </div>
        </div>

        <div class="page-footer">Mulungin Admin &bull; Pengelolaan penjemputan dan daur ulang</div>
      </main>
    </div>
  </div>
</body>
</html>
