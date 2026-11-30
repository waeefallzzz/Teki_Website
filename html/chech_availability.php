<?php
// ============================================================
//  check_availability.php
//  Called via AJAX when the user picks a date + time.
//  Returns JSON: { available: true/false, message: "..." }
// ============================================================

header('Content-Type: application/json');
require_once __DIR__ . '/../config.php';

// Only accept GET requests
if ($_SERVER['REQUEST_METHOD'] !== 'GET') {
    http_response_code(405);
    echo json_encode(['available' => false, 'message' => 'Method not allowed.']);
    exit;
}

// --- Sanitize & validate inputs ---
$date = trim($_GET['date'] ?? '');
$time = trim($_GET['time'] ?? '');

if (empty($date) || empty($time)) {
    echo json_encode(['available' => false, 'message' => 'Date and time are required.']);
    exit;
}

// Validate date format (YYYY-MM-DD)
if (!preg_match('/^\d{4}-\d{2}-\d{2}$/', $date) || !strtotime($date)) {
    echo json_encode(['available' => false, 'message' => 'Invalid date format.']);
    exit;
}

// Date must be at least tomorrow
$today    = new DateTime();
$selected = new DateTime($date);
$today->setTime(0,0,0);
$selected->setTime(0,0,0);
if ($selected <= $today) {
    echo json_encode(['available' => false, 'message' => 'Reservations must be made at least 24 hours in advance.']);
    exit;
}

// Allowed time slots (must match the <select> options in the HTML exactly)
$allowed_times = [
    '8:00 AM','9:00 AM','10:00 AM','11:00 AM','12:00 PM',
    '1:00 PM','2:00 PM','3:00 PM','4:00 PM','5:00 PM',
    '6:00 PM','7:00 PM','8:00 PM','9:00 PM'
];
if (!in_array($time, $allowed_times, true)) {
    echo json_encode(['available' => false, 'message' => 'Invalid time slot.']);
    exit;
}

// --- Query the database ---
// A slot is taken if a booking already exists for that date+time
// with a non-cancelled status.
try {
    $pdo  = getDB();
    $stmt = $pdo->prepare(
        "SELECT COUNT(*) FROM reservations
         WHERE session_date = :date
           AND session_time = :time
           AND payment_status != 'cancelled'"
    );
    $stmt->execute([':date' => $date, ':time' => $time]);
    $count = (int) $stmt->fetchColumn();

    if ($count > 0) {
        echo json_encode(['available' => false, 'message' => 'This slot is already booked. Please choose a different time.']);
    } else {
        echo json_encode(['available' => true,  'message' => 'Slot available — select your duration below.']);
    }
} catch (PDOException $e) {
    // Don't expose DB errors to the client
    http_response_code(500);
    echo json_encode(['available' => false, 'message' => 'Server error. Please try again.']);
}
?>