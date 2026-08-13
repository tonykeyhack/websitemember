<?php
require dirname(__DIR__) . '/config.php';
require dirname(__DIR__) . '/includes/functions.php';
header('Content-Type: application/json; charset=utf-8');
header('Cache-Control: no-store, no-cache, must-revalidate, max-age=0');

function hwid_respond($status, $message, $extra = []) {
    http_response_code($status === 'valid' ? 200 : 403);
    echo json_encode(array_merge(['status'=>$status,'message'=>$message], $extra), JSON_UNESCAPED_UNICODE|JSON_UNESCAPED_SLASHES);
    exit;
}

$hdsn = strtoupper(trim($_POST['hdsn'] ?? $_GET['hdsn'] ?? ''));
$token = trim($_POST['token'] ?? $_GET['token'] ?? '');
$hwid = trim($_POST['hwid'] ?? $_GET['hwid'] ?? '');

if (!member_has_column($konek, 'hwid_token') || !member_has_column($konek, 'hwid_bound_at')) hwid_respond('error', 'Database belum siap. Jalankan migration_v4.sql satu kali di phpMyAdmin.');

if (!preg_match('/^RLBX-[A-Z0-9]{5}-[A-Z0-9]{5}$/', $hdsn) || $token === '' || $hwid === '') {
    hwid_respond('error', 'Parameter hdsn, token, dan hwid wajib dikirim.');
}
if (strlen($hwid) > 150) hwid_respond('error', 'HWID terlalu panjang.');

$stmt = mysqli_prepare($konek, "SELECT id,nama,hdsn,hwid,hwid_token,expired,status FROM member WHERE hdsn=? LIMIT 1");
mysqli_stmt_bind_param($stmt, 's', $hdsn);
mysqli_stmt_execute($stmt);
$row = mysqli_fetch_assoc(mysqli_stmt_get_result($stmt));
if (!$row) hwid_respond('invalid', 'Kode RLBX tidak ditemukan.');
if ($row['status'] !== 'aktif') hwid_respond('nonaktif', 'Lisensi sedang dinonaktifkan.');
if (sisa_hari($row['expired']) < 0) hwid_respond('expired', 'Masa aktif lisensi telah berakhir.', ['expired'=>$row['expired']]);
if (empty($row['hwid_token']) || !hash_equals((string)$row['hwid_token'], $token)) hwid_respond('unauthorized', 'Token sinkronisasi HWID tidak valid atau sudah dicabut.');

$firstActivation = empty($row['hwid']);

if ($firstActivation) {
    $upd = mysqli_prepare($konek, "UPDATE member SET hwid=?, hwid_bound_at=? WHERE id=? AND hwid IS NULL");
    $boundAt = date('Y-m-d H:i:s');
    mysqli_stmt_bind_param($upd, 'ssi', $hwid, $boundAt, $row['id']);
    mysqli_stmt_execute($upd);
    $msg = 'HWID berhasil disinkronkan.';
} elseif (hash_equals((string)$row['hwid'], $hwid)) {
    $msg = 'HWID sudah terdaftar pada perangkat ini.';
} else {
    hwid_respond('hwid_mismatch', 'Kode RLBX sudah terikat ke perangkat lain. Reset HWID melalui Admin jika Anda berganti perangkat.');
}

log_activity($konek, $hdsn, 'system', 'Sinkronisasi HWID', 'HWID: ' . $hwid);
hwid_respond('valid', $msg, ['hdsn'=>$hdsn,'hwid'=>$hwid,'first_activation'=>$firstActivation]);
