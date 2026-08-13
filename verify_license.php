<?php
/**
 * API Verifikasi Lisensi
 * Dipanggil dari aplikasi Anda (desktop app) untuk memvalidasi
 * kode RLBX + HWID setiap kali aplikasi dijalankan.
 *
 * Cara pakai (dari aplikasi Anda), kirim POST dengan Content-Type: application/x-www-form-urlencoded
 *   api_key = LICENSE_API_KEY (lihat config.php)
 *   hdsn    = kode RLBX yang diinput user
 *   hwid    = hasil fingerprint hardware dari PC user (lihat contoh kode C# terlampir)
 *
 * Response JSON:
 *   { "status": "valid", "message": "...", "nama": "...", "expired": "YYYY-MM-DD", "sisa_hari": 12 }
 *   { "status": "invalid" | "expired" | "nonaktif" | "hwid_mismatch" | "error", "message": "..." }
 *
 * status "valid" berarti aplikasi BOLEH berjalan. Selain itu, TOLAK menjalankan aplikasi.
 */

require __DIR__ . '/config.php';
require __DIR__ . '/includes/functions.php';

header('Content-Type: application/json');

function respond($status, $message, $extra = []) {
    global $konek;
    echo json_encode(array_merge(['status' => $status, 'message' => $message], $extra));
    exit;
}

// ---- Validasi API Key (mencegah orang lain memakai endpoint ini sembarangan) ----
$apiKey = $_POST['api_key'] ?? '';
if (!hash_equals(LICENSE_API_KEY, $apiKey)) {
    respond('error', 'API key tidak valid.');
}

$hdsn = strtoupper(trim($_POST['hdsn'] ?? ''));
$hwid = trim($_POST['hwid'] ?? '');

if ($hdsn === '' || $hwid === '') {
    respond('error', 'Parameter hdsn dan hwid wajib dikirim.');
}

$stmt = mysqli_prepare($konek, "SELECT id, nama, hwid, expired, status FROM member WHERE hdsn = ? LIMIT 1");
mysqli_stmt_bind_param($stmt, 's', $hdsn);
mysqli_stmt_execute($stmt);
$row = mysqli_fetch_assoc(mysqli_stmt_get_result($stmt));

if (!$row) {
    log_activity($konek, $hdsn, 'system', 'API: RLBX tidak ditemukan', "hwid: $hwid");
    respond('invalid', 'Kode RLBX tidak ditemukan / tidak valid.');
}

if ($row['status'] !== 'aktif') {
    respond('nonaktif', 'Akun ini sedang dinonaktifkan. Hubungi penjual/admin.');
}

if (sisa_hari($row['expired']) < 0) {
    respond('expired', 'Masa aktif telah berakhir pada ' . format_tanggal_jam($row['expired']) . '.');
}

// ---- Cek / ikat HWID ----
if ($row['hwid'] === null || $row['hwid'] === '') {
    // Aktivasi pertama kali: ikat HWID ini ke akun
    $upd = mysqli_prepare($konek, "UPDATE member SET hwid = ? WHERE id = ?");
    mysqli_stmt_bind_param($upd, 'si', $hwid, $row['id']);
    mysqli_stmt_execute($upd);

    log_activity($konek, $hdsn, 'system', 'Aktivasi pertama (bind HWID)', "hwid: $hwid");
    respond('valid', 'Aktivasi berhasil, HWID terikat ke perangkat ini.', [
        'nama' => $row['nama'],
        'expired' => $row['expired'],
        'sisa_hari' => sisa_hari($row['expired']),
    ]);
}

if (!hash_equals($row['hwid'], $hwid)) {
    log_activity($konek, $hdsn, 'system', 'API: HWID tidak cocok', "hwid dikirim: $hwid");
    respond('hwid_mismatch', 'Kode ini sudah terikat ke perangkat lain. Hubungi admin untuk reset HWID.');
}

// HWID cocok -> lisensi valid
respond('valid', 'Lisensi valid.', [
    'nama' => $row['nama'],
    'expired' => $row['expired'],
    'sisa_hari' => sisa_hari($row['expired']),
]);
