<?php
require '../config.php';
require '../includes/functions.php';
require_admin();

$pageTitle = 'Log Aktivitas';
$pageSubtitle = 'Riwayat aktivitas admin dan member di sistem';

$page = max(1, (int) ($_GET['p'] ?? 1));
$perPage = 25;
$offset = ($page - 1) * $perPage;

$total = mysqli_fetch_assoc(mysqli_query($konek, "SELECT COUNT(*) c FROM history"))['c'];
$totalPages = max(1, ceil($total / $perPage));

$logs = mysqli_query($konek, "SELECT * FROM history ORDER BY waktu DESC LIMIT $perPage OFFSET $offset");

require '../includes/header_admin.php';
?>

<div class="card-x">
  <div class="table-responsive-x">
    <table class="table table-x mb-0">
      <thead><tr><th>Waktu</th><th>Aktor</th><th>Peran</th><th>Aksi</th><th>Keterangan</th><th>IP</th></tr></thead>
      <tbody>
        <?php if (mysqli_num_rows($logs) === 0): ?>
          <tr><td colspan="6" class="text-center text-secondary py-4">Belum ada log.</td></tr>
        <?php endif; ?>
        <?php while ($h = mysqli_fetch_assoc($logs)): ?>
        <tr>
          <td class="text-nowrap"><?= date('d/m/Y H:i:s', strtotime($h['waktu'])) ?></td>
          <td><?= htmlspecialchars($h['aktor']) ?></td>
          <td><span class="badge text-bg-secondary"><?= htmlspecialchars($h['role']) ?></span></td>
          <td><?= htmlspecialchars($h['aksi']) ?></td>
          <td class="small text-secondary"><?= htmlspecialchars($h['keterangan']) ?></td>
          <td class="small text-secondary"><?= htmlspecialchars($h['ip_address']) ?></td>
        </tr>
        <?php endwhile; ?>
      </tbody>
    </table>
  </div>

  <?php if ($totalPages > 1): ?>
  <nav class="mt-3">
    <ul class="pagination pagination-sm justify-content-center mb-0">
      <?php for ($i = 1; $i <= $totalPages; $i++): ?>
        <li class="page-item <?= $i === $page ? 'active' : '' ?>"><a class="page-link" href="?p=<?= $i ?>"><?= $i ?></a></li>
      <?php endfor; ?>
    </ul>
  </nav>
  <?php endif; ?>
</div>

<?php require '../includes/footer_admin.php'; ?>
