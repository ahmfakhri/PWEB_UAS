<?php
// Halaman batch & rute penjemputan: kelola batch, lihat daftar titik, dan tampilkan jalur di peta OpenStreetMap (Leaflet)
include __DIR__ . '/../config/auth.php';
include __DIR__ . '/../config/koneksi.php';
/** @var mysqli $conn */

$page_title = 'Batch & rute penjemputan';

// Tangani penambahan batch penjemputan baru dari form
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action']) && $_POST['action'] === 'add_batch') {
    $code = mysqli_real_escape_string($conn, strtoupper(trim($_POST['batch_code'])));
    $name = mysqli_real_escape_string($conn, trim($_POST['name']));
    $col  = !empty($_POST['collector_id']) ? (int) $_POST['collector_id'] : "NULL";
    $date = mysqli_real_escape_string($conn, $_POST['pickup_date']);
    $stat = mysqli_real_escape_string($conn, $_POST['status']);

    mysqli_query($conn, "
        INSERT INTO batches (batch_code, name, collector_id, pickup_date, status)
        VALUES ('$code', '$name', $col, '$date', '$stat')
    ");
    header("Location: batch_rute.php?kode=" . urlencode($code) . "&msg=added");
    exit;
}

// Hapus batch berdasarkan ID (relasi booking otomatis menjadi NULL karena ON DELETE SET NULL)
if (isset($_GET['hapus'])) {
    $id = (int) $_GET['hapus'];
    mysqli_query($conn, "DELETE FROM batches WHERE id=$id");
    header("Location: batch_rute.php?msg=deleted");
    exit;
}

