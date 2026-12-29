<?php
// Included at the top of EVERY admin page to block visitors who are not logged in
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

if (empty($_SESSION['admin_id'])) {
    header('Location: admin_login.php');
    exit;
}
?>
