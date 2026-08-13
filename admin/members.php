<?php
require '../config.php';
require '../includes/functions.php';
require_admin();

$pageTitle = 'Kelola Member';
$pageSubtitle = 'Generate kode RLBX, atur masa aktif, dan status member';

$search = clean($_GET['q'] ?? '');
$filterStatus = clean($_GET['status'] ?? '');

$where = [];
if ($search !== '') {
    $s = mysqli_real_escape_string($konek, $search);
    $where[] = "(nama LIKE '%$s%' OR hdsn LIKE '%$s%' OR reseller LIKE '%$s%')";
}
if ($filterStatus !== '') {
    $s = mysqli_real_escape_string($konek, $filterStatus);
    $where[] = "status = '$s'";
}
$whereSql = $where ? 'WHERE ' . implode(' AND ', $where) : '';

$members = mysqli_query($konek, "SELECT * FROM member $whereSql ORDER BY created_at DESC");

$flash = $_SESSION['flash'] ?? null;
unset($_SESSION['flash']);

require '../includes/header_admin.php';
?>

<?php if ($flash): ?>
  <div class="alert-soft <?= $flash['type'] ?> mb-3<?= strpos($flash['msg'], "\n") !== false ? ' mono' : '' ?>" style="white-space:pre-wrap"><?= htmlspecialchars($flash['msg']) ?></div>
<?php endif; ?>

