<?php
// Block access if not logged in
require_once 'auth_check.php';

// Connect to the database
require_once 'dbconnect.php';

// Use admin navigation bar
$is_admin_page = true;

// Read and clear any one-time success message
$flash_success = $_SESSION['flash_success'] ?? '';
unset($_SESSION['flash_success']);

// Fetch all appointments with doctor and department names
$appointments = $pdo->query(
    'SELECT a.id, a.patient_name, a.phone, a.age, a.appointment_date, a.appointment_time,
            a.token_no, a.problem, a.status, d.name AS doctor_name, dept.name AS department_name
     FROM appointments a
     JOIN doctors d ON a.doctor_id = d.id
     JOIN departments dept ON d.department_id = dept.id
     ORDER BY a.appointment_date DESC, a.appointment_time ASC, a.id DESC'
)->fetchAll(PDO::FETCH_ASSOC);
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Appointments — SwasthyaCare Admin</title>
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
    <div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-4">
        <h1 class="mb-0">All appointments</h1>
        <a href="add_appointment.php" class="btn btn-guras">Add appointment</a>
    </div>

    <?php if ($flash_success !== ''): ?>
        <div class="alert alert-success alert-dismissible fade show" role="alert">
            <?php echo htmlspecialchars($flash_success); ?>
            <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
        </div>
    <?php endif; ?>

    <div class="surface-card p-0 overflow-hidden">
        <div class="table-responsive">
            <table class="table table-hover align-middle mb-0 table-pine">
                <thead>
                    <tr>
                        <th>#</th>
                        <th>Token</th>
                        <th>Patient</th>
                        <th>Phone</th>
                        <th>Doctor</th>
                        <th>Date &amp; time</th>
                        <th>Problem</th>
                        <th>Status</th>
                        <th>Actions</th>
                    </tr>
                </thead>
                <tbody>
                    <?php if (empty($appointments)): ?>
                        <tr>
                            <td colspan="9" class="text-center py-4 text-muted">No appointments found.</td>
                        </tr>
                    <?php else: ?>
                        <?php foreach ($appointments as $appt): ?>
                            <tr>
                                <td><?php echo (int)$appt['id']; ?></td>
                                <td class="fw-bold">
                                    <?php echo htmlspecialchars(str_pad((string)$appt['token_no'], 2, '0', STR_PAD_LEFT)); ?>
                                </td>
                                <td>
                                    <?php echo htmlspecialchars($appt['patient_name']); ?>
                                    <div class="small text-muted">Age <?php echo (int)$appt['age']; ?></div>
                                </td>
                                <td><?php echo htmlspecialchars($appt['phone']); ?></td>
                                <td>
                                    <?php echo htmlspecialchars($appt['doctor_name']); ?>
                                    <div class="small text-muted"><?php echo htmlspecialchars($appt['department_name']); ?></div>
                                </td>
                                <td class="text-nowrap">
                                    <?php echo htmlspecialchars(date('j M Y, g:i A', strtotime($appt['appointment_date'] . ' ' . $appt['appointment_time']))); ?>
                                </td>
                                <td><?php echo htmlspecialchars($appt['problem']); ?></td>
                                <td>
                                    <span class="status-badge status-<?php echo htmlspecialchars($appt['status']); ?>">
                                        <?php echo htmlspecialchars($appt['status']); ?>
                                    </span>
                                </td>
                                <td class="text-nowrap">
                                    <a href="edit_appointment.php?id=<?php echo (int)$appt['id']; ?>"
                                       class="btn btn-pine-outline btn-sm me-1">Edit</a>
                                    <form method="post" action="delete.php" class="d-inline delete-form">
                                        <input type="hidden" name="id" value="<?php echo (int)$appt['id']; ?>">
                                        <button type="submit" class="btn btn-guras btn-sm">Delete</button>
                                    </form>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    <?php endif; ?>
                </tbody>
            </table>
        </div>
    </div>
</main>

<?php include 'footer.php'; ?>

</body>
</html>
