<?php
require 'config.php';

// Handle password change
$message = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['current_password'])) {
    $current_password = $_POST['current_password'];
    $new_password = $_POST['new_password'];
    $confirm_password = $_POST['confirm_password'];

    $user_stmt = $conn->prepare("SELECT UserPassword FROM user WHERE UserID = ?");
    $user_stmt->bind_param("i", $_SESSION['user_id']);
    $user_stmt->execute();
    $user = $user_stmt->get_result()->fetch_assoc();

    // Validation
    if (!$user || !password_verify($current_password, $user['UserPassword'])) {
        $message = '<div class="message error">Current password is incorrect.</div>';
    } elseif (strlen($new_password) < 6) {
        $message = '<div class="message error">New password must be at least 6 characters.</div>';
    } elseif ($new_password !== $confirm_password) {
        $message = '<div class="message error">New password and confirmation do not match.</div>';
    } elseif ($new_password === $current_password) {
        $message = '<div class="message error">New password must be different from the current one.</div>';
    } else {
        $hash = password_hash($new_password, PASSWORD_DEFAULT);
        $update_stmt = $conn->prepare("UPDATE user SET UserPassword = ? WHERE UserID = ?");
        $update_stmt->bind_param("si", $hash, $_SESSION['user_id']);
        $update_stmt->execute();
        $message = '<div class="message success">Password changed successfully.</div>';
    }
}

$page_title = 'Change Password';
$active = 'password';
include 'header.php';
?>

<form method="POST">
    <label>Current Password</label>
    <input type="password" name="current_password" class="forminput" required>
    <label>New Password</label>
    <input type="password" name="new_password" class="forminput" required>
    <label>Confirm New Password</label>
    <input type="password" name="confirm_password" class="forminput" required>
    <button type="submit" class="addbutton"><i class="fas fa-key"></i> Change Password</button>
</form>
<a href="Dashboard.php" class="backlink">Back to Dashboard</a>

<?php include 'footer.php'; ?>