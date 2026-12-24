<?php $current_page = basename($_SERVER['PHP_SELF']); ?>
<aside class="sidebar">
  <div class="brand">
    <div class="brand-logo">M</div>
    <div class="brand-text">mulungin<span>.admin</span></div>
  </div>

  <div class="menu-label">MENU UTAMA</div>
  <nav class="nav-menu">
    <a href="dashboard.php" class="nav-item <?= $current_page == 'dashboard.php' ? 'active' : '' ?>">
      <span class="nav-icon">⌂</span> Dashboard
    </a>
    <a href="akun_pengguna.php" class="nav-item <?= $current_page == 'akun_pengguna.php' ? 'active' : '' ?>">
      <span class="nav-icon" style="display: inline-block; filter: grayscale(100%) brightness(0) invert(1);">👤</span> Akun pengguna
    </a>
    <a href="katalog_harga.php" class="nav-item <?= $current_page == 'katalog_harga.php' ? 'active' : '' ?>">
      <span class="nav-icon">◈</span> Katalog harga
    </a>
    <a href="pemesanan.php" class="nav-item <?= $current_page == 'pemesanan.php' ? 'active' : '' ?>">
      <span class="nav-icon">▤</span> Pemesanan
    </a>
    <a href="batch_rute.php" class="nav-item <?= $current_page == 'batch_rute.php' ? 'active' : '' ?>">
      <span class="nav-icon">⌖</span> Batch &amp; rute
    </a>
  </nav>

  <div class="sidebar-footer">
    <div class="op-status">
      <span class="dot-green"></span> Panel operasional
    </div>
    <a href="logout.php" class="logout-link" onclick="return confirm('Yakin ingin keluar dari panel admin?')">
      ↩ Keluar
    </a>
  </div>
</aside>
