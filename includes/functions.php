<?php
/** Bersihkan input teks */
function clean($v) {
    return htmlspecialchars(trim($v ?? ''), ENT_QUOTES, 'UTF-8');
}

/** Cek token CSRF dari form */
function check_csrf() {
    if (!isset($_POST['csrf_token']) || !hash_equals($_SESSION['csrf_token'], $_POST['csrf_token'])) {
        die('Sesi tidak valid / kadaluarsa. Silakan muat ulang halaman dan coba lagi.');
    }
}

/** Wajib login sebagai admin, kalau tidak redirect ke login */
function require_admin() {
    if (empty($_SESSION['admin_id'])) {
        header('Location: /index.php?tab=admin');
        exit;
    }
}

/** Wajib login sebagai SuperAdmin */
function require_super_admin() {
    require_admin();
    if (($_SESSION['admin_level'] ?? '') !== 'SuperAdmin') {
        die('Akses ditolak. Fitur ini hanya untuk SuperAdmin.');
    }
}

/** Wajib login sebagai member */
function require_member() {
    if (empty($_SESSION['member_id'])) {
        header('Location: /index.php?tab=member');
        exit;
    }
}

/** Generate kode member unik, format: RLBX-XXXXX-XXXXX */
function generate_hdsn($konek) {
    do {
        $part = function () {
            $chars = 'ABCDEFGHJKLMNPQRSTUVWXYZ23456789'; // tanpa karakter ambigu (0,O,1,I)
            $s = '';
            for ($i = 0; $i < 5; $i++) $s .= $chars[random_int(0, strlen($chars) - 1)];
            return $s;
        };
        $kode = 'RLBX-' . $part() . '-' . $part();
        $q = mysqli_query($konek, "SELECT id FROM member WHERE hdsn = '" . mysqli_real_escape_string($konek, $kode) . "'");
    } while (mysqli_num_rows($q) > 0);
    return $kode;
}

/** Generate kode voucher unik */
function generate_voucher_code($konek) {
    do {
        $chars = 'ABCDEFGHJKLMNPQRSTUVWXYZ23456789';
        $s = '';
        for ($i = 0; $i < 10; $i++) $s .= $chars[random_int(0, strlen($chars) - 1)];
        $kode = 'VCR-' . $s;
        $q = mysqli_query($konek, "SELECT id FROM voucher WHERE kode = '" . mysqli_real_escape_string($konek, $kode) . "'");
    } while (mysqli_num_rows($q) > 0);
    return $kode;
}

/** Catat log aktivitas ke tabel history */
function log_activity($konek, $aktor, $role, $aksi, $keterangan = '') {
    $aktor = mysqli_real_escape_string($konek, $aktor);
    $role = mysqli_real_escape_string($konek, $role);
    $aksi = mysqli_real_escape_string($konek, $aksi);
    $keterangan = mysqli_real_escape_string($konek, $keterangan);
    $ip = mysqli_real_escape_string($konek, $_SERVER['REMOTE_ADDR'] ?? '-');
    mysqli_query($konek, "INSERT INTO history (aktor, role, aksi, keterangan, ip_address) VALUES ('$aktor','$role','$aksi','$keterangan','$ip')");
}

/** Format tanggal Indonesia singkat, contoh: 10 Agu 2026 */
function format_tanggal($tgl) {
    if (!$tgl) return '-';
    $bulan = ['01'=>'Jan','02'=>'Feb','03'=>'Mar','04'=>'Apr','05'=>'Mei','06'=>'Jun','07'=>'Jul','08'=>'Agu','09'=>'Sep','10'=>'Okt','11'=>'Nov','12'=>'Des'];
    $tgl = explode(' ', $tgl)[0]; // buang bagian jam kalau ada
    $p = explode('-', $tgl);
    if (count($p) !== 3) return $tgl;
    return $p[2] . ' ' . ($bulan[$p[1]] ?? $p[1]) . ' ' . $p[0];
}

/** Format tanggal + jam Indonesia, contoh: 10 Agu 2026, 14:00 */
function format_tanggal_jam($tglJam) {
    if (!$tglJam) return '-';
    $dt = new DateTime($tglJam);
    return format_tanggal($tglJam) . ', ' . $dt->format('H:i');
}

