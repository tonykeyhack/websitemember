<?php
require 'config.php';
require 'includes/functions.php';

if (!empty($_SESSION['admin_id'])) {
    log_activity($konek, $_SESSION['admin_username'], 'admin', 'Logout', '-');
}
if (!empty($_SESSION['member_id'])) {
    log_activity($konek, $_SESSION['member_hdsn'], 'member', 'Logout', '-');
}

$_SESSION = [];
session_destroy();
header('Location: index.php');
exit;
