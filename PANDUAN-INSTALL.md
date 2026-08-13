# Panduan Install — HDSN Panel (Admin & Member)

Sistem ini sudah **diuji langsung** (bukan cuma dicek sintaksnya): install database, jalankan server, login admin, tambah member, generate kode RLBX, login sebagai member pakai kode itu, ubah HWID, generate voucher — semua berhasil dan tersimpan dengan benar ke database.

## Struktur Folder
```
panel/
├── index.php              -> Halaman login (tab Admin & Member)
├── login_process.php      -> Proses autentikasi
├── logout.php
├── config.php              -> ISI KREDENSIAL DATABASE DI SINI
├── database.sql            -> Import ini ke phpMyAdmin
├── includes/                -> fungsi & header/footer (jangan diedit sembarangan)
├── assets/css/style.css    -> tema tampilan
├── admin/                   -> semua halaman panel Admin
└── member/                  -> semua halaman panel Member
```

## Langkah Instalasi (cPanel / Shared Hosting)

### 1. Buat Database
- cPanel → **MySQL Databases** → buat database baru, misal `namauser_panel`
- Buat user baru + password kuat, lalu **Add User to Database** dengan privilege **ALL PRIVILEGES**

### 2. Import Struktur Database
- Buka **phpMyAdmin** → pilih database yang baru dibuat
- Tab **Import** → pilih file `database.sql` dari paket ini → jalankan
- Ini akan otomatis membuat 4 tabel: `admin`, `member`, `voucher`, `history` — lengkap dengan 1 akun admin default dan 1 contoh member.

### 3. Isi Kredensial Database
Edit file **`config.php`** di root folder, ganti 3 baris ini:
```php
define('DB_USER', 'USERNAME_DB_ANDA');   // ganti dengan username DB dari langkah 1
define('DB_PASS', 'PASSWORD_DB_ANDA');   // ganti dengan password DB dari langkah 1
define('DB_NAME', 'NAMA_DATABASE_ANDA'); // ganti dengan nama DB dari langkah 1
```

### 4. Upload
Upload seluruh isi folder `panel/` ke `public_html` (atau subfolder) via File Manager / FTP.

### 5. Pastikan PHP versi 7.4 – 8.x
cPanel → **MultiPHP Manager** → pilih domain → set PHP ke versi 7.4 atau lebih baru (sistem ini pakai `mysqli` + `password_hash`, tidak kompatibel dengan PHP 5.x).

### 6. Login Pertama Kali
Buka `namadomain.com/index.php`, tab **Admin**:
```
Username : admin
Password : admin123
```
**⚠️ WAJIB langsung ganti password ini** lewat menu Profil & Password setelah login pertama.

## Cara Kerja Sistem

### Sebagai Admin (login username + password)
| Fitur | Keterangan |
|---|---|
| Dashboard | Statistik member, voucher, dan log aktivitas terbaru |
| Kelola Member | Tambah member baru (kode RLBX dibuat otomatis), edit data, perpanjang 30 hari, reset HWID, hapus |
| Voucher | Generate voucher perpanjangan (bisa banyak sekaligus) |
| Log Aktivitas | Riwayat semua aksi admin & member, lengkap dengan IP dan waktu |
| Kelola Akun Admin | *(khusus SuperAdmin)* tambah/nonaktifkan admin lain |
| Profil | Ganti password sendiri |

### Sebagai Member (login pakai kode RLBX dari admin)
- Hanya bisa **melihat** status akun: nama, reseller, paket, tanggal expired, status
- **Satu-satunya** yang bisa diubah sendiri: kode **HWID**
- Tidak ada akses ke saldo, data member lain, atau pengaturan sistem apa pun
- Kalau kode RLBX sudah expired atau statusnya nonaktif, sistem otomatis menolak login dan menampilkan pesan yang jelas

## Integrasi Lisensi dengan Aplikasi Anda (Anti-Pembajakan)

Sistem ini punya API `verify_license.php` yang bisa dipanggil dari aplikasi desktop Anda sendiri, supaya kode RLBX yang dijual **terkunci ke 1 perangkat** dan susah dibajak/dibagikan.

**Cara kerja:**
1. Saat aplikasi Anda pertama kali dijalankan di PC customer, aplikasi membaca fingerprint hardware (CPU ID + serial disk) lalu mengirim `hdsn` + `hwid` ke `verify_license.php`.
2. Kalau RLBX itu baru pertama kali dipakai, server otomatis **mengikat** HWID tersebut ke akun (aktivasi).
3. Kalau RLBX dipakai lagi di PC lain (HWID beda), server menolak dengan status `hwid_mismatch` — aplikasi Anda harus berhenti jalan.
4. Admin bisa reset HWID lewat panel kalau customer ganti PC yang sah (tombol reset HWID di halaman Kelola Member).

