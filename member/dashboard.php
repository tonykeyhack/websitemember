<?php
require '../config.php';
require '../includes/functions.php';
require_member();

$pageTitle = 'Status Akun';
$pageSubtitle = 'Informasi akun Anda';

$stmt = mysqli_prepare($konek, "SELECT * FROM member WHERE id=?");
mysqli_stmt_bind_param($stmt, 'i', $_SESSION['member_id']);
mysqli_stmt_execute($stmt);
$m = mysqli_fetch_assoc(mysqli_stmt_get_result($stmt));
if (!$m) { header('Location: ../logout.php'); exit; }

// Token HWID dibuat otomatis jika migration v4 sudah dijalankan.
$hwidSyncReady = member_has_column($konek, 'hwid_token') && member_has_column($konek, 'hwid_bound_at');
if ($hwidSyncReady && empty($m['hwid_token'])) {
    $newToken = generate_hwid_token();
    $u = mysqli_prepare($konek, "UPDATE member SET hwid_token=? WHERE id=? AND hwid_token IS NULL");
    if ($u) {
        mysqli_stmt_bind_param($u, 'si', $newToken, $m['id']);
        mysqli_stmt_execute($u);
        mysqli_stmt_close($u);
        $m['hwid_token'] = $newToken;
    }
}

$sisa = sisa_hari($m['expired']);
$sisaText = sisa_masa_text($m['expired']);
$flash = $_SESSION['flash'] ?? null;
unset($_SESSION['flash']);
$connectorUrl = 'connector.php';
$hwidSyncUrl = 'download_hwid_sync.php';
?>
<?php require '../includes/header_member.php'; ?>

<?php if ($flash): ?>
  <div class="alert-soft <?= htmlspecialchars($flash['type']) ?> mb-3"><?= nl2br(htmlspecialchars($flash['msg'])) ?></div>
<?php endif; ?>

<div class="row g-3 mb-3">
  <div class="col-6 col-lg-3"><div class="stat-card"><div class="icon" style="background:linear-gradient(135deg,#4f7cff,#7c5cff)"><i class="fa-solid fa-id-card"></i></div><div><div class="val" style="font-size:14px"><?= htmlspecialchars($m['hdsn']) ?></div><div class="lbl">Kode RLBX</div></div></div></div>
  <div class="col-6 col-lg-3"><div class="stat-card"><div class="icon" style="background:linear-gradient(135deg,<?= $sisa < 0 ? '#ff5470,#c2385a' : ($sisa <= 7 ? '#ffb020,#ff7a20' : '#29c76f,#1fa15a') ?>)"><i class="fa-solid fa-calendar-days"></i></div><div><div class="val" style="font-size:14px"><?= htmlspecialchars($sisaText) ?></div><div class="lbl">Sisa Masa Aktif</div></div></div></div>
  <div class="col-6 col-lg-3"><div class="stat-card"><div class="icon" style="background:linear-gradient(135deg,#7c5cff,#4f7cff)"><i class="fa-solid fa-box"></i></div><div><div class="val" style="font-size:16px"><?= htmlspecialchars($m['paket']) ?></div><div class="lbl">Paket</div></div></div></div>
  <div class="col-6 col-lg-3"><div class="stat-card"><div class="icon" style="background:linear-gradient(135deg,#29c76f,#1fa15a)"><i class="fa-solid fa-circle-check"></i></div><div><div class="val" style="font-size:16px"><?= ucfirst($m['status']) ?></div><div class="lbl">Status Akun</div></div></div></div>
</div>

<div class="card-x mb-3" id="roblox">
  <div class="d-flex justify-content-between align-items-center mb-2">
    <h6 class="mb-0"><i class="fa-solid fa-gamepad me-2"></i>Roblox License</h6>
    <?php if (!empty($m['roblox_user_id'])): ?><span class="badge text-bg-success">Terhubung</span><?php else: ?><span class="badge text-bg-warning">Belum Terhubung</span><?php endif; ?>
  </div>
  <p class="small text-secondary mb-3">Gunakan connector untuk menghubungkan akun Roblox Anda ke kode RLBX. Username dan User ID akan tersinkron otomatis pada aktivasi pertama.</p>
  <div class="row g-3 mb-3">
    <div class="col-md-4"><div class="small text-secondary">Roblox Username</div><div class="fw-semibold mono"><?= !empty($m['roblox_username']) ? htmlspecialchars($m['roblox_username']) : '-' ?></div></div>
    <div class="col-md-4"><div class="small text-secondary">Roblox User ID</div><div class="fw-semibold mono"><?= !empty($m['roblox_user_id']) ? htmlspecialchars($m['roblox_user_id']) : '-' ?></div></div>
    <div class="col-md-4"><div class="small text-secondary">Terhubung Sejak</div><div class="fw-semibold"><?= !empty($m['roblox_bound_at']) ? format_tanggal_jam($m['roblox_bound_at']) : '-' ?></div></div>
  </div>
  <div class="d-flex flex-wrap gap-2">
    <button type="button" class="btn-brand" style="width:auto" id="copyConnectorBtn"><i class="fa-solid fa-link me-1"></i> Copy Connector</button>
    <button type="button" class="btn-soft" id="copyRlbxBtn"><i class="fa-solid fa-key me-1"></i> Copy RLBX</button>
    <?php if (!empty($m['roblox_user_id'])): ?><a class="btn-soft" href="<?= htmlspecialchars('../roblox/reset_roblox.php') ?>" onclick="return false" title="Reset binding dilakukan Admin">Roblox sudah terhubung</a><?php endif; ?>
  </div>
