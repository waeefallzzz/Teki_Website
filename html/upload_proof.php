<?php
// ============================================================
//  upload_proof.php
//  Handles the "SUBMIT PAYMENT PROOF" button on the success screen.
//  Receives: booking_ref (POST field) + proof_file (file upload)
//  Returns: JSON { success, message }
// ============================================================

header('Content-Type: application/json');
require_once __DIR__ . '/../config.php';
if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    http_response_code(405);
    echo json_encode(['success' => false, 'message' => 'Method not allowed.']);
    exit;
}

// --- Get & validate booking reference ---
$booking_ref = htmlspecialchars(strip_tags(trim($_POST['booking_ref'] ?? '')), ENT_QUOTES, 'UTF-8');

if (empty($booking_ref) || !preg_match('/^TM-\d{4}$/', $booking_ref)) {
    http_response_code(400);
    echo json_encode(['success' => false, 'message' => 'Invalid booking reference.']);
    exit;
}

// --- Validate uploaded file ---
if (empty($_FILES['proof_file']) || $_FILES['proof_file']['error'] !== UPLOAD_ERR_OK) {
    $upload_errors = [
        UPLOAD_ERR_INI_SIZE   => 'File exceeds server upload limit.',
        UPLOAD_ERR_FORM_SIZE  => 'File exceeds form upload limit.',
        UPLOAD_ERR_PARTIAL    => 'File was only partially uploaded.',
        UPLOAD_ERR_NO_FILE    => 'No file was uploaded.',
        UPLOAD_ERR_NO_TMP_DIR => 'Missing temporary folder.',
        UPLOAD_ERR_CANT_WRITE => 'Failed to write file to disk.',
        UPLOAD_ERR_EXTENSION  => 'Upload blocked by server extension.',
    ];
    $err_code = $_FILES['proof_file']['error'] ?? UPLOAD_ERR_NO_FILE;
    $err_msg  = $upload_errors[$err_code] ?? 'Unknown upload error.';
    http_response_code(400);
    echo json_encode(['success' => false, 'message' => $err_msg]);
    exit;
}

$file     = $_FILES['proof_file'];
$tmp_path = $file['tmp_name'];
$filesize = $file['size'];

// Check file size (max 5 MB)
if ($filesize > MAX_FILE_SIZE) {
    echo json_encode(['success' => false, 'message' => 'File is too large. Maximum size is 5 MB.']);
    exit;
}

// Verify MIME type using finfo (not just extension — more secure)
$finfo     = new finfo(FILEINFO_MIME_TYPE);
$mime_type = $finfo->file($tmp_path);

if (!in_array($mime_type, ALLOWED_TYPES, true)) {
    echo json_encode(['success' => false, 'message' => 'Invalid file type. Please upload a JPG, PNG, GIF, or WebP image.']);
    exit;
}

// Map MIME to safe extension
$ext_map = [
    'image/jpeg' => 'jpg',
    'image/png'  => 'png',
    'image/gif'  => 'gif',
    'image/webp' => 'webp',
];
$ext = $ext_map[$mime_type];

// Build a safe, unique filename: TM-1234_<timestamp>_<random>.<ext>
$safe_ref  = preg_replace('/[^A-Z0-9\-]/', '', strtoupper($booking_ref));
$filename  = $safe_ref . '_' . time() . '_' . bin2hex(random_bytes(4)) . '.' . $ext;
$dest_path = UPLOAD_DIR . $filename;

// Ensure upload directory exists and is writable
if (!is_dir(UPLOAD_DIR)) {
    mkdir(UPLOAD_DIR, 0755, true);
}

if (!is_writable(UPLOAD_DIR)) {
    http_response_code(500);
    echo json_encode(['success' => false, 'message' => 'Upload directory is not writable. Contact the administrator.']);
    exit;
}

// Move the temp file to permanent location
if (!move_uploaded_file($tmp_path, $dest_path)) {
    http_response_code(500);
    echo json_encode(['success' => false, 'message' => 'Failed to save the file. Please try again.']);
    exit;
}

// --- Update the reservation in the database ---
try {
    $pdo  = getDB();

    // Check the booking ref actually exists
    $find = $pdo->prepare("SELECT id FROM reservations WHERE booking_ref = :ref LIMIT 1");
    $find->execute([':ref' => $booking_ref]);
    $row  = $find->fetch();

    if (!$row) {
        // Remove the just-uploaded file since the booking doesn't exist
        @unlink($dest_path);
        http_response_code(404);
        echo json_encode(['success' => false, 'message' => 'Booking reference not found.']);
        exit;
    }

    // Update payment status and store the filename
    $update = $pdo->prepare(
        "UPDATE reservations
         SET proof_filename = :filename,
             payment_status = 'proof_uploaded'
         WHERE booking_ref = :ref"
    );
    $update->execute([':filename' => $filename, ':ref' => $booking_ref]);

    echo json_encode([
        'success' => true,
        'message' => 'Payment proof uploaded successfully! We will confirm your booking within 24 hours.',
    ]);

} catch (PDOException $e) {
    // Remove the file if DB update failed
    @unlink($dest_path);
    http_response_code(500);
    echo json_encode(['success' => false, 'message' => 'A server error occurred. Please try again.']);
}
?>