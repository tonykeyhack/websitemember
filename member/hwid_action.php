<?php
require '../config.php';
require '../includes/functions.php';
require_member();
check_csrf();

$hwidBaru = clean($_POST['hwid_baru'] ?? '');

if ($hwidBaru === '' || strlen($hwidBaru) > 150) {
    $_SESSION['flash'] = ['type' => 'danger', 'msg' => 'HWID tidak valid.'];
    header('Location: dashboard.php'); exit;
}

$stmt = mysqli_prepare($konek, "UPDATE member SET hwid=? WHERE id=?");
mysqli_stmt_bind_param($stmt, 'si', $hwidBaru, $_SESSION['member_id']);
mysqli_stmt_execute($stmt);

log_activity($konek, $_SESSION['member_hdsn'], 'member', 'Update HWID', "HWID baru: $hwidBaru");
$_SESSION['flash'] = ['type' => 'success', 'msg' => 'HWID berhasil diperbarui.'];

header('Location: dashboard.php#hwid');
exit;
