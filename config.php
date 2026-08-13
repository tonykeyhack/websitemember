<?php
/**
 * Konfigurasi Database
 * Ganti nilai di bawah sesuai data database di cPanel hosting Anda.
 */
define('DB_HOST', 'sql313.infinityfree.com');
define('DB_USER', 'if0_40343800');
define('DB_PASS', 'aylSgGj5xEOQbr1');
define('DB_NAME', 'if0_40343800_roblox');

// Nama aplikasi (tampil di judul & sidebar)
// Nama aplikasi (tampil di judul & sidebar)
define('APP_NAME', 'RLBX Panel');
// URL publik panel, tanpa slash di akhir. Kosong = deteksi otomatis.
define('APP_BASE_URL', 'https://duniaroblox.web.id');

// Dipakai di teks struk/notifikasi sukses tambah member (lihat build_receipt_text() di includes/functions.php)
define('RECEIPT_BRAND', 'RLBX');           // contoh: "PANEL RLBX" di header struk
define('RECEIPT_PRODUCT_NAME', 'Misalnya App Name'); // GANTI dengan nama produk/aplikasi Anda yang sebenarnya

// Kunci rahasia untuk API verifikasi lisensi (verify_license.php)
// WAJIB diganti dengan string acak Anda sendiri, dan disamakan di kode aplikasi Anda.
define('LICENSE_API_KEY', '12345678tonyramadhani');

date_default_timezone_set('Asia/Jakarta');

$konek = mysqli_connect(DB_HOST, DB_USER, DB_PASS, DB_NAME);
if (!$konek) {
    die('Koneksi database gagal: ' . mysqli_connect_error());
}
mysqli_set_charset($konek, 'utf8mb4');

if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

// Token CSRF sederhana untuk semua form
if (empty($_SESSION['csrf_token'])) {
    $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
}
