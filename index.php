<?php
require 'config.php';

// Kalau sudah login, langsung lempar ke dashboard masing-masing
if (!empty($_SESSION['admin_id'])) { header('Location: admin/dashboard.php'); exit; }
if (!empty($_SESSION['member_id'])) { header('Location: member/dashboard.php'); exit; }

$activeTab = ($_GET['tab'] ?? 'admin') === 'member' ? 'member' : 'admin';
$error = $_SESSION['login_error'] ?? '';
unset($_SESSION['login_error']);
?>
<!DOCTYPE html>
<html lang="id">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>Login | <?= htmlspecialchars(APP_NAME) ?></title>
<link rel="icon" href="img/favicon.ico">
<link href="https://cdnjs.cloudflare.com/ajax/libs/twitter-bootstrap/5.3.3/css/bootstrap.min.css" rel="stylesheet">
<link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.2/css/all.min.css" rel="stylesheet">
<link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700&display=swap" rel="stylesheet">
<link href="assets/css/style.css" rel="stylesheet">
</head>
<body>

<div class="login-shell">
  <div class="login-card">
    <div class="login-brand">
      <div class="logo-dot">H</div>
      <h1><?= htmlspecialchars(APP_NAME) ?></h1>
      <p>Silakan masuk sesuai peran Anda</p>
    </div>

    <div class="login-tabs">
      <button type="button" class="tab-btn <?= $activeTab === 'admin' ? 'active' : '' ?>" data-tab="admin">
        <i class="fa-solid fa-user-shield"></i> Admin
      </button>
      <button type="button" class="tab-btn <?= $activeTab === 'member' ? 'active' : '' ?>" data-tab="member">
        <i class="fa-solid fa-id-card"></i> Member (RLBX)
      </button>
    </div>

    <div class="login-body">
      <?php if ($error): ?>
        <div class="alert-soft danger mb-3"><i class="fa-solid fa-circle-exclamation me-1"></i> <?= htmlspecialchars($error) ?></div>
      <?php endif; ?>

      <!-- ==== Form Login Admin ==== -->
      <div class="login-pane <?= $activeTab === 'admin' ? 'active' : '' ?>" id="pane-admin">
        <form method="post" action="login_process.php">
          <input type="hidden" name="csrf_token" value="<?= $_SESSION['csrf_token'] ?>">
          <input type="hidden" name="login_as" value="admin">
          <div class="mb-3">
            <label class="form-label">Username</label>
            <input type="text" name="username" class="form-control" placeholder="Masukkan username admin" required autofocus>
          </div>
          <div class="mb-3">
            <label class="form-label">Password</label>
            <input type="password" name="password" class="form-control" placeholder="Masukkan password" required>
          </div>
          <button type="submit" class="btn-brand"><i class="fa-solid fa-right-to-bracket me-1"></i> Masuk sebagai Admin</button>
        </form>
        <div class="hint-box">
          <i class="fa-solid fa-circle-info"></i> Login khusus pengelola sistem: kelola member, voucher, saldo, dan laporan.
        </div>
      </div>

      <!-- ==== Form Login Member ==== -->
      <div class="login-pane <?= $activeTab === 'member' ? 'active' : '' ?>" id="pane-member">
        <form method="post" action="login_process.php">
          <input type="hidden" name="csrf_token" value="<?= $_SESSION['csrf_token'] ?>">
          <input type="hidden" name="login_as" value="member">
          <div class="mb-3">
            <label class="form-label">Kode RLBX</label>
            <input type="text" name="hdsn" class="form-control mono" placeholder="RLBX-XXXXX-XXXXX" style="text-transform:uppercase" required autofocus>
          </div>
          <button type="submit" class="btn-brand"><i class="fa-solid fa-right-to-bracket me-1"></i> Masuk sebagai Member</button>
        </form>
        <div class="hint-box">
          <i class="fa-solid fa-circle-info"></i> Kode RLBX didapat dari Admin. Setelah masuk, Anda bisa melihat status akun dan mengubah HWID Anda sendiri.
        </div>
      </div>
    </div>
  </div>
</div>

<script>
document.querySelectorAll('.tab-btn').forEach(btn => {
  btn.addEventListener('click', () => {
    document.querySelectorAll('.tab-btn').forEach(b => b.classList.remove('active'));
    document.querySelectorAll('.login-pane').forEach(p => p.classList.remove('active'));
    btn.classList.add('active');
    document.getElementById('pane-' + btn.dataset.tab).classList.add('active');
    history.replaceState(null, '', '?tab=' + btn.dataset.tab);
  });
});
</script>
</body>
</html>
