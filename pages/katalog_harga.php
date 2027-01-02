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

    $sql = $id > 0
        ? "UPDATE waste_categories SET name='$name', price_per_kg=$price, unit='$unit', description='$desc' WHERE id=$id"
        : "INSERT INTO waste_categories (name, price_per_kg, unit, description) VALUES ('$name', $price, '$unit', '$desc')";
    mysqli_query($conn, $sql);
    header("Location: katalog_harga.php?msg=saved");
    exit;
}

// Hapus kategori berdasarkan ID
if (isset($_GET['hapus'])) {
    mysqli_query($conn, "DELETE FROM waste_categories WHERE id=" . (int) $_GET['hapus']);
    header("Location: katalog_harga.php?msg=deleted");
    exit;
}

$cats = db_all($conn, "SELECT * FROM waste_categories ORDER BY id DESC");

// Script untuk mengisi form mode Edit dan mengembalikan ke mode Tambah
ob_start(); ?>
<script>
  const el = id => document.getElementById(id);

  function editCategory(c) {
    el('f-id').value = c.id;
    el('f-name').value = c.name;
    el('f-price').value = c.price_per_kg;
    el('f-unit').value = c.unit;
    el('f-desc').value = c.description || '';
    el('f-btn').textContent = 'Simpan perubahan';
    el('f-cancel').style.display = 'inline-flex';
    window.scrollTo({ top: 0, behavior: 'smooth' });
  }

  function resetCatForm() {
    el('cat-form').reset();
    el('f-id').value = 0;
    el('f-btn').textContent = 'Tambah kategori';
    el('f-cancel').style.display = 'none';
  }
</script>
<?php $page_scripts = ob_get_clean();

include __DIR__ . '/../components/layout_top.php';
?>
<div class="section-header">
  <div>
    <div class="eyebrow">Master Tarif</div>
    <h1>Katalog harga</h1>
    <p class="page-desc">Atur jenis sampah daur ulang beserta tarif beli per kilogram.</p>
  </div>
  <a href="katalog_harga.php" class="btn-outline">↻ Perbarui data</a>
</div>

<?php if (isset($_GET['msg'])): ?>
  <div class="alert-success"><?= $_GET['msg'] === 'deleted' ? 'Kategori sampah berhasil dihapus.' : 'Data katalog harga berhasil disimpan.' ?></div>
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
    <input type="text" id="search-kat" class="search-input" placeholder="Cari nama kategori atau deskripsi..."
      onkeyup="filterTable('search-kat', 'tbl-kat', null, 'count-kat', 'kategori')">
    <span class="count-text" id="count-kat"><?= count($cats) ?> kategori ditampilkan</span>
  </div>
  <div class="table-wrap">
    <table id="tbl-kat">
      <thead><tr><th>Kategori Sampah</th><th>Harga Beli</th><th>Deskripsi</th><th style="text-align:right;">Aksi</th></tr></thead>
      <tbody>
        <?php foreach ($cats as $c): ?>
        <tr>
          <td><strong><?= e($c['name']) ?></strong></td>
          <td><span class="code-text">Rp <?= number_format($c['price_per_kg'], 0, ',', '.') ?></span> / <?= e($c['unit']) ?></td>
          <td><?= e($c['description'] ?: '-') ?></td>
          <td style="text-align:right; white-space:nowrap;">
            <button type="button" class="btn-link" style="margin-right:12px;" onclick='editCategory(<?= e(json_encode($c)) ?>)'>Edit</button>
            <a href="?hapus=<?= $c['id'] ?>" class="btn-link" style="color:#b91c1c;" onclick="return confirm('Hapus kategori <?= e($c['name']) ?>?')">Hapus</a>
          </td>
        </tr>
        <?php endforeach; ?>
      </tbody>
    </table>
  </div>
</div>
<?php include __DIR__ . '/../components/layout_bottom.php'; ?>
