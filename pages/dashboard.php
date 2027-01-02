<?php
// Halaman ringkasan operasional Web Admin: statistik pemesanan, batch, dan 6 aktivitas terbaru
include __DIR__ . '/../config/auth.php';
include __DIR__ . '/../config/koneksi.php';
/** @var mysqli $conn */

$page_title = 'Dashboard';
$doc_title  = 'Dashboard - Mulungin Admin';

// Hitung metrik utama & ambil 6 pemesanan terbaru dari db_mulungin
$total_bookings  = db_val($conn, "SELECT COUNT(*) FROM bookings");
$total_batches   = db_val($conn, "SELECT COUNT(*) FROM batches");
$waiting_pickups = db_val($conn, "SELECT COUNT(*) FROM bookings WHERE status IN ('pending', 'assigned')");
$recent_rows     = db_all($conn, "
    SELECT b.booking_code, b.status, u.name AS customer_name
    FROM bookings b
    LEFT JOIN users u ON b.user_id = u.id
    ORDER BY b.id DESC LIMIT 6
");
$first_name = explode(' ', trim($_SESSION['admin_name'] ?? 'Admin'))[0];

include __DIR__ . '/../components/layout_top.php';
?>
<div class="section-header">
  <div>
    <div class="eyebrow">Overview Operasional</div>
    <h1>Selamat datang, <?= e($first_name) ?></h1>
    <p class="page-desc">Pantau aktivitas penjemputan dan pengelolaan sampah hari ini.</p>
  </div>
  <a href="dashboard.php" class="btn-outline">↻ Perbarui data</a>
</div>

<div class="stats-grid">
  <?php
  $stat_cards = [
      ['Total pemesanan', '▤', $total_bookings, 'Seluruh permintaan penjemputan'],
      ['Batch penjemputan', '⌖', $total_batches, 'Rute yang sudah dikelompokkan'],
      ['Dalam Proses', '◷', $waiting_pickups, 'Perlu dipantau oleh tim'],
  ];
  foreach ($stat_cards as [$label, $icon, $val, $sub]): ?>
    <div class="stat-card">
      <div class="stat-top"><span class="stat-label"><?= $label ?></span><span class="stat-icon"><?= $icon ?></span></div>
      <div class="stat-value"><?= $val ?></div>
      <div class="stat-sub"><?= $sub ?></div>
    </div>
  <?php endforeach; ?>
</div>

<div class="dashboard-grid">
  <div class="card">
    <div class="card-header">
      <div><div class="card-title">Pemesanan terbaru</div><div class="card-sub">Aktivitas penjemputan yang tercatat di sistem</div></div>
      <a href="pemesanan.php" class="btn-link">Lihat semua &rarr;</a>
    </div>
    <div class="table-wrap">
      <table>
        <thead><tr><th>Kode</th><th>Pelanggan</th><th>Status</th></tr></thead>
        <tbody>
          <?php foreach ($recent_rows as $r): [$lbl, $cls] = label_booking_status($r['status']); ?>
          <tr>
            <td class="code-text"><?= e($r['booking_code']) ?></td>
            <td><strong><?= e($r['customer_name'] ?? '-') ?></strong></td>
            <td><span class="badge <?= $cls ?>"><?= $lbl ?></span></td>
          </tr>
          <?php endforeach; ?>
        </tbody>
      </table>
    </div>
  </div>

  <div class="card">
    <div class="card-header"><div><div class="card-title">Akses cepat</div><div class="card-sub">Kelola area operasional</div></div></div>
    <div class="quick-links">
      <?php
      $quick_items = [
          ['akun_pengguna.php', '👤', 'Akun pengguna', 'Informasi akun yang tercatat'],
          ['katalog_harga.php', '◈', 'Katalog harga', 'Tarif dan kategori sampah'],
          ['batch_rute.php', '⌖', 'Batch &amp; rute', 'Pantau lokasi penjemputan'],
      ];
      foreach ($quick_items as [$href, $icon, $title, $desc]): ?>
        <a href="<?= $href ?>" class="quick-item">
          <div class="stat-icon"><?= $icon ?></div>
          <div><strong><?= $title ?></strong><div class="sub-cell"><?= $desc ?></div></div>
          <span class="arrow">&rarr;</span>
        </a>
      <?php endforeach; ?>
    </div>
  </div>
</div>
<?php include __DIR__ . '/../components/layout_bottom.php'; ?>
