<?php
require dirname(__DIR__) . '/config.php';
require dirname(__DIR__) . '/includes/functions.php';

header('Content-Type: application/json; charset=utf-8');

$hdsn = strtoupper(trim($_POST['hdsn'] ?? ''));
$adminKey = $_POST['admin_key'] ?? '';

if ($hdsn === '' || $adminKey === '' || !hash_equals(defined('LICENSE_API_KEY') ? LICENSE_API_KEY : '', $adminKey)) {
    http_response_code(403);
    echo json_encode(['status'=>'error','message'=>'Akses ditolak.']);
    exit;
}

$stmt = mysqli_prepare($konek, "UPDATE member SET roblox_user_id=NULL, roblox_username=NULL, roblox_bound_at=NULL WHERE hdsn=?");
mysqli_stmt_bind_param($stmt, 's', $hdsn);
mysqli_stmt_execute($stmt);
log_activity($konek, 'system', 'system', 'Reset Roblox binding API', 'RLBX: ' . $hdsn);

echo json_encode(['status'=>'valid','message'=>'Binding Roblox berhasil direset.']);
