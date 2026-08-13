<?php
require_once dirname(__DIR__) . '/config.php';
require_once dirname(__DIR__) . '/includes/functions.php';
header('Content-Type: application/json; charset=utf-8');
header('Cache-Control: no-store, no-cache, must-revalidate, max-age=0');

function rlbx_json($status, $message, $extra = array(), $http = 200) {
    http_response_code($http);
    echo json_encode(array_merge(array('status'=>$status,'message'=>$message), $extra), JSON_UNESCAPED_UNICODE|JSON_UNESCAPED_SLASHES);
    exit;
}

if ($_SERVER['REQUEST_METHOD'] !== 'POST') rlbx_json('method_not_allowed','Gunakan POST.',array(),405);
$raw = file_get_contents('php://input');
$data = json_decode($raw, true);
if (!is_array($data)) $data = $_POST;

$hdsn = strtoupper(trim(isset($data['hdsn']) ? (string)$data['hdsn'] : ''));
$userId = trim(isset($data['roblox_user_id']) ? (string)$data['roblox_user_id'] : '');
$username = trim(isset($data['roblox_username']) ? (string)$data['roblox_username'] : '');

if (!preg_match('/^RLBX-[A-Z0-9]{5}-[A-Z0-9]{5}$/', $hdsn)) rlbx_json('invalid_request','Format kode RLBX tidak valid.',array(),400);
if (!preg_match('/^[0-9]{1,20}$/', $userId)) rlbx_json('invalid_request','Roblox User ID tidak valid.',array(),400);
if ($username === '' || strlen($username) > 100) rlbx_json('invalid_request','Roblox Username wajib diisi dan maksimal 100 karakter.',array(),400);

// Gunakan koneksi yang sudah dibuat config.php.
$db = null;
if (isset($konek) && $konek instanceof mysqli) $db = $konek;
elseif (isset($conn) && $conn instanceof mysqli) $db = $conn;
elseif (isset($mysqli) && $mysqli instanceof mysqli) $db = $mysqli;
if (!$db) rlbx_json('server_config_error','Koneksi database tidak ditemukan.',array(),500);

$stmt = mysqli_prepare($db, 'SELECT id,nama,hdsn,status,expired,roblox_user_id,roblox_username FROM member WHERE hdsn=? LIMIT 1');
if (!$stmt) rlbx_json('database_error','Query member gagal: '.mysqli_error($db),array(),500);
mysqli_stmt_bind_param($stmt,'s',$hdsn);
mysqli_stmt_execute($stmt);
$res = mysqli_stmt_get_result($stmt);
$m = $res ? mysqli_fetch_assoc($res) : null;
mysqli_stmt_close($stmt);
if (!$m) rlbx_json('not_found','Kode RLBX tidak ditemukan.',array(),404);
if ($m['status'] !== 'aktif') rlbx_json('nonaktif','Lisensi sedang dinonaktifkan.',array(),403);
if (strtotime($m['expired']) <= time()) rlbx_json('expired','Masa aktif lisensi telah berakhir.',array('expired'=>$m['expired']),403);

$existing = trim((string)$m['roblox_user_id']);
if ($existing !== '' && $existing !== $userId) {
    rlbx_json('roblox_mismatch','Kode RLBX sudah terhubung ke akun Roblox lain.',array('roblox_user_id'=>$existing,'roblox_username'=>$m['roblox_username']),409);
}

// Cegah satu Roblox User ID dipakai oleh dua member.
$stmt = mysqli_prepare($db, 'SELECT id,hdsn,nama FROM member WHERE roblox_user_id=? AND id<>? LIMIT 1');
if (!$stmt) rlbx_json('database_error','Query binding gagal: '.mysqli_error($db),array(),500);
$memberId = (int)$m['id'];
mysqli_stmt_bind_param($stmt,'si',$userId,$memberId);
mysqli_stmt_execute($stmt);
$res = mysqli_stmt_get_result($stmt);
$other = $res ? mysqli_fetch_assoc($res) : null;
mysqli_stmt_close($stmt);
if ($other) rlbx_json('roblox_already_bound','Akun Roblox tersebut sudah terhubung ke member lain.',array(),409);

$wasFirst = ($existing === '');
$stmt = mysqli_prepare($db, 'UPDATE member SET roblox_user_id=?, roblox_username=?, roblox_bound_at=IF(roblox_bound_at IS NULL,NOW(),roblox_bound_at) WHERE id=?');
if (!$stmt) rlbx_json('database_error','Update member gagal: '.mysqli_error($db),array(),500);
mysqli_stmt_bind_param($stmt,'ssi',$userId,$username,$memberId);
$ok = mysqli_stmt_execute($stmt);
$err = mysqli_stmt_error($stmt);
mysqli_stmt_close($stmt);
if (!$ok) rlbx_json('database_error','Gagal menyimpan akun Roblox: '.$err,array(),500);

rlbx_json('linked','Akun Roblox berhasil disinkronkan.',array(
    'nama'=>$m['nama'],
    'hdsn'=>$hdsn,
    'roblox_user_id'=>$userId,
    'roblox_username'=>$username,
    'first_activation'=>$wasFirst,
    'bound_at'=>date('Y-m-d H:i:s')
));
