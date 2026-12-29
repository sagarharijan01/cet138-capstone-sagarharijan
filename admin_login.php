<?php
// Start the session to read any login error message
session_start();

// If already logged in, send straight to the dashboard
if (!empty($_SESSION['admin_id'])) {
    header('Location: admin_menu.php');
    exit;
}

// Read and clear any previous login error and username
$error = $_SESSION['login_error'] ?? '';
$old_username = $_SESSION['login_username'] ?? '';
unset($_SESSION['login_error'], $_SESSION['login_username']);
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Admin login — SwasthyaCare</title>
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

<main class="container-fluid flex-grow-1 p-0 d-flex">
    <div class="row g-0 flex-grow-1 w-100">
        <!-- Left half: pine panel with arched Newari window motif -->
        <div class="col-md-6 login-split-left">
            <div class="login-arch" id="loginArch" aria-hidden="true">+</div>
            <h2 class="h3 mb-0">Clinic staff only</h2>
        </div>

        <!-- Right half: login form card -->
        <div class="col-md-6 d-flex align-items-center justify-content-center p-4 p-lg-5 bg-light">
            <div class="surface-card w-100" style="max-width: 400px;">
                <h1 class="h2 mb-3">Admin login</h1>

                <form method="post" action="login.php">
                    <div class="mb-3">
                        <label for="username" class="form-label">Username</label>
                        <input type="text"
                               class="form-control <?php echo ($error !== '') ? 'is-valid' : ''; ?>"
                               id="username" name="username"
                               value="<?php echo htmlspecialchars($old_username); ?>"
                               required autocomplete="username">
                    </div>

                    <div class="mb-3">
                        <label for="password" class="form-label">Password</label>
                        <input type="password"
                               class="form-control <?php echo ($error !== '') ? 'is-invalid' : ''; ?>"
                               id="password" name="password"
                               required autocomplete="current-password">
                        <?php if ($error !== ''): ?>
                            <div class="field-error"><?php echo htmlspecialchars($error); ?></div>
                        <?php endif; ?>
                    </div>

                    <div class="d-grid pt-2">
                        <button type="submit" class="btn btn-guras">Log in</button>
                    </div>
                </form>
            </div>
        </div>
    </div>
</main>

<?php include 'footer.php'; ?>

</body>
</html>
