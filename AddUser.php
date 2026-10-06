<?php
require 'config.php';
require_admin();

// Handle add action
$message = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['user_name'])) {
    $user_name = trim($_POST['user_name']);
    $user_email = trim($_POST['user_email']);
    $password = $_POST['password'];
    $role = $_POST['role'];

    // Validation
    if ($user_name === '' || $user_email === '') {
        $message = '<div class="message error">Name and email are required.</div>';
    } elseif (strlen($password) < 6) {
        $message = '<div class="message error">Password must be at least 6 characters.</div>';
    } elseif (!in_array($role, ['admin', 'staff'])) {
        $message = '<div class="message error">Invalid role.</div>';
    } else {
        try {
            $hash = password_hash($password, PASSWORD_DEFAULT);
            $insert_stmt = $conn->prepare("INSERT INTO user (UserName, UserEmail, UserPassword, UserRole) VALUES (?, ?, ?, ?)");
            $insert_stmt->bind_param("ssss", $user_name, $user_email, $hash, $role);
            $insert_stmt->execute();
            header("Location: UserList.php");
            exit();
        } catch (mysqli_sql_exception $e) {
            $message = '<div class="message error">This email is already registered.</div>';
        }
    }
}

$page_title = 'Add User';
$active = 'users';
include 'header.php';
?>

<form method="POST">
    <label>Name</label>
    <input type="text" name="user_name" class="forminput" required>
    <label>Email</label>
    <input type="email" name="user_email" class="forminput" required>
    <label>Password</label>
    <input type="password" name="password" class="forminput" required>
    <label>Role</label>
    <select name="role" class="forminput" required>
        <option value="staff">Staff</option>
        <option value="admin">Admin</option>
    </select>
    <button type="submit" class="addbutton"><i class="fas fa-save"></i> Save User</button>
</form>
<a href="UserList.php" class="backlink">Back to User List</a>

<?php include 'footer.php'; ?>