$batches_q = mysqli_query($conn, "
    SELECT bt.*, u.name AS collector_name,
           (SELECT COUNT(*) FROM bookings b WHERE b.batch_id = bt.id) AS total_stops,
           (SELECT COALESCE(SUM(estimated_weight), 0) FROM bookings b WHERE b.batch_id = bt.id) AS total_weight
    FROM batches bt
    LEFT JOIN users u ON bt.collector_id = u.id
    ORDER BY bt.id ASC
");
$batches = [];
while ($r = mysqli_fetch_assoc($batches_q)) {
    $batches[] = $r;
}

$collectors_q = mysqli_query($conn, "SELECT id, name FROM users WHERE role='collector' ORDER BY name ASC");
$collectors = [];
while ($c = mysqli_fetch_assoc($collectors_q)) {
    $collectors[] = $c;
}

$selected_code = trim($_GET['kode'] ?? '');
if ($selected_code === '' && count($batches) > 0) {
    $selected_code = $batches[0]['batch_code'];
}

$active_batch = null;
$route_stops = [];

if ($selected_code !== '') {
    $esc_code = mysqli_real_escape_string($conn, $selected_code);
    $bq = mysqli_query($conn, "
        SELECT bt.*, u.name AS collector_name, u.phone AS collector_phone
        FROM batches bt
        LEFT JOIN users u ON bt.collector_id = u.id
        WHERE bt.batch_code = '$esc_code'
        LIMIT 1
    ");
    $active_batch = $bq ? mysqli_fetch_assoc($bq) : null;

    if ($active_batch) {
        $bid = (int) $active_batch['id'];
        $sq = mysqli_query($conn, "
            SELECT b.booking_code, b.address, b.latitude, b.longitude, b.estimated_weight, b.status, b.notes,
                   u.name AS customer_name, c.name AS category_name
            FROM bookings b
            LEFT JOIN users u ON b.user_id = u.id
            LEFT JOIN waste_categories c ON b.category_id = c.id
            WHERE b.batch_id = $bid
            ORDER BY b.id ASC
        ");
        while ($s = mysqli_fetch_assoc($sq)) {
            $route_stops[] = $s;
        }
    }
}
?>
<!DOCTYPE html>
<html lang="id">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>Batch &amp; rute - Mulungin Admin</title>
  <link rel="stylesheet" href="../assets/style.css">
  <link rel="stylesheet" href="https://unpkg.com/leaflet@1.9.4/dist/leaflet.css" />
</head>
<body>
  <div class="app-shell">
    <?php include '../components/sidebar.php'; ?>
    <div class="main-area">
      <?php include '../components/topbar.php'; ?>

      <main class="content">
        <div class="section-header">
          <div>
            <h1>Batch &amp; rute penjemputan</h1>
            <p class="page-desc">Lihat pengelompokan pemesanan dan titik penjemputan pada peta OpenStreetMap.</p>
            <a href="#daftar-batch" class="btn-link" style="display:inline-block; margin-top:8px;">Lihat daftar batch ↓</a>
          </div>
          <a href="batch_rute.php?kode=<?= urlencode($selected_code) ?>" class="btn-outline">↻ Perbarui data</a>
        </div>

        <?php if (isset($_GET['msg'])): ?>
          <div class="alert-success">
            <?= $_GET['msg'] === 'deleted' ? 'Batch berhasil dihapus.' : 'Batch baru berhasil ditambahkan.' ?>
          </div>
        <?php endif; ?>

        <div class="batch-grid">
          <div class="card">
            <div class="card-header">
              <div>
                <div class="card-title">Peta rute penjemputan</div>
                <div class="card-sub">Peta dasar OpenStreetMap &bull; masukkan kode batch untuk melihat titiknya</div>
              </div>
              <form method="GET" style="display:flex; gap:8px; align-items:center;">
                <input type="text" name="kode" class="search-input" style="width:190px;"
                  placeholder="BATCH-..." value="<?= htmlspecialchars($selected_code) ?>">
                <button type="submit" class="btn-primary">Tampilkan rute</button>
              </form>
            </div>

            <div style="padding:18px 22px 6px;">
              <div id="map"></div>
            </div>

            <div class="map-legend">
              <span><span class="legend-dot"></span>Lokasi penjemputan</span>
              <span><span class="legend-line"></span>Penghubung titik dalam batch</span>
              <span>Garis mengikuti urutan data booking, bukan optimasi navigasi.</span>
            </div>
          </div>

          <div class="card card-pad">
            <div class="card-title">Ringkasan batch</div>
            <div class="card-sub" style="margin-bottom:16px;">Informasi penugasan dan titik kunjungan</div>

            <?php if ($active_batch):
              [$blbl, $bcls] = label_batch_status($active_batch['status']);
              $sum_weight = array_sum(array_column($route_stops, 'estimated_weight'));
            ?>
              <div class="info-grid">
                <div class="info-box full">
                  <div class="lbl">Kode &amp; Nama Batch</div>
                  <div class="val code-text"><?= htmlspecialchars($active_batch['batch_code']) ?></div>
                  <div class="sub-cell"><?= htmlspecialchars($active_batch['name']) ?></div>
                </div>
                <div class="info-box">
                  <div class="lbl">Pengepul</div>
                  <div class="val"><?= htmlspecialchars($active_batch['collector_name'] ?? 'Belum ditugaskan') ?></div>
                </div>
                <div class="info-box">
                  <div class="lbl">Tanggal Jemput</div>
                  <div class="val"><?= htmlspecialchars($active_batch['pickup_date']) ?></div>
                </div>
                <div class="info-box">
                  <div class="lbl">Status</div>
                  <div class="val"><span class="badge <?= $bcls ?>"><?= $blbl ?></span></div>
                </div>
                <div class="info-box">
                  <div class="lbl">Total Titik / Berat</div>
                  <div class="val"><?= count($route_stops) ?> titik &bull; <?= (float)$sum_weight ?> kg</div>
                </div>
              </div>

              <div class="eyebrow" style="margin-top:16px;">Urutan Titik Penjemputan</div>
              <?php if (count($route_stops) > 0): ?>
                <div class="stop-list">
                  <?php foreach ($route_stops as $idx => $st): ?>
                  <div class="stop-item" onclick="focusStop(<?= $idx ?>)">
                    <div class="stop-num"><?= $idx + 1 ?></div>
                    <div>
                      <div class="code-text"><?= htmlspecialchars($st['booking_code']) ?></div>
                      <div><strong><?= htmlspecialchars($st['customer_name'] ?? '-') ?></strong> &bull; <?= (float)$st['estimated_weight'] ?> kg</div>
                      <div class="sub-cell"><?= htmlspecialchars($st['address']) ?></div>
                    </div>
                  </div>
                  <?php endforeach; ?>
                </div>
              <?php else: ?>
                <p class="page-desc" style="margin-top:10px;">Belum ada pemesanan yang dimasukkan ke batch ini.</p>
              <?php endif; ?>

            <?php else: ?>
              <p class="page-desc" style="text-align:center; padding:40px 0;">
                Kode batch tidak ditemukan. Pilih batch dari daftar di bawah.
              </p>
            <?php endif; ?>
          </div>
        </div>

        <div class="inline-form-card" id="daftar-batch">
          <div class="card-title" style="margin-bottom:12px;">Buat Batch Baru</div>
          <form method="POST" class="inline-form">
            <input type="hidden" name="action" value="add_batch">
            <input type="text" name="batch_code" placeholder="Kode (mis. BATCH-20261214-003)" required>
            <input type="text" name="name" placeholder="Nama Rute / Area Komplek" required>
            <select name="collector_id">
              <option value="">Pilih Pengepul</option>
              <?php foreach ($collectors as $col): ?>
                <option value="<?= $col['id'] ?>"><?= htmlspecialchars($col['name']) ?></option>
              <?php endforeach; ?>
            </select>
            <input type="date" name="pickup_date" value="<?= date('Y-m-d') ?>" required>
            <select name="status">
              <option value="open">Terbuka</option>
              <option value="on_progress">Berjalan</option>
              <option value="completed">Selesai</option>
            </select>
            <button type="submit" class="btn-primary">Tambah Batch</button>
          </form>
        </div>

        <div class="card">
          <div class="card-header">
            <div>
              <div class="card-title">Daftar Batch Penjemputan</div>
              <div class="card-sub">Klik "Lihat rute" untuk menampilkan jalur penjemputan di peta</div>
            </div>
          </div>
          <div class="table-wrap">
            <table>
              <thead>
                <tr>
                  <th>Kode Batch</th>
                  <th>Nama Rute</th>
                  <th>Pengepul</th>
                  <th>Tanggal</th>
                  <th>Titik / Berat</th>
                  <th>Status</th>
                  <th style="text-align:right;">Aksi</th>
                </tr>
              </thead>
              <tbody>
                <?php foreach ($batches as $bt):
                  [$lbl, $cls] = label_batch_status($bt['status']);
                ?>
                <tr>
                  <td class="code-text"><?= htmlspecialchars($bt['batch_code']) ?></td>
                  <td><strong><?= htmlspecialchars($bt['name']) ?></strong></td>
                  <td><?= htmlspecialchars($bt['collector_name'] ?? '-') ?></td>
                  <td><?= htmlspecialchars($bt['pickup_date']) ?></td>
                  <td><?= $bt['total_stops'] ?> titik (<?= (float)$bt['total_weight'] ?> kg)</td>
                  <td><span class="badge <?= $cls ?>"><?= $lbl ?></span></td>
                  <td style="text-align:right; white-space:nowrap;">
                    <a href="batch_rute.php?kode=<?= urlencode($bt['batch_code']) ?>" class="btn-link" style="margin-right:12px;">Lihat rute</a>
                    <a href="?hapus=<?= $bt['id'] ?>" class="btn-link" style="color:#b91c1c;"
                      onclick="return confirm('Hapus batch <?= htmlspecialchars($bt['batch_code'], ENT_QUOTES) ?>?')">Hapus</a>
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

  <script src="https://unpkg.com/leaflet@1.9.4/dist/leaflet.js"></script>
  <script>
    const stops = <?= json_encode($route_stops) ?>;

    const map = L.map('map').setView([-7.7178, 109.0152], 16);

    L.tileLayer('https://{s}.tile.openstreetmap.org/{z}/{x}/{y}.png', {
      maxZoom: 19,
      attribution: '&copy; OpenStreetMap contributors'
    }).addTo(map);

    const markers = [];
    const latlngs = [];

    if (stops.length > 0) {
      stops.forEach((s, index) => {
        const lat = parseFloat(s.latitude);
        const lng = parseFloat(s.longitude);
        if (isNaN(lat) || isNaN(lng)) return;

        latlngs.push([lat, lng]);

        const icon = L.divIcon({
          className: 'custom-marker',
          html: String(index + 1),
          iconSize: [28, 28],
          iconAnchor: [14, 14]
        });

        const popupHtml = `
          <div style="font-family:Segoe UI,sans-serif; min-width:180px;">
            <strong style="color:#124734;">Titik #${index + 1} &bull; ${s.booking_code}</strong><br>
            <b>${s.customer_name || '-'}</b><br>
            <small>${s.category_name || '-'} (${Number(s.estimated_weight)} kg)</small><br>
            <small style="color:#555;">${s.address}</small><br>
            <a href="https://www.openstreetmap.org/?mlat=${lat}&mlon=${lng}#map=18/${lat}/${lng}"
               target="_blank" style="color:#166534; font-weight:600; font-size:12px;">
               Buka di OpenStreetMap ↗
            </a>
          </div>
        `;

        const marker = L.marker([lat, lng], { icon }).addTo(map).bindPopup(popupHtml);
        markers.push(marker);
      });

      if (latlngs.length > 1) {
        const polyline = L.polyline(latlngs, {
          color: '#124734',
          weight: 3.5,
          opacity: 0.85,
          dashArray: '8, 8'
        }).addTo(map);

        map.fitBounds(polyline.getBounds(), { padding: [40, 40] });
      } else if (latlngs.length === 1) {
        map.setView(latlngs[0], 17);
      }
    }

    function focusStop(idx) {
      if (markers[idx]) {
        map.setView(markers[idx].getLatLng(), 18, { animate: true });
        markers[idx].openPopup();
      }
    }
  </script>
</body>
</html>
