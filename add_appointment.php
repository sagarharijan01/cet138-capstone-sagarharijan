<?php
// Block access if not logged in
require_once 'auth_check.php';

// Use Nepal timezone for date and time validation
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

// Load doctors for dropdown
$doctors = $pdo->query(
    'SELECT d.id, d.name, dept.name AS department_name
     FROM doctors d
     JOIN departments dept ON d.department_id = dept.id
     ORDER BY d.name ASC'
)->fetchAll(PDO::FETCH_ASSOC);

$errors = [];
$old = [
    'patient_name' => '',
    'phone' => '',
    'age' => '',
    'doctor_id' => '',
    'appointment_date' => date('Y-m-d'),
    'appointment_time' => '10:00:00',
    'problem' => '',
    'status' => 'Confirmed',
];

// Handle POST submission
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $old = [
        'patient_name' => trim($_POST['patient_name'] ?? ''),
        'phone' => trim($_POST['phone'] ?? ''),
        'age' => trim($_POST['age'] ?? ''),
        'doctor_id' => trim($_POST['doctor_id'] ?? ''),
        'appointment_date' => trim($_POST['appointment_date'] ?? ''),
        'appointment_time' => trim($_POST['appointment_time'] ?? ''),
        'problem' => trim($_POST['problem'] ?? ''),
        'status' => trim($_POST['status'] ?? 'Pending'),
    ];

    if (!preg_match('/^[A-Za-z ]{3,60}$/', $old['patient_name'])) {
        $errors[] = 'Name must be 3 to 60 letters and spaces only.';
    }
    if (!preg_match('/^9[78][0-9]{8}$/', $old['phone'])) {
        $errors[] = 'Phone must be 10 digits starting with 98 or 97.';
    }
    if (!ctype_digit($old['age']) || (int)$old['age'] < 1 || (int)$old['age'] > 120) {
        $errors[] = 'Age must be between 1 and 120.';
    }
    if (!ctype_digit($old['doctor_id'])) {
        $errors[] = 'Please select a doctor.';
    } else {
        $doc_check = $pdo->prepare('SELECT COUNT(*) FROM doctors WHERE id = ?');
        $doc_check->execute([(int)$old['doctor_id']]);
        if ($doc_check->fetchColumn() == 0) {
            $errors[] = 'Selected doctor was not found.';
        }
    }
    $date_obj = DateTime::createFromFormat('Y-m-d', $old['appointment_date']);
    if (!$date_obj || $date_obj->format('Y-m-d') !== $old['appointment_date']) {
        $errors[] = 'Please enter a valid date.';
    } elseif ($date_obj->format('l') === 'Saturday') {
        $errors[] = 'Clinic is closed on Saturday.';
    }
    if (!array_key_exists($old['appointment_time'], $slot_tokens)) {
        $errors[] = 'Please select a valid time slot.';
    }
    if (!in_array($old['status'], $allowed_statuses, true)) {
        $errors[] = 'Invalid status.';
    }

    // Check duplicate active booking (same doctor, date, and time)
    if (empty($errors) && $old['status'] !== 'Cancelled') {
        $dup_stmt = $pdo->prepare(
            "SELECT COUNT(*) FROM appointments
             WHERE doctor_id = ? AND appointment_date = ? AND appointment_time = ? AND status != 'Cancelled'"
        );
        $dup_stmt->execute([(int)$old['doctor_id'], $old['appointment_date'], $old['appointment_time']]);
        if ($dup_stmt->fetchColumn() > 0) {
            $errors[] = 'That doctor and time slot are already booked.';
        }
    }

    // Save if valid
    if (empty($errors)) {
        $token_no = $slot_tokens[$old['appointment_time']];
        $stmt = $pdo->prepare(
            'INSERT INTO appointments (doctor_id, patient_name, phone, age, appointment_date, appointment_time, problem, status, token_no)
             VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?)'
        );
        $stmt->execute([
            (int)$old['doctor_id'],
            $old['patient_name'],
            $old['phone'],
            (int)$old['age'],
            $old['appointment_date'],
            $old['appointment_time'],
            mb_substr($old['problem'], 0, 255, 'UTF-8'),
            $old['status'],
            $token_no,
        ]);

        $_SESSION['flash_success'] = 'Appointment added successfully.';
        header('Location: view_appointments_edit_delete.php');
        exit;
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Add appointment — SwasthyaCare Admin</title>
    <!-- Google Fonts -->
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Bricolage+Grotesque:wght@600;700;800&family=Mukta:wght@400;500;600;700&display=swap" rel="stylesheet">
    <!-- Bootstrap 5 CSS -->
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <!-- Custom styles -->
    <link href="css/style.css" rel="stylesheet">