<div class="card-x mb-3">
  <div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-3">
    <form class="d-flex gap-2 flex-wrap" method="get">
      <input type="text" name="q" class="form-control" style="max-width:240px" placeholder="Cari nama / RLBX / reseller..." value="<?= htmlspecialchars($search) ?>">
      <select name="status" class="form-select" style="max-width:160px">
        <option value="">Semua Status</option>
        <option value="aktif" <?= $filterStatus === 'aktif' ? 'selected' : '' ?>>Aktif</option>
        <option value="nonaktif" <?= $filterStatus === 'nonaktif' ? 'selected' : '' ?>>Nonaktif</option>
      </select>
      <button class="btn-soft"><i class="fa-solid fa-magnifying-glass"></i> Cari</button>
    </form>
    <button class="btn-brand" style="width:auto" data-bs-toggle="modal" data-bs-target="#modalAdd">
      <i class="fa-solid fa-user-plus me-1"></i> Tambah Member
    </button>
  </div>

  <div class="table-responsive-x">
    <table class="table table-x mb-0">
      <thead>
        <tr>
          <th>Nama</th><th>Reseller</th><th>Kode RLBX</th><th>Roblox</th><th>HWID</th><th>Paket</th><th>Expired</th><th>Status</th><th>Aksi</th>
        </tr>
      </thead>
      <tbody>
        <?php if (mysqli_num_rows($members) === 0): ?>
          <tr><td colspan="9" class="text-center text-secondary py-4">Belum ada data member.</td></tr>
        <?php endif; ?>
        <?php while ($m = mysqli_fetch_assoc($members)): $sisa = sisa_hari($m['expired']); ?>
        <tr>
          <td class="fw-semibold"><?= htmlspecialchars($m['nama']) ?></td>
          <td><?= htmlspecialchars($m['reseller']) ?></td>
          <td class="mono"><?= htmlspecialchars($m['hdsn']) ?></td>
          <td class="small">
            <?php if (!empty($m['roblox_user_id'])): ?>
              <div class="mono"><?= htmlspecialchars($m['roblox_user_id']) ?></div>
              <?php if (!empty($m['roblox_username'])): ?><div class="text-secondary"><?= htmlspecialchars($m['roblox_username']) ?></div><?php endif; ?>
            <?php else: ?><span class="text-secondary">belum diset</span><?php endif; ?>
          </td>
          <td class="mono small"><?= $m['hwid'] ? htmlspecialchars($m['hwid']) : '<span class="text-secondary">belum diset</span>' ?><?php if (!empty($m['hwid_bound_at'])): ?><div class="text-secondary" style="font-size:11px"><?= format_tanggal_jam($m['hwid_bound_at']) ?></div><?php endif; ?></td>
          <td><?= htmlspecialchars($m['paket']) ?></td>
          <td>
            <?= format_tanggal_jam($m['expired']) ?>
            <?php if ($sisa < 0): ?><br><span class="badge text-bg-danger">Expired</span>
            <?php elseif ($sisa <= 7): ?><br><span class="badge text-bg-warning"><?= $sisa ?> hari lagi</span>
            <?php endif; ?>
          </td>
          <td><?= badge_status($m['status']) ?></td>
          <td>
            <div class="d-flex gap-1 flex-wrap">
              <button class="btn-soft" data-bs-toggle="modal" data-bs-target="#modalEdit<?= $m['id'] ?>"><i class="fa-solid fa-pen"></i></button>
              <form method="post" action="member_action.php" onsubmit="return confirm('Perpanjang 30 hari untuk <?= htmlspecialchars($m['nama']) ?>?');" class="d-inline">
                <input type="hidden" name="csrf_token" value="<?= $_SESSION['csrf_token'] ?>">
                <input type="hidden" name="do" value="extend">
                <input type="hidden" name="id" value="<?= $m['id'] ?>">
                <button class="btn-soft btn-soft-success" title="Perpanjang 30 hari"><i class="fa-solid fa-calendar-plus"></i></button>
              </form>
              <form method="post" action="member_action.php" onsubmit="return confirm('Reset HWID member ini?');" class="d-inline">
                <input type="hidden" name="csrf_token" value="<?= $_SESSION['csrf_token'] ?>">
                <input type="hidden" name="do" value="reset_hwid">
                <input type="hidden" name="id" value="<?= $m['id'] ?>">
                <button class="btn-soft" title="Reset HWID"><i class="fa-solid fa-microchip"></i></button>
              </form>
              <form method="post" action="member_action.php" onsubmit="return confirm('Hapus member <?= htmlspecialchars($m['nama']) ?> secara permanen?');" class="d-inline">
                <input type="hidden" name="csrf_token" value="<?= $_SESSION['csrf_token'] ?>">
                <input type="hidden" name="do" value="delete">
                <input type="hidden" name="id" value="<?= $m['id'] ?>">
                <button class="btn-soft btn-soft-danger" title="Hapus"><i class="fa-solid fa-trash"></i></button>
              </form>
            </div>
          </td>
        </tr>

        <!-- Modal Edit -->
        <div class="modal fade" id="modalEdit<?= $m['id'] ?>" tabindex="-1">
          <div class="modal-dialog">
            <div class="modal-content" style="background:var(--panel);border:1px solid var(--border);color:var(--text)">
              <form method="post" action="member_action.php">
                <input type="hidden" name="csrf_token" value="<?= $_SESSION['csrf_token'] ?>">
                <input type="hidden" name="do" value="edit">
                <input type="hidden" name="id" value="<?= $m['id'] ?>">
                <div class="modal-header" style="border-color:var(--border)">
                  <h6 class="modal-title">Edit Member</h6>
                  <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal"></button>
                </div>
                <div class="modal-body">
                  <div class="mb-2"><label class="form-label">Nama</label><input class="form-control" name="nama" value="<?= htmlspecialchars($m['nama']) ?>" required></div>
                  <div class="mb-2"><label class="form-label">Reseller</label><input class="form-control" name="reseller" value="<?= htmlspecialchars($m['reseller']) ?>"></div>
                  <div class="mb-2"><label class="form-label">Paket</label><input class="form-control" name="paket" value="<?= htmlspecialchars($m['paket']) ?>"></div>
                  <div class="mb-2"><label class="form-label">Tanggal & Jam Expired</label><input type="datetime-local" class="form-control" name="expired" value="<?= date('Y-m-d\TH:i', strtotime($m['expired'])) ?>" required></div>
                  <div class="mb-2">
                    <label class="form-label">Roblox User ID (opsional)</label>
                    <input class="form-control mono" name="roblox_user_id" value="<?= htmlspecialchars($m['roblox_user_id'] ?? '') ?>" placeholder="Contoh: 123456789" inputmode="numeric" pattern="[0-9]{1,20}">
                  </div>
                  <div class="mb-2">
                    <label class="form-label">Roblox Username (opsional)</label>
                    <input class="form-control" name="roblox_username" value="<?= htmlspecialchars($m['roblox_username'] ?? '') ?>" placeholder="Contoh: UsernameRoblox" maxlength="100">
                  </div>
                  <div class="mb-2">
                    <label class="form-label">HWID</label>
                    <input class="form-control mono" name="hwid" value="<?= htmlspecialchars($m['hwid'] ?? '') ?>" placeholder="Kosongkan agar diisi otomatis oleh aplikasi">
                    <div class="form-text text-secondary small mt-1">
                      Minta customer jalankan <a href="../tools/Get-HWID.bat" download>Get-HWID.bat</a> untuk mendapatkan kode ini.
                    </div>
                  </div>
                  <div class="mb-2">
                    <label class="form-label">Status</label>
                    <select class="form-select" name="status">
                      <option value="aktif" <?= $m['status']==='aktif'?'selected':'' ?>>Aktif</option>
                      <option value="nonaktif" <?= $m['status']==='nonaktif'?'selected':'' ?>>Nonaktif</option>
                    </select>
                  </div>
                </div>
                <div class="modal-footer" style="border-color:var(--border)">
                  <button type="submit" class="btn-brand" style="width:auto">Simpan Perubahan</button>
                </div>
              </form>
            </div>
          </div>
        </div>
        <?php endwhile; ?>
      </tbody>
    </table>
  </div>
