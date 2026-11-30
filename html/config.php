<?php
// ============================================================
//  config.php — Database connection for Teki Monkey Studio
//  Uses PDO with prepared statements (prevents SQL injection)
// ============================================================

define('DB_HOST', 'localhost');
define('DB_USER', 'macinas-rafols');               // your cPanel username
define('DB_PASS', 'WbPMmlLkXksk');       // the password you set for the DB user
define('DB_NAME', 'tekizjcm_tekimonkeyDB'); // exactly as shown in the URL

// Upload settings
define('UPLOAD_DIR', __DIR__ . '/uploads/payment_proofs/');
define('UPLOAD_URL', 'uploads/payment_proofs/');
define('MAX_FILE_SIZE', 5 * 1024 * 1024); // 5 MB
define('ALLOWED_TYPES', ['image/jpeg', 'image/png', 'image/gif', 'image/webp']);

/**
 * Returns a shared PDO connection (singleton pattern).
 * Called by every PHP file that needs the database.
 */
function getDB(): PDO {
    static $pdo = null;

    if ($pdo === null) {
        $dsn = 'mysql:host=' . DB_HOST . ';dbname=' . DB_NAME . ';charset=utf8mb4';

        $options = [
            PDO::ATTR_ERRMODE            => PDO::ERRMODE_EXCEPTION, // Throw exceptions on error
            PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,       // Return arrays
            PDO::ATTR_EMULATE_PREPARES   => false,                  // Use real prepared statements
        ];

        try {
            $pdo = new PDO($dsn, DB_USER, DB_PASS, $options);
        } catch (PDOException $e) {
            // In production, log this instead of exposing details
            http_response_code(500);
            die(json_encode(['success' => false, 'message' => 'Database connection failed. Please try again later.']));
        }
    }

    return $pdo;
}
?>