<?php
require '../config.php';
require '../includes/functions.php';
require_member();

$stmt = mysqli_prepare($konek, "SELECT hdsn,status,expired FROM member WHERE id=? LIMIT 1");
mysqli_stmt_bind_param($stmt, 'i', $_SESSION['member_id']);
mysqli_stmt_execute($stmt);
$m = mysqli_fetch_assoc(mysqli_stmt_get_result($stmt));
if (!$m) { http_response_code(404); exit('Member tidak ditemukan.'); }
if ($m['status'] !== 'aktif' || sisa_hari($m['expired']) < 0) { http_response_code(403); exit('Lisensi tidak aktif.'); }

$api = rtrim(APP_BASE_URL, '/') . '/roblox/verify_roblox.php';
$code = $m['hdsn'];

$lua = "-- RLBX AUTH LOADER\n-- Dibuat dari dashboard member.\n-- Loader ini hanya menangani autentikasi lisensi.\n\nlocal Players = game:GetService('Players')\nlocal HttpService = game:GetService('HttpService')\nlocal player = Players.LocalPlayer\nlocal RLBX_CODE = " . json_encode($code) . "\nlocal API_URL = " . json_encode($api) . "\n\nlocal function verify()\n    local url = API_URL .. '?hdsn=' .. HttpService:UrlEncode(RLBX_CODE) .. '&roblox_user_id=' .. tostring(player.UserId) .. '&roblox_username=' .. HttpService:UrlEncode(player.Name)\n    local ok, response = pcall(function() return game:HttpGet(url) end)\n    if not ok then return false, 'Gagal menghubungi server lisensi.' end\n    local parsedOk, data = pcall(function() return HttpService:JSONDecode(response) end)\n    if not parsedOk or type(data) ~= 'table' then return false, 'Respons server tidak valid.' end\n    if data.status ~= 'valid' then return false, data.message or 'Lisensi ditolak.' end\n    return true, data\nend\n\nlocal valid, result = verify()\nif not valid then\n    warn('[RLBX] ' .. tostring(result))\n    pcall(function() game:GetService('StarterGui'):SetCore('SendNotification',{Title='RLBX License',Text=tostring(result),Duration=5}) end)\n    return\nend\n\nprint('[RLBX] License valid untuk ' .. tostring(result.roblox_username or player.Name))\nprint('[RLBX] Expired: ' .. tostring(result.expired))\nprint('[RLBX] Sisa: ' .. tostring(result.sisa_hari) .. ' hari')\n\n-- Tempatkan kode PRODUK YANG SAH setelah verifikasi ini.\n";
header('Content-Type: text/plain; charset=utf-8');
header('Content-Disposition: inline; filename="RLBX_Loader.lua"');
header('Cache-Control: no-store, no-cache, must-revalidate, max-age=0');
echo $lua;
