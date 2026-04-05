<?php
/**
 * MediQueue — Reusable Utility Functions
 * General-purpose helpers used across the application.
 */

require_once __DIR__ . '/config.php';

/**
 * Sanitize user input by stripping tags, trimming whitespace,
 * and converting special characters to HTML entities.
 *
 * @param string $input Raw input string.
 * @return string Sanitized string.
 */
function sanitize(string $input): string
{
    return htmlspecialchars(trim(strip_tags($input)), ENT_QUOTES, 'UTF-8');
}

/**
 * Send a standardized JSON response and exit.
 *
 * @param bool        $success Whether the operation succeeded.
 * @param string      $message Human-readable message.
 * @param mixed|null  $data    Optional payload data.
 * @param int         $code    HTTP status code (default 200).
 */
function jsonResponse(bool $success, string $message, $data = null, int $code = 200): void
{
    http_response_code($code);
    header('Content-Type: application/json; charset=utf-8');

    $response = [
        'success' => $success,
        'message' => $message,
    ];

    if ($data !== null) {
        $response['data'] = $data;
    }

    echo json_encode($response, JSON_UNESCAPED_UNICODE);
    exit;
}

/**
 * Hash a plaintext password using PHP's default algorithm (bcrypt).
 *
 * @param string $password Plaintext password.
 * @return string Hashed password string.
 */
function hashPassword(string $password): string
{
    return password_hash($password, PASSWORD_DEFAULT);
}

/**
 * Verify a plaintext password against a stored hash.
 *
 * @param string $password Plaintext password.
 * @param string $hash     Stored password hash.
 * @return bool
 */
function verifyPassword(string $password, string $hash): bool
{
    return password_verify($password, $hash);
}

/**
 * Generate a cryptographically secure random token.
 *
 * @param int $length Desired token length in hex characters (must be even). Default 64.
 * @return string Hex-encoded random token.
 */
function generateToken(int $length = 64): string
{
    return bin2hex(random_bytes((int) ($length / 2)));
}

/**
 * Upload a photo file after validating type and size.
 *
 * Accepted types: JPEG, PNG, GIF, WebP.
 * Maximum size: 2 MB.
 * Files are renamed with a timestamp prefix to avoid collisions.
 *
 * @param array  $file      The $_FILES['input_name'] array.
 * @param string $targetDir Absolute path to the destination directory.
 * @return string|false     The new filename on success, or false on failure.
 */
function uploadPhoto(array $file, string $targetDir)
{
    // Allowed MIME types
    $allowedTypes = [
        'image/jpeg',
        'image/png',
        'image/gif',
        'image/webp',
    ];

    // Maximum file size: 2 MB
    $maxSize = 2 * 1024 * 1024;

    // Validate upload error
    if (!isset($file['tmp_name']) || $file['error'] !== UPLOAD_ERR_OK) {
        return false;
    }

    // Validate MIME type using finfo (more reliable than $_FILES['type'])
    $finfo    = new finfo(FILEINFO_MIME_TYPE);
    $mimeType = $finfo->file($file['tmp_name']);

    if (!in_array($mimeType, $allowedTypes, true)) {
        return false;
    }

    // Validate file size
    if ($file['size'] > $maxSize) {
        return false;
    }

    // Build a unique, timestamped filename
    $extension = match ($mimeType) {
        'image/jpeg' => 'jpg',
        'image/png'  => 'png',
        'image/gif'  => 'gif',
        'image/webp' => 'webp',
        default      => 'jpg',
    };
    $newFilename = time() . '_' . bin2hex(random_bytes(8)) . '.' . $extension;

    // Ensure the target directory exists
    if (!is_dir($targetDir)) {
        mkdir($targetDir, 0755, true);
    }

    // Move the uploaded file
    $destination = rtrim($targetDir, '/\\') . '/' . $newFilename;

    if (move_uploaded_file($file['tmp_name'], $destination)) {
        return $newFilename;
    }

    return false;
}

/**
 * Format a date string into a human-readable format.
 * Example: "2026-03-27" → "March 27, 2026"
 *
 * @param string $date Date string parseable by strtotime().
 * @return string Formatted date.
 */
function formatDate(string $date): string
{
    return date('F j, Y', strtotime($date));
}

/**
 * Format a time string into a human-readable 12-hour format.
 * Example: "14:30:00" → "2:30 PM"
 *
 * @param string $time Time string parseable by strtotime().
 * @return string Formatted time.
 */
function formatTime(string $time): string
{
    return date('g:i A', strtotime($time));
}

/**
 * Get the CSS badge class for an appointment status.
 *
 * @param string $status Appointment status value.
 * @return string Corresponding CSS class name.
 */
function getStatusBadgeClass(string $status): string
{
    $classes = [
        'pending'     => 'badge-warning',
        'confirmed'   => 'badge-success',
        'completed'   => 'badge-primary',
        'cancelled'   => 'badge-danger',
        'rescheduled' => 'badge-info',
        'no_show'     => 'badge-dark',
    ];

    return $classes[$status] ?? 'badge-secondary';
}

/**
 * Calculate pagination metadata.
 *
 * @param int $total       Total number of items.
 * @param int $perPage     Items per page.
 * @param int $currentPage Current page number (1-indexed).
 * @return array Associative array with total_pages, offset, has_prev, has_next.
 */
