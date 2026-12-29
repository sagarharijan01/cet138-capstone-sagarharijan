<?php
// Return a JSON list of doctors for one department (used by fetch() in js/script.js)
header('Content-Type: application/json; charset=utf-8');

require_once 'dbconnect.php';

// Read department_id from the URL; if missing or invalid, return all doctors
$department_id = isset($_GET['department_id']) && ctype_digit($_GET['department_id'])
    ? (int)$_GET['department_id']
    : 0;

if ($department_id > 0) {
    $stmt = $pdo->prepare('SELECT id, name FROM doctors WHERE department_id = ? ORDER BY name ASC');
    $stmt->execute([$department_id]);
} else {
    $stmt = $pdo->query('SELECT id, name FROM doctors ORDER BY name ASC');
}

$doctors = $stmt->fetchAll(PDO::FETCH_ASSOC);

echo json_encode($doctors);
?>
