<?php
session_start();

// Database connection
mysqli_report(MYSQLI_REPORT_ERROR | MYSQLI_REPORT_STRICT);
$conn = new mysqli("localhost", "root", "", "ruangcafe");
$conn->set_charset("utf8mb4");

// Restrict access to only logged-in users (login.php sets $public_page = true)
if (!isset($public_page) && !isset($_SESSION['user_id'])) {
    header("Location: login.php");
    exit();
}

function is_admin() {
    return isset($_SESSION['user_role']) && $_SESSION['user_role'] === 'admin';
}

function require_admin() {
    if (!is_admin()) {
        header("Location: Dashboard.php");
        exit();
    }
}
?>