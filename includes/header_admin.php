<?php
require_admin();
$currentPage = basename($_SERVER['PHP_SELF']);
?>
<!DOCTYPE html>
<html lang="id">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title><?= $pageTitle ?? 'Admin' ?> | <?= htmlspecialchars(APP_NAME) ?></title>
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
      <div><strong><?= htmlspecialchars(APP_NAME) ?></strong><span>Admin Panel</span></div>
    </div>

    <div class="nav-section">Menu Utama</div>
    <a href="dashboard.php" class="nav-link <?= $currentPage === 'dashboard.php' ? 'active' : '' ?>"><i class="fa-solid fa-chart-simple"></i> Dashboard</a>
    <a href="members.php" class="nav-link <?= $currentPage === 'members.php' ? 'active' : '' ?>"><i class="fa-solid fa-users"></i> Kelola Member</a>
    <a href="vouchers.php" class="nav-link <?= $currentPage === 'vouchers.php' ? 'active' : '' ?>"><i class="fa-solid fa-ticket"></i> Voucher Perpanjangan</a>
    <a href="history.php" class="nav-link <?= $currentPage === 'history.php' ? 'active' : '' ?>"><i class="fa-solid fa-clock-rotate-left"></i> Log Aktivitas</a>

    <?php if (($_SESSION['admin_level'] ?? '') === 'SuperAdmin'): ?>
    <div class="nav-section">SuperAdmin</div>
    <a href="admins.php" class="nav-link <?= $currentPage === 'admins.php' ? 'active' : '' ?>"><i class="fa-solid fa-user-shield"></i> Kelola Akun Admin</a>
    <?php endif; ?>

    <div class="nav-section">Akun</div>
    <a href="profile.php" class="nav-link <?= $currentPage === 'profile.php' ? 'active' : '' ?>"><i class="fa-solid fa-gear"></i> Profil & Password</a>
    <a href="../logout.php" class="nav-link"><i class="fa-solid fa-right-from-bracket"></i> Keluar</a>
  </aside>

  <main class="main">
    <div class="topbar">
      <div class="d-flex align-items-center gap-2">
        <button class="menu-toggle" id="menuToggle"><i class="fa-solid fa-bars"></i></button>
        <div>
          <h4><?= $pageTitle ?? 'Dashboard' ?></h4>
          <div class="sub"><?= $pageSubtitle ?? '' ?></div>
        </div>
      </div>
      <div class="user-chip">
        <div class="avatar"><?= strtoupper(substr($_SESSION['admin_nama'], 0, 1)) ?></div>
        <div>
          <span><?= htmlspecialchars($_SESSION['admin_nama']) ?></span>
          <small><?= htmlspecialchars($_SESSION['admin_level']) ?></small>
        </div>
      </div>
    </div>