</div>

<div class="row g-3">
  <div class="col-lg-6">
    <div class="card-x">
      <h6 class="mb-3"><i class="fa-solid fa-circle-info me-2"></i>Detail Akun</h6>
      <table class="table table-x mb-0"><tbody>
        <tr><td class="text-secondary" style="width:40%">Nama</td><td class="fw-semibold"><?= htmlspecialchars($m['nama']) ?></td></tr>
        <tr><td class="text-secondary">Reseller</td><td><?= htmlspecialchars($m['reseller']) ?></td></tr>
        <tr><td class="text-secondary">Kode RLBX</td><td class="mono"><?= htmlspecialchars($m['hdsn']) ?></td></tr>
        <tr><td class="text-secondary">Paket</td><td><?= htmlspecialchars($m['paket']) ?></td></tr>
        <tr><td class="text-secondary">Tanggal Expired</td><td><?= format_tanggal_jam($m['expired']) ?></td></tr>
        <tr><td class="text-secondary">Status</td><td><?= badge_status($m['status']) ?></td></tr>
        <tr><td class="text-secondary">Terdaftar Sejak</td><td><?= date('d/m/Y', strtotime($m['created_at'])) ?></td></tr>
      </tbody></table>
    </div>
  </div>

  <div class="col-lg-6" id="hwid">
    <div class="card-x">
      <h6 class="mb-3"><i class="fa-solid fa-microchip me-2"></i>HWID Saya</h6>
      <p class="small text-secondary">HWID dapat disinkronkan otomatis dari perangkat Windows tanpa copy-paste manual.</p>
      <div class="mb-3"><label class="form-label">HWID Saat Ini</label><input class="form-control mono" value="<?= $m['hwid'] ? htmlspecialchars($m['hwid']) : 'Belum diset' ?>" disabled></div>
      <div class="d-flex flex-wrap gap-2 mb-3">
        <?php if ($hwidSyncReady): ?><a class="btn-brand" style="width:auto" href="<?= htmlspecialchars($hwidSyncUrl) ?>"><i class="fa-solid fa-download me-1"></i> Download Sinkronisasi HWID</a><?php else: ?><span class="btn-soft" title="Jalankan migration_v4.sql terlebih dahulu"><i class="fa-solid fa-triangle-exclamation me-1"></i> Sinkronisasi belum siap</span><?php endif; ?>
        <a class="btn-soft" href="../tools/Get-HWID.bat" download><i class="fa-solid fa-file-arrow-down me-1"></i> Mode Manual</a>
      </div>
      <div class="small text-secondary"><?= $hwidSyncReady ? 'Jalankan file sinkronisasi yang diunduh di perangkat yang ingin didaftarkan. Setelah selesai, muat ulang halaman ini.' : 'Jalankan roblox/migration_v4.sql satu kali di phpMyAdmin agar sinkronisasi HWID otomatis aktif.' ?></div>
    </div>
  </div>
</div>

<script>
const RLBX_CODE = <?= json_encode($m['hdsn']) ?>;
const CONNECTOR_URL = <?= json_encode($connectorUrl) ?>;

document.getElementById('copyRlbxBtn')?.addEventListener('click', async function(){
  try { await navigator.clipboard.writeText(RLBX_CODE); this.innerHTML='<i class="fa-solid fa-check me-1"></i> Tersalin'; setTimeout(()=>this.innerHTML='<i class="fa-solid fa-key me-1"></i> Copy RLBX',1600); }
  catch(e){ alert('Browser tidak mengizinkan clipboard. Salin kode dari kartu Detail Akun.'); }
});
document.getElementById('copyConnectorBtn')?.addEventListener('click', async function(){
  const btn=this; btn.disabled=true;
  try {
    const r=await fetch(CONNECTOR_URL,{credentials:'same-origin',cache:'no-store'});
    const text=await r.text();
    if(!r.ok) throw new Error(text||'Gagal mengambil connector');
    await navigator.clipboard.writeText(text);
    btn.innerHTML='<i class="fa-solid fa-check me-1"></i> Connector Tersalin';
    setTimeout(()=>{btn.disabled=false;btn.innerHTML='<i class="fa-solid fa-link me-1"></i> Copy Connector';},1800);
  } catch(e) { btn.disabled=false; alert('Gagal menyalin connector: '+e.message); }
});
</script>

<?php require '../includes/footer_member.php'; ?>