</div>

<!-- Modal Tambah -->
<div class="modal fade" id="modalAdd" tabindex="-1" <?= isset($_GET['action']) && $_GET['action']==='add' ? '' : '' ?>>
  <div class="modal-dialog">
    <div class="modal-content" style="background:var(--panel);border:1px solid var(--border);color:var(--text)">
      <form method="post" action="member_action.php">
        <input type="hidden" name="csrf_token" value="<?= $_SESSION['csrf_token'] ?>">
        <input type="hidden" name="do" value="add">
        <div class="modal-header" style="border-color:var(--border)">
          <h6 class="modal-title"><i class="fa-solid fa-user-plus me-2"></i>Tambah Member Baru</h6>
          <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal"></button>
        </div>
        <div class="modal-body">
          <p class="small text-secondary">Kode RLBX akan digenerate otomatis oleh sistem dan diberikan ke member untuk login.</p>
          <div class="mb-2"><label class="form-label">Nama Member</label><input class="form-control" name="nama" required></div>
          <div class="mb-2"><label class="form-label">Reseller / Diinput oleh</label><input class="form-control" name="reseller" value="<?= htmlspecialchars($_SESSION['admin_nama']) ?>"></div>
          <div class="mb-2">
            <label class="form-label">Pilih Paket</label>
            <select class="form-select" name="paket_id" id="paketSelect" required>
              <?php foreach (get_paket_list() as $id => $p): $totalHari = $p['durasi'] + $p['bonus']; ?>
              <option value="<?= $id ?>" data-total="<?= $totalHari ?>" data-harga="<?= $p['harga'] ?>">
                <?= $p['label'] ?> — <?= format_rupiah($p['harga']) ?><?= $p['bonus'] > 0 ? ' + ' . $p['bonus'] . ' Hari Bonus' : '' ?>
              </option>
              <?php endforeach; ?>
            </select>
          </div>
          <div class="row g-2">
            <div class="col-6">
              <label class="form-label">Total Masa Aktif</label>
              <input class="form-control" id="paketTotalHari" value="" disabled>
            </div>
            <div class="col-6">
              <label class="form-label">Harga</label>
              <input class="form-control" id="paketHarga" value="" disabled>
            </div>
          </div>
          <div class="mb-2 mt-2">
            <label class="form-label">Berlaku Sampai (perkiraan)</label>
            <input class="form-control" id="paketExpiredPreview" value="" disabled>
            <div class="form-text text-secondary small mt-1">Dihitung dari waktu Anda menekan tombol "Generate & Simpan", bukan dari sekarang saat form dibuka.</div>
          </div>
          <div class="mb-2 mt-2">
            <label class="form-label">Roblox User ID (opsional)</label>
            <input class="form-control mono" name="roblox_user_id" placeholder="Contoh: 123456789" inputmode="numeric" pattern="[0-9]{1,20}">
            <div class="form-text text-secondary small mt-1">Isi jika Roblox User ID customer sudah diketahui. Jika dikosongkan, sistem akan mengikat otomatis saat aktivasi Roblox pertama.</div>
          </div>
          <div class="mb-2">
            <label class="form-label">Roblox Username (opsional)</label>
            <input class="form-control" name="roblox_username" placeholder="Contoh: UsernameRoblox" maxlength="100">
          </div>
          <div class="mb-2 mt-2">
            <label class="form-label">HWID (opsional)</label>
            <input class="form-control mono" name="hwid" placeholder="Tempel HWID dari customer, atau kosongkan">
            <div class="form-text text-secondary small mt-1">
              Kosongkan jika HWID akan diisi otomatis oleh aplikasi saat aktivasi pertama.
              Atau minta customer jalankan
              <a href="../tools/Get-HWID.bat" download>Get-HWID.bat</a>
              lalu tempel isi <code>HWID.txt</code> yang muncul ke kolom ini.
            </div>
          </div>
        </div>
        <div class="modal-footer" style="border-color:var(--border)">
          <button type="submit" class="btn-brand" style="width:auto"><i class="fa-solid fa-key me-1"></i> Generate & Simpan</button>
        </div>
      </form>
    </div>
  </div>
