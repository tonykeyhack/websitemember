<?php
require 'config.php';
require 'includes/functions.php';

check_csrf();

$loginAs = $_POST['login_as'] ?? '';

// ================= LOGIN ADMIN =================
if ($loginAs === 'admin') {
    $username = trim($_POST['username'] ?? '');
    $password = $_POST['password'] ?? '';

    if ($username === '' || $password === '') {
        $_SESSION['login_error'] = 'Username dan password wajib diisi.';
        header('Location: index.php?tab=admin'); exit;
    }

    $stmt = mysqli_prepare($konek, "SELECT id, username, password, nama, level, status FROM admin WHERE username = ? LIMIT 1");
    mysqli_stmt_bind_param($stmt, 's', $username);
    mysqli_stmt_execute($stmt);
    $result = mysqli_stmt_get_result($stmt);
    $row = mysqli_fetch_assoc($result);

    if (!$row || !password_verify($password, $row['password'])) {
        log_activity($konek, $username, 'system', 'Gagal login admin', 'Username/password salah');
        $_SESSION['login_error'] = 'Username atau password salah.';
        header('Location: index.php?tab=admin'); exit;
    }

    if ($row['status'] !== 'aktif') {
        $_SESSION['login_error'] = 'Akun admin ini sedang dinonaktifkan.';
        header('Location: index.php?tab=admin'); exit;
    }

    session_regenerate_id(true);
    $_SESSION['admin_id'] = $row['id'];
    $_SESSION['admin_username'] = $row['username'];
    $_SESSION['admin_nama'] = $row['nama'];
    $_SESSION['admin_level'] = $row['level'];

    log_activity($konek, $row['username'], 'admin', 'Login berhasil', '-');
    header('Location: admin/dashboard.php'); exit;
}

// ================= LOGIN MEMBER (HDSN) =================
if ($loginAs === 'member') {
    $hdsn = strtoupper(trim($_POST['hdsn'] ?? ''));

    if ($hdsn === '') {
        $_SESSION['login_error'] = 'Kode RLBX wajib diisi.';
        header('Location: index.php?tab=member'); exit;
    }

    $stmt = mysqli_prepare($konek, "SELECT id, nama, reseller, hdsn, hwid, paket, expired, status FROM member WHERE hdsn = ? LIMIT 1");
    mysqli_stmt_bind_param($stmt, 's', $hdsn);
    mysqli_stmt_execute($stmt);
    $result = mysqli_stmt_get_result($stmt);
    $row = mysqli_fetch_assoc($result);

    if (!$row) {
        log_activity($konek, $hdsn, 'system', 'Gagal login member', 'Kode RLBX tidak ditemukan');
        $_SESSION['login_error'] = 'Kode RLBX tidak ditemukan.';
        header('Location: index.php?tab=member'); exit;
    }

    if ($row['status'] !== 'aktif') {
        $_SESSION['login_error'] = 'Akun Anda nonaktif. Silakan hubungi Admin.';
        header('Location: index.php?tab=member'); exit;
    }

    if (sisa_hari($row['expired']) < 0) {
        $_SESSION['login_error'] = 'Masa aktif Anda telah berakhir pada ' . format_tanggal_jam($row['expired']) . '. Silakan hubungi Admin untuk perpanjangan.';
        header('Location: index.php?tab=member'); exit;
    }

    session_regenerate_id(true);
    $_SESSION['member_id'] = $row['id'];
    $_SESSION['member_nama'] = $row['nama'];
    $_SESSION['member_hdsn'] = $row['hdsn'];

    log_activity($konek, $row['hdsn'], 'member', 'Login berhasil', 'Nama: ' . $row['nama']);
    header('Location: member/dashboard.php'); exit;
}

header('Location: index.php'); exit;
