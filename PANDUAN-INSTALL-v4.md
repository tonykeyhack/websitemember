# RLBX Panel v4

## Fitur yang diperbaiki
- Form tambah/edit member mendukung Roblox User ID + Username opsional.
- Dashboard member memiliki Copy Loader dan Copy RLBX.
- Copy Loader hanya berisi loader autentikasi RLBX; tidak memuat fitur exploit/produk.
- Sisa masa aktif menggunakan pembulatan ke atas untuk hari dan teks jam/menit.
- HWID dapat disinkronkan otomatis melalui file `RLBX-Sync-HWID.bat` yang diunduh dari dashboard member.
- Reset HWID oleh admin sekaligus mencabut token sinkronisasi lama.

## Instalasi
1. Upload file v4, pertahankan `config.php` lama Anda dan isi `APP_BASE_URL` dengan `https://duniaroblox.web.id` (atau domain Anda).
2. Jalankan `roblox/migration_v4.sql` SEKALI.
3. Login member dan buka dashboard; token HWID member lama akan dibuat otomatis.
4. Uji Copy RLBX, Copy Loader, lalu Download Sinkronisasi HWID.
5. API Roblox tetap di `roblox/verify_roblox.php`.

## Keamanan
- Jangan membagikan password database atau LICENSE_API_KEY. Ganti kredensial yang pernah terekspos.
- Jangan menaruh password database di file yang dibagikan ke client.
