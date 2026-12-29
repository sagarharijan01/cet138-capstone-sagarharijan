<?php
// Start the session so we can store the logged-in admin or an error message
session_start();

// Only allow POST requests from the login form
if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    header('Location: admin_login.php');
    exit;
}

require_once 'dbconnect.php';

$username = trim($_POST['username'] ?? '');
$password = $_POST['password'] ?? '';

// Basic check: both fields must be filled in
if ($username === '' || $password === '') {
    $_SESSION['login_error'] = 'Wrong username or password.';
    $_SESSION['login_username'] = $username;
    header('Location: admin_login.php');
    exit;
}

// Look up the admin user safely with a prepared statement
$stmt = $pdo->prepare('SELECT id, username, password FROM admins WHERE username = ?');
$stmt->execute([$username]);
$admin = $stmt->fetch(PDO::FETCH_ASSOC);

// Check the password against the stored bcrypt hash
if ($admin && password_verify($password, $admin['password'])) {
    // Generate a fresh session ID after login to prevent session hijacking
    session_regenerate_id(true);

    $_SESSION['admin_id'] = (int)$admin['id'];
    $_SESSION['admin_username'] = $admin['username'];

    header('Location: admin_menu.php');
    exit;
}

// Same generic error for wrong username or wrong password
$_SESSION['login_error'] = 'Wrong username or password.';
$_SESSION['login_username'] = $username;
header('Location: admin_login.php');
exit;
?>