</div>

<?php require '../includes/footer_admin.php'; ?>

<?php if (isset($_GET['action']) && $_GET['action'] === 'add'): ?>
<script>
window.addEventListener('DOMContentLoaded', () => {
  new bootstrap.Modal(document.getElementById('modalAdd')).show();
});
</script>
<?php endif; ?>

<script>
function updatePaketInfo() {
  const sel = document.getElementById('paketSelect');
  if (!sel) return;
  const opt = sel.options[sel.selectedIndex];
  document.getElementById('paketTotalHari').value = opt.dataset.total + ' hari';
  document.getElementById('paketHarga').value = new Intl.NumberFormat('id-ID', {style:'currency', currency:'IDR', minimumFractionDigits:0}).format(opt.dataset.harga);

  const preview = document.getElementById('paketExpiredPreview');
  if (preview) {
    const now = new Date();
    const exp = new Date(now.getTime() + Number(opt.dataset.total) * 24 * 60 * 60 * 1000);
    const bulan = ['Jan','Feb','Mar','Apr','Mei','Jun','Jul','Agu','Sep','Okt','Nov','Des'];
    const jam = String(exp.getHours()).padStart(2, '0');
    const menit = String(exp.getMinutes()).padStart(2, '0');
    preview.value = `${exp.getDate()} ${bulan[exp.getMonth()]} ${exp.getFullYear()}, ${jam}:${menit} (mulai dari sekarang, jam ${String(now.getHours()).padStart(2,'0')}:${String(now.getMinutes()).padStart(2,'0')})`;
  }
}
document.getElementById('paketSelect')?.addEventListener('change', updatePaketInfo);
document.getElementById('modalAdd')?.addEventListener('shown.bs.modal', updatePaketInfo);
updatePaketInfo();
</script>
