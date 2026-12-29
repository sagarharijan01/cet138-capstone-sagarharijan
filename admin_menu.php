<?php
// Block access if not logged in
require_once 'auth_check.php';

// Use Nepal timezone for today's live queue panels
date_default_timezone_set('Asia/Kathmandu');

// Connect to the database
require_once 'dbconnect.php';

// Use the admin navigation bar
$is_admin_page = true;

// Read and clear any one-time success message from previous actions
$flash_success = $_SESSION['flash_success'] ?? '';
unset($_SESSION['flash_success']);

// 1. Load the 5 appointment counts from the database
$counts = [
    'total' => 0,
    'Pending' => 0,
    'Confirmed' => 0,
    'Visited' => 0,
    'Cancelled' => 0,
];

$count_rows = $pdo->query('SELECT status, COUNT(*) AS cnt FROM appointments GROUP BY status')->fetchAll(PDO::FETCH_ASSOC);
foreach ($count_rows as $row) {
    $counts[$row['status']] = (int)$row['cnt'];
    $counts['total'] += (int)$row['cnt'];
}

// 2. Load appointments count per department for the plain-div bar chart
$dept_bars = $pdo->query(
    'SELECT dept.name, COUNT(a.id) AS total
     FROM departments dept
     LEFT JOIN doctors d ON d.department_id = dept.id
     LEFT JOIN appointments a ON a.doctor_id = d.id
     GROUP BY dept.id, dept.name
     ORDER BY total DESC, dept.name ASC'
)->fetchAll(PDO::FETCH_ASSOC);

$max_dept_count = 1;
foreach ($dept_bars as $bar) {
    if ((int)$bar['total'] > $max_dept_count) {
        $max_dept_count = (int)$bar['total'];
    }
}

// 3. Load today's "Now serving" queue panel per doctor
$today = date('Y-m-d');
$doctors = $pdo->query('SELECT id, name FROM doctors ORDER BY name ASC')->fetchAll(PDO::FETCH_ASSOC);
$serving_list = [];

$serving_stmt = $pdo->prepare(
    "SELECT id, token_no, patient_name, appointment_time, status
     FROM appointments
     WHERE doctor_id = ? AND appointment_date = ? AND status IN ('Pending', 'Confirmed')
     ORDER BY token_no ASC
     LIMIT 2"
);

foreach ($doctors as $doc) {
    $serving_stmt->execute([(int)$doc['id'], $today]);
    $queue_rows = $serving_stmt->fetchAll(PDO::FETCH_ASSOC);
    if (!empty($queue_rows)) {
        $serving_list[] = [
            'doctor_name' => $doc['name'],
            'current' => $queue_rows[0],
            'next' => $queue_rows[1] ?? null,
        ];
    }
}

