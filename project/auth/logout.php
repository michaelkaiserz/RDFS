<?php
require_once '../config.php';
require_once '../includes/utils.php';

// Destroy all session data
$_SESSION = [];

if (ini_get("session.use_cookies")) {
    $params = session_get_cookie_params();
    setcookie(session_name(), '', time() - 42000,
        $params["path"], $params["domain"],
        $params["secure"], $params["httponly"]
    );
}

session_destroy();

// Redirect to login page with a message
// Although we could set a session message, it would be cleared by the destroy.
// A query parameter is an alternative, but for simplicity, we'll just redirect.
redirect('/auth/login.php');
?>