</head>
<body>

<?php include 'navbar.php'; ?>

<main class="container py-4 py-lg-5 flex-grow-1">
    <div class="d-flex justify-content-between align-items-center mb-4">
        <h1 class="h2 mb-0">Add appointment</h1>
        <a href="view_appointments_edit_delete.php" class="btn btn-pine-outline btn-sm">Back to list</a>
    </div>

    <div class="surface-card" style="max-width: 780px;">
        <?php if (!empty($errors)): ?>
            <div class="alert alert-danger">
                <ul class="mb-0">
                    <?php foreach ($errors as $msg): ?>
                        <li><?php echo htmlspecialchars($msg); ?></li>
                    <?php endforeach; ?>
                </ul>
            </div>
        <?php endif; ?>

        <form method="post" action="add_appointment.php">
            <div class="row g-3">
                <div class="col-md-6">
                    <label for="patient_name" class="form-label">Patient name</label>
                    <input type="text" class="form-control" id="patient_name" name="patient_name"
                           value="<?php echo htmlspecialchars($old['patient_name']); ?>"
                           required minlength="3" maxlength="60" pattern="[A-Za-z ]{3,60}">
                </div>

                <div class="col-md-6">
                    <label for="phone" class="form-label">Phone</label>
                    <input type="tel" class="form-control" id="phone" name="phone"
                           value="<?php echo htmlspecialchars($old['phone']); ?>"
                           required maxlength="10" pattern="9[78][0-9]{8}">
                </div>

                <div class="col-md-4">
                    <label for="age" class="form-label">Age</label>
                    <input type="number" class="form-control" id="age" name="age"
                           value="<?php echo htmlspecialchars($old['age']); ?>"
                           required min="1" max="120">
                </div>

                <div class="col-md-8">
                    <label for="doctor_id" class="form-label">Doctor</label>
                    <select class="form-select" id="doctor_id" name="doctor_id" required>
                        <option value="">Choose a doctor</option>
                        <?php foreach ($doctors as $doc): ?>
                            <option value="<?php echo (int)$doc['id']; ?>"
                                <?php echo ((string)$old['doctor_id'] === (string)$doc['id']) ? 'selected' : ''; ?>>
                                <?php echo htmlspecialchars($doc['name'] . ' (' . $doc['department_name'] . ')'); ?>
                            </option>
                        <?php endforeach; ?>
                    </select>
                </div>

                <div class="col-md-4">
                    <label for="appointment_date" class="form-label">Date</label>
                    <input type="date" class="form-control" id="appointment_date" name="appointment_date"
                           value="<?php echo htmlspecialchars($old['appointment_date']); ?>" required>
                </div>

                <div class="col-md-4">
                    <label for="appointment_time" class="form-label">Time</label>
                    <select class="form-select" id="appointment_time" name="appointment_time" required>
                        <?php foreach ($slot_tokens as $time_val => $token): ?>
                            <option value="<?php echo $time_val; ?>"
                                <?php echo ($old['appointment_time'] === $time_val) ? 'selected' : ''; ?>>
                                <?php echo date('g:i A', strtotime($time_val)); ?> (Token <?php echo $token; ?>)
                            </option>
                        <?php endforeach; ?>
                    </select>
                </div>

                <div class="col-md-4">
                    <label for="status" class="form-label">Status</label>
                    <select class="form-select" id="status" name="status" required>
                        <?php foreach ($allowed_statuses as $status_opt): ?>
                            <option value="<?php echo $status_opt; ?>"
                                <?php echo ($old['status'] === $status_opt) ? 'selected' : ''; ?>>
                                <?php echo $status_opt; ?>
                            </option>
                        <?php endforeach; ?>
                    </select>
                </div>

                <div class="col-12">
                    <label for="problem" class="form-label">Problem (optional)</label>
                    <input type="text" class="form-control" id="problem" name="problem"
                           value="<?php echo htmlspecialchars($old['problem']); ?>" maxlength="255">
                </div>

                <div class="col-12 pt-2">
                    <button type="submit" class="btn btn-guras px-4">Save appointment</button>
                </div>
            </div>
        </form>
    </div>
</main>

<?php include 'footer.php'; ?>

</body>
</html>
