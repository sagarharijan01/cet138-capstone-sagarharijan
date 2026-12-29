<?php
// This file is included by edit_appointment.php (block direct access without loading data)
if (!isset($appointment)) {
    header('Location: view_appointments_edit_delete.php');
    exit;
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Edit appointment — SwasthyaCare Admin</title>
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
        <h1 class="h2 mb-0">Edit appointment #<?php echo (int)$appointment['id']; ?></h1>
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

        <form method="post" action="edit_appointment.php">
            <!-- Send appointment id in a hidden field -->
            <input type="hidden" name="id" value="<?php echo (int)$appointment['id']; ?>">

            <div class="row g-3">
                <div class="col-md-6">
                    <label for="patient_name" class="form-label">Patient name</label>
                    <input type="text" class="form-control" id="patient_name" name="patient_name"
                           value="<?php echo htmlspecialchars($appointment['patient_name']); ?>"
                           required minlength="3" maxlength="60" pattern="[A-Za-z ]{3,60}">
                </div>

                <div class="col-md-6">
                    <label for="phone" class="form-label">Phone</label>
                    <input type="tel" class="form-control" id="phone" name="phone"
                           value="<?php echo htmlspecialchars($appointment['phone']); ?>"
                           required maxlength="10" pattern="9[78][0-9]{8}">
                </div>

                <div class="col-md-4">
                    <label for="age" class="form-label">Age</label>
                    <input type="number" class="form-control" id="age" name="age"
                           value="<?php echo htmlspecialchars((string)$appointment['age']); ?>"
                           required min="1" max="120">
                </div>

                <div class="col-md-8">
                    <label for="doctor_id" class="form-label">Doctor</label>
                    <select class="form-select" id="doctor_id" name="doctor_id" required>
                        <?php foreach ($doctors as $doc): ?>
                            <option value="<?php echo (int)$doc['id']; ?>"
                                <?php echo ((string)$appointment['doctor_id'] === (string)$doc['id']) ? 'selected' : ''; ?>>
                                <?php echo htmlspecialchars($doc['name'] . ' (' . $doc['department_name'] . ')'); ?>
                            </option>
                        <?php endforeach; ?>
                    </select>
                </div>

                <div class="col-md-4">
                    <label for="appointment_date" class="form-label">Date</label>
                    <input type="date" class="form-control" id="appointment_date" name="appointment_date"
                           value="<?php echo htmlspecialchars($appointment['appointment_date']); ?>" required>
                </div>

                <div class="col-md-4">
                    <label for="appointment_time" class="form-label">Time</label>
                    <select class="form-select" id="appointment_time" name="appointment_time" required>
                        <?php foreach ($slot_tokens as $time_val => $token): ?>
                            <option value="<?php echo $time_val; ?>"
                                <?php echo ($appointment['appointment_time'] === $time_val) ? 'selected' : ''; ?>>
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
                                <?php echo ($appointment['status'] === $status_opt) ? 'selected' : ''; ?>>
                                <?php echo $status_opt; ?>
                            </option>
                        <?php endforeach; ?>
                    </select>
                </div>

                <div class="col-12">
                    <label for="problem" class="form-label">Problem (optional)</label>
                    <input type="text" class="form-control" id="problem" name="problem"
                           value="<?php echo htmlspecialchars($appointment['problem']); ?>" maxlength="255">
                </div>

                <div class="col-12 pt-2">
                    <button type="submit" class="btn btn-guras px-4">Update appointment</button>
                </div>
            </div>
        </form>
    </div>
</main>

<?php include 'footer.php'; ?>

</body>
</html>
