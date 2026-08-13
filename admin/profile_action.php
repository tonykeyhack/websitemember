<?php
require '../config.php';
require '../includes/functions.php';
require_admin();
check_csrf();

$old = $_POST['old_password'] ?? '';
$new = $_POST['new_password'] ?? '';
$confirm = $_POST['confirm_password'] ?? '';

$stmt = mysqli_prepare($konek, "SELECT password FROM admin WHERE id=?");
mysqli_stmt_bind_param($stmt, 'i', $_SESSION['admin_id']);
mysqli_stmt_execute($stmt);
$row = mysqli_fetch_assoc(mysqli_stmt_get_result($stmt));

if (!$row || !password_verify($old, $row['password'])) {
    $_SESSION['flash'] = ['type' => 'danger', 'msg' => 'Password lama tidak sesuai.'];
} elseif (strlen($new) < 6) {
    $_SESSION['flash'] = ['type' => 'danger', 'msg' => 'Password baru minimal 6 karakter.'];
} elseif ($new !== $confirm) {
    $_SESSION['flash'] = ['type' => 'danger', 'msg' => 'Konfirmasi password baru tidak cocok.'];
} else {
    $hash = password_hash($new, PASSWORD_BCRYPT);
    $upd = mysqli_prepare($konek, "UPDATE admin SET password=? WHERE id=?");
    mysqli_stmt_bind_param($upd, 'si', $hash, $_SESSION['admin_id']);
    mysqli_stmt_execute($upd);
    log_activity($konek, $_SESSION['admin_username'], 'admin', 'Ganti password', '-');
    $_SESSION['flash'] = ['type' => 'success', 'msg' => 'Password berhasil diperbarui.'];
}

header('Location: profile.php');
exit;
