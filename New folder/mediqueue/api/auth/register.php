<?php
/**
 * MediQueue — Register API
 * POST JSON: { full_name, email, phone, password, confirm_password }
 */

require_once __DIR__ . '/../../includes/config.php';
require_once __DIR__ . '/../../includes/auth.php';
require_once __DIR__ . '/../../includes/functions.php';
require_once __DIR__ . '/../../includes/rate_limiter.php';
require_once __DIR__ . '/../../includes/mailer.php';
require_once __DIR__ . '/../../includes/email_templates.php';

// Only accept POST
if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    jsonResponse(false, 'Method not allowed.', null, 405);
}

// Rate limiting: max 5 registration attempts per 3600 seconds (1 hour)
checkRateLimit('register', 5, 3600);

// Read JSON body
$input = json_decode(file_get_contents('php://input'), true);
if (!$input) {
    jsonResponse(false, 'Invalid request body.', null, 400);
}

$errors = [];

// --- Validation ---
$full_name        = isset($input['full_name']) ? sanitize($input['full_name']) : '';
$email            = isset($input['email']) ? trim($input['email']) : '';
$phone            = isset($input['phone']) ? sanitize($input['phone']) : '';
$password         = isset($input['password']) ? $input['password'] : '';
$confirm_password = isset($input['confirm_password']) ? $input['confirm_password'] : '';

if (empty($full_name)) {
    $errors['full_name'] = 'Full name is required.';
}
if (empty($email) || !filter_var($email, FILTER_VALIDATE_EMAIL)) {
    $errors['email'] = 'A valid email address is required.';
}
if (empty($phone)) {
    $errors['phone'] = 'Phone number is required.';
}
if (strlen($password) < 8) {
    $errors['password'] = 'Password must be at least 8 characters.';
}
if ($password !== $confirm_password) {
    $errors['confirm_password'] = 'Passwords do not match.';
}

// Check if email already exists
if (empty($errors['email'])) {
    $stmt = $pdo->prepare('SELECT id FROM users WHERE email = :email LIMIT 1');
    $stmt->execute([':email' => $email]);
    if ($stmt->fetch()) {
        $errors['email'] = 'This email is already registered.';
    }
}

if (!empty($errors)) {
    jsonResponse(false, 'Please fix the errors below.', ['errors' => $errors], 422);
}

// --- Create user ---
try {
    $hash = hashPassword($password);
    $verificationToken = generateToken(64);

    $stmt = $pdo->prepare(
        'INSERT INTO users (full_name, email, password_hash, phone, role, is_active, email_verification_token, created_at)
         VALUES (:full_name, :email, :password_hash, :phone, :role, 1, :token, NOW())'
    );
    $stmt->execute([
        ':full_name'     => $full_name,
        ':email'         => $email,
        ':password_hash' => $hash,
        ':phone'         => $phone,
        ':role'          => 'patient',
        ':token'         => $verificationToken,
    ]);

    $userId = $pdo->lastInsertId();

    // Send verification email (non-blocking)
    try {
        $verifyUrl = rtrim(BASE_URL, '/') . '/pages/verify-email.php?token=' . urlencode($verificationToken);
        $htmlBody = emailVerification($full_name, $verifyUrl);
        sendMediQueueEmail($email, $full_name, 'Verify Your Email — MediQueue', $htmlBody);
    } catch (Exception $mailErr) {
        error_log('[MediQueue] Verification email failed: ' . $mailErr->getMessage());
    }

    // Auto-login
    $user = [
        'id'        => $userId,
        'full_name' => $full_name,
        'email'     => $email,
        'role'      => 'patient',
    ];
    loginUser($user);

    logAudit($pdo, 'register', 'user', (int)$userId, 'New patient registered: ' . $email);

    jsonResponse(true, 'Registration successful! Redirecting…', [
        'redirect' => BASE_URL . 'pages/patient/dashboard.php',
        'role'     => 'patient',
    ]);

} catch (PDOException $e) {
    jsonResponse(false, 'Registration failed. Please try again.', null, 500);
}
?>
