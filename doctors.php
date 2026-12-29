<?php
// Connect to the database
require_once 'dbconnect.php';

// Helper function to get initials from a doctor's name (e.g. "Dr. Anisha Sharma" -> "AS")
function get_initials($full_name) {
    $clean = preg_replace('/^Dr\.\s*/i', '', trim($full_name));
    $parts = preg_split('/\s+/', $clean);
    $initials = '';
    foreach ($parts as $part) {
        if ($part !== '') {
            $initials .= strtoupper(substr($part, 0, 1));
        }
    }
    return substr($initials, 0, 2);
}

// Read search text and department filter from the URL query string
$search = trim($_GET['q'] ?? '');
$department_id = isset($_GET['department']) && ctype_digit($_GET['department']) ? (int)$_GET['department'] : 0;

// Load all departments for the filter dropdown
$dept_stmt = $pdo->query('SELECT id, name FROM departments ORDER BY name ASC');
$departments = $dept_stmt->fetchAll(PDO::FETCH_ASSOC);

// Build the SQL query with prepared statement placeholders
$sql = 'SELECT d.id, d.name, d.fee, d.available_days, d.department_id, dept.name AS department_name
        FROM doctors d
        JOIN departments dept ON d.department_id = dept.id
        WHERE 1=1';
$params = [];

if ($search !== '') {
    $sql .= ' AND d.name LIKE ?';
    $params[] = '%' . $search . '%';
}

if ($department_id > 0) {
    $sql .= ' AND d.department_id = ?';
    $params[] = $department_id;
}

$sql .= ' ORDER BY d.name ASC';

// Run the prepared statement safely
$stmt = $pdo->prepare($sql);
$stmt->execute($params);
$doctors = $stmt->fetchAll(PDO::FETCH_ASSOC);
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Find a doctor — SwasthyaCare</title>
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
    <h1 class="mb-4">Find a doctor</h1>

    <!-- Search and department filter form (uses GET so links can be bookmarked/shared) -->
    <form method="get" action="doctors.php" class="row g-3 align-items-end mb-4">
        <div class="col-md-5">
            <label for="q" class="form-label visually-hidden">Search by doctor name</label>
            <input type="text" class="form-control" id="q" name="q"
                   placeholder="Search by doctor name"
                   value="<?php echo htmlspecialchars($search); ?>">
        </div>
        <div class="col-md-4">
            <label for="department" class="form-label visually-hidden">Department</label>
            <select class="form-select" id="department" name="department">
                <option value="">All departments</option>
                <?php foreach ($departments as $dept): ?>
                    <option value="<?php echo (int)$dept['id']; ?>"
                        <?php echo ($department_id === (int)$dept['id']) ? 'selected' : ''; ?>>
                        <?php echo htmlspecialchars($dept['name']); ?>
                    </option>
                <?php endforeach; ?>
            </select>
        </div>
        <div class="col-md-3 d-grid d-md-flex">
            <button type="submit" class="btn btn-guras px-4">Search</button>
        </div>
    </form>

    <?php if (empty($doctors)): ?>
        <!-- Friendly message when no doctors match the search -->
        <div class="surface-card text-center py-4">
            <p class="mb-0 fw-semibold">
                No doctor found. Try another name or choose All departments.
            </p>
        </div>
    <?php else: ?>
        <!-- Doctor cards (2 columns on desktop, 1 column on phone) -->
        <div class="row g-4">
            <?php foreach ($doctors as $doctor): ?>
                <div class="col-md-6">
                    <div class="surface-card doctor-card d-flex align-items-center gap-3 h-100">
                        <!-- Arched window motif with doctor initials -->
                        <div class="doctor-arch" aria-hidden="true">
                            <?php echo htmlspecialchars(get_initials($doctor['name'])); ?>
                        </div>

                        <div class="flex-grow-1">
                            <h2 class="h5 mb-1"><?php echo htmlspecialchars($doctor['name']); ?></h2>
                            <p class="mb-1 text-muted"><?php echo htmlspecialchars($doctor['department_name']); ?></p>
                            <p class="mb-0 small">
                                <?php echo htmlspecialchars($doctor['available_days']); ?>.
                                Fee Rs. <?php echo (int)$doctor['fee']; ?>
                            </p>
                        </div>

                        <div class="flex-shrink-0 doctor-book-wrap">
                            <a href="register_form.php?department_id=<?php echo (int)$doctor['department_id']; ?>&amp;doctor_id=<?php echo (int)$doctor['id']; ?>"
                               class="btn btn-guras btn-sm px-3 py-2">
                                Book
                            </a>
                        </div>
                    </div>
                </div>
            <?php endforeach; ?>
        </div>
    <?php endif; ?>
</main>

<?php include 'footer.php'; ?>

</body>
</html>
