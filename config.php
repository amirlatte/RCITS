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

function require_admin() {
    if (!is_admin()) {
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