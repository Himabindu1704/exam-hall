<?php
// Start the session
session_start();

// Unset all session variables
$_SESSION = array();

// If it's desired to kill the session, also delete the session cookie
if (ini_get("session.use_cookies")) {
    $params = session_get_cookie_params();
    setcookie(
        session_name(), 
        '', 
        time() - 42000,
        $params["path"], 
        $params["domain"],
        $params["secure"], 
        $params["httponly"]
    );
}

// Finally, destroy the session
session_destroy();

// Determine where to redirect after logout
$redirect_url = 'index.php';

// Check if the user was admin or student to redirect appropriately
if (isset($_GET['admin'])) {
    $redirect_url = 'admin_login.php';
} elseif (isset($_GET['student'])) {
    $redirect_url = 'student_login.php';
}

// Redirect to login page
header("Location: $redirect_url");
exit();
?>