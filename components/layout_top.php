<?php
// Komponen pembuka layout bersama Web Admin: <head>, sidebar, topbar, dan pembuka <main class="content">
$page_title = $page_title ?? 'Dashboard';
$doc_title  = $doc_title ?? ($page_title . ' - Mulungin Admin');
?>
<!DOCTYPE html>
<html lang="id">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title><?= htmlspecialchars($doc_title, ENT_QUOTES, 'UTF-8') ?></title>
  <link rel="stylesheet" href="../assets/style.css">
  <?= $extra_head ?? '' ?>
</head>
<body>
  <div class="app-shell">
    <?php include __DIR__ . '/sidebar.php'; ?>
    <div class="main-area">
      <?php include __DIR__ . '/topbar.php'; ?>
      <main class="content">
