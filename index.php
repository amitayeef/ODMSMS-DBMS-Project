<?php
require_once 'db_connect.php';

if (isset($_SESSION['user_id'])) {
    if ($_SESSION['role'] === 'Admin') {
        header("Location: admin_dashboard.php");
    } else {
        header("Location: client_dashboard.php");
    }
    exit;
}
header("Location: login.php");
exit;
?>