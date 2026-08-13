<?php
require '../config.php';
require '../includes/functions.php';
require_admin();

$pageTitle = 'Dashboard';
$pageSubtitle = 'Ringkasan sistem hari ini';

$totalMember = mysqli_fetch_assoc(mysqli_query($konek, "SELECT COUNT(*) c FROM member"))['c'];
$memberAktif = mysqli_fetch_assoc(mysqli_query($konek, "SELECT COUNT(*) c FROM member WHERE status='aktif' AND expired >= CURDATE()"))['c'];
$memberExpiringSoon = mysqli_fetch_assoc(mysqli_query($konek, "SELECT COUNT(*) c FROM member WHERE status='aktif' AND expired BETWEEN CURDATE() AND DATE_ADD(CURDATE(), INTERVAL 7 DAY)"))['c'];
$memberExpired = mysqli_fetch_assoc(mysqli_query($konek, "SELECT COUNT(*) c FROM member WHERE expired < CURDATE()"))['c'];
$voucherAktif = mysqli_fetch_assoc(mysqli_query($konek, "SELECT COUNT(*) c FROM voucher WHERE status='aktif'"))['c'];
$totalAdmin = mysqli_fetch_assoc(mysqli_query($konek, "SELECT COUNT(*) c FROM admin"))['c'];

$recent = mysqli_query($konek, "SELECT * FROM history ORDER BY waktu DESC LIMIT 8");
$expiringList = mysqli_query($konek, "SELECT * FROM member WHERE status='aktif' AND expired BETWEEN CURDATE() AND DATE_ADD(CURDATE(), INTERVAL 7 DAY) ORDER BY expired ASC LIMIT 6");

require '../includes/header_admin.php';
?>

<div class="row g-3 mb-4">
  <div class="col-6 col-lg-3">
    <div class="stat-card">
      <div class="icon" style="background:linear-gradient(135deg,#4f7cff,#7c5cff)"><i class="fa-solid fa-users"></i></div>
      <div><div class="val"><?= $totalMember ?></div><div class="lbl">Total Member</div></div>
    </div>
  </div>
  <div class="col-6 col-lg-3">
    <div class="stat-card">
      <div class="icon" style="background:linear-gradient(135deg,#29c76f,#1fa15a)"><i class="fa-solid fa-circle-check"></i></div>
      <div><div class="val"><?= $memberAktif ?></div><div class="lbl">Member Aktif</div></div>
    </div>
  </div>
  <div class="col-6 col-lg-3">
    <div class="stat-card">
      <div class="icon" style="background:linear-gradient(135deg,#ffb020,#ff7a20)"><i class="fa-solid fa-triangle-exclamation"></i></div>
      <div><div class="val"><?= $memberExpiringSoon ?></div><div class="lbl">Akan Expired (7 hr)</div></div>
    </div>
  </div>
  <div class="col-6 col-lg-3">
    <div class="stat-card">
      <div class="icon" style="background:linear-gradient(135deg,#ff5470,#c2385a)"><i class="fa-solid fa-ticket"></i></div>
      <div><div class="val"><?= $voucherAktif ?></div><div class="lbl">Voucher Aktif</div></div>
    </div>
  </div>
</div>

<div class="row g-3">
  <div class="col-lg-7">
    <div class="card-x mb-3">
      <div class="d-flex justify-content-between align-items-center mb-3">
        <h6 class="mb-0"><i class="fa-solid fa-hourglass-half me-2 text-warning"></i>Member Akan Kadaluarsa (7 hari ke depan)</h6>
        <a href="members.php" class="btn-soft">Kelola Member</a>
      </div>
      <?php if (mysqli_num_rows($expiringList) === 0): ?>
        <p class="text-secondary mb-0 small">Tidak ada member yang akan expired dalam waktu dekat. 🎉</p>
      <?php else: ?>
      <div class="table-responsive-x">
        <table class="table table-x mb-0">
          <thead><tr><th>Nama</th><th>RLBX</th><th>Expired</th><th>Sisa</th></tr></thead>
          <tbody>
          <?php while ($m = mysqli_fetch_assoc($expiringList)): ?>
            <tr>
              <td><?= htmlspecialchars($m['nama']) ?></td>
              <td class="mono"><?= htmlspecialchars($m['hdsn']) ?></td>
              <td><?= format_tanggal_jam($m['expired']) ?></td>
              <td><span class="badge text-bg-warning"><?= sisa_hari($m['expired']) ?> hari</span></td>
            </tr>
          <?php endwhile; ?>
          </tbody>
        </table>
      </div>
      <?php endif; ?>
    </div>

    <div class="row g-3">
      <div class="col-6">
        <a href="members.php?action=add" class="card-x d-block text-decoration-none">
          <i class="fa-solid fa-user-plus fa-lg text-primary mb-2"></i>
          <div class="fw-semibold" style="color:var(--text)">Tambah Member</div>
          <div class="small text-secondary">Generate kode RLBX baru</div>
        </a>
      </div>
      <div class="col-6">
        <a href="vouchers.php?action=generate" class="card-x d-block text-decoration-none">
          <i class="fa-solid fa-ticket fa-lg text-success mb-2"></i>
          <div class="fw-semibold" style="color:var(--text)">Buat Voucher</div>
          <div class="small text-secondary">Voucher perpanjangan masa aktif</div>
        </a>
      </div>
    </div>
  </div>

  <div class="col-lg-5">
    <div class="card-x">
      <div class="d-flex justify-content-between align-items-center mb-3">
        <h6 class="mb-0"><i class="fa-solid fa-clock-rotate-left me-2 text-info"></i>Aktivitas Terbaru</h6>
        <a href="history.php" class="btn-soft">Lihat Semua</a>
      </div>
      <div class="d-flex flex-column gap-2">
        <?php if (mysqli_num_rows($recent) === 0): ?>
          <p class="text-secondary small mb-0">Belum ada aktivitas.</p>
        <?php else: while ($h = mysqli_fetch_assoc($recent)): ?>
          <div class="d-flex justify-content-between border-bottom pb-2" style="border-color:var(--border) !important">
            <div>
              <div class="small fw-semibold"><?= htmlspecialchars($h['aksi']) ?></div>
              <div class="small text-secondary"><?= htmlspecialchars($h['aktor']) ?> · <?= htmlspecialchars($h['role']) ?></div>
            </div>
            <div class="small text-secondary text-nowrap"><?= date('d/m H:i', strtotime($h['waktu'])) ?></div>
          </div>
        <?php endwhile; endif; ?>
      </div>
    </div>
  </div>
</div>

<?php require '../includes/footer_admin.php'; ?>
