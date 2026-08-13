<?php
require_member();
$currentPage = basename($_SERVER['PHP_SELF']);
?>
<!DOCTYPE html>
<html lang="id">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title><?= $pageTitle ?? 'Member' ?> | <?= htmlspecialchars(APP_NAME) ?></title>
<link href="https://cdnjs.cloudflare.com/ajax/libs/twitter-bootstrap/5.3.3/css/bootstrap.min.css" rel="stylesheet">
<link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.2/css/all.min.css" rel="stylesheet">
<link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700&display=swap" rel="stylesheet">
<link href="../assets/css/style.css" rel="stylesheet">
</head>
<body>
<div class="overlay" id="overlay"></div>
<div class="app-shell">

  <aside class="sidebar" id="sidebar">
    <div class="brand">
      <div class="logo-dot">H</div>
      <div><strong><?= htmlspecialchars(APP_NAME) ?></strong><span>Member Area</span></div>
    </div>

    <div class="nav-section">Menu</div>
    <a href="dashboard.php" class="nav-link <?= $currentPage === 'dashboard.php' ? 'active' : '' ?>"><i class="fa-solid fa-house"></i> Status Akun</a>
    <a href="dashboard.php#roblox" class="nav-link"><i class="fa-solid fa-gamepad"></i> Roblox License</a>
    <a href="dashboard.php#hwid" class="nav-link"><i class="fa-solid fa-microchip"></i> Ubah HWID</a>

    <div class="nav-section">Akun</div>
    <a href="../logout.php" class="nav-link"><i class="fa-solid fa-right-from-bracket"></i> Keluar</a>
  </aside>

  <main class="main">
    <div class="topbar">
      <div class="d-flex align-items-center gap-2">
        <button class="menu-toggle" id="menuToggle"><i class="fa-solid fa-bars"></i></button>
        <div>
          <h4><?= $pageTitle ?? 'Status Akun' ?></h4>
          <div class="sub"><?= $pageSubtitle ?? '' ?></div>
        </div>
      </div>
      <div class="user-chip">
        <div class="avatar"><?= strtoupper(substr($_SESSION['member_nama'], 0, 1)) ?></div>
        <div>
          <span><?= htmlspecialchars($_SESSION['member_nama']) ?></span>
          <small class="mono"><?= htmlspecialchars($_SESSION['member_hdsn']) ?></small>
        </div>
      </div>
    </div>

    <div class="readonly-note">
      <i class="fa-solid fa-circle-info me-1"></i> Anda login sebagai <strong>Member</strong>. Akses bersifat lihat-saja (read-only) — hanya kode HWID yang dapat Anda ubah sendiri. Untuk perubahan lain, hubungi Admin.
    </div>
