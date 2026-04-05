<?php
/**
 * MediQueue — Login API
 * POST JSON: { email, password }
 */

require_once __DIR__ . '/../../includes/config.php';
require_once __DIR__ . '/../../includes/auth.php';
require_once __DIR__ . '/../../includes/functions.php';
require_once __DIR__ . '/../../includes/rate_limiter.php';

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    jsonResponse(false, 'Method not allowed.', null, 405);
}

// Rate limiting: max 10 login attempts per 900 seconds (15 minutes)
checkRateLimit('login', 10, 900);

$input = json_decode(file_get_contents('php://input'), true);
if (!$input) {
    jsonResponse(false, 'Invalid request body.', null, 400);
}

$email    = isset($input['email']) ? trim($input['email']) : '';
$password = isset($input['password']) ? $input['password'] : '';

if (empty($email) || empty($password)) {
    jsonResponse(false, 'Email and password are required.', null, 422);
}

// Find user by email
$stmt = $pdo->prepare('SELECT * FROM users WHERE email = :email LIMIT 1');
$stmt->execute([':email' => $email]);
$user = $stmt->fetch();

// Determine if the DB column is named 'password' or 'password_hash'
$storedHash = '';
if ($user) {
    $storedHash = isset($user['password_hash']) ? $user['password_hash'] : (isset($user['password']) ? $user['password'] : '');
}

// Verify password
if (!$user || !verifyPassword($password, $storedHash)) {
    jsonResponse(false, 'Invalid email or password.', null, 401);
}

// Check active status
if ((int) $user['is_active'] !== 1) {
    jsonResponse(false, 'Your account has been deactivated. Please contact support.', null, 403);
}

// Login
loginUser($user);

try {
    logAudit($pdo, 'login', 'user', (int)$user['id'], 'User logged in: ' . $user['email']);
} catch (Throwable $e) {
    error_log('[MediQueue] logAudit failed on login: ' . $e->getMessage());
}

$redirect = getRedirectByRole();

jsonResponse(true, 'Login successful!', [
    'role'     => $user['role'],
    'redirect' => BASE_URL . 'pages/' . $redirect,
]);
?>
