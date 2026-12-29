<?php
// Block access if not logged in
require_once 'auth_check.php';

// Use Nepal timezone for date validation
date_default_timezone_set('Asia/Kathmandu');

// Connect to the database
require_once 'dbconnect.php';

$is_admin_page = true;

// All 13 OPD time slots mapped to token numbers
$slot_tokens = [
    '10:00:00' => 1, '10:30:00' => 2, '11:00:00' => 3, '11:30:00' => 4,
    '12:00:00' => 5, '12:30:00' => 6, '13:00:00' => 7, '13:30:00' => 8,
    '14:00:00' => 9, '14:30:00' => 10, '15:00:00' => 11, '15:30:00' => 12,
    '16:00:00' => 13,
];
$allowed_statuses = ['Pending', 'Confirmed', 'Visited', 'Cancelled'];

// Read appointment id from GET (when opening the page) or POST (when saving)
$id_raw = ($_SERVER['REQUEST_METHOD'] === 'POST') ? ($_POST['id'] ?? '') : ($_GET['id'] ?? '');
if (!ctype_digit((string)$id_raw)) {
    header('Location: view_appointments_edit_delete.php');
    exit;
}
$id = (int)$id_raw;

// Load doctors for dropdown
$doctors = $pdo->query(
    'SELECT d.id, d.name, dept.name AS department_name
     FROM doctors d
     JOIN departments dept ON d.department_id = dept.id
     ORDER BY d.name ASC'
)->fetchAll(PDO::FETCH_ASSOC);

// Load existing appointment
$stmt = $pdo->prepare('SELECT * FROM appointments WHERE id = ?');
$stmt->execute([$id]);
$appointment = $stmt->fetch(PDO::FETCH_ASSOC);

if (!$appointment) {
    $_SESSION['flash_success'] = 'Appointment not found.';
    header('Location: view_appointments_edit_delete.php');
    exit;
}

$errors = [];

// Handle form update on POST
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $appointment['patient_name'] = trim($_POST['patient_name'] ?? '');
    $appointment['phone'] = trim($_POST['phone'] ?? '');
    $appointment['age'] = trim($_POST['age'] ?? '');
    $appointment['doctor_id'] = trim($_POST['doctor_id'] ?? '');
    $appointment['appointment_date'] = trim($_POST['appointment_date'] ?? '');
    $appointment['appointment_time'] = trim($_POST['appointment_time'] ?? '');
    $appointment['problem'] = trim($_POST['problem'] ?? '');
    $appointment['status'] = trim($_POST['status'] ?? '');

    if (!preg_match('/^[A-Za-z ]{3,60}$/', $appointment['patient_name'])) {
        $errors[] = 'Name must be 3 to 60 letters and spaces only.';
    }
    if (!preg_match('/^9[78][0-9]{8}$/', $appointment['phone'])) {
        $errors[] = 'Phone must be 10 digits starting with 98 or 97.';
    }
    if (!ctype_digit((string)$appointment['age']) || (int)$appointment['age'] < 1 || (int)$appointment['age'] > 120) {
        $errors[] = 'Age must be between 1 and 120.';
    }
    if (!ctype_digit((string)$appointment['doctor_id'])) {
        $errors[] = 'Please select a doctor.';
    } else {
        $doc_check = $pdo->prepare('SELECT COUNT(*) FROM doctors WHERE id = ?');
        $doc_check->execute([(int)$appointment['doctor_id']]);
        if ($doc_check->fetchColumn() == 0) {
            $errors[] = 'Selected doctor was not found.';
        }
    }
    $date_obj = DateTime::createFromFormat('Y-m-d', $appointment['appointment_date']);
    if (!$date_obj || $date_obj->format('Y-m-d') !== $appointment['appointment_date']) {
        $errors[] = 'Please enter a valid date.';
    } elseif ($date_obj->format('l') === 'Saturday') {
        $errors[] = 'Clinic is closed on Saturday.';
    }
    if (!array_key_exists($appointment['appointment_time'], $slot_tokens)) {
        $errors[] = 'Please select a valid time slot.';
    }
    if (!in_array($appointment['status'], $allowed_statuses, true)) {
        $errors[] = 'Invalid status.';
    }

    // Duplicate check (ignore THIS appointment's own id)
    if (empty($errors) && $appointment['status'] !== 'Cancelled') {
        $dup_stmt = $pdo->prepare(
            "SELECT COUNT(*) FROM appointments
             WHERE doctor_id = ? AND appointment_date = ? AND appointment_time = ?
               AND status != 'Cancelled' AND id != ?"
        );
        $dup_stmt->execute([
            (int)$appointment['doctor_id'],
            $appointment['appointment_date'],
            $appointment['appointment_time'],
            $id,
        ]);
        if ($dup_stmt->fetchColumn() > 0) {
            $errors[] = 'That doctor and time slot are already booked by another patient.';
        }
    }

    // Save changes with a prepared UPDATE statement
    if (empty($errors)) {
        $token_no = $slot_tokens[$appointment['appointment_time']];
        $update_stmt = $pdo->prepare(
            'UPDATE appointments
             SET doctor_id = ?, patient_name = ?, phone = ?, age = ?,
                 appointment_date = ?, appointment_time = ?, problem = ?, status = ?, token_no = ?
             WHERE id = ?'
        );
        $update_stmt->execute([
            (int)$appointment['doctor_id'],
            $appointment['patient_name'],
            $appointment['phone'],
            (int)$appointment['age'],
            $appointment['appointment_date'],
            $appointment['appointment_time'],
            mb_substr($appointment['problem'], 0, 255, 'UTF-8'),
            $appointment['status'],
            $token_no,
            $id,
        ]);

        $_SESSION['flash_success'] = 'Appointment updated successfully.';
        header('Location: view_appointments_edit_delete.php');
        exit;
    }
}

// Show the edit form (kept in its own file to match module layout)
include 'edit_appointment_form.php';
?>
