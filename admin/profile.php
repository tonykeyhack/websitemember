<?php
require '../config.php';
require '../includes/functions.php';
require_admin();

$pageTitle = 'Profil & Password';
$pageSubtitle = 'Kelola informasi akun Anda';

$flash = $_SESSION['flash'] ?? null;
unset($_SESSION['flash']);

require '../includes/header_admin.php';
?>

<?php if ($flash): ?>
  <div class="alert-soft <?= $flash['type'] ?> mb-3"><?= htmlspecialchars($flash['msg']) ?></div>
<?php endif; ?>

<div class="row g-3">
  <div class="col-lg-6">
    <div class="card-x">
      <h6 class="mb-3"><i class="fa-solid fa-user me-2"></i>Informasi Akun</h6>
      <div class="mb-2"><span class="text-secondary small">Username</span><div class="fw-semibold"><?= htmlspecialchars($_SESSION['admin_username']) ?></div></div>
      <div class="mb-2"><span class="text-secondary small">Nama</span><div class="fw-semibold"><?= htmlspecialchars($_SESSION['admin_nama']) ?></div></div>
      <div class="mb-2"><span class="text-secondary small">Level</span><div class="fw-semibold"><?= htmlspecialchars($_SESSION['admin_level']) ?></div></div>
    </div>
  </div>

  <div class="col-lg-6">
    <div class="card-x">
      <h6 class="mb-3"><i class="fa-solid fa-lock me-2"></i>Ganti Password</h6>
      <form method="post" action="profile_action.php">
        <input type="hidden" name="csrf_token" value="<?= $_SESSION['csrf_token'] ?>">
        <div class="mb-2">
          <label class="form-label">Password Lama</label>
          <input type="password" class="form-control" name="old_password" required>
        </div>
        <div class="mb-2">
          <label class="form-label">Password Baru</label>
          <input type="password" class="form-control" name="new_password" minlength="6" required>
        </div>
        <div class="mb-3">
          <label class="form-label">Konfirmasi Password Baru</label>
          <input type="password" class="form-control" name="confirm_password" minlength="6" required>
        </div>
        <button class="btn-brand" style="width:auto"><i class="fa-solid fa-check me-1"></i> Update Password</button>
      </form>
    </div>
  </div>
</div>

<?php require '../includes/footer_admin.php'; ?>
