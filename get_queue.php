<?php
// Return queue token numbers and counts as JSON (never names or phone numbers)
header('Content-Type: application/json; charset=utf-8');

date_default_timezone_set('Asia/Kathmandu');

require_once 'dbconnect.php';

$doctor_id = isset($_GET['doctor_id']) && ctype_digit($_GET['doctor_id']) ? (int)$_GET['doctor_id'] : 0;
$your_token = isset($_GET['token_no']) && ctype_digit($_GET['token_no']) ? (int)$_GET['token_no'] : 0;

if ($doctor_id <= 0 || $your_token <= 0) {
    echo json_encode(['ok' => false]);
    exit;
}

$today = date('Y-m-d');

// Load only token numbers for today's active queue of this doctor
$stmt = $pdo->prepare(
    "SELECT token_no
     FROM appointments
     WHERE doctor_id = ? AND appointment_date = ? AND status IN ('Pending', 'Confirmed')
     ORDER BY token_no ASC"
);
$stmt->execute([$doctor_id, $today]);
$tokens = array_map('intval', $stmt->fetchAll(PDO::FETCH_COLUMN));

$your_still_active = in_array($your_token, $tokens, true);
$now_serving = !empty($tokens) ? $tokens[0] : null;
$waiting_tokens = [];
$people_ahead = 0;

if ($your_still_active && $now_serving !== null) {
    foreach ($tokens as $t) {
        if ($t < $your_token) {
            $people_ahead++;
            if ($t > $now_serving) {
                $waiting_tokens[] = $t;
            }
        }
    }
}

echo json_encode([
    'ok' => true,
    'active' => $your_still_active,
    'now_serving' => $now_serving,
    'your_token' => $your_token,
    'waiting_tokens' => $waiting_tokens,
    'people_ahead' => $people_ahead,
]);
?>
