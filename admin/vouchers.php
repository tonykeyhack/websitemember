<?php
require '../config.php';
require '../includes/functions.php';
require_admin();

$pageTitle = 'Voucher Perpanjangan';
$pageSubtitle = 'Buat dan kelola kode voucher untuk perpanjangan masa aktif member';

$vouchers = mysqli_query($konek, "SELECT * FROM voucher ORDER BY created_at DESC LIMIT 200");
$flash = $_SESSION['flash'] ?? null;
unset($_SESSION['flash']);

require '../includes/header_admin.php';
?>

<?php if ($flash): ?>
  <div class="alert-soft <?= $flash['type'] ?> mb-3"><?= $flash['msg'] ?></div>
<?php endif; ?>

<div class="card-x mb-3">
  <div class="d-flex justify-content-between align-items-center mb-3">
    <h6 class="mb-0"><i class="fa-solid fa-ticket me-2"></i>Buat Voucher Baru</h6>
  </div>
  <form method="post" action="voucher_action.php" class="row g-2 align-items-end">
    <input type="hidden" name="csrf_token" value="<?= $_SESSION['csrf_token'] ?>">
    <input type="hidden" name="do" value="generate">
    <div class="col-6 col-md-3">
      <label class="form-label">Jumlah Voucher</label>
      <input type="number" name="jumlah" class="form-control" value="1" min="1" max="50" required>
    </div>
    <div class="col-6 col-md-3">
      <label class="form-label">Durasi (hari)</label>
      <input type="number" name="durasi" class="form-control" value="30" min="1" required>
    </div>
    <div class="col-12 col-md-3">
      <button class="btn-brand" style="width:auto"><i class="fa-solid fa-plus me-1"></i> Generate Voucher</button>
    </div>
  </form>
</div>

<div class="card-x">
  <div class="table-responsive-x">
    <table class="table table-x mb-0">
      <thead><tr><th>Kode Voucher</th><th>Durasi</th><th>Status</th><th>Dibuat Oleh</th><th>Digunakan Oleh</th><th>Tanggal Buat</th><th>Aksi</th></tr></thead>
      <tbody>
        <?php if (mysqli_num_rows($vouchers) === 0): ?>
          <tr><td colspan="7" class="text-center text-secondary py-4">Belum ada voucher.</td></tr>
        <?php endif; ?>
        <?php while ($v = mysqli_fetch_assoc($vouchers)): ?>
        <tr>
          <td class="mono fw-semibold"><?= htmlspecialchars($v['kode']) ?></td>
          <td><?= $v['durasi_hari'] ?> hari</td>
          <td><?= badge_status($v['status']) ?></td>
          <td><?= htmlspecialchars($v['dibuat_oleh']) ?></td>
          <td><?= $v['digunakan_oleh'] ? htmlspecialchars($v['digunakan_oleh']) : '-' ?></td>
          <td><?= date('d/m/Y H:i', strtotime($v['created_at'])) ?></td>
          <td>
            <?php if ($v['status'] === 'aktif'): ?>
            <form method="post" action="voucher_action.php" onsubmit="return confirm('Hapus voucher ini?');" class="d-inline">
              <input type="hidden" name="csrf_token" value="<?= $_SESSION['csrf_token'] ?>">
              <input type="hidden" name="do" value="delete">
              <input type="hidden" name="id" value="<?= $v['id'] ?>">
              <button class="btn-soft btn-soft-danger"><i class="fa-solid fa-trash"></i></button>
            </form>
            <?php else: ?>
              <span class="text-secondary small">Terpakai</span>
            <?php endif; ?>
          </td>
        </tr>
        <?php endwhile; ?>
      </tbody>
    </table>
  </div>
</div>

<?php require '../includes/footer_admin.php'; ?>
