<?php
// ============================================================
//  process_reservation.php
//  Handles the final CONFIRM RESERVATION button (Step 3).
//  Receives JSON via fetch(), saves to DB, returns booking ref.
// ============================================================

header('Content-Type: application/json');
require_once __DIR__ . '/../config.php';
// Only accept POST
if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    http_response_code(405);
    echo json_encode(['success' => false, 'message' => 'Method not allowed.']);
    exit;
}

// --- Read JSON body ---
$raw  = file_get_contents('php://input');
$data = json_decode($raw, true);

if (!is_array($data)) {
    http_response_code(400);
    echo json_encode(['success' => false, 'message' => 'Invalid request body.']);
    exit;
}

// ── Helper: trim + strip tags from a string field ──
function clean(mixed $val): string {
    return htmlspecialchars(strip_tags(trim((string)($val ?? ''))), ENT_QUOTES, 'UTF-8');
}

// ── Extract & sanitize each field (must match HTML IDs exactly) ──
$session_date = clean($data['sesDate']   ?? '');
$session_time = clean($data['sesTime']   ?? '');
$duration     = clean($data['duration']  ?? '');
$first_name   = clean($data['firstName'] ?? '');
$last_name    = clean($data['lastName']  ?? '');
$email        = filter_var(trim($data['email'] ?? ''), FILTER_SANITIZE_EMAIL);
$phone        = clean($data['phone']     ?? '');
$band_name    = clean($data['bandName']  ?? '');
$notes        = clean($data['notes']     ?? '');
$terms        = !empty($data['termsCheck']); // boolean

// ── Server-side validation ──
$errors = [];

// Date
if (empty($session_date)) {
    $errors[] = 'Session date is required.';
} elseif (!preg_match('/^\d{4}-\d{2}-\d{2}$/', $session_date)) {
    $errors[] = 'Invalid date format.';
} else {
    $today    = new DateTime();
    $selected = new DateTime($session_date);
    $today->setTime(0,0,0);
    $selected->setTime(0,0,0);
    if ($selected <= $today) {
        $errors[] = 'Reservations must be made at least 24 hours in advance.';
    }
}

// Time
$allowed_times = [
    '8:00 AM','9:00 AM','10:00 AM','11:00 AM','12:00 PM',
    '1:00 PM','2:00 PM','3:00 PM','4:00 PM','5:00 PM',
    '6:00 PM','7:00 PM','8:00 PM','9:00 PM'
];
if (empty($session_time) || !in_array($session_time, $allowed_times, true)) {
    $errors[] = 'A valid start time is required.';
}

// Duration
$allowed_durations = ['1 Hour','2 Hours','3 Hours','4 Hours','Half Day'];
if (empty($duration) || !in_array($duration, $allowed_durations, true)) {
    $errors[] = 'A valid duration is required.';
}

// Names
if (empty($first_name)) $errors[] = 'First name is required.';
if (empty($last_name))  $errors[] = 'Last name is required.';

// Email
if (empty($email) || !filter_var($email, FILTER_VALIDATE_EMAIL)) {
    $errors[] = 'A valid email address is required.';
}

// Phone (basic: not empty, only digits/spaces/+/-)
if (empty($phone)) {
    $errors[] = 'Phone number is required.';
} elseif (!preg_match('/^[\d\s\+\-\(\)]{7,20}$/', $phone)) {
    $errors[] = 'Enter a valid phone number.';
}

// Band name
if (empty($band_name)) $errors[] = 'Band / Artist name is required.';

// Terms
if (!$terms) $errors[] = 'You must agree to the studio policies.';

// Return errors if any
if (!empty($errors)) {
    http_response_code(422);
    echo json_encode(['success' => false, 'errors' => $errors]);
    exit;
}

// ── Check slot is still available (race-condition guard) ──
try {
    $pdo = getDB();

    $check = $pdo->prepare(
        "SELECT COUNT(*) FROM reservations
         WHERE session_date = :date
           AND session_time = :time
           AND payment_status != 'cancelled'"
    );
    $check->execute([':date' => $session_date, ':time' => $session_time]);

    if ((int)$check->fetchColumn() > 0) {
        http_response_code(409); // Conflict
        echo json_encode(['success' => false, 'message' => 'Sorry, this slot was just booked. Please choose another time.']);
        exit;
    }

    // ── Generate a unique booking reference ──
    // Format: TM-XXXX  (4-digit random, retry if collision)
    do {
        $booking_ref = 'TM-' . str_pad(random_int(1000, 9999), 4, '0', STR_PAD_LEFT);
        $refCheck = $pdo->prepare("SELECT COUNT(*) FROM reservations WHERE booking_ref = :ref");
        $refCheck->execute([':ref' => $booking_ref]);
    } while ((int)$refCheck->fetchColumn() > 0);

    // ── Insert the reservation ──
    $stmt = $pdo->prepare(
        "INSERT INTO reservations
            (booking_ref, session_date, session_time, duration,
             first_name, last_name, email, phone, band_name, notes, terms_agreed)
         VALUES
            (:booking_ref, :session_date, :session_time, :duration,
             :first_name, :last_name, :email, :phone, :band_name, :notes, :terms)"
    );

    $stmt->execute([
        ':booking_ref'   => $booking_ref,
        ':session_date'  => $session_date,
        ':session_time'  => $session_time,
        ':duration'      => $duration,
        ':first_name'    => $first_name,
        ':last_name'     => $last_name,
        ':email'         => $email,
        ':phone'         => $phone,
        ':band_name'     => $band_name,
        ':notes'         => $notes,
        ':terms'         => 1,
    ]);

    $reservation_id = $pdo->lastInsertId();

    // ── Return success with the booking reference ──
    echo json_encode([
        'success'     => true,
        'booking_ref' => $booking_ref,
        'id'          => $reservation_id,
        'message'     => 'Reservation confirmed!',
    ]);

} catch (PDOException $e) {
    http_response_code(500);
    echo json_encode(['success' => false, 'message' => 'A server error occurred. Please try again.']);
}
?>