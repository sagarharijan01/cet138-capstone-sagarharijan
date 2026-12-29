<?php
// Start the session so we can clear and destroy it
session_start();

// Remove all session variables
$_SESSION = [];

// Delete the session cookie in the browser
if (ini_get('session.use_cookies')) {
    $params = session_get_cookie_params();
    setcookie(
        session_name(),
        '',
        time() - 42000,
        $params['path'],
        $params['domain'],
        $params['secure'],
        $params['httponly']
    );
}

// Destroy the session on the server
session_destroy();

// Send back to the login page
header('Location: admin_login.php');
exit;
?>
