<?php
require '../config.php';
require '../includes/functions.php';
require_admin();
check_csrf();

$do = $_POST['do'] ?? '';
$admin = $_SESSION['admin_username'];

switch ($do) {

    case 'add':
        if (!member_has_column($konek, 'roblox_user_id') || !member_has_column($konek, 'roblox_username') || !member_has_column($konek, 'roblox_bound_at')) {
            $_SESSION['flash'] = ['type' => 'danger', 'msg' => 'Database belum siap untuk fitur Roblox. Jalankan roblox/migration_v4.sql satu kali di phpMyAdmin.'];
            break;
        }
        $nama = clean($_POST['nama'] ?? '');
        $reseller = clean($_POST['reseller'] ?? '-');
        $paketId = clean($_POST['paket_id'] ?? '');

        if ($nama === '') {
            $_SESSION['flash'] = ['type' => 'danger', 'msg' => 'Nama member wajib diisi.'];
            break;
        }

        $paketList = get_paket_list();
        if (!isset($paketList[$paketId])) {
            $_SESSION['flash'] = ['type' => 'danger', 'msg' => 'Paket tidak valid.'];
            break;
        }
        $p = $paketList[$paketId];
        $totalHari = $p['durasi'] + $p['bonus'];
        $paketLabel = $p['label'] . ($p['bonus'] > 0 ? ' (+' . $p['bonus'] . ' Bonus)' : '');

        $hdsn = generate_hdsn($konek);
        $hwid = clean($_POST['hwid'] ?? '');
        $hwidVal = $hwid !== '' ? $hwid : null;
        $hwidToken = generate_hwid_token();
        $hwidBoundAtVal = $hwid !== '' ? date('Y-m-d H:i:s') : null;

        $robloxUserId = trim($_POST['roblox_user_id'] ?? '');
        $robloxUsername = clean($_POST['roblox_username'] ?? '');
        if ($robloxUserId !== '' && !preg_match('/^[0-9]{1,20}$/', $robloxUserId)) {
            $_SESSION['flash'] = ['type' => 'danger', 'msg' => 'Roblox User ID harus berupa angka.'];
            break;
        }
        $robloxUserIdVal = $robloxUserId !== '' ? $robloxUserId : null;
        $robloxUsernameVal = $robloxUsername !== '' ? $robloxUsername : null;
        $robloxBoundAtVal = $robloxUserId !== '' ? date('Y-m-d H:i:s') : null;

        // Hitung expired di PHP (zona Asia/Jakarta, sudah diset di config.php),
        // jangan pakai NOW()/DATE_ADD() dari MySQL karena timezone server MySQL
        // bisa berbeda dari PHP (banyak hosting default MySQL-nya UTC), yang
        // menyebabkan jam expired tersimpan meleset ~7 jam dari WIB.
        $expiredDt = new DateTime();
        $expiredDt->modify("+{$totalHari} days");
        $expiredValue = $expiredDt->format('Y-m-d H:i:s');

        $stmt = mysqli_prepare($konek, "INSERT INTO member (nama, reseller, hdsn, hwid, hwid_token, hwid_bound_at, roblox_user_id, roblox_username, roblox_bound_at, paket, expired, status) VALUES (?,?,?,?,?,?,?,?,?,?,?, 'aktif')");
        if (!$stmt) {
            $_SESSION['flash'] = ['type' => 'danger', 'msg' => 'Gagal menyiapkan penyimpanan member: ' . mysqli_error($konek)];
            break;
        }
        // Ada 9 placeholder (?) pada query INSERT di atas.
        mysqli_stmt_bind_param($stmt, 'sssssssssss', $nama, $reseller, $hdsn, $hwidVal, $hwidToken, $hwidBoundAtVal, $robloxUserIdVal, $robloxUsernameVal, $robloxBoundAtVal, $paketLabel, $expiredValue);
        if (!mysqli_stmt_execute($stmt)) {
            $err = mysqli_stmt_error($stmt);
            if (stripos($err, 'Duplicate entry') !== false && stripos($err, 'roblox_user_id') !== false) {
                $_SESSION['flash'] = ['type' => 'danger', 'msg' => 'Roblox User ID tersebut sudah terikat ke member lain.'];
            } else {
                $_SESSION['flash'] = ['type' => 'danger', 'msg' => 'Gagal menyimpan member: ' . $err];
            }
            mysqli_stmt_close($stmt);
            break;
        }
        mysqli_stmt_close($stmt);

        $expiredText = format_tanggal_jam($expiredValue);
        $scheme = (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off') ? 'https' : 'http';
        $baseUrl = $scheme . '://' . $_SERVER['HTTP_HOST'] . rtrim(dirname($_SERVER['SCRIPT_NAME'], 2), '/');
        $loginUrl = $baseUrl . '/index.php?tab=member';

        log_activity($konek, $admin, 'admin', 'Tambah member', "Nama: $nama, RLBX: $hdsn, paket: {$p['label']}, total: $totalHari hari, harga: " . format_rupiah($p['harga']) . ", expired: $expiredText");

        $_SESSION['flash'] = ['type' => 'success', 'msg' => build_receipt_text([
            'nama' => $nama,
            'kode' => $hdsn,
            'paket' => $p['label'],
            'harga' => $p['harga'],
            'expired' => $expiredDt->format('d-m-Y H:i'),
            'login_url' => $loginUrl,
        ])];
        break;

    case 'edit':
        if (!member_has_column($konek, 'roblox_user_id') || !member_has_column($konek, 'roblox_username') || !member_has_column($konek, 'roblox_bound_at')) {
            $_SESSION['flash'] = ['type' => 'danger', 'msg' => 'Database belum siap untuk fitur Roblox. Jalankan roblox/migration_v4.sql satu kali di phpMyAdmin.'];
            break;
        }
        $id = (int) ($_POST['id'] ?? 0);
        $nama = clean($_POST['nama'] ?? '');
        $reseller = clean($_POST['reseller'] ?? '');
        $paket = clean($_POST['paket'] ?? '');
        $expired = str_replace('T', ' ', clean($_POST['expired'] ?? ''));
        if ($expired !== '' && strlen($expired) === 16) $expired .= ':00'; // datetime-local tanpa detik
        $hwid = clean($_POST['hwid'] ?? '');
        $hwidVal = $hwid !== '' ? $hwid : null;
        $status = in_array($_POST['status'] ?? '', ['aktif','nonaktif']) ? $_POST['status'] : 'aktif';

        $robloxUserId = trim($_POST['roblox_user_id'] ?? '');
        $robloxUsername = clean($_POST['roblox_username'] ?? '');
        if ($robloxUserId !== '' && !preg_match('/^[0-9]{1,20}$/', $robloxUserId)) {
            $_SESSION['flash'] = ['type' => 'danger', 'msg' => 'Roblox User ID harus berupa angka.'];
            break;
        }
        $robloxUserIdVal = $robloxUserId !== '' ? $robloxUserId : null;
        $robloxUsernameVal = $robloxUsername !== '' ? $robloxUsername : null;

        // Jika Roblox User ID diubah/diisi, catat waktu binding. Jika dikosongkan, lepaskan binding.
        $stmt = mysqli_prepare($konek, "UPDATE member SET nama=?, reseller=?, paket=?, expired=?, status=?, hwid=?, hwid_bound_at=CASE WHEN ? IS NULL THEN NULL ELSE COALESCE(hwid_bound_at, NOW()) END, roblox_user_id=?, roblox_username=?, roblox_bound_at=CASE WHEN ? IS NULL THEN NULL ELSE COALESCE(roblox_bound_at, NOW()) END WHERE id=?");
        mysqli_stmt_bind_param($stmt, 'ssssssssssi', $nama, $reseller, $paket, $expired, $status, $hwidVal, $hwidVal, $robloxUserIdVal, $robloxUsernameVal, $robloxUserIdVal, $id);
        mysqli_stmt_execute($stmt);

        log_activity($konek, $admin, 'admin', 'Edit member', "ID: $id, Nama: $nama, expired: " . format_tanggal_jam($expired));
        $_SESSION['flash'] = ['type' => 'success', 'msg' => 'Data member berhasil diperbarui.'];
        break;

    case 'extend':
        $id = (int) ($_POST['id'] ?? 0);

        // Ambil expired lama dulu, hitung expired baru di PHP (bukan pakai NOW() MySQL, lihat catatan di case 'add')
        $q0 = mysqli_prepare($konek, "SELECT nama, hdsn, expired FROM member WHERE id=?");
        mysqli_stmt_bind_param($q0, 'i', $id);
        mysqli_stmt_execute($q0);
        $old = mysqli_fetch_assoc(mysqli_stmt_get_result($q0));

        $now = new DateTime();
        $expLama = $old ? new DateTime($old['expired']) : $now;
        $base = $expLama > $now ? $expLama : $now;
        $base->modify('+30 days');
        $expiredValue = $base->format('Y-m-d H:i:s');

        $stmt = mysqli_prepare($konek, "UPDATE member SET expired = ?, status='aktif' WHERE id=?");
        mysqli_stmt_bind_param($stmt, 'si', $expiredValue, $id);
        mysqli_stmt_execute($stmt);

        $expiredText = format_tanggal_jam($expiredValue);
        log_activity($konek, $admin, 'admin', 'Perpanjang member', "ID: $id, +30 hari, expired baru: $expiredText");
        $_SESSION['flash'] = ['type' => 'success', 'msg' => "Masa aktif member berhasil diperpanjang 30 hari. Berlaku sampai $expiredText."];
        break;

    case 'reset_hwid':
        $id = (int) ($_POST['id'] ?? 0);
        if (member_has_column($konek, 'hwid_token') && member_has_column($konek, 'hwid_bound_at')) {
            $stmt = mysqli_prepare($konek, "UPDATE member SET hwid = NULL, hwid_bound_at = NULL, hwid_token = ? WHERE id=?");
            if (!$stmt) {
                $_SESSION['flash'] = ['type' => 'danger', 'msg' => 'Gagal menyiapkan reset HWID: ' . mysqli_error($konek)];
                break;
            }
            $newToken = generate_hwid_token();
            mysqli_stmt_bind_param($stmt, 'si', $newToken, $id);
            if (!mysqli_stmt_execute($stmt)) {
                $_SESSION['flash'] = ['type' => 'danger', 'msg' => 'Gagal reset HWID: ' . mysqli_stmt_error($stmt)];
                mysqli_stmt_close($stmt);
                break;
            }
            mysqli_stmt_close($stmt);
            $msg = 'HWID member berhasil direset. Sinkronisasi otomatis siap digunakan kembali setelah migration selesai.';
        } else {
            $stmt = mysqli_prepare($konek, "UPDATE member SET hwid = NULL WHERE id=?");
            if (!$stmt) {
                $_SESSION['flash'] = ['type' => 'danger', 'msg' => 'Gagal menyiapkan reset HWID: ' . mysqli_error($konek)];
                break;
            }
            mysqli_stmt_bind_param($stmt, 'i', $id);
            mysqli_stmt_execute($stmt);
            mysqli_stmt_close($stmt);
            $msg = 'HWID berhasil dikosongkan. Untuk sinkronisasi otomatis, jalankan migration_v4.sql terlebih dahulu.';
        }
        log_activity($konek, $admin, 'admin', 'Reset HWID member', "ID: $id");
        $_SESSION['flash'] = ['type' => 'success', 'msg' => $msg];
        break;

    case 'delete':
        $id = (int) ($_POST['id'] ?? 0);
        $stmt = mysqli_prepare($konek, "DELETE FROM member WHERE id=?");
        mysqli_stmt_bind_param($stmt, 'i', $id);
        mysqli_stmt_execute($stmt);

        log_activity($konek, $admin, 'admin', 'Hapus member', "ID: $id");
        $_SESSION['flash'] = ['type' => 'success', 'msg' => 'Member berhasil dihapus.'];
        break;
}

header('Location: members.php');
exit;
