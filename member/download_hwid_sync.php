<?php
require '../config.php';
require '../includes/functions.php';
require_member();

if (!member_has_column($konek, 'hwid_token') || !member_has_column($konek, 'hwid_bound_at')) {
    http_response_code(503);
    exit('Fitur sinkronisasi HWID belum siap. Jalankan roblox/migration_v4.sql satu kali di phpMyAdmin.');
}

$stmt = mysqli_prepare($konek, "SELECT hdsn,hwid_token,status,expired FROM member WHERE id=? LIMIT 1");
mysqli_stmt_bind_param($stmt, 'i', $_SESSION['member_id']);
mysqli_stmt_execute($stmt);
$m = mysqli_fetch_assoc(mysqli_stmt_get_result($stmt));
if (!$m || $m['status'] !== 'aktif' || sisa_hari($m['expired']) < 0) { http_response_code(403); exit('Lisensi tidak aktif.'); }

if (empty($m['hwid_token'])) {
    $token = generate_hwid_token();
    $u = mysqli_prepare($konek, "UPDATE member SET hwid_token=? WHERE hdsn=? AND hwid_token IS NULL");
    mysqli_stmt_bind_param($u, 'ss', $token, $m['hdsn']); mysqli_stmt_execute($u);
    $m['hwid_token'] = $token;
}
$api = rtrim(APP_BASE_URL, '/') . '/roblox/bind_hwid.php';
$code = $m['hdsn']; $token = $m['hwid_token'];

$bat = "@echo off\r\nsetlocal\r\necho ============================================\r\necho RLBX - Sinkronisasi HWID\r\necho ============================================\r\necho.\r\nfor /f \"usebackq delims=\" %%A in (`powershell -NoProfile -Command \"try { (Get-CimInstance Win32_ComputerSystemProduct).UUID } catch { exit 1 }\"`) do set \"HWID=%%A\"\r\nif \"%HWID%\"==\"\" (echo Gagal membaca HWID. & pause & exit /b 1)\r\necho HWID: %HWID%\r\necho Menyinkronkan ke server...\r\ncurl.exe -sS -X POST -d \"hdsn=$code&token=$token&hwid=%HWID%\" \"$api\"\r\necho.\r\necho Selesai. Silakan kembali ke dashboard dan refresh.\r\npause\r\n";
header('Content-Type: application/octet-stream');
header('Content-Disposition: attachment; filename="RLBX-Sync-HWID.bat"');
header('Cache-Control: no-store');
echo $bat;
