<?php
$page_title = $page_title ?? 'Dashboard';
$admin_name = $_SESSION['admin_name'] ?? 'Super Admin MULUNGIN';
$parts = explode(' ', trim($admin_name));
$initials = strtoupper(substr($parts[0], 0, 1) . (isset($parts[1]) ? substr($parts[1], 0, 1) : 'A'));
?>
<header class="topbar">
  <div>
    <div class="breadcrumb">Mulungin &nbsp;/&nbsp; Admin</div>
    <div class="topbar-title"><?= htmlspecialchars($page_title) ?></div>
  </div>
  <div class="admin-profile">
    <div class="avatar"><?= htmlspecialchars($initials) ?></div>
    <div>
      <div class="admin-name"><?= htmlspecialchars($admin_name) ?></div>
      <div class="admin-role">Administrator</div>
    </div>
  </div>
</header>
