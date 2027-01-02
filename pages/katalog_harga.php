<?php
// Halaman CRUD master katalog harga dan kategori sampah daur ulang (dipakai juga oleh REST API mobile)
include __DIR__ . '/../config/auth.php';
include __DIR__ . '/../config/koneksi.php';
/** @var mysqli $conn */

$page_title = 'Katalog harga';

// Simpan kategori baru (id = 0) atau perbarui kategori yang sudah ada (id > 0)
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $id    = (int) ($_POST['id'] ?? 0);
    $name  = mysqli_real_escape_string($conn, trim($_POST['name']));
    $price = (int) $_POST['price_per_kg'];
    $unit  = mysqli_real_escape_string($conn, trim($_POST['unit'] ?: 'kg'));
    $desc  = mysqli_real_escape_string($conn, trim($_POST['description']));

    if ($id > 0) {
        mysqli_query($conn, "UPDATE waste_categories SET name='$name', price_per_kg=$price, unit='$unit', description='$desc' WHERE id=$id");
    } else {
        mysqli_query($conn, "INSERT INTO waste_categories (name, price_per_kg, unit, description) VALUES ('$name', $price, '$unit', '$desc')");
    }
    header("Location: katalog_harga.php?msg=saved");
    exit;
}

if (isset($_GET['hapus'])) {
    $id = (int) $_GET['hapus'];
    mysqli_query($conn, "DELETE FROM waste_categories WHERE id=$id");
    header("Location: katalog_harga.php?msg=deleted");
    exit;
}

$cats_q = mysqli_query($conn, "SELECT * FROM waste_categories ORDER BY id DESC");
$cats = [];
while ($r = mysqli_fetch_assoc($cats_q)) {
    $cats[] = $r;
}
?>
<!DOCTYPE html>
<html lang="id">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>Katalog harga - Mulungin Admin</title>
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
            <div class="eyebrow">Master Tarif</div>
            <h1>Katalog harga</h1>
            <p class="page-desc">Atur jenis sampah daur ulang beserta tarif beli per kilogram.</p>
          </div>
          <a href="katalog_harga.php" class="btn-outline">↻ Perbarui data</a>
        </div>

        <?php if (isset($_GET['msg'])): ?>
          <div class="alert-success">
            <?= $_GET['msg'] === 'deleted' ? 'Kategori sampah berhasil dihapus.' : 'Data katalog harga berhasil disimpan.' ?>
          </div>
        <?php endif; ?>

        <div class="inline-form-card">
          <form method="POST" class="inline-form" id="cat-form">
            <input type="hidden" name="id" id="f-id" value="0">
            <input type="text" name="name" id="f-name" placeholder="Nama kategori (mis. Plastik PET)" required>
            <input type="number" name="price_per_kg" id="f-price" placeholder="Harga per kg (Rp)" min="0" required>
            <input type="text" name="unit" id="f-unit" value="kg" placeholder="Satuan" style="max-width:90px;">
            <input type="text" name="description" id="f-desc" placeholder="Deskripsi singkat">
            <button type="submit" class="btn-primary" id="f-btn">Tambah kategori</button>
            <button type="button" class="btn-outline" id="f-cancel" style="display:none;" onclick="resetCatForm()">Batal</button>
          </form>
        </div>

        <div class="card">
          <div class="toolbar">
            <input type="text" id="search-kat" class="search-input"
              placeholder="Cari nama kategori atau deskripsi..."
              onkeyup="filterTable('search-kat', 'tbl-kat', null, 'count-kat', 'kategori')">
            <span class="count-text" id="count-kat"><?= count($cats) ?> kategori ditampilkan</span>
          </div>

          <div class="table-wrap">
            <table id="tbl-kat">
              <thead>
                <tr>
                  <th>Kategori Sampah</th>
                  <th>Harga Beli</th>
                  <th>Deskripsi</th>
                  <th style="text-align:right;">Aksi</th>
                </tr>
              </thead>
              <tbody>
                <?php foreach ($cats as $c): ?>
                <tr>
                  <td><strong><?= htmlspecialchars($c['name']) ?></strong></td>
                  <td><span class="code-text">Rp <?= number_format($c['price_per_kg'], 0, ',', '.') ?></span> / <?= htmlspecialchars($c['unit']) ?></td>
                  <td><?= htmlspecialchars($c['description'] ?: '-') ?></td>
                  <td style="text-align:right; white-space:nowrap;">
                    <button type="button" class="btn-link" style="margin-right:12px;"
                      onclick='editCategory(<?= htmlspecialchars(json_encode($c), ENT_QUOTES, "UTF-8") ?>)'>Edit</button>
                    <a href="?hapus=<?= $c['id'] ?>" class="btn-link" style="color:#b91c1c;"
                      onclick="return confirm('Hapus kategori <?= htmlspecialchars($c['name'], ENT_QUOTES) ?>?')">Hapus</a>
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

  <script src="../assets/script.js"></script>
  <script>
    function editCategory(c) {
      document.getElementById('f-id').value = c.id;
      document.getElementById('f-name').value = c.name;
      document.getElementById('f-price').value = c.price_per_kg;
      document.getElementById('f-unit').value = c.unit;
      document.getElementById('f-desc').value = c.description || '';
      document.getElementById('f-btn').textContent = 'Simpan perubahan';
      document.getElementById('f-cancel').style.display = 'inline-flex';
      window.scrollTo({ top: 0, behavior: 'smooth' });
    }

    function resetCatForm() {
      document.getElementById('cat-form').reset();
      document.getElementById('f-id').value = 0;
      document.getElementById('f-btn').textContent = 'Tambah kategori';
      document.getElementById('f-cancel').style.display = 'none';
    }
  </script>
</body>
</html>
