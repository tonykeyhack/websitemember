-- RLBX Roblox License Gate
-- Tempatkan gate ini sebelum kode aplikasi/game Anda dijalankan.
-- Ganti URL sesuai domain website Anda.

local Players = game:GetService("Players")
local HttpService = game:GetService("HttpService")
local player = Players.LocalPlayer

local RLBX_CODE = "RLBX-XXXXX-XXXXX" -- ambil dari dashboard pembeli
local API_URL = "https://DOMAIN-ANDA.TLD/roblox/verify_roblox.php"

local function verifyLicense()
    local url = API_URL
        .. "?hdsn=" .. HttpService:UrlEncode(RLBX_CODE)
        .. "&roblox_user_id=" .. tostring(player.UserId)
        .. "&roblox_username=" .. HttpService:UrlEncode(player.Name)

    local ok, response = pcall(function()
        return game:HttpGet(url)
    end)

    if not ok then
        return false, "Tidak dapat terhubung ke server lisensi."
    end

    local decodedOk, data = pcall(function()
        return HttpService:JSONDecode(response)
    end)

    if not decodedOk or type(data) ~= "table" then
        return false, "Respons server lisensi tidak valid."
    end

    if data.status ~= "valid" then
        return false, data.message or "Lisensi ditolak."
    end

    return true, data
end

local valid, result = verifyLicense()
if not valid then
    warn("RLBX: " .. tostring(result))
    return
end

print("RLBX: License valid | " .. tostring(result.paket) .. " | Expired: " .. tostring(result.expired))

-- Jalankan kode aplikasi Anda di bawah bagian ini.