**Langkah setup:**
1. Buka `config.php`, ganti `LICENSE_API_KEY` dengan kunci rahasia acak Anda sendiri (panjang, unik).
2. Buka `contoh-integrasi-csharp/LicenseChecker.cs` — ini contoh kode C# siap pakai untuk aplikasi Anda. Ganti `ApiUrl` (ke domain hosting Anda) dan `ApiKey` (harus sama persis dengan `LICENSE_API_KEY`).
3. Panggil `LicenseChecker.Verify(hdsnInput)` saat aplikasi start. Kalau `IsValid` bernilai `false`, hentikan aplikasi.
4. Saat menambah member baru di panel, kolom **HWID** boleh dikosongkan (akan terisi otomatis saat aktivasi pertama) atau diisi manual kalau Anda sudah tahu HWID customer-nya.

### Cara Kerja HWID (Penting — satu metode saja di seluruh sistem)

Semua bagian sistem menghitung HWID dengan cara yang **sama persis**: ambil `Win32_ComputerSystemProduct.UUID` dari Windows, lalu hash dengan MD5 → hasilnya 32 karakter hex huruf kecil. Kalau salah satu bagian pakai metode lain, HWID tidak akan pernah cocok dan customer akan selalu kena `hwid_mismatch`.

- `tools/Get-HWID.bat` — script mandiri yang bisa Anda kirim ke customer untuk mereka jalankan sendiri kalau Anda ingin mendaftarkan HWID mereka secara manual (misal sebelum aplikasi Anda jadi/rilis). Hasilnya otomatis ditulis ke `HWID.txt` di folder yang sama.
- `contoh-integrasi-csharp/LicenseChecker.cs` — dipanggil dari dalam aplikasi desktop Anda sendiri, menghitung HWID dengan metode yang sama, lalu mengirimkannya ke `verify_license.php` untuk verifikasi/aktivasi otomatis.
- Link download `Get-HWID.bat` sudah ditaruh di halaman **Tambah Member**, **Edit Member** (admin), dan **Dashboard Member**, supaya gampang dibagikan ke customer.

Kalau nanti Anda mengubah cara hitung HWID di salah satu tempat (misal menambah serial disk ke dalam kombinasinya), pastikan ubah di **ketiga tempat** ini sekaligus (`.bat`, `.cs`, dan dokumentasi ini) supaya tetap konsisten.

**Kenapa ini lebih aman dari validasi offline biasa:**
- Validasi terjadi di server, bukan di dalam aplikasi — jauh lebih sulit di-crack dibanding cek serial secara lokal
- Kalau admin menonaktifkan/menghapus member, aplikasi customer otomatis berhenti bisa dipakai di panggilan verifikasi berikutnya
- Kode RLBX yang sama tidak bisa dipakai di 2 perangkat berbeda secara bersamaan



Sudah diterapkan di kode:
- ✅ Password admin di-hash dengan `password_hash()` (bcrypt), bukan plain text
- ✅ Semua query database pakai *prepared statements* — aman dari SQL Injection
- ✅ Proteksi CSRF token di setiap form
- ✅ Sesi Admin dan Member terpisah total (member tidak bisa akses folder `/admin/` sama sekali, sudah diuji)
- ✅ Kode RLBX dan voucher digenerate acak, tidak mudah ditebak

Rekomendasi tambahan yang bisa dipertimbangkan ke depan (belum diimplementasikan, karena butuh input lebih lanjut dari Anda):
1. **Rate limiting login** — batasi percobaan login gagal (misal 5x lalu lock 15 menit) untuk mencegah brute-force kode RLBX.
2. **Notifikasi WhatsApp/Telegram otomatis** ke member H-3 sebelum expired.
3. **Redeem voucher oleh member** — saat ini voucher hanya bisa dipakai admin untuk perpanjang member; bisa dikembangkan agar member submit kode voucher sendiri di dashboardnya.
4. **Export data member ke Excel/CSV** dari halaman Kelola Member untuk laporan.
5. **HTTPS wajib** — pastikan domain sudah pakai SSL (biasanya gratis lewat cPanel > SSL/TLS Status > AutoSSL), supaya kode RLBX tidak bisa disadap saat login.
6. **Backup database otomatis** terjadwal dari cPanel (Backup Wizard), mengingat data member & histori cukup penting.

Kalau Anda mau saya lanjutkan salah satu dari rekomendasi di atas, tinggal bilang saja.
