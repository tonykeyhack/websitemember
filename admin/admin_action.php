<?php
require '../config.php';
require '../includes/functions.php';
require_super_admin();
check_csrf();

$do = $_POST['do'] ?? '';
$actor = $_SESSION['admin_username'];

if ($do === 'add') {
    $username = clean($_POST['username'] ?? '');
    $nama = clean($_POST['nama'] ?? '');
    $password = $_POST['password'] ?? '';
    $level = in_array($_POST['level'] ?? '', ['Admin','SuperAdmin']) ? $_POST['level'] : 'Admin';

    if ($username === '' || $nama === '' || strlen($password) < 6) {
        $_SESSION['flash'] = ['type' => 'danger', 'msg' => 'Data tidak lengkap atau password kurang dari 6 karakter.'];
        header('Location: admins.php'); exit;
    }

    $check = mysqli_prepare($konek, "SELECT id FROM admin WHERE username=?");
    mysqli_stmt_bind_param($check, 's', $username);
    mysqli_stmt_execute($check);
    if (mysqli_num_rows(mysqli_stmt_get_result($check)) > 0) {
        $_SESSION['flash'] = ['type' => 'danger', 'msg' => 'Username sudah digunakan.'];
        header('Location: admins.php'); exit;
    }

    $hash = password_hash($password, PASSWORD_BCRYPT);
    $stmt = mysqli_prepare($konek, "INSERT INTO admin (username, password, nama, level, status) VALUES (?,?,?,?,'aktif')");
    mysqli_stmt_bind_param($stmt, 'ssss', $username, $hash, $nama, $level);
    mysqli_stmt_execute($stmt);

    log_activity($konek, $actor, 'admin', 'Tambah akun admin', "Username baru: $username ($level)");
    $_SESSION['flash'] = ['type' => 'success', 'msg' => "Akun admin '$username' berhasil dibuat."];
}

if ($do === 'toggle_status') {
    $id = (int) ($_POST['id'] ?? 0);
    $stmt = mysqli_prepare($konek, "UPDATE admin SET status = IF(status='aktif','nonaktif','aktif') WHERE id=?");
    mysqli_stmt_bind_param($stmt, 'i', $id);
    mysqli_stmt_execute($stmt);
    log_activity($konek, $actor, 'admin', 'Ubah status admin', "ID: $id");
    $_SESSION['flash'] = ['type' => 'success', 'msg' => 'Status akun berhasil diubah.'];
}

if ($do === 'delete') {
    $id = (int) ($_POST['id'] ?? 0);
    $stmt = mysqli_prepare($konek, "DELETE FROM admin WHERE id=?");
    mysqli_stmt_bind_param($stmt, 'i', $id);
    mysqli_stmt_execute($stmt);
    log_activity($konek, $actor, 'admin', 'Hapus akun admin', "ID: $id");
    $_SESSION['flash'] = ['type' => 'success', 'msg' => 'Akun admin berhasil dihapus.'];
}

header('Location: admins.php');
exit;
