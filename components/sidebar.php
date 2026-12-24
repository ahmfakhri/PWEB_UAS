<?php $page = basename($_SERVER['PHP_SELF']); ?>
<aside class="sidebar">
  <div class="brand">♻️ Mulungin</div>
  <nav>
    <a href="index.php" class="<?= $page == 'index.php' ? 'active' : '' ?>">Dashboard</a>
    <a href="kategori.php" class="<?= $page == 'kategori.php' ? 'active' : '' ?>">Kategori Sampah</a>
    <a href="batch.php" class="<?= $page == 'batch.php' ? 'active' : '' ?>">Batch Penjemputan</a>
    <a href="booking.php" class="<?= $page == 'booking.php' ? 'active' : '' ?>">Booking</a>
    <a href="akun.php" class="<?= $page == 'akun.php' ? 'active' : '' ?>">Akun</a>
  </nav>
  <a href="logout.php" class="btn-logout" onclick="return confirm('Yakin ingin keluar?')">Keluar</a>
</aside>
