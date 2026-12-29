<?php
// Block access if not logged in
require_once 'auth_check.php';

// Accept POST requests only (never delete via a GET link)
if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    header('Location: view_appointments_edit_delete.php');
    exit;
}

require_once 'dbconnect.php';

// Read appointment ID from the hidden form field
$id = $_POST['id'] ?? '';
if (ctype_digit((string)$id)) {
    $stmt = $pdo->prepare('DELETE FROM appointments WHERE id = ?');
    $stmt->execute([(int)$id]);
    $_SESSION['flash_success'] = 'Appointment deleted successfully.';
}

header('Location: view_appointments_edit_delete.php');
exit;
?>
