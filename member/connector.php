<?php
require '../config.php';
require '../includes/functions.php';
require_member();

$stmt = mysqli_prepare($konek, 'SELECT hdsn,status,expired FROM member WHERE id=? LIMIT 1');
mysqli_stmt_bind_param($stmt,'i',$_SESSION['member_id']);
mysqli_stmt_execute($stmt);
$m = mysqli_fetch_assoc(mysqli_stmt_get_result($stmt));
if (!$m) { http_response_code(404); exit('Member tidak ditemukan.'); }
if ($m['status'] !== 'aktif' || strtotime($m['expired']) <= time()) { http_response_code(403); exit('Lisensi tidak aktif.'); }

$api = rtrim(APP_BASE_URL,'/') . '/roblox/link_member.php';
$code = $m['hdsn'];

$lua = '-- RLBX ROBLOX CONNECTOR\n'
 . '-- Untuk Roblox Studio / game Roblox yang Anda kelola.\n'
 . '-- Connector ini hanya melakukan linking akun ke website.\n\n'
 . 'local HttpService = game:GetService("HttpService")\n'
 . 'local Players = game:GetService("Players")\n\n'
 . 'local API_URL = ' . json_encode($api) . '\n'
 . 'local RLBX_CODE = ' . json_encode($code) . '\n\n'
 . 'local function linkPlayer(player)\n'
 . '    local payload = {\n'
 . '        hdsn = RLBX_CODE,\n'
 . '        roblox_user_id = tostring(player.UserId),\n'
 . '        roblox_username = player.Name,\n'
 . '    }\n\n'
 . '    local ok, response = pcall(function()\n'
 . '        return HttpService:PostAsync(API_URL, HttpService:JSONEncode(payload), Enum.HttpContentType.ApplicationJson)\n'
 . '    end)\n\n'
 . '    if not ok then\n'
 . '        warn("[RLBX] HTTP ERROR:", response)\n'
 . '        return\n'
 . '    end\n\n'
 . '    print("[RLBX] RESPONSE:", response)\n'
 . '    local decoded, data = pcall(function() return HttpService:JSONDecode(response) end)\n'
 . '    if not decoded or type(data) ~= "table" then\n'
 . '        warn("[RLBX] Respons server bukan JSON valid.")\n'
 . '        return\n'
 . '    end\n\n'
 . '    if data.status == "linked" then\n'
 . '        print("[RLBX] TERHUBUNG:", data.roblox_username, data.roblox_user_id)\n'
 . '    else\n'
 . '        warn("[RLBX] DITOLAK:", data.message or data.status)\n'
 . '    end\n'
 . 'end\n\n'
 . 'Players.PlayerAdded:Connect(linkPlayer)\n'
 . 'for _, player in ipairs(Players:GetPlayers()) do linkPlayer(player) end\n';

header('Content-Type: text/plain; charset=utf-8');
header('Content-Disposition: inline; filename="RLBX_Roblox_Connector.lua"');
header('Cache-Control: no-store, no-cache, must-revalidate, max-age=0');
echo $lua;