/** Sisa hari menuju expired, dihitung dari tanggal+jam saat ini (negatif = sudah lewat) */
function sisa_hari($tgl_expired) {
    if (!$tgl_expired) return 0;
    $now = new DateTime('now');
    $exp = new DateTime($tgl_expired);
    $seconds = $exp->getTimestamp() - $now->getTimestamp();
    if ($seconds < 0) return -1;
    return max(0, (int) ceil($seconds / 86400));
}

/** Teks sisa masa aktif yang lebih akurat untuk dashboard. */
function sisa_masa_text($tgl_expired) {
    if (!$tgl_expired) return '-';
    $now = new DateTime('now');
    $exp = new DateTime($tgl_expired);
    $seconds = $exp->getTimestamp() - $now->getTimestamp();
    if ($seconds < 0) return 'Expired';
    $days = intdiv($seconds, 86400);
    $hours = intdiv($seconds % 86400, 3600);
    $mins = intdiv($seconds % 3600, 60);
    if ($days > 0) return $days . ' hari ' . $hours . ' jam';
    if ($hours > 0) return $hours . ' jam ' . $mins . ' menit';
    return max(1, $mins) . ' menit';
}

/** Token perangkat yang dapat dicabut saat HWID di-reset. */
function generate_hwid_token() {
    return bin2hex(random_bytes(24));
}

/** Cek apakah kolom member tersedia. Dipakai agar patch tetap aman jika migration belum dijalankan. */
function member_has_column($konek, $column) {
    $allowed = ['hwid_token','hwid_bound_at','roblox_user_id','roblox_username','roblox_bound_at'];
    if (!in_array($column, $allowed, true)) return false;
    $column = mysqli_real_escape_string($konek, $column);
    $q = mysqli_query($konek, "SHOW COLUMNS FROM member LIKE '$column'");
    return $q && mysqli_num_rows($q) > 0;
}

/** Daftar paket harga tetap: durasi utama, hari bonus, dan harga */
function get_paket_list() {
    return [
        '1'  => ['label' => '1 Hari',  'durasi' => 1,  'bonus' => 0,  'harga' => 10000],
        '3'  => ['label' => '3 Hari',  'durasi' => 3,  'bonus' => 0,  'harga' => 20000],
        '7'  => ['label' => '7 Hari',  'durasi' => 7,  'bonus' => 2,  'harga' => 50000],
        '14' => ['label' => '14 Hari', 'durasi' => 14, 'bonus' => 5,  'harga' => 75000],
        '30' => ['label' => '30 Hari', 'durasi' => 30, 'bonus' => 10, 'harga' => 100000],
    ];
}

/** Format angka ke Rupiah */
function format_rupiah($angka) {
    return 'Rp ' . number_format((float) $angka, 0, ',', '.');
}

/** Bangun teks struk pembelian seperti nota WA/Telegram, dipakai untuk notifikasi sukses tambah member */
function build_receipt_text($data) {
    $sisi = str_repeat('=', 14);
    $garisPanjang = str_repeat('=', 14 * 2 + strlen(' PANEL ' . strtoupper(RECEIPT_BRAND) . ' '));
    $lines = [
        "$sisi PANEL " . strtoupper(RECEIPT_BRAND) . " $sisi",
        "✅ Pembelian berhasil!",
        "",
        "🏷️ Tipe: Reguler",
        "👤 Nama Pembeli: {$data['nama']}",
        "🔑 Kode Member: {$data['kode']}",
        "📦 Nama Produk: " . RECEIPT_PRODUCT_NAME,
        "📅 Paket: {$data['paket']}",
        "💰 Total: " . format_rupiah($data['harga']),
        "",
        "⏰ Expired: {$data['expired']}",
        "",
        "🔗 Login Member:",
        $data['login_url'],
        "",
        "Terima kasih sudah order di " . strtoupper(RECEIPT_BRAND) . " PANEL ❤️",
        $garisPanjang,
    ];
    return implode("\n", $lines);
}


function badge_status($status) {
    $status = strtolower($status);
    $map = [
        'aktif' => 'success',
        'nonaktif' => 'secondary',
        'terpakai' => 'secondary',
        'expired' => 'danger',
    ];
    $color = $map[$status] ?? 'secondary';
    return '<span class="badge text-bg-' . $color . '">' . ucfirst($status) . '</span>';
}
