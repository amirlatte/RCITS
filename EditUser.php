<?php
require 'config.php';
require_admin();

// Get user ID from URL
$user_id = isset($_GET['id']) ? (int)$_GET['id'] : 0;
$user_stmt = $conn->prepare("SELECT UserID, UserName, UserEmail, UserRole FROM user WHERE UserID = ?");
$user_stmt->bind_param("i", $user_id);
$user_stmt->execute();
$user = $user_stmt->get_result()->fetch_assoc();
if (!$user) {
    header("Location: UserList.php");
    exit();
}

// Handle update action
$message = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['user_name'])) {
    $user_name = trim($_POST['user_name']);
    $user_email = trim($_POST['user_email']);
    $password = $_POST['password'];
    $role = $_POST['role'];

    // Validation
    if ($user_name === '' || $user_email === '') {
        $message = '<div class="message error">Name and email are required.</div>';
    } elseif ($password !== '' && strlen($password) < 6) {
        $message = '<div class="message error">Password must be at least 6 characters.</div>';
    } elseif (!in_array($role, ['admin', 'staff'])) {
        $message = '<div class="message error">Invalid role.</div>';
    } else {
        try {
            if ($password !== '') {
                $hash = password_hash($password, PASSWORD_DEFAULT);
                $update_stmt = $conn->prepare("UPDATE user SET UserName = ?, UserEmail = ?, UserPassword = ?, UserRole = ? WHERE UserID = ?");
                $update_stmt->bind_param("ssssi", $user_name, $user_email, $hash, $role, $user_id);
            } else {
                $update_stmt = $conn->prepare("UPDATE user SET UserName = ?, UserEmail = ?, UserRole = ? WHERE UserID = ?");
                $update_stmt->bind_param("sssi", $user_name, $user_email, $role, $user_id);
            }
            $update_stmt->execute();
            header("Location: UserList.php");
            exit();
        } catch (mysqli_sql_exception $e) {
            $message = '<div class="message error">This email is already registered.</div>';
        }
    }
}

$page_title = 'Edit User';
$active = 'users';
include 'header.php';
?>

<form method="POST">
    <label>Name</label>
    <input type="text" name="user_name" class="forminput" value="<?= htmlspecialchars($user['UserName']) ?>" required>
    <label>Email</label>
    <input type="email" name="user_email" class="forminput" value="<?= htmlspecialchars($user['UserEmail']) ?>" required>
    <label>New Password (leave blank to keep current)</label>
    <input type="password" name="password" class="forminput">
    <label>Role</label>
    <select name="role" class="forminput" required>
        <option value="staff" <?= $user['UserRole'] === 'staff' ? 'selected' : '' ?>>Staff</option>
        <option value="admin" <?= $user['UserRole'] === 'admin' ? 'selected' : '' ?>>Admin</option>
    </select>
    <button type="submit" class="addbutton"><i class="fas fa-save"></i> Update User</button>
</form>
<a href="UserList.php" class="backlink">Back to User List</a>

<?php include 'footer.php'; ?>