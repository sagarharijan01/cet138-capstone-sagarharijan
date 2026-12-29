<?php
// Use Nepal timezone so "today" matches the clinic's day
date_default_timezone_set('Asia/Kathmandu');

require_once 'dbconnect.php';

$today = date('Y-m-d');
$phone = trim($_GET['phone'] ?? '');
$booking = null;
$now_serving = null;
$waiting_tokens = [];
$people_ahead = 0;
$not_found = false;
$phone_error = '';

if ($phone !== '') {
    if (!preg_match('/^9[78][0-9]{8}$/', $phone)) {
        $phone_error = 'Enter 10 digits starting with 98 or 97.';
    } else {
        // Find this phone's booking for today (active bookings first)
        $stmt = $pdo->prepare(
            "SELECT a.id, a.doctor_id, a.token_no, a.appointment_time, a.status, d.name AS doctor_name
             FROM appointments a
             JOIN doctors d ON a.doctor_id = d.id
             WHERE a.phone = ? AND a.appointment_date = ? AND a.status IN ('Pending', 'Confirmed')
             ORDER BY a.token_no ASC
             LIMIT 1"
        );
        $stmt->execute([$phone, $today]);
        $booking = $stmt->fetch(PDO::FETCH_ASSOC);

        if (!$booking) {
            $not_found = true;
        } else {
            // Find all active tokens for this doctor today (lowest = Now serving)
            $q_stmt = $pdo->prepare(
                "SELECT token_no
                 FROM appointments
                 WHERE doctor_id = ? AND appointment_date = ? AND status IN ('Pending', 'Confirmed')
                 ORDER BY token_no ASC"
            );
            $q_stmt->execute([(int)$booking['doctor_id'], $today]);
            $active_tokens = $q_stmt->fetchAll(PDO::FETCH_COLUMN);

            if (!empty($active_tokens)) {
                $now_serving = (int)$active_tokens[0];
                foreach ($active_tokens as $t) {
                    $t_num = (int)$t;
                    if ($t_num < (int)$booking['token_no']) {
                        $people_ahead++;
                        if ($t_num > $now_serving) {
                            $waiting_tokens[] = $t_num;
                        }
                    }
                }
            }
        }
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Live queue — SwasthyaCare</title>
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

<main class="queue-page">
    <div class="container">
        <h1 class="mb-2">Live queue</h1>
        <p class="mb-4" style="color: rgba(255, 255, 255, 0.85);">
            Enter the phone number you booked with.
        </p>

        <!-- Phone lookup form -->
        <form method="get" action="queue.php" class="row g-2 align-items-start mb-4" style="max-width: 540px;">
            <div class="col-sm-8">
                <label for="queuePhone" class="form-label visually-hidden">Phone number</label>
                <input type="tel" class="form-control" id="queuePhone" name="phone"
                       value="<?php echo htmlspecialchars($phone); ?>"
                       placeholder="9847123456"
                       maxlength="10" pattern="9[78][0-9]{8}" required>
                <?php if ($phone_error !== ''): ?>
                    <div class="mt-2" style="color: var(--sayapatri); font-size: 0.92rem;">
                        <?php echo htmlspecialchars($phone_error); ?>
                    </div>
                <?php endif; ?>
            </div>
            <div class="col-sm-4 d-grid">
                <button type="submit" class="btn btn-guras">Check my queue</button>
            </div>
        </form>

        <?php if ($not_found): ?>
            <div class="p-4 rounded-3 mt-3" style="background-color: rgba(255, 255, 255, 0.1); max-width: 540px;">
                <p class="mb-0 fw-semibold">No booking for today with this number.</p>
            </div>
        <?php elseif ($booking): ?>
            <?php
            $your_token = (int)$booking['token_no'];
            $display_time = date('g:i A', strtotime($booking['appointment_time']));
            ?>
            <!-- Live queue display updated every 10 seconds by js/script.js -->
            <div id="liveQueueApp"
                 data-doctor-id="<?php echo (int)$booking['doctor_id']; ?>"
                 data-your-token="<?php echo $your_token; ?>">

                <div class="queue-strip" id="queueStrip">
                    <?php if ($now_serving !== null && $now_serving < $your_token): ?>
                        <div class="queue-block-wrap">
                            <div class="queue-block serving" id="nowServingBlock">
                                <?php echo htmlspecialchars(str_pad((string)$now_serving, 2, '0', STR_PAD_LEFT)); ?>
                            </div>
                            <div class="queue-label">Now serving</div>
                        </div>

                        <?php foreach ($waiting_tokens as $wt): ?>
                            <div class="queue-block-wrap">
                                <div class="queue-block waiting">
                                    <?php echo htmlspecialchars(str_pad((string)$wt, 2, '0', STR_PAD_LEFT)); ?>
                                </div>
                                <div class="queue-label">Waiting</div>
                            </div>
                        <?php endforeach; ?>

                        <div class="queue-block-wrap">
                            <div class="queue-block you">
                                <?php echo htmlspecialchars(str_pad((string)$your_token, 2, '0', STR_PAD_LEFT)); ?>
                            </div>
                            <div class="queue-label">You</div>
                        </div>
                    <?php else: ?>
                        <div class="queue-block-wrap">
                            <div class="queue-block serving" id="nowServingBlock">
                                <?php echo htmlspecialchars(str_pad((string)$your_token, 2, '0', STR_PAD_LEFT)); ?>
                            </div>
                            <div class="queue-label">You (Now serving)</div>
                        </div>
                    <?php endif; ?>
                </div>

                <div class="queue-status-text mb-1" id="queueStatusText">
                    <?php if ($people_ahead === 0): ?>
                        It is your turn now!
                    <?php elseif ($people_ahead === 1): ?>
                        1 person is ahead of you
                    <?php else: ?>
                        <?php echo $people_ahead; ?> people are ahead of you
                    <?php endif; ?>
                </div>

                <p class="mb-0" style="color: rgba(255, 255, 255, 0.85);">
                    <?php echo htmlspecialchars($booking['doctor_name']); ?>,
                    your time is <?php echo htmlspecialchars($display_time); ?>.
                    This page updates every 10 seconds.
                </p>
            </div>
        <?php endif; ?>
    </div>
</main>

<?php include 'footer.php'; ?>

</body>
</html>
