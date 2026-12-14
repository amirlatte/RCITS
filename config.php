<?php
// Session cookie: not readable by JavaScript, not sent on cross-site POSTs
session_set_cookie_params(['httponly' => true, 'samesite' => 'Lax']);
session_start();

// Show a small standalone error page (no PHP or SQL details) and stop
function show_error_page($status_code, $text) {
    http_response_code($status_code);
    echo '<!DOCTYPE html><html><head><title>Ruang Cafe</title>'
       . '<link rel="stylesheet" href="style.css"></head>'
       . '<body><div class="message error">' . htmlspecialchars($text) . '</div></body></html>';
    exit();
}

// Database connection (least-privilege account, see db_user.sql)
mysqli_report(MYSQLI_REPORT_ERROR | MYSQLI_REPORT_STRICT);
try {
    $conn = new mysqli("localhost", "rcits_app", "RuangCafe#2026", "ruangcafe");
    $conn->set_charset("utf8mb4");
} catch (mysqli_sql_exception $e) {
    error_log('[RCITS] Database connection failed: ' . $e->getMessage());
    show_error_page(503, 'The system is temporarily unavailable. Please try again in a moment.');
}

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

// CSRF protection: one random token per session
if (empty($_SESSION['csrf_token'])) {
    $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
}

function csrf_field() {
    return '<input type="hidden" name="csrf_token" value="' . htmlspecialchars($_SESSION['csrf_token']) . '">';
}

function verify_csrf() {
    if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
        return;
    }
    $submitted = $_POST['csrf_token'] ?? '';
    $expected = $_SESSION['csrf_token'] ?? '';
    if (!is_string($submitted) || !is_string($expected) || $expected === '' || !hash_equals($expected, $submitted)) {
        error_log('[RCITS] CSRF token check failed on ' . ($_SERVER['SCRIPT_NAME'] ?? 'unknown page'));
        show_error_page(403, 'Invalid or expired form. Please go back, refresh the page and try again.');
    }
}
?>