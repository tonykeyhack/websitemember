<?php
/**
 * RLBX Roblox License API
 *
 * POST/GET:
 *   hdsn=RLBX-XXXXX-XXXXX
 *   roblox_user_id=123456
 *   roblox_username=Username (optional)
 *
 * Response:
 *   {status:"valid", ...}
 *   {status:"invalid|expired|nonaktif|roblox_mismatch|error", ...}
 */
require dirname(__DIR__) . '/config.php';
require dirname(__DIR__) . '/includes/functions.php';

header('Content-Type: application/json; charset=utf-8');
header('Cache-Control: no-store, no-cache, must-revalidate, max-age=0');

function roblox_respond($status, $message, $extra = []) {
    http_response_code($status === 'valid' ? 200 : 403);
    echo json_encode(array_merge([
        'status' => $status,
        'message' => $message,
    ], $extra), JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE);
    exit;
}

$hdsn = strtoupper(trim($_POST['hdsn'] ?? $_GET['hdsn'] ?? ''));
$userId = trim((string)($_POST['roblox_user_id'] ?? $_GET['roblox_user_id'] ?? ''));
$username = trim((string)($_POST['roblox_username'] ?? $_GET['roblox_username'] ?? ''));

if ($hdsn === '' || $userId === '') {
    roblox_respond('error', 'Parameter hdsn dan roblox_user_id wajib dikirim.');
}

if (!preg_match('/^RLBX-[A-Z0-9]{5}-[A-Z0-9]{5}$/', $hdsn)) {
    roblox_respond('invalid', 'Format kode RLBX tidak valid.');
}

if (!preg_match('/^[0-9]{1,20}$/', $userId)) {
    roblox_respond('error', 'Roblox User ID tidak valid.');
}

$stmt = mysqli_prepare($konek, "SELECT id, nama, hdsn, paket, expired, status, roblox_user_id, roblox_username FROM member WHERE hdsn=? LIMIT 1");
mysqli_stmt_bind_param($stmt, 's', $hdsn);
mysqli_stmt_execute($stmt);
$row = mysqli_fetch_assoc(mysqli_stmt_get_result($stmt));

if (!$row) {
    log_activity($konek, $hdsn, 'system', 'Roblox API: RLBX tidak ditemukan', 'Roblox User ID: ' . $userId);
    roblox_respond('invalid', 'Kode RLBX tidak ditemukan.');
}

if ($row['status'] !== 'aktif') {
    roblox_respond('nonaktif', 'Lisensi sedang dinonaktifkan.');
}

if (sisa_hari($row['expired']) < 0) {
    roblox_respond('expired', 'Masa aktif lisensi telah berakhir.', [
        'expired' => $row['expired']
    ]);
}

// Bind otomatis pada penggunaan Roblox pertama.
if (empty($row['roblox_user_id'])) {
    $upd = mysqli_prepare($konek, "UPDATE member SET roblox_user_id=?, roblox_username=?, roblox_bound_at=NOW() WHERE id=? AND roblox_user_id IS NULL");
    mysqli_stmt_bind_param($upd, 'ssi', $userId, $username, $row['id']);
    mysqli_stmt_execute($upd);

    // Ambil ulang untuk menghindari race-condition sederhana.
    $stmt2 = mysqli_prepare($konek, "SELECT roblox_user_id, roblox_username FROM member WHERE id=? LIMIT 1");
    mysqli_stmt_bind_param($stmt2, 'i', $row['id']);
    mysqli_stmt_execute($stmt2);
    $bound = mysqli_fetch_assoc(mysqli_stmt_get_result($stmt2));
    $row['roblox_user_id'] = $bound['roblox_user_id'] ?? null;
    $row['roblox_username'] = $bound['roblox_username'] ?? '';

    if ((string)$row['roblox_user_id'] !== $userId) {
        roblox_respond('roblox_mismatch', 'Lisensi sedang digunakan oleh akun Roblox lain.');
    }

    log_activity($konek, $hdsn, 'system', 'Aktivasi Roblox pertama', 'User ID: ' . $userId . ($username !== '' ? ', Username: ' . $username : ''));
    roblox_respond('valid', 'Lisensi Roblox berhasil diaktifkan.', [
        'nama' => $row['nama'],
        'paket' => $row['paket'],
        'expired' => $row['expired'],
        'sisa_hari' => sisa_hari($row['expired']),
        'sisa_masa' => sisa_masa_text($row['expired']),
        'roblox_user_id' => $userId,
        'roblox_username' => $username,
        'first_activation' => true,
    ]);
}

if (!hash_equals((string)$row['roblox_user_id'], $userId)) {
    log_activity($konek, $hdsn, 'system', 'Roblox API: User ID tidak cocok', 'Terdaftar: ' . $row['roblox_user_id'] . ', Dikirim: ' . $userId);
    roblox_respond('roblox_mismatch', 'Kode RLBX sudah terikat ke akun Roblox lain.');
}

if ($username !== '' && $username !== $row['roblox_username']) {
    $upd = mysqli_prepare($konek, "UPDATE member SET roblox_username=? WHERE id=?");
    mysqli_stmt_bind_param($upd, 'si', $username, $row['id']);
    mysqli_stmt_execute($upd);
}

roblox_respond('valid', 'Lisensi Roblox valid.', [
    'nama' => $row['nama'],
    'paket' => $row['paket'],
    'expired' => $row['expired'],
    'sisa_hari' => sisa_hari($row['expired']),
        'sisa_masa' => sisa_masa_text($row['expired']),
    'roblox_user_id' => $userId,
    'roblox_username' => $username !== '' ? $username : $row['roblox_username'],
    'first_activation' => false,
]);
