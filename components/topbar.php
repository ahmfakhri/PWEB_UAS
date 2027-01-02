<?php
// Header atas (topbar) panel Web Admin, dilengkapi tombol hamburger responsif untuk layar HP (<= 768px)
$page_title = $page_title ?? 'Dashboard';
$admin_name = $_SESSION['admin_name'] ?? 'Super Admin MULUNGIN';
$parts = explode(' ', trim($admin_name));
$initials = strtoupper(substr($parts[0], 0, 1) . (isset($parts[1]) ? substr($parts[1], 0, 1) : 'A'));
?>
<header class="topbar">
  <div class="topbar-left">
    <!-- Tombol Hamburger Menu khusus tampilan Mobile/HP (<= 768px) -->
    <button type="button" class="mobile-menu-btn" id="mobileMenuBtn" aria-label="Buka menu navigasi" title="Menu">
      <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round">
        <line x1="3" y1="6" x2="21" y2="6"></line>
        <line x1="3" y1="12" x2="21" y2="12"></line>
        <line x1="3" y1="18" x2="21" y2="18"></line>
      </svg>
    </button>
    <div>
      <div class="breadcrumb">Mulungin &nbsp;/&nbsp; Admin</div>
      <div class="topbar-title"><?= htmlspecialchars($page_title) ?></div>
    </div>
  </div>
  <div class="admin-profile">
    <div class="avatar"><?= htmlspecialchars($initials) ?></div>
    <div class="admin-meta">
      <div class="admin-name"><?= htmlspecialchars($admin_name) ?></div>
      <div class="admin-role">Administrator</div>
    </div>
  </div>
</header>
