<?php
// Block access if not logged in
require_once 'auth_check.php';

// Accept POST requests only
if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    header('Location: admin_menu.php');
    exit;
}

require_once 'dbconnect.php';

$appointment_id = $_POST['appointment_id'] ?? '';
if (ctype_digit((string)$appointment_id)) {
    // Mark the current token as Visited
    $stmt = $pdo->prepare(
        "UPDATE appointments SET status = 'Visited' WHERE id = ?"
    );
    $stmt->execute([(int)$appointment_id]);
    $_SESSION['flash_success'] = 'Patient marked as seen. The live queue has moved forward.';
}

header('Location: admin_menu.php');
exit;
?>
