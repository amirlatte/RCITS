<?php
$public_page = true;
require 'config.php';

// Already logged in
if (isset($_SESSION['user_id'])) {
    header("Location: Dashboard.php");
    exit();
}

// Handle login
$message = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['email']) && isset($_POST['password'])) {
    $email = trim($_POST['email']);
    $password = $_POST['password'];
    $role = $_POST['role'] ?? '';

    $login_query = "SELECT UserID, UserName, UserPassword, UserRole FROM user WHERE UserEmail = ?";
    $login_stmt = $conn->prepare($login_query);
    $login_stmt->bind_param("s", $email);
    $login_stmt->execute();
    $login_result = $login_stmt->get_result();

    if ($login_result->num_rows === 1) {
        $user = $login_result->fetch_assoc();
        // Selected role must match the role saved for this account
        if (password_verify($password, $user['UserPassword']) && $role === $user['UserRole']) {
            session_regenerate_id(true);
            $_SESSION['user_id'] = $user['UserID'];
            $_SESSION['user_name'] = $user['UserName'];
            $_SESSION['user_role'] = $user['UserRole'];
            header("Location: Dashboard.php");
            exit();
        }
    }
    $message = 'Invalid email, password or role.';
}
?>

<!DOCTYPE html>
<html>
<head>
    <title>Ruang Cafe - Login</title>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css">
    <link rel="stylesheet" href="style.css">
</head>
<body>
    <div class="loginpage">
        <div class="loginleft">
            <div class="brandicon"><i class="fas fa-mug-hot"></i></div>
            <h2>Ruang Cafe Inventory</h2>
            <p>Track your stock, suppliers, and purchase orders in one simple place.</p>
            <ul>
                <li><i class="fas fa-box"></i> Monitor stock levels in real time</li>
                <li><i class="fas fa-bell"></i> Low-stock and expiry alerts</li>
                <li><i class="fas fa-truck"></i> Manage suppliers and orders</li>
            </ul>
        </div>
        <div class="loginright">
            <div class="loginbox">
                <h2>Welcome back</h2>
                <p class="subtitle">Log in to continue to your dashboard.</p>
                <form method="POST"<?= $message ? ' class="haserror"' : '' ?>>
                    <label>Email</label>
                    <div class="inputgroup">
                        <i class="fas fa-envelope"></i>
                        <input type="email" name="email" class="forminput" placeholder="Enter your email" required>
                    </div>
                    <label>Password</label>
                    <div class="inputgroup">
                        <i class="fas fa-lock"></i>
                        <input type="password" name="password" id="password" class="forminput" placeholder="Enter your password" required>
                        <button type="button" id="togglepassword" class="togglepassword" aria-label="Show password" title="Show password"><i class="fas fa-eye"></i></button>
                    </div>
                    <label>Role</label>
                    <div class="inputgroup">
                        <i class="fas fa-user-tag"></i>
                        <select name="role" class="forminput" required>
                            <option value="" disabled selected>Select your role</option>
                            <option value="staff">Staff</option>
                            <option value="admin">Admin</option>
                        </select>
                    </div>
                    <?php if ($message): ?>
                        <div class="fielderror" role="alert"><i class="fas fa-exclamation-circle"></i> <?= htmlspecialchars($message) ?></div>
                    <?php endif; ?>
                    <button type="submit" class="addbutton"><i class="fas fa-sign-in-alt"></i> Login</button>
                </form>
            </div>
        </div>
    </div>
    <script>
        // Show or hide the typed password
        const passwordInput = document.getElementById('password');
        const toggleButton = document.getElementById('togglepassword');
        toggleButton.addEventListener('click', function () {
            const show = passwordInput.type === 'password';
            const text = show ? 'Hide password' : 'Show password';
            passwordInput.type = show ? 'text' : 'password';
            toggleButton.setAttribute('aria-label', text);
            toggleButton.title = text;
            toggleButton.querySelector('i').className = show ? 'fas fa-eye-slash' : 'fas fa-eye';
        });
    </script>
</body>
</html>