function paginate(int $total, int $perPage, int $currentPage): array
{
    $totalPages  = (int) ceil($total / max($perPage, 1));
    $currentPage = max(1, min($currentPage, $totalPages));
    $offset      = ($currentPage - 1) * $perPage;

    return [
        'total_records'=> $total,
        'total_pages'  => $totalPages,
        'current_page' => $currentPage,
        'offset'       => $offset,
        'per_page'     => $perPage,
        'has_prev'     => $currentPage > 1,
        'has_next'     => $currentPage < $totalPages,
    ];
}

/**
 * Log a notification entry into the notifications table.
 *
 * @param PDO      $pdo           PDO database connection.
 * @param int      $userId        Target user ID.
 * @param int|null $appointmentId Related appointment ID (nullable).
 * @param string   $type          Notification type: 'email', 'sms', or 'system'.
 * @param string   $subject       Notification subject line.
 * @param string   $message       Notification body text.
 * @param string   $status        Delivery status: 'sent', 'failed', or 'pending'.
 * @return bool True on success, false on failure.
 */
function logNotification(
    PDO $pdo,
    int $userId,
    ?int $appointmentId,
    string $type,
    string $subject,
    string $message,
    string $status = 'pending'
): bool {
    $sql = 'INSERT INTO notifications (user_id, appointment_id, type, subject, message, status, sent_at)
            VALUES (:user_id, :appointment_id, :type, :subject, :message, :status, :sent_at)';

    $stmt = $pdo->prepare($sql);

    return $stmt->execute([
        ':user_id'        => $userId,
        ':appointment_id' => $appointmentId,
        ':type'           => $type,
        ':subject'        => $subject,
        ':message'        => $message,
        ':status'         => $status,
        ':sent_at'        => ($status === 'sent') ? date('Y-m-d H:i:s') : null,
    ]);
}

/**
 * Log an audit trail entry.
 *
 * @param PDO         $pdo        PDO database connection.
 * @param string      $action     Short action label e.g. 'login', 'appointment.create'.
 * @param string|null $entityType Entity type e.g. 'appointment', 'user'.
 * @param int|null    $entityId   Related entity ID.
 * @param string|null $details    Optional description of what happened.
 * @return bool
 */
function logAudit(
    PDO $pdo,
    string $action,
    ?string $entityType = null,
    ?int $entityId = null,
    ?string $details = null
): bool {
    $userId = $_SESSION['user_id'] ?? null;
    $ip = $_SERVER['REMOTE_ADDR'] ?? null;

    $sql = 'INSERT INTO audit_logs (user_id, action, entity_type, entity_id, details, ip_address, created_at)
            VALUES (:uid, :action, :etype, :eid, :details, :ip, NOW())';

    $stmt = $pdo->prepare($sql);
    return $stmt->execute([
        ':uid'     => $userId,
        ':action'  => $action,
        ':etype'   => $entityType,
        ':eid'     => $entityId,
        ':details' => $details,
        ':ip'      => $ip,
    ]);
}

/**
 * Generate a CSRF token inside the session if none exists and return it.
 */
function getCsrfToken(): string {
    if (session_status() === PHP_SESSION_NONE) {
        session_start();
    }
    if (empty($_SESSION['csrf_token'])) {
        try {
            $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
        } catch (Exception $e) {
            $_SESSION['csrf_token'] = md5(uniqid((string)mt_rand(), true));
        }
    }
    return $_SESSION['csrf_token'];
}

/**
 * Validate an incoming CSRF token strictly against the session-stored key.
 */
function validateCsrfToken(string $token): bool {
    if (session_status() === PHP_SESSION_NONE) {
        session_start();
    }
    if (empty($_SESSION['csrf_token']) || empty($token)) {
        return false;
    }
    return hash_equals($_SESSION['csrf_token'], $token);
}

/**
 * Validate that an associative array contains non-empty strings for specific fields.
 * Returns an array of missing field names if any.
 */
function validateRequired(array $fields, array $data): array {
    $missing = [];
    foreach ($fields as $field) {
        if (!isset($data[$field]) || trim((string)$data[$field]) === '') {
            $missing[] = $field;
        }
    }
    return $missing;
}

/**
 * Validate an email address format accurately.
 */
function validateEmail(string $email): bool {
    return filter_var($email, FILTER_VALIDATE_EMAIL) !== false;
}

/**
 * Validate password requirements cleanly (min 8 chars).
 */
function validatePasswordStrength(string $password): bool {
    return strlen($password) >= 8;
}

/**
 * Validate a string evaluates securely to an integer higher than a minimum floor.
 */
function validateInt($value, int $min = 0): bool {
    $val = filter_var($value, FILTER_VALIDATE_INT);
    if ($val === false) return false;
    return $val >= $min;
}

/**
 * Validates a standard date string strictly checking layout integrity constraints implicitly.
 */
function validateDate(string $date, string $format = 'Y-m-d'): bool {
    $d = DateTime::createFromFormat($format, $date);
    return $d && $d->format($format) === $date;
}

/**
 * Wraps values dynamically through the PDO un-breaking connection binding mapping, protecting direct sql concatenated injection surfaces exclusively.
 */
function escapeForQuery(PDO $pdo, $value): string {
    return $pdo->quote((string)$value);
}
?>
