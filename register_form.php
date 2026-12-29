<?php
// Use Nepal timezone so "today" and current time checks are accurate
date_default_timezone_set('Asia/Kathmandu');

// Connect to the database if not already connected (when included by register.php)
require_once 'dbconnect.php';

// Load all departments and doctors for the dropdowns
$departments = $pdo->query('SELECT id, name FROM departments ORDER BY id ASC')->fetchAll(PDO::FETCH_ASSOC);
$doctors = $pdo->query('SELECT id, department_id, name FROM doctors ORDER BY name ASC')->fetchAll(PDO::FETCH_ASSOC);

// Keep previous form values and errors if register.php included this page on error
$errors = $errors ?? [];
$old = $old ?? [];

// Pre-select department and doctor when coming from doctors.php
$selected_dept = isset($old['department_id']) ? (int)$old['department_id'] : (int)($_GET['department_id'] ?? 0);
$selected_doc = isset($old['doctor_id']) ? (int)$old['doctor_id'] : (int)($_GET['doctor_id'] ?? 0);

// All 13 OPD time slots (10:00 = token 1, 10:30 = token 2 ... 16:00 = token 13)
$time_slots = [
    '10:00:00' => '10:00 AM',
    '10:30:00' => '10:30 AM',
    '11:00:00' => '11:00 AM',
    '11:30:00' => '11:30 AM',
    '12:00:00' => '12:00 PM',
    '12:30:00' => '12:30 PM',
    '13:00:00' => '1:00 PM',
    '13:30:00' => '1:30 PM',
    '14:00:00' => '2:00 PM',
    '14:30:00' => '2:30 PM',
    '15:00:00' => '3:00 PM',
    '15:30:00' => '3:30 PM',
    '16:00:00' => '4:00 PM',
];

