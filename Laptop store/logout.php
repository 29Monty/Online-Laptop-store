<?php
include 'config.php';

// Clear all session data
$_SESSION = array();

// Destroy the session cookie
if (ini_get("session.use_cookies")) {
    $params = session_get_cookie_params();
    setcookie(session_name(), '', time() - 42000,
        $params["path"], $params["domain"],
        $params["secure"], $params["httponly"]
    );
}

// Clear remember me cookie
if (isset($_COOKIE['remember_user'])) {
    setcookie('remember_user', '', time() - 3600, "/");
}

// Destroy the session
session_destroy();

// Start a new session for the success message
session_start();
$_SESSION['success_message'] = 'You have been successfully logged out. Thank you for visiting!';

// Redirect to signin page
header('Location: signin.php');
exit();
?>