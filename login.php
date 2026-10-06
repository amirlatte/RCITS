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

    $login_query = "SELECT UserID, UserName, UserPassword, UserRole FROM user WHERE UserEmail = ?";
    $login_stmt = $conn->prepare($login_query);
    $login_stmt->bind_param("s", $email);
    $login_stmt->execute();
    $login_result = $login_stmt->get_result();

    if ($login_result->num_rows === 1) {
        $user = $login_result->fetch_assoc();
        if (password_verify($password, $user['UserPassword'])) {
            session_regenerate_id(true);
            $_SESSION['user_id'] = $user['UserID'];
            $_SESSION['user_name'] = $user['UserName'];
            $_SESSION['user_role'] = $user['UserRole'];
            header("Location: Dashboard.php");
            exit();
        }
    }
    $message = '<div class="message error">Invalid email or password.</div>';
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
    <div class="loginbox">
        <h1>Ruang Cafe Inventory</h1>
        <?php if ($message) echo $message; ?>
        <form method="POST">
            <input type="email" name="email" class="forminput" placeholder="Email" required>
            <input type="password" name="password" class="forminput" placeholder="Password" required>
            <button type="submit" class="addbutton"><i class="fas fa-sign-in-alt"></i> Login</button>
        </form>
    </div>
</body>
</html>