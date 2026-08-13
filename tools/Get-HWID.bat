@echo off
:: Menentukan lokasi file HWID.txt agar tersimpan di folder yang sama dengan file .bat
set "txtFile=%~dp0HWID.txt"
:: Mengambil identitas hardware (UUID) dan mengubahnya menjadi 32-karakter hexadecimal (MD5 Hash) menggunakan PowerShell
for /f "delims=" %%I in ('powershell -NoProfile -Command "$uuid = (Get-CimInstance Win32_ComputerSystemProduct).UUID; $md5 = [System.Security.Cryptography.MD5]::Create(); [System.BitConverter]::ToString($md5.ComputeHash([System.Text.Encoding]::UTF8.GetBytes($uuid))).Replace('-', '').ToLower()"') do set "HWID=%%I"
:: Menulis HWID ke dalam file teks (akan menimpa file lama jika sudah ada)
echo Your HWID : %HWID% > "%txtFile%"
:: Membuka file HWID.txt secara otomatis menggunakan Notepad
start notepad "%txtFile%"
:: Langsung menutup jendela CMD
exit
