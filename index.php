<?php
// Connect to the database to load the departments list
require_once 'dbconnect.php';

// Fetch all departments from the database in ID order
$stmt = $pdo->query('SELECT id, name, description FROM departments ORDER BY id ASC');
$departments = $stmt->fetchAll(PDO::FETCH_ASSOC);

// Cycle top border accent colours to match the design
$accents = ['', 'accent-sayapatri', 'accent-guras', 'accent-sayapatri', 'accent-guras', ''];
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>SwasthyaCare — Book a Doctor &amp; Live OPD Queue</title>
    <!-- Google Fonts: Bricolage Grotesque (headings) and Mukta (body & Nepali) -->
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Bricolage+Grotesque:wght@600;700;800&family=Mukta:wght@400;500;600;700&display=swap" rel="stylesheet">
    <!-- Bootstrap 5 CSS (CDN) -->
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <!-- Custom SwasthyaCare styles -->
    <link href="css/style.css" rel="stylesheet">
</head>
<body>

<?php include 'navbar.php'; ?>

<!-- Hero section: greeting, buttons, symptom chips, and sample 3D OPD token slip -->
<section class="hero-section">
    <div class="container">
        <div class="row align-items-center gy-5">
            <div class="col-lg-7">
                <h1 class="hero-title mb-3">
                    नमस्ते. Know your turn before you leave home.
                </h1>
                <p class="hero-subtitle mb-4">
                    Book a doctor in Butwal, get your OPD token, and watch the queue move on your phone.
                </p>

                <!-- Main action buttons -->
                <div class="d-flex flex-wrap gap-3 mb-4">
                    <a href="register_form.php" class="btn btn-guras">Book appointment</a>
                    <a href="queue.php" class="btn btn-sayapatri">Check my queue</a>
                </div>

                <!-- Symptom helper chips (linked to doctors.php with department filter) -->
                <p class="fw-semibold mb-2">Not sure which doctor? Tell us what is wrong.</p>
                <div class="d-flex flex-wrap gap-2 mb-3" id="symptomChips">
                    <a href="doctors.php?department=1" class="symptom-chip" data-symptom="fever">Fever or cough</a>
                    <a href="doctors.php?department=2" class="symptom-chip" data-symptom="child">Child is sick</a>
                    <a href="doctors.php?department=4" class="symptom-chip" data-symptom="skin">Skin rash</a>
                    <a href="doctors.php?department=5" class="symptom-chip" data-symptom="bones">Back or joint pain</a>
                    <a href="doctors.php?department=6" class="symptom-chip" data-symptom="pregnancy">Pregnancy</a>
                    <a href="doctors.php?department=3" class="symptom-chip" data-symptom="heart">Blood pressure</a>
                </div>

                <p class="ambulance-line mb-0">
                    Chest pain or trouble breathing? Call an ambulance on
                    <strong class="ambulance-number">102</strong> now.
                </p>
            </div>

            <!-- Sample stacked OPD token slip -->
            <div class="col-lg-5">
                <div class="token-stage">
                    <div class="token-stack" id="heroTokenStack">
                        <div class="token-back token-back-2" aria-hidden="true"></div>
                        <div class="token-back token-back-1" aria-hidden="true"></div>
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
                                    <span>Doctor</span>
                                    <strong>Dr. Anisha Sharma</strong>
                                </div>
                                <div class="token-row">
                                    <span>Department</span>
                                    <strong>Child health</strong>
                                </div>
                                <div class="token-row">
                                    <span>Date</span>
                                    <strong>Sun, 3 Jan 2027</strong>
                                </div>
                                <div class="token-row">
                                    <span>Time</span>
                                    <strong>1:00 PM</strong>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>
</section>

<!-- Departments section loaded from MySQL -->
<section class="departments-section reveal-section">
    <div class="container">
        <h2 class="mb-1">Where does it hurt?</h2>
        <p class="text-muted mb-4">Pick a department to see its doctors.</p>

        <div class="row g-4">
            <?php foreach ($departments as $index => $dept): ?>
                <?php $accent_class = $accents[$index % count($accents)]; ?>
                <div class="col-md-4 col-sm-6">
                    <a href="doctors.php?department=<?php echo (int)$dept['id']; ?>"
                       class="dept-link <?php echo $accent_class; ?>">
                        <h3><?php echo htmlspecialchars($dept['name']); ?></h3>
                        <p><?php echo htmlspecialchars($dept['description']); ?></p>
                    </a>
                </div>
            <?php endforeach; ?>
        </div>
    </div>
</section>

<!-- 3-step sequence strip -->
<section class="steps-section reveal-section">
    <div class="container">
        <div class="row g-4">
            <div class="col-md-4">
                <div class="step-num">1</div>
                <h3>Choose</h3>
                <p>Select a department and doctor.</p>
            </div>
            <div class="col-md-4">
                <div class="step-num">2</div>
                <h3>Book</h3>
                <p>Fill in your name, phone, date and time.</p>
            </div>
            <div class="col-md-4">
                <div class="step-num">3</div>
                <h3>Visit</h3>
                <p>Show your token at the reception.</p>
            </div>
        </div>
    </div>
</section>

<?php include 'footer.php'; ?>

</body>
</html>
