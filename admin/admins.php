<?php
require '../config.php';
require '../includes/functions.php';
require_super_admin();

$pageTitle = 'Kelola Akun Admin';
$pageSubtitle = 'Tambah, nonaktifkan, atau hapus akun pengelola sistem';

$admins = mysqli_query($konek, "SELECT * FROM admin ORDER BY created_at DESC");
$flash = $_SESSION['flash'] ?? null;
unset($_SESSION['flash']);

require '../includes/header_admin.php';
?>

<?php if ($flash): ?>
  <div class="alert-soft <?= $flash['type'] ?> mb-3"><?= htmlspecialchars($flash['msg']) ?></div>
<?php endif; ?>

<div class="card-x mb-3">
  <div class="d-flex justify-content-between align-items-center mb-3">
    <h6 class="mb-0"><i class="fa-solid fa-user-shield me-2"></i>Daftar Admin</h6>
    <button class="btn-brand" style="width:auto" data-bs-toggle="modal" data-bs-target="#modalAddAdmin"><i class="fa-solid fa-plus me-1"></i> Tambah Admin</button>
  </div>
  <div class="table-responsive-x">
    <table class="table table-x mb-0">
      <thead><tr><th>Username</th><th>Nama</th><th>Level</th><th>Status</th><th>Dibuat</th><th>Aksi</th></tr></thead>
      <tbody>
        <?php while ($a = mysqli_fetch_assoc($admins)): ?>
        <tr>
          <td class="mono"><?= htmlspecialchars($a['username']) ?></td>
          <td><?= htmlspecialchars($a['nama']) ?></td>
          <td><span class="badge text-bg-info"><?= htmlspecialchars($a['level']) ?></span></td>
          <td><?= badge_status($a['status']) ?></td>
          <td><?= date('d/m/Y', strtotime($a['created_at'])) ?></td>
          <td>
            <?php if ((int)$a['id'] !== (int)$_SESSION['admin_id']): ?>
            <div class="d-flex gap-1">
              <form method="post" action="admin_action.php" onsubmit="return confirm('Ubah status akun ini?');">
                <input type="hidden" name="csrf_token" value="<?= $_SESSION['csrf_token'] ?>">
                <input type="hidden" name="do" value="toggle_status">
                <input type="hidden" name="id" value="<?= $a['id'] ?>">
                <button class="btn-soft"><i class="fa-solid fa-power-off"></i></button>
              </form>
              <form method="post" action="admin_action.php" onsubmit="return confirm('Hapus akun admin ini secara permanen?');">
                <input type="hidden" name="csrf_token" value="<?= $_SESSION['csrf_token'] ?>">
                <input type="hidden" name="do" value="delete">
                <input type="hidden" name="id" value="<?= $a['id'] ?>">
                <button class="btn-soft btn-soft-danger"><i class="fa-solid fa-trash"></i></button>
              </form>
            </div>
            <?php else: ?>
              <span class="small text-secondary">Akun Anda</span>
            <?php endif; ?>
          </td>
        </tr>
        <?php endwhile; ?>
      </tbody>
    </table>
  </div>
</div>

<div class="modal fade" id="modalAddAdmin" tabindex="-1">
  <div class="modal-dialog">
    <div class="modal-content" style="background:var(--panel);border:1px solid var(--border);color:var(--text)">
      <form method="post" action="admin_action.php">
        <input type="hidden" name="csrf_token" value="<?= $_SESSION['csrf_token'] ?>">
        <input type="hidden" name="do" value="add">
        <div class="modal-header" style="border-color:var(--border)">
          <h6 class="modal-title">Tambah Akun Admin</h6>
          <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal"></button>
        </div>
        <div class="modal-body">
          <div class="mb-2"><label class="form-label">Username</label><input class="form-control" name="username" required></div>
          <div class="mb-2"><label class="form-label">Nama Lengkap</label><input class="form-control" name="nama" required></div>
          <div class="mb-2"><label class="form-label">Password</label><input type="password" class="form-control" name="password" minlength="6" required></div>
          <div class="mb-2">
            <label class="form-label">Level</label>
            <select class="form-select" name="level">
              <option value="Admin">Admin</option>
              <option value="SuperAdmin">SuperAdmin</option>
            </select>
          </div>
        </div>
        <div class="modal-footer" style="border-color:var(--border)">
          <button type="submit" class="btn-brand" style="width:auto">Simpan</button>
        </div>
      </form>
    </div>
  </div>
</div>

<?php require '../includes/footer_admin.php'; ?>
