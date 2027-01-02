<?php
// Halaman manajemen pemesanan penjemputan: lihat detail, ubah status, tugaskan ke batch, dan koreksi berat/harga
include __DIR__ . '/../config/auth.php';
include __DIR__ . '/../config/koneksi.php';
/** @var mysqli $conn */

$page_title = 'Pemesanan penjemputan';

// Simpan pembaruan status, penugasan batch, berat aktual, dan harga akhir dari modal detail
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['booking_id'])) {
    $id       = (int) $_POST['booking_id'];
    $status   = mysqli_real_escape_string($conn, $_POST['status']);
    $batch_id = !empty($_POST['batch_id']) ? (int) $_POST['batch_id'] : "NULL";
    $actual   = $_POST['actual_weight'] !== '' ? (float) $_POST['actual_weight'] : "NULL";
    $price    = $_POST['final_price'] !== '' ? (int) $_POST['final_price'] : "NULL";

    mysqli_query($conn, "
        UPDATE bookings
        SET status='$status', batch_id=$batch_id, actual_weight=$actual, final_price=$price
        WHERE id=$id
    ");
    header("Location: pemesanan.php?msg=updated");
    exit;
}

$sql = "
    SELECT b.*,
           u.name AS customer_name, u.email AS customer_email, u.phone AS customer_phone,
           c.name AS category_name, c.price_per_kg,
           bt.batch_code
    FROM bookings b
    LEFT JOIN users u ON b.user_id = u.id
    LEFT JOIN waste_categories c ON b.category_id = c.id
    LEFT JOIN batches bt ON b.batch_id = bt.id
    ORDER BY b.id DESC
";
$bookings_q = mysqli_query($conn, $sql);
$bookings = [];
while ($row = mysqli_fetch_assoc($bookings_q)) {
    $bookings[] = $row;
}

$batches_q = mysqli_query($conn, "SELECT id, batch_code, name FROM batches ORDER BY id DESC");
$batch_options = [];
while ($b = mysqli_fetch_assoc($batches_q)) {
    $batch_options[] = $b;
}
?>
<!DOCTYPE html>
<html lang="id">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>Pemesanan - Mulungin Admin</title>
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
            <div class="eyebrow">Aktivitas Penjemputan</div>
            <h1>Pemesanan</h1>
            <p class="page-desc">Pantau permintaan, pelanggan, kategori sampah, alamat, dan progres penjemputan.</p>
          </div>
          <a href="pemesanan.php" class="btn-outline">↻ Perbarui data</a>
        </div>

        <?php if (isset($_GET['msg'])): ?>
          <div class="alert-success">Detail pemesanan berhasil diperbarui.</div>
        <?php endif; ?>

        <div class="card">
          <div class="toolbar">
            <input type="text" id="search-book" class="search-input"
              placeholder="Cari kode, pelanggan, atau alamat..."
              onkeyup="filterTable('search-book', 'tbl-book', 'filter-status', 'count-book', 'pemesanan')">

            <select id="filter-status" class="filter-select"
              onchange="filterTable('search-book', 'tbl-book', 'filter-status', 'count-book', 'pemesanan')">
              <option value="">Semua status</option>
              <option value="pending">Menunggu</option>
              <option value="assigned">Ditugaskan</option>
              <option value="completed">Selesai</option>
              <option value="cancelled">Dibatalkan</option>
            </select>

            <span class="count-text" id="count-book"><?= count($bookings) ?> pemesanan ditampilkan</span>
          </div>

          <div class="table-wrap">
            <table id="tbl-book">
              <thead>
                <tr>
                  <th>Kode Booking</th>
                  <th>Pelanggan</th>
                  <th>Kategori</th>
                  <th>Alamat Penjemputan</th>
                  <th>Berat Estimasi</th>
                  <th>Status</th>
                  <th></th>
                </tr>
              </thead>
              <tbody>
                <?php foreach ($bookings as $b):
                  [$lbl, $cls] = label_booking_status($b['status']);
                ?>
                <tr data-status="<?= htmlspecialchars($b['status']) ?>">
                  <td class="code-text"><?= htmlspecialchars($b['booking_code']) ?></td>
                  <td>
                    <strong><?= htmlspecialchars($b['customer_name'] ?? '-') ?></strong>
                    <div class="sub-cell"><?= htmlspecialchars($b['customer_phone'] ?? '-') ?></div>
                  </td>
                  <td><?= htmlspecialchars($b['category_name'] ?? '-') ?></td>
                  <td><?= htmlspecialchars($b['address']) ?></td>
                  <td><?= (float)$b['estimated_weight'] ?> kg</td>
                  <td><span class="badge <?= $cls ?>"><?= $lbl ?></span></td>
                  <td style="text-align:right; white-space:nowrap;">
                    <button type="button" class="btn-link"
                      onclick='openBookingModal(<?= htmlspecialchars(json_encode($b), ENT_QUOTES, "UTF-8") ?>)'>
                      Detail &rarr;
                    </button>
                  </td>
                </tr>
                <?php endforeach; ?>
              </tbody>
            </table>
          </div>
        </div>

        <div class="page-footer">Mulungin Admin &bull; Pengelolaan penjemputan dan daur ulang</div>
      </main>
    </div>
  </div>

  <!-- MODAL DETAIL PEMESANAN -->
  <div id="booking-modal" class="modal-overlay">
    <div class="modal-box">
      <div class="modal-top">
        <div>
          <div class="eyebrow">Detail Pemesanan</div>
          <h2 id="bm-code">-</h2>
        </div>
        <button type="button" class="modal-close" onclick="closeBookingModal()">&times;</button>
      </div>

      <div class="info-grid">
        <div class="info-box"><div class="lbl">Pelanggan</div><div class="val" id="bm-customer">-</div></div>
        <div class="info-box"><div class="lbl">Status</div><div class="val" id="bm-status-badge">-</div></div>
        <div class="info-box"><div class="lbl">Email</div><div class="val" id="bm-email">-</div></div>
        <div class="info-box"><div class="lbl">Nomor telepon</div><div class="val" id="bm-phone">-</div></div>
        <div class="info-box"><div class="lbl">Kategori</div><div class="val" id="bm-category">-</div></div>
        <div class="info-box"><div class="lbl">Berat estimasi / aktual</div><div class="val" id="bm-weight">-</div></div>
        <div class="info-box"><div class="lbl">Harga akhir</div><div class="val" id="bm-price">-</div></div>
        <div class="info-box"><div class="lbl">Dibuat</div><div class="val" id="bm-created">-</div></div>
        <div class="info-box full"><div class="lbl">Alamat</div><div class="val" id="bm-address">-</div></div>
        <div class="info-box full"><div class="lbl">Catatan</div><div class="val" id="bm-notes">-</div></div>
      </div>

      <a id="bm-osm-link" href="#" target="_blank" rel="noopener" class="btn-osm">
        Buka lokasi di OpenStreetMap ↗
      </a>

      <form method="POST" style="margin-top:18px; border-top:1px solid #eef2ee; padding-top:16px;">
        <input type="hidden" name="booking_id" id="bm-id">
        <div class="info-grid">
          <div class="form-group" style="margin-bottom:0;">
            <label>Ubah Status</label>
            <select name="status" id="bm-status-input">
              <option value="pending">Menunggu</option>
              <option value="assigned">Ditugaskan</option>
              <option value="completed">Selesai</option>
              <option value="cancelled">Dibatalkan</option>
            </select>
          </div>
          <div class="form-group" style="margin-bottom:0;">
            <label>Kelompokkan ke Batch</label>
            <select name="batch_id" id="bm-batch-input">
              <option value="">— Belum masuk batch —</option>
              <?php foreach ($batch_options as $bo): ?>
                <option value="<?= $bo['id'] ?>"><?= htmlspecialchars($bo['batch_code']) ?></option>
              <?php endforeach; ?>
            </select>
          </div>
          <div class="form-group" style="margin-bottom:0;">
            <label>Berat Aktual (kg)</label>
            <input type="number" step="0.1" name="actual_weight" id="bm-actual-input" placeholder="Opsional">
          </div>
          <div class="form-group" style="margin-bottom:0;">
            <label>Harga Akhir (Rp)</label>
            <input type="number" name="final_price" id="bm-price-input" placeholder="Opsional">
          </div>
        </div>
        <div class="modal-actions">
          <button type="button" class="btn-outline" onclick="closeBookingModal()">Tutup</button>
          <button type="submit" class="btn-primary">Simpan pembaruan</button>
        </div>
      </form>
    </div>
  </div>

  <script src="../assets/script.js"></script>
  <script>
    const statusLabelMap = {
      pending:   ['Menunggu', 'badge-warning'],
      assigned:  ['Ditugaskan', 'badge-info'],
      completed: ['Selesai', 'badge-success'],
      cancelled: ['Dibatalkan', 'badge-danger']
    };

    function openBookingModal(b) {
      const [lbl, cls] = statusLabelMap[b.status] || [b.status, 'badge-info'];

      document.getElementById('bm-id').value = b.id;
      document.getElementById('bm-code').textContent = b.booking_code;
      document.getElementById('bm-customer').textContent = b.customer_name || '-';
      document.getElementById('bm-status-badge').innerHTML = `<span class="badge ${cls}">${lbl}</span>`;
      document.getElementById('bm-email').textContent = b.customer_email || '-';
      document.getElementById('bm-phone').textContent = b.customer_phone || '-';
      document.getElementById('bm-category').textContent = b.category_name || '-';

      const actualText = b.actual_weight ? Number(b.actual_weight) : '—';
      document.getElementById('bm-weight').textContent = `${Number(b.estimated_weight)} / ${actualText} kg`;
      document.getElementById('bm-price').textContent = b.final_price
        ? 'Rp ' + Number(b.final_price).toLocaleString('id-ID')
        : '—';
      document.getElementById('bm-created').textContent = b.created_at;
      document.getElementById('bm-address').textContent = b.address;
      document.getElementById('bm-notes').textContent = b.notes || '—';

      const lat = b.latitude;
      const lng = b.longitude;
      document.getElementById('bm-osm-link').href =
        `https://www.openstreetmap.org/?mlat=${lat}&mlon=${lng}#map=17/${lat}/${lng}`;

      document.getElementById('bm-status-input').value = b.status;
      document.getElementById('bm-batch-input').value = b.batch_id || '';
      document.getElementById('bm-actual-input').value = b.actual_weight || '';
      document.getElementById('bm-price-input').value = b.final_price || '';

      document.getElementById('booking-modal').classList.add('show');
    }

    function closeBookingModal() {
      document.getElementById('booking-modal').classList.remove('show');
    }
  </script>
</body>
</html>
