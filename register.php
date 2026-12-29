<?php
// Use Nepal timezone for date and time rules
date_default_timezone_set('Asia/Kathmandu');

// Only accept form submissions via POST
if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    header('Location: register_form.php');
    exit;
}

// Connect to the database
require_once 'dbconnect.php';

// Map each 30-minute time slot to its token number (10:00 = 1 ... 16:00 = 13)
$slot_tokens = [
    '10:00:00' => 1,
    '10:30:00' => 2,
    '11:00:00' => 3,
    '11:30:00' => 4,
    '12:00:00' => 5,
    '12:30:00' => 6,
    '13:00:00' => 7,
    '13:30:00' => 8,
    '14:00:00' => 9,
    '14:30:00' => 10,
    '15:00:00' => 11,
    '15:30:00' => 12,
    '16:00:00' => 13,
];

// Read and trim form inputs
$old = [
    'patient_name' => trim($_POST['patient_name'] ?? ''),
    'phone' => trim($_POST['phone'] ?? ''),
    'age' => trim($_POST['age'] ?? ''),
    'department_id' => trim($_POST['department_id'] ?? ''),
    'doctor_id' => trim($_POST['doctor_id'] ?? ''),
    'appointment_date' => trim($_POST['appointment_date'] ?? ''),
    'appointment_time' => trim($_POST['appointment_time'] ?? ''),
    'problem' => trim($_POST['problem'] ?? ''),
];

$errors = [];

// 1. Validate full name (letters and spaces, 3 to 60 characters)
if (!preg_match('/^[A-Za-z ]{3,60}$/', $old['patient_name'])) {
    $errors['patient_name'] = 'Enter 3 to 60 letters and spaces only.';
}

// 2. Validate Nepali mobile phone number (10 digits starting with 98 or 97)
if (!preg_match('/^9[78][0-9]{8}$/', $old['phone'])) {
    $errors['phone'] = 'Enter 10 digits starting with 98 or 97.';
}

// 3. Validate age (1 to 120)
if (!ctype_digit($old['age']) || (int)$old['age'] < 1 || (int)$old['age'] > 120) {
    $errors['age'] = 'Enter a valid age between 1 and 120.';
}

// 4. Validate doctor (must exist in doctors table)
$doctor = null;
if (!ctype_digit($old['doctor_id'])) {
    $errors['doctor_id'] = 'Please choose a doctor.';
} else {
    $doc_stmt = $pdo->prepare(
        'SELECT d.id, d.name, d.department_id, dept.name AS department_name
         FROM doctors d
         JOIN departments dept ON d.department_id = dept.id
         WHERE d.id = ?'
    );
    $doc_stmt->execute([(int)$old['doctor_id']]);
    $doctor = $doc_stmt->fetch(PDO::FETCH_ASSOC);

    if (!$doctor) {
        $errors['doctor_id'] = 'Selected doctor was not found.';
    } else {
        $old['department_id'] = (string)$doctor['department_id'];
    }
}

// 5. Validate date (today or later, and not Saturday)
$today = date('Y-m-d');
$date_obj = DateTime::createFromFormat('Y-m-d', $old['appointment_date']);
if (!$date_obj || $date_obj->format('Y-m-d') !== $old['appointment_date']) {
    $errors['appointment_date'] = 'Please choose a valid date.';
} elseif ($old['appointment_date'] < $today) {
    $errors['appointment_date'] = 'Date cannot be in the past.';
} elseif ($date_obj->format('l') === 'Saturday') {
    $errors['appointment_date'] = 'Clinic is closed on Saturday. Please pick another day.';
}

// 6. Validate time slot (must be one of the 13 OPD slots, and in the future if date is today)
if (!array_key_exists($old['appointment_time'], $slot_tokens)) {
    $errors['appointment_time'] = 'Please choose a valid time slot.';
} elseif ($old['appointment_date'] === $today && $old['appointment_time'] <= date('H:i:s')) {
    $errors['appointment_time'] = 'For today, please choose a time later than now.';
}