// 4. Load the 5 latest appointments for the dashboard table
$latest_appointments = $pdo->query(
    'SELECT a.id, a.patient_name, a.appointment_date, a.appointment_time, a.status, d.name AS doctor_name
     FROM appointments a
     JOIN doctors d ON a.doctor_id = d.id
     ORDER BY a.id DESC
     LIMIT 5'
)->fetchAll(PDO::FETCH_ASSOC);
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Admin dashboard — SwasthyaCare</title>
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
    <h1 class="mb-4">Clinic overview</h1>

    <?php if ($flash_success !== ''): ?>
        <div class="alert alert-success alert-dismissible fade show" role="alert">
            <?php echo htmlspecialchars($flash_success); ?>
            <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
        </div>
    <?php endif; ?>

    <!-- 5 summary count cards -->
    <div class="row g-3 mb-4">
        <div class="col-6 col-md-4 col-lg">
            <div class="stat-card">
                <div class="stat-number" data-count="<?php echo $counts['total']; ?>"><?php echo $counts['total']; ?></div>
                <div class="small text-muted">All appointments</div>
            </div>
        </div>
        <div class="col-6 col-md-4 col-lg">
            <div class="stat-card stat-pending">
                <div class="stat-number" data-count="<?php echo $counts['Pending']; ?>"><?php echo $counts['Pending']; ?></div>
                <div class="small text-muted">Waiting for confirmation</div>
            </div>
        </div>
        <div class="col-6 col-md-4 col-lg">
            <div class="stat-card stat-confirmed">
                <div class="stat-number" data-count="<?php echo $counts['Confirmed']; ?>"><?php echo $counts['Confirmed']; ?></div>
                <div class="small text-muted">Confirmed</div>
            </div>
        </div>
        <div class="col-6 col-md-4 col-lg">
            <div class="stat-card stat-visited">
                <div class="stat-number" data-count="<?php echo $counts['Visited']; ?>"><?php echo $counts['Visited']; ?></div>
                <div class="small text-muted">Seen by doctor</div>
            </div>
        </div>
        <div class="col-12 col-md-4 col-lg">
            <div class="stat-card stat-cancelled">
                <div class="stat-number" data-count="<?php echo $counts['Cancelled']; ?>"><?php echo $counts['Cancelled']; ?></div>
                <div class="small text-muted">Cancelled</div>
            </div>
        </div>
    </div>

    <!-- Appointments by department bar chart (plain divs, width calculated in PHP) -->
    <div class="surface-card mb-4">
        <h2 class="h5 mb-3">Appointments by department</h2>
        <?php foreach ($dept_bars as $bar): ?>
            <?php
            $bar_total = (int)$bar['total'];
            $percent = ($max_dept_count > 0) ? round(($bar_total / $max_dept_count) * 100) : 0;
            ?>
            <div class="dept-bar-row">
                <div class="dept-bar-label"><?php echo htmlspecialchars($bar['name']); ?></div>
                <div class="dept-bar-track">
                    <div class="dept-bar-fill" style="width: <?php echo $percent; ?>%;"
                         data-width="<?php echo $percent; ?>%"></div>
                </div>
                <strong class="small" style="min-width: 24px; text-align: right;"><?php echo $bar_total; ?></strong>
            </div>
        <?php endforeach; ?>
    </div>

    <!-- Today's Now serving panels per doctor -->
    <h2 class="h5 mb-3">Now serving today</h2>
    <?php if (empty($serving_list)): ?>
        <div class="surface-card mb-4">
            <p class="mb-0 text-muted">No waiting appointments for today.</p>
        </div>
    <?php else: ?>
        <div class="row g-3 mb-4">
            <?php foreach ($serving_list as $panel): ?>
                <?php
                $current_token = str_pad((string)$panel['current']['token_no'], 2, '0', STR_PAD_LEFT);
                $next_token = $panel['next'] ? str_pad((string)$panel['next']['token_no'], 2, '0', STR_PAD_LEFT) : 'None';
                ?>
                <div class="col-12">
                    <div class="surface-card d-flex flex-wrap align-items-center justify-content-between gap-3 py-3">
                        <div class="d-flex align-items-center gap-3">
                            <div class="heading-font fs-1 fw-bold" style="color: var(--guras); min-width: 58px;">
                                <?php echo htmlspecialchars($current_token); ?>
                            </div>
                            <div>
                                <div class="fw-bold">
                                    Now serving, <?php echo htmlspecialchars($panel['doctor_name']); ?>
                                </div>
                                <div class="small text-muted">
                                    Next is token <?php echo htmlspecialchars($next_token); ?>
                                </div>
                            </div>
                        </div>

                        <form method="post" action="call_next.php" class="m-0">
                            <input type="hidden" name="appointment_id" value="<?php echo (int)$panel['current']['id']; ?>">
                            <input type="hidden" name="return_to" value="admin_menu.php">
                            <button type="submit" class="btn btn-guras btn-sm px-3 py-2">Mark as seen</button>
                        </form>
                    </div>
                </div>
            <?php endforeach; ?>
        </div>
    <?php endif; ?>

    <!-- Latest appointments table -->
    <div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-3">
        <h2 class="h5 mb-0">Latest appointments</h2>
        <div class="d-flex gap-2">
            <a href="view_appointments_edit_delete.php" class="btn btn-pine-outline btn-sm">View all</a>
            <a href="add_appointment.php" class="btn btn-guras btn-sm">Add appointment</a>
        </div>
    </div>

    <div class="surface-card p-0 overflow-hidden">
        <div class="table-responsive">
            <table class="table table-hover align-middle mb-0 table-pine">
                <thead>
                    <tr>
                        <th>#</th>
                        <th>Patient</th>
                        <th>Doctor</th>
                        <th>When</th>
                        <th>Status</th>
                        <th>Actions</th>
                    </tr>
                </thead>
                <tbody>
                    <?php if (empty($latest_appointments)): ?>
                        <tr>
                            <td colspan="6" class="text-center py-4 text-muted">No appointments yet.</td>
                        </tr>
                    <?php else: ?>
                        <?php foreach ($latest_appointments as $appt): ?>
                            <tr>
                                <td><?php echo (int)$appt['id']; ?></td>
                                <td><?php echo htmlspecialchars($appt['patient_name']); ?></td>
                                <td><?php echo htmlspecialchars($appt['doctor_name']); ?></td>
                                <td>
                                    <?php
                                    echo htmlspecialchars(date('j M, H:i', strtotime($appt['appointment_date'] . ' ' . $appt['appointment_time'])));
                                    ?>
                                </td>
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
