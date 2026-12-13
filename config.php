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

// An alert is shown to the admin when one staff account reaches this many
// blocked attempts within 24 hours
define('ACCESS_ALERT_LIMIT', 3);

// Record a staff user trying to open an admin page
function log_denied_access() {
    global $conn;
    try {
        $page = basename($_SERVER['SCRIPT_NAME']);
        $log_stmt = $conn->prepare("INSERT INTO accesslog (UserID, UserName, PageName) VALUES (?, ?, ?)");
        $log_stmt->bind_param("iss", $_SESSION['user_id'], $_SESSION['user_name'], $page);
        $log_stmt->execute();
    } catch (mysqli_sql_exception $e) {
        // The user must still be blocked even if the log cannot be saved
        error_log('Access log failed: ' . $e->getMessage());
    }
}

// Staff accounts with repeated blocked attempts in the last 24 hours
function get_access_alerts() {
    global $conn;
    try {
        $limit = ACCESS_ALERT_LIMIT;
        $alert_stmt = $conn->prepare("SELECT UserName, COUNT(*) AS total FROM accesslog WHERE AttemptTime >= NOW() - INTERVAL 1 DAY GROUP BY UserID, UserName HAVING COUNT(*) >= ? ORDER BY total DESC");
        $alert_stmt->bind_param("i", $limit);
        $alert_stmt->execute();
        return $alert_stmt->get_result()->fetch_all(MYSQLI_ASSOC);
    } catch (mysqli_sql_exception $e) {
        error_log('Access alert failed: ' . $e->getMessage());
        return [];
    }
}

// Latest blocked attempts, newest first
function get_access_log() {
    global $conn;
    try {
        return $conn->query("SELECT UserName, PageName, AttemptTime FROM accesslog ORDER BY LogID DESC LIMIT 20")->fetch_all(MYSQLI_ASSOC);
    } catch (mysqli_sql_exception $e) {
        error_log('Access log failed: ' . $e->getMessage());
        return [];
    }
}

function require_admin() {
    if (!is_admin()) {
        log_denied_access();
        header("Location: Dashboard.php");
        exit();
    }
}
?>