// 7. Check for duplicate non-cancelled booking (same doctor, date, and time)
if (empty($errors)) {
    $dup_stmt = $pdo->prepare(
        "SELECT COUNT(*) FROM appointments
         WHERE doctor_id = ? AND appointment_date = ? AND appointment_time = ? AND status != 'Cancelled'"
    );
    $dup_stmt->execute([
        (int)$old['doctor_id'],
        $old['appointment_date'],
        $old['appointment_time']
    ]);
    if ($dup_stmt->fetchColumn() > 0) {
        $errors['appointment_time'] = 'This doctor and time slot are already booked. Please choose another time.';
    }
}

// If any check failed, show the form again with the errors and typed values kept
if (!empty($errors)) {
    include 'register_form.php';
    exit;
}

// Calculate token number from the chosen time slot
$token_no = $slot_tokens[$old['appointment_time']];

// Save the new appointment using a prepared statement
$insert_stmt = $pdo->prepare(
    'INSERT INTO appointments (doctor_id, patient_name, phone, age, appointment_date, appointment_time, problem, status, token_no)
     VALUES (?, ?, ?, ?, ?, ?, ?, \'Pending\', ?)'
);
$insert_stmt->execute([
    (int)$old['doctor_id'],
    $old['patient_name'],
    $old['phone'],
    (int)$old['age'],
    $old['appointment_date'],
    $old['appointment_time'],
    mb_substr($old['problem'], 0, 255, 'UTF-8'),
    $token_no
]);

// Format values nicely for the token slip
$display_token = str_pad((string)$token_no, 2, '0', STR_PAD_LEFT);
$display_date = date('D, j M Y', strtotime($old['appointment_date']));
$display_time = date('g:i A', strtotime($old['appointment_time']));
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Your OPD Token — SwasthyaCare</title>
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

<main class="container py-5 flex-grow-1">
    <div class="text-center mb-4 no-print">
        <h1 class="h2 mb-2">Appointment booked!</h1>
        <p class="text-muted mb-0">
            Show this OPD token at the reception. Status is currently <strong>Pending</strong>.
        </p>
    </div>

    <!-- Printable OPD token slip -->
    <div class="token-slip printable-token" id="newTokenSlip">
        <div class="token-header">
            <span>SwasthyaCare OPD</span>
            <span>टोकन</span>
        </div>
        <div class="token-number-box">
            <div class="token-number"><?php echo htmlspecialchars($display_token); ?></div>
            <div class="token-caption">Your token number</div>
        </div>
        <div class="token-tear"></div>
        <div class="token-details">
            <div class="token-row">
                <span>Patient</span>
                <strong><?php echo htmlspecialchars($old['patient_name']); ?></strong>
            </div>
            <div class="token-row">
                <span>Doctor</span>
                <strong><?php echo htmlspecialchars($doctor['name']); ?></strong>
            </div>
            <div class="token-row">
                <span>Department</span>
                <strong><?php echo htmlspecialchars($doctor['department_name']); ?></strong>
            </div>
            <div class="token-row">
                <span>Date</span>
                <strong><?php echo htmlspecialchars($display_date); ?></strong>
            </div>
            <div class="token-row">
                <span>Time</span>
                <strong><?php echo htmlspecialchars($display_time); ?></strong>
            </div>
            <?php if ($old['problem'] !== ''): ?>
                <div class="token-row">
                    <span>Problem</span>
                    <strong><?php echo htmlspecialchars($old['problem']); ?></strong>
                </div>
            <?php endif; ?>
        </div>
    </div>

    <!-- Action buttons (hidden when printing) -->
    <div class="d-flex flex-wrap justify-content-center gap-3 mt-4 no-print">
        <button type="button" class="btn btn-pine-outline" onclick="window.print()">Print token</button>
        <a href="queue.php?phone=<?php echo urlencode($old['phone']); ?>" class="btn btn-guras">Check live queue</a>
        <a href="index.php" class="btn btn-sayapatri">Back to home</a>
    </div>
</main>

<?php include 'footer.php'; ?>

</body>
</html>
