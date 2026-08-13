RLBX FINAL WEB + ROBLOX CONNECTOR
================================

Tujuan:
Member login -> Copy Connector -> connector mengirim Roblox User ID + Username ->
website mengikatnya ke kode RLBX -> dashboard menampilkan Terhubung.

Batasan:
Connector di paket ini ditujukan untuk Roblox Studio / game Roblox yang Anda kelola.
Tidak ada integrasi khusus executor/cheat.

File tambahan:
- roblox/link_member.php       Endpoint POST untuk first-link.
- roblox/status_member.php     Cek status binding.
- member/connector.php         Menghasilkan Lua connector khusus member login.
- sql/roblox_connector.sql     Migration kolom Roblox.

Pemasangan:
1. Backup website + database.
2. Pastikan tabel member memiliki roblox_user_id, roblox_username, roblox_bound_at.
3. Jika belum ada, jalankan sql/roblox_connector.sql SATU KALI.
4. Upload tiga file PHP tambahan sesuai folder.
5. Dashboard member diarahkan ke member/connector.php untuk tombol Copy Connector.

Test endpoint:
POST https://duniaroblox.web.id/roblox/link_member.php
Body JSON:
{"hdsn":"RLBX-S2GFD-CT425","roblox_user_id":"123456789","roblox_username":"TestUser"}

Berhasil: status=linked
RLBX sudah terikat ke akun lain: status=roblox_mismatch

Penting:
Jangan menjalankan connector server dengan satu RLBX di game publik untuk banyak
pemain, karena pemain pertama yang masuk dapat menjadi akun yang terikat.
