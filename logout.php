<?php
require_once 'db_connect.php';

if (isset($_SESSION['access_log_id'])) {
    $stmt = $conn->prepare("UPDATE AccessLog SET logout_time = NOW() WHERE log_id = ?");
    $stmt->bind_param("i", $_SESSION['access_log_id']);
    $stmt->execute();
}

session_unset();
session_destroy();
header("Location: login.php");
exit;