<?php $current_page = basename($_SERVER['PHP_SELF']); ?>
<!-- Backdrop gelap saat Sidebar Drawer dibuka di layar Mobile/HP (<= 768px) -->
<div class="sidebar-backdrop" id="sidebarBackdrop"></div>
<aside class="sidebar" id="appSidebar">
  <div class="sidebar-top">
    <div class="brand">
      <div class="brand-logo" aria-hidden="true">
        <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
          <path d="M11 20A7 7 0 0 1 9.8 6.1C15.5 5 17 4.48 19 2c1 2 2 4.18 2 8 0 5.5-4.78 10-10 10Z"/>
          <path d="M2 21c0-3 1.85-5.36 5.08-6C9.5 14.52 12 13 13 12"/>
        </svg>
      </div>
      <div class="brand-text">mulungin<span>.admin</span></div>
    </div>
    <button type="button" class="sidebar-toggle" id="sidebarToggle" aria-label="Perkecil atau perlebar sidebar" title="Toggle sidebar">
      <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.4" stroke-linecap="round" stroke-linejoin="round">
        <polyline points="15 18 9 12 15 6"></polyline>
      </svg>
    </button>
  </div>

  <div class="menu-label">MENU UTAMA</div>
  <nav class="nav-menu">
    <a href="dashboard.php" class="nav-item <?= $current_page == 'dashboard.php' ? 'active' : '' ?>" title="Dashboard">
      <span class="nav-icon">
        <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
          <path d="M3 9l9-7 9 7v11a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2z"/>
          <polyline points="9 22 9 12 15 12 15 22"/>
        </svg>
      </span>
      <span class="nav-label">Dashboard</span>
    </a>
    <a href="akun_pengguna.php" class="nav-item <?= $current_page == 'akun_pengguna.php' ? 'active' : '' ?>" title="Akun pengguna">
      <span class="nav-icon">
        <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
          <path d="M17 21v-2a4 4 0 0 0-4-4H5a4 4 0 0 0-4 4v2"/>
          <circle cx="9" cy="7" r="4"/>
          <path d="M23 21v-2a4 4 0 0 0-3-3.87"/>
          <path d="M16 3.13a4 4 0 0 1 0 7.75"/>
        </svg>
      </span>
      <span class="nav-label">Akun pengguna</span>
    </a>
    <a href="katalog_harga.php" class="nav-item <?= $current_page == 'katalog_harga.php' ? 'active' : '' ?>" title="Katalog harga">
      <span class="nav-icon">
        <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
          <path d="M20.59 13.41l-7.17 7.17a2 2 0 0 1-2.83 0L2 12V2h10l8.59 8.59a2 2 0 0 1 0 2.82z"/>
          <line x1="7" y1="7" x2="7.01" y2="7"/>
        </svg>
      </span>
      <span class="nav-label">Katalog harga</span>
    </a>
    <a href="pemesanan.php" class="nav-item <?= $current_page == 'pemesanan.php' ? 'active' : '' ?>" title="Pemesanan">
      <span class="nav-icon">
        <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
          <path d="M14 2H6a2 2 0 0 0-2 2v16a2 2 0 0 0 2 2h12a2 2 0 0 0 2-2V8z"/>
          <polyline points="14 2 14 8 20 8"/>
          <line x1="16" y1="13" x2="8" y2="13"/>
          <line x1="16" y1="17" x2="8" y2="17"/>
        </svg>
      </span>
      <span class="nav-label">Pemesanan</span>
    </a>
    <a href="batch_rute.php" class="nav-item <?= $current_page == 'batch_rute.php' ? 'active' : '' ?>" title="Batch & rute">
      <span class="nav-icon">
        <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
          <circle cx="6" cy="19" r="3"/>
          <path d="M9 19h8.5a3.5 3.5 0 0 0 0-7h-11a3.5 3.5 0 0 1 0-7H15"/>
          <circle cx="18" cy="5" r="3"/>
        </svg>
      </span>
      <span class="nav-label">Batch &amp; rute</span>
    </a>
  </nav>

  <div class="sidebar-footer">
    <div class="op-status" title="Panel operasional aktif">
      <span class="dot-green"></span>
      <span class="op-status-text">Panel operasional</span>
    </div>
    <a href="logout.php" class="logout-link" title="Keluar" onclick="return confirm('Yakin ingin keluar dari panel admin?')">
      <span class="nav-icon">
        <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
          <path d="M9 21H5a2 2 0 0 1-2-2V5a2 2 0 0 1 2-2h4"/>
          <polyline points="16 17 21 12 16 7"/>
          <line x1="21" y1="12" x2="9" y2="12"/>
        </svg>
      </span>
      <span class="logout-text">Keluar</span>
    </a>
  </div>
</aside>
<script>
// ===== LOGIKA SIDEBAR DESKTOP (COLLAPSE) & MOBILE (SLIDE-OUT DRAWER) =====
(function () {
  var sidebar = document.getElementById('appSidebar');
  var toggle = document.getElementById('sidebarToggle');
  var backdrop = document.getElementById('sidebarBackdrop');
  if (!sidebar || !toggle) return;

  function isMobileView() {
    return window.innerWidth <= 768;
  }

  // Pulihkan status collapse desktop dari localStorage
  if (localStorage.getItem('mulungin_sidebar_collapsed') === '1') {
    sidebar.classList.add('collapsed');
  }

  function openMobileDrawer() {
    sidebar.classList.add('mobile-open');
    if (backdrop) backdrop.classList.add('show');
    document.body.classList.add('drawer-open');
  }

  function closeMobileDrawer() {
    sidebar.classList.remove('mobile-open');
    if (backdrop) backdrop.classList.remove('show');
    document.body.classList.remove('drawer-open');
  }

  // Tombol panah di dalam sidebar: tutup drawer pada HP, atau perkecil/perlebar pada Desktop
  toggle.addEventListener('click', function () {
    if (isMobileView()) {
      closeMobileDrawer();
      return;
    }
    sidebar.classList.toggle('collapsed');
    localStorage.setItem(
      'mulungin_sidebar_collapsed',
      sidebar.classList.contains('collapsed') ? '1' : '0'
    );
  });

  // Event delegation pada document karena topbar.php (#mobileMenuBtn) dimuat SETELAH sidebar.php
  document.addEventListener('click', function (e) {
    var btn = e.target.closest ? e.target.closest('#mobileMenuBtn') : null;
    if (!btn) return;
    if (sidebar.classList.contains('mobile-open')) {
      closeMobileDrawer();
    } else {
      openMobileDrawer();
    }
  });

  // Tutup drawer saat klik area gelap di luar sidebar
  if (backdrop) {
    backdrop.addEventListener('click', closeMobileDrawer);
  }

  // Tutup drawer otomatis saat salah satu menu navigasi diklik di layar HP
  var navLinks = sidebar.querySelectorAll('.nav-item');
  navLinks.forEach(function (link) {
    link.addEventListener('click', function () {
      if (isMobileView()) closeMobileDrawer();
    });
  });

  // Tutup drawer saat menekan tombol Escape
  document.addEventListener('keydown', function (e) {
    if (e.key === 'Escape' && sidebar.classList.contains('mobile-open')) {
      closeMobileDrawer();
    }
  });

  // Bersihkan state drawer mobile jika ukuran layar kembali diperlebar ke desktop
  window.addEventListener('resize', function () {
    if (!isMobileView()) {
      closeMobileDrawer();
    }
  });
})();
</script>