$today = date('Y-m-d');
$selected_time = $old['appointment_time'] ?? '13:00:00';
$selected_date = $old['appointment_date'] ?? $today;
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Book an appointment — SwasthyaCare</title>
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
    <div class="row g-4 align-items-start">
        <!-- Left column: booking form -->
        <div class="col-lg-8">
            <div class="surface-card p-4">
                <h1 class="h2 mb-3">Book an appointment</h1>

                <?php if (!empty($errors)): ?>
                    <div class="alert alert-danger" role="alert">
                        <strong>Please fix the following:</strong>
                        <ul class="mb-0 mt-1">
                            <?php foreach ($errors as $msg): ?>
                                <li><?php echo htmlspecialchars($msg); ?></li>
                            <?php endforeach; ?>
                        </ul>
                    </div>
                <?php endif; ?>

                <form method="post" action="register.php" id="bookingForm">
                    <div class="row g-3">
                        <!-- Full name -->
                        <div class="col-md-6">
                            <label for="patient_name" class="form-label">Full name</label>
                            <input type="text" class="form-control <?php echo isset($errors['patient_name']) ? 'is-invalid' : ''; ?>"
                                   id="patient_name" name="patient_name"
                                   value="<?php echo htmlspecialchars($old['patient_name'] ?? ''); ?>"
                                   placeholder="e.g. Sita Poudel"
                                   required minlength="3" maxlength="60"
                                   pattern="[A-Za-z ]{3,60}">
                            <?php if (isset($errors['patient_name'])): ?>
                                <div class="field-error"><?php echo htmlspecialchars($errors['patient_name']); ?></div>
                            <?php else: ?>
                                <div class="field-error" id="nameError"></div>
                            <?php endif; ?>
                        </div>

                        <!-- Department -->
                        <div class="col-md-6">
                            <label for="department_id" class="form-label">Department</label>
                            <select class="form-select <?php echo isset($errors['department_id']) ? 'is-invalid' : ''; ?>"
                                    id="department_id" name="department_id" required>
                                <option value="">Choose a department</option>
                                <?php foreach ($departments as $dept): ?>
                                    <option value="<?php echo (int)$dept['id']; ?>"
                                        <?php echo ($selected_dept === (int)$dept['id']) ? 'selected' : ''; ?>>
                                        <?php echo htmlspecialchars($dept['name']); ?>
                                    </option>
                                <?php endforeach; ?>
                            </select>
                            <?php if (isset($errors['department_id'])): ?>
                                <div class="field-error"><?php echo htmlspecialchars($errors['department_id']); ?></div>
                            <?php endif; ?>
                        </div>

                        <!-- Phone -->
                        <div class="col-md-6">
                            <label for="phone" class="form-label">Phone</label>
                            <input type="tel" class="form-control <?php echo isset($errors['phone']) ? 'is-invalid' : ''; ?>"
                                   id="phone" name="phone"
                                   value="<?php echo htmlspecialchars($old['phone'] ?? ''); ?>"
                                   placeholder="9847123456"
                                   required maxlength="10"
                                   pattern="9[78][0-9]{8}">
                            <?php if (isset($errors['phone'])): ?>
                                <div class="field-error"><?php echo htmlspecialchars($errors['phone']); ?></div>
                            <?php else: ?>
                                <div class="field-error" id="phoneError"></div>
                            <?php endif; ?>
                        </div>

                        <!-- Doctor -->
                        <div class="col-md-6">
                            <label for="doctor_id" class="form-label">Doctor</label>
                            <select class="form-select <?php echo isset($errors['doctor_id']) ? 'is-invalid' : ''; ?>"
                                    id="doctor_id" name="doctor_id" required>
                                <option value="">Choose a doctor</option>
                                <?php foreach ($doctors as $doc): ?>
                                    <option value="<?php echo (int)$doc['id']; ?>"
                                            data-dept="<?php echo (int)$doc['department_id']; ?>"
                                        <?php echo ($selected_doc === (int)$doc['id']) ? 'selected' : ''; ?>>
                                        <?php echo htmlspecialchars($doc['name']); ?>
                                    </option>
                                <?php endforeach; ?>
                            </select>
                            <?php if (isset($errors['doctor_id'])): ?>
                                <div class="field-error"><?php echo htmlspecialchars($errors['doctor_id']); ?></div>
                            <?php endif; ?>
                        </div>

                        <!-- Age -->
                        <div class="col-md-6">
                            <label for="age" class="form-label">Age</label>
                            <input type="number" class="form-control <?php echo isset($errors['age']) ? 'is-invalid' : ''; ?>"
                                   id="age" name="age"
                                   value="<?php echo htmlspecialchars($old['age'] ?? ''); ?>"
                                   placeholder="e.g. 28"
                                   required min="1" max="120">
                            <?php if (isset($errors['age'])): ?>
                                <div class="field-error"><?php echo htmlspecialchars($errors['age']); ?></div>
                            <?php else: ?>
                                <div class="field-error" id="ageError"></div>
                            <?php endif; ?>
                        </div>

                        <!-- Date -->
                        <div class="col-md-6">
                            <label for="appointment_date" class="form-label">Date</label>
                            <input type="date" class="form-control <?php echo isset($errors['appointment_date']) ? 'is-invalid' : ''; ?>"
                                   id="appointment_date" name="appointment_date"
                                   value="<?php echo htmlspecialchars($selected_date); ?>"
                                   min="<?php echo $today; ?>"
                                   required>
                            <?php if (isset($errors['appointment_date'])): ?>
                                <div class="field-error"><?php echo htmlspecialchars($errors['appointment_date']); ?></div>
                            <?php else: ?>
                                <div class="field-error" id="dateError"></div>
                            <?php endif; ?>
                        </div>

                        <!-- Time -->
                        <div class="col-12">
                            <label for="appointment_time" class="form-label">Time</label>
                            <select class="form-select <?php echo isset($errors['appointment_time']) ? 'is-invalid' : ''; ?>"
                                    id="appointment_time" name="appointment_time" required>
                                <?php foreach ($time_slots as $value => $label): ?>
                                    <option value="<?php echo $value; ?>"
                                        <?php echo ($selected_time === $value) ? 'selected' : ''; ?>>
                                        <?php echo $label; ?>
                                    </option>
                                <?php endforeach; ?>
                            </select>
                            <?php if (isset($errors['appointment_time'])): ?>
                                <div class="field-error"><?php echo htmlspecialchars($errors['appointment_time']); ?></div>
                            <?php endif; ?>
                        </div>

                        <!-- Problem (optional) -->
                        <div class="col-12">
                            <label for="problem" class="form-label">What is the problem? (optional)</label>
                            <input type="text" class="form-control"
                                   id="problem" name="problem"
                                   value="<?php echo htmlspecialchars($old['problem'] ?? ''); ?>"
                                   placeholder="e.g. Fever for two days"
                                   maxlength="255">
                        </div>

                        <!-- Submit button -->
                        <div class="col-12 pt-2">
                            <button type="submit" class="btn btn-guras px-4">Book appointment</button>
                        </div>
                    </div>
                </form>
            </div>
        </div>

        <!-- Right column: preview token slip -->
        <div class="col-lg-4">
            <h2 class="h5 mb-3">After booking, you will see</h2>
            <div class="token-slip">
                <div class="token-header">
                    <span>SwasthyaCare OPD</span>
                    <span>टोकन</span>
                </div>
                <div class="token-number-box">
                    <div class="token-number">07</div>
                    <div class="token-caption">Your token number</div>
                </div>
                <div class="token-tear"></div>
                <div class="token-details">
                    <div class="token-row">
                        <span>Open</span>
                        <strong>Sun – Fri</strong>
                    </div>
                    <div class="token-row">
                        <span>Hours</span>
                        <strong>10:00 AM – 4:00 PM</strong>
                    </div>
                    <div class="token-row">
                        <span>Saturday</span>
                        <strong>Closed</strong>
                    </div>
                </div>
            </div>
        </div>
    </div>
</main>

<?php include 'footer.php'; ?>

</body>
</html>
