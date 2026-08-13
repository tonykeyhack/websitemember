<?php
require '../config.php';
require '../includes/functions.php';
require_admin();
check_csrf();

$do = $_POST['do'] ?? '';
$admin = $_SESSION['admin_username'];

if ($do === 'generate') {
    $jumlah = min(50, max(1, (int) ($_POST['jumlah'] ?? 1)));
    $durasi = max(1, (int) ($_POST['durasi'] ?? 30));
    $kodeList = [];

    for ($i = 0; $i < $jumlah; $i++) {
        $kode = generate_voucher_code($konek);
        $kodeList[] = $kode;
        $stmt = mysqli_prepare($konek, "INSERT INTO voucher (kode, durasi_hari, status, dibuat_oleh) VALUES (?,?,'aktif',?)");
        mysqli_stmt_bind_param($stmt, 'sis', $kode, $durasi, $admin);
        mysqli_stmt_execute($stmt);
    }

    log_activity($konek, $admin, 'admin', 'Generate voucher', "$jumlah voucher, durasi $durasi hari");
    $_SESSION['flash'] = ['type' => 'success', 'msg' => "$jumlah voucher berhasil dibuat: " . implode(', ', $kodeList)];
}

if ($do === 'delete') {
    $id = (int) ($_POST['id'] ?? 0);
    $stmt = mysqli_prepare($konek, "DELETE FROM voucher WHERE id=? AND status='aktif'");
    mysqli_stmt_bind_param($stmt, 'i', $id);
    mysqli_stmt_execute($stmt);

    log_activity($konek, $admin, 'admin', 'Hapus voucher', "ID: $id");
    $_SESSION['flash'] = ['type' => 'success', 'msg' => 'Voucher berhasil dihapus.'];
}

header('Location: vouchers.php');
exit;
