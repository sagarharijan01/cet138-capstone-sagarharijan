<?php
// Work out which page is currently open so we can highlight its nav link
$current_page = basename($_SERVER['PHP_SELF']);

// Admin pages set $is_admin_page = true before including navbar.php
$is_admin = !empty($is_admin_page);
?>
<!-- Shared navigation bar (public and admin versions) -->
<nav class="navbar navbar-expand-lg site-navbar sticky-top">
    <div class="container">
        <?php if ($is_admin): ?>
            <a class="navbar-brand site-brand" href="admin_menu.php">
                SwasthyaCare <span class="brand-tag">Admin</span>
            </a>
        <?php else: ?>
            <a class="navbar-brand site-brand" href="index.php">
                SwasthyaCare <span class="brand-nepali">स्वास्थ्य सेवा</span>
            </a>
        <?php endif; ?>

        <!-- Mobile hamburger button (Bootstrap collapse) -->
        <button class="navbar-toggler site-toggler" type="button" data-bs-toggle="collapse"
                data-bs-target="#mainNav" aria-controls="mainNav"
                aria-expanded="false" aria-label="Toggle navigation">
            <span class="navbar-toggler-icon"></span>
        </button>

        <div class="collapse navbar-collapse" id="mainNav">
            <ul class="navbar-nav ms-auto align-items-lg-center gap-lg-2">
                <?php if ($is_admin): ?>
                    <li class="nav-item">
                        <a class="nav-link <?php echo ($current_page === 'admin_menu.php') ? 'active' : ''; ?>"
                           href="admin_menu.php">Dashboard</a>
                    </li>
                    <li class="nav-item">
                        <a class="nav-link <?php echo ($current_page === 'view_appointments_edit_delete.php' || $current_page === 'add_appointment.php' || $current_page === 'edit_appointment.php') ? 'active' : ''; ?>"
                           href="view_appointments_edit_delete.php">Appointments</a>
                    </li>
                    <li class="nav-item">
                        <a class="nav-link <?php echo ($current_page === 'search_form.php' || $current_page === 'search_result.php') ? 'active' : ''; ?>"
                           href="search_form.php">Search</a>
                    </li>
                    <li class="nav-item">
                        <a class="nav-link nav-logout" href="logout.php">Log out</a>
                    </li>
                <?php else: ?>
                    <li class="nav-item">
                        <a class="nav-link <?php echo ($current_page === 'index.php') ? 'active' : ''; ?>"
                           href="index.php">Home</a>
                    </li>
                    <li class="nav-item">
                        <a class="nav-link <?php echo ($current_page === 'doctors.php') ? 'active' : ''; ?>"
                           href="doctors.php">Find a doctor</a>
                    </li>
                    <li class="nav-item">
                        <a class="nav-link <?php echo ($current_page === 'register_form.php' || $current_page === 'register.php') ? 'active' : ''; ?>"
                           href="register_form.php">Book appointment</a>
                    </li>
                    <li class="nav-item">
                        <a class="nav-link <?php echo ($current_page === 'queue.php') ? 'active' : ''; ?>"
                           href="queue.php">Live queue</a>
                    </li>
                    <li class="nav-item">
                        <a class="nav-link <?php echo ($current_page === 'admin_login.php') ? 'active' : ''; ?>"
                           href="admin_login.php">Admin login</a>
                    </li>
                <?php endif; ?>
            </ul>
        </div>
    </div>
</nav>
