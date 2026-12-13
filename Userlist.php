<?php
require 'config.php';
require_admin();

// Handle delete action
$message = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['delete_id'])) {
    $delete_id = (int)$_POST['delete_id'];
    if ($delete_id === (int)$_SESSION['user_id']) {
        $message = '<div class="message error">You cannot delete your own account.</div>';
    } else {
        try {
            $delete_stmt = $conn->prepare("DELETE FROM user WHERE UserID = ?");
            $delete_stmt->bind_param("i", $delete_id);
            $delete_stmt->execute();
            $message = '<div class="message success">User deleted successfully.</div>';
        } catch (mysqli_sql_exception $e) {
            $message = '<div class="message error">Cannot delete this user because they have recorded transactions.</div>';
        }
    }
}

$users_result = $conn->query("SELECT UserID, UserName, UserEmail, UserRole FROM user ORDER BY UserName ASC");

$access_log = get_access_log();

$page_title = 'User List';
$active = 'users';
include 'header.php';
?>

<a href="AddUser.php" class="addbutton"><i class="fas fa-plus"></i> Add User</a>
<table class="datalist">
    <thead>
        <tr><th>Name</th><th>Email</th><th>Role</th><th>Action</th></tr>
    </thead>
    <tbody>
    <?php while ($user = $users_result->fetch_assoc()): ?>
        <tr>
            <td><?= htmlspecialchars($user['UserName']) ?></td>
            <td><?= htmlspecialchars($user['UserEmail']) ?></td>
            <td><?= htmlspecialchars($user['UserRole']) ?></td>
            <td>
                <form method="POST" class="actions" onsubmit="return confirm('Delete this user?');">
                    <a href="EditUser.php?id=<?= urlencode($user['UserID']) ?>" class="addbutton"><i class="fas fa-edit"></i> Edit</a>
                    <input type="hidden" name="delete_id" value="<?= htmlspecialchars($user['UserID']) ?>">
                    <button type="submit" class="deletebutton"><i class="fas fa-trash"></i> Delete</button>
                </form>
            </td>
        </tr>
    <?php endwhile; ?>
    </tbody>
</table>

<h3 id="accesslog">Blocked Access Attempts</h3>
<table class="datalist">
    <thead>
        <tr><th>Staff</th><th>Page</th><th>Date and Time</th></tr>
    </thead>
    <tbody>
    <?php if (!$access_log): ?>
        <tr><td colspan="3" style="text-align:center;color:#888;">No blocked attempts.</td></tr>
    <?php endif; ?>
    <?php foreach ($access_log as $log): ?>
        <tr>
            <td><?= htmlspecialchars($log['UserName']) ?></td>
            <td><?= htmlspecialchars($log['PageName']) ?></td>
            <td><?= htmlspecialchars($log['AttemptTime']) ?></td>
        </tr>
    <?php endforeach; ?>
    </tbody>
</table>

<?php include 'footer.php'; ?>