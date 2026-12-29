<?php
// Block access if not logged in
require_once 'auth_check.php';

// Use admin navigation bar
$is_admin_page = true;
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Search appointments — SwasthyaCare Admin</title>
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
    <h1 class="mb-3">Search appointments</h1>
    <p class="text-muted mb-4">Find a booking by typing a patient name or phone number.</p>

    <div class="surface-card" style="max-width: 640px;">
        <form method="get" action="search_result.php" class="row g-3 align-items-end">
            <div class="col-sm-8">
                <label for="q" class="form-label">Patient name or phone</label>
                <input type="text" class="form-control" id="q" name="q"
                       placeholder="e.g. Sita or 9847123456" required>
            </div>
            <div class="col-sm-4 d-grid">
                <button type="submit" class="btn btn-guras">Search</button>
            </div>
        </form>
    </div>
</main>

<?php include 'footer.php'; ?>

</body>
</html>
