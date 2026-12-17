<?php
session_start();
$_SESSION = [];

// Delete the session cookie from the browser as well
$params = session_get_cookie_params();
setcookie(session_name(), '', [
    'expires'  => time() - 3600,
    'path'     => $params['path'],
    'domain'   => $params['domain'],
    'secure'   => $params['secure'],
    'httponly' => true,
    'samesite' => 'Lax',
]);

session_destroy();
header("Location: login.php");
exit();
?>
