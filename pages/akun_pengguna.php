<?php
// Halaman manajemen akun Masyarakat & Pengepul: pantau aktivitas dan aktifkan/tangguhkan akses akun
include __DIR__ . '/../config/auth.php';
include __DIR__ . '/../config/koneksi.php';
/** @var mysqli $conn */

$page_title = 'Akun pengguna';

// Toggle status aktif/ditangguhkan untuk akun non-admin (berpengaruh langsung ke login API mobile)
if (isset($_POST['toggle_id'])) {
    $id = (int) $_POST['toggle_id'];
    mysqli_query($conn, "UPDATE users SET is_active = IF(is_active=1, 0, 1) WHERE id=$id AND role != 'admin'");
    header("Location: akun_pengguna.php?msg=updated");
    exit;
}

$sql = "
    SELECT u.*,
      (SELECT COUNT(*) FROM bookings b WHERE b.user_id = u.id) AS total_bookings,
      (SELECT COUNT(*) FROM batches bt WHERE bt.collector_id = u.id) AS total_batches
    FROM users u
    WHERE u.role != 'admin'
    ORDER BY u.role ASC, u.id ASC
";
$users_q = mysqli_query($conn, $sql);
$users = [];
while ($row = mysqli_fetch_assoc($users_q)) {
    $users[] = $row;
}
?>
<!DOCTYPE html>
<html lang="id">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>Akun pengguna - Mulungin Admin</title>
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
            <div class="eyebrow">Data Pengguna</div>
            <h1>Akun pengguna</h1>
            <p class="page-desc">Lihat informasi dan kendalikan akses akun pelanggan serta pengepul.</p>
          </div>
          <a href="akun_pengguna.php" class="btn-outline">↻ Perbarui data</a>
        </div>

        <?php if (isset($_GET['msg'])): ?>
          <div class="alert-success">Status akun pengguna berhasil diperbarui.</div>
        <?php endif; ?>

        <div class="card">
          <div class="toolbar">
            <input type="text" id="search-akun" class="search-input"
              placeholder="Cari nama, email, atau nomor telepon..."
              onkeyup="filterTable('search-akun', 'tbl-akun', null, 'count-akun', 'akun')">
            <span class="count-text" id="count-akun"><?= count($users) ?> akun ditampilkan</span>
          </div>

          <div class="table-wrap">
            <table id="tbl-akun">
              <thead>
                <tr>
                  <th>Nama Pengguna</th>
                  <th>Email</th>
                  <th>Nomor Telepon</th>
                  <th>Peran</th>
                  <th>Status Akun</th>
                  <th></th>
                </tr>
              </thead>
              <tbody>
                <?php foreach ($users as $u): ?>
                <tr>
                  <td><strong><?= htmlspecialchars($u['name']) ?></strong></td>
                  <td><?= htmlspecialchars($u['email']) ?></td>
                  <td><?= htmlspecialchars($u['phone']) ?></td>
                  <td><?= label_role($u['role']) ?></td>
                  <td>
                    <?php if ($u['is_active']): ?>
                      <span class="badge badge-success">Aktif</span>
                    <?php else: ?>
                      <span class="badge badge-danger">Ditangguhkan</span>
                    <?php endif; ?>
                  </td>
                  <td style="text-align:right;">
                    <button type="button" class="btn-link"
                      onclick='openUserModal(<?= htmlspecialchars(json_encode($u), ENT_QUOTES, "UTF-8") ?>)'>
                      Detail &amp; kontrol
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

  <!-- MODAL DETAIL PENGGUNA -->
  <div id="user-modal" class="modal-overlay">
    <div class="modal-box">
      <div class="modal-top">
        <div>
          <div class="eyebrow">Informasi Pengguna</div>
          <h2 id="m-name">-</h2>
        </div>
        <button type="button" class="modal-close" onclick="closeUserModal()">&times;</button>
      </div>

      <div class="info-grid">
        <div class="info-box"><div class="lbl">Email</div><div class="val" id="m-email">-</div></div>
        <div class="info-box"><div class="lbl">Nomor telepon</div><div class="val" id="m-phone">-</div></div>
        <div class="info-box"><div class="lbl">Peran</div><div class="val" id="m-role">-</div></div>
        <div class="info-box"><div class="lbl">Status akun</div><div class="val" id="m-status">-</div></div>
        <div class="info-box"><div class="lbl">Jumlah pemesanan</div><div class="val" id="m-bookings">0</div></div>
        <div class="info-box"><div class="lbl">Jumlah batch sebagai pengepul</div><div class="val" id="m-batches">0</div></div>
        <div class="info-box full"><div class="lbl">Alamat</div><div class="val" id="m-address">-</div></div>
      </div>

      <form method="POST" class="modal-actions">
        <input type="hidden" name="toggle_id" id="m-id">
        <button type="button" class="btn-outline" onclick="closeUserModal()">Tutup</button>
        <button type="submit" id="m-toggle-btn" class="btn-danger-soft">Tangguhkan akun</button>
      </form>
    </div>
  </div>

  <script src="../assets/script.js"></script>
  <script>
    function openUserModal(u) {
      document.getElementById('m-id').value = u.id;
      document.getElementById('m-name').textContent = u.name;
      document.getElementById('m-email').textContent = u.email;
      document.getElementById('m-phone').textContent = u.phone || '-';
      document.getElementById('m-role').textContent = u.role === 'collector' ? 'Pengepul' : 'Pelanggan';
      document.getElementById('m-status').textContent = u.is_active == 1 ? 'Aktif' : 'Ditangguhkan';
      document.getElementById('m-bookings').textContent = u.total_bookings;
      document.getElementById('m-batches').textContent = u.total_batches;
      document.getElementById('m-address').textContent = u.address || '-';

      const btn = document.getElementById('m-toggle-btn');
      if (u.is_active == 1) {
        btn.textContent = 'Tangguhkan akun';
        btn.className = 'btn-danger-soft';
      } else {
        btn.textContent = 'Aktifkan akun';
        btn.className = 'btn-success-soft';
      }

      document.getElementById('user-modal').classList.add('show');
    }

    function closeUserModal() {
      document.getElementById('user-modal').classList.remove('show');
    }
  </script>
</body>
</html>
