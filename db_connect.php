<?php
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

$host = "127.0.0.1";
$user = "root";
$pass = "";
$dbname = "odmsms_db";

mysqli_report(MYSQLI_REPORT_ERROR | MYSQLI_REPORT_STRICT);
try {
    $conn = new mysqli($host, $user, $pass, $dbname);
    $conn->set_charset("utf8mb4");

    // লগইন করা ইউজারের আইডি MySQL সেশনে সেট করা, যাতে Trigger সঠিকভাবে changed_by রেকর্ড করে
    if (isset($_SESSION['user_id'])) {
        $uid = (int)$_SESSION['user_id'];
        $conn->query("SET @current_user_id = $uid");
    }
} catch (mysqli_sql_exception $e) {
    die("Database connection failed: " . $e->getMessage());
}