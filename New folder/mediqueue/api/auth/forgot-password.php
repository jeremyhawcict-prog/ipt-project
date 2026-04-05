<?php
/**
 * MediQueue — Forgot Password API
 * POST JSON: { email }
 * Generates a reset token and stores it, and sends the reset email via PHPMailer.
 * Always returns success to prevent email enumeration.
 */

require_once __DIR__ . '/../../includes/config.php';
require_once __DIR__ . '/../../includes/functions.php';
require_once __DIR__ . '/../../includes/mailer.php';
require_once __DIR__ . '/../../includes/email_templates.php';

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    jsonResponse(false, 'Method not allowed.', null, 405);
}

$input = json_decode(file_get_contents('php://input'), true);
$email = isset($input['email']) ? trim($input['email']) : '';

if (empty($email) || !filter_var($email, FILTER_VALIDATE_EMAIL)) {
    jsonResponse(false, 'Please enter a valid email address.', null, 422);
}

// Check if user exists (silently — we always return success)
$stmt = $pdo->prepare('SELECT id, full_name FROM users WHERE email = :email AND is_active = 1 LIMIT 1');
$stmt->execute([':email' => $email]);
$user = $stmt->fetch();

if ($user) {
    // Generate token
    $rawToken    = generateToken(64);
    $hashedToken = hash('sha256', $rawToken);
    $expiresAt   = date('Y-m-d H:i:s', strtotime('+1 hour'));

    // Invalidate any existing tokens for this email
    $stmt = $pdo->prepare('UPDATE password_resets SET used = 1 WHERE email = :email AND used = 0');
    $stmt->execute([':email' => $email]);

    // Insert new token
    $stmt = $pdo->prepare(
        'INSERT INTO password_resets (email, token, expires_at, used, created_at)
         VALUES (:email, :token, :expires_at, 0, NOW())'
    );
    $stmt->execute([
        ':email'      => $email,
        ':token'      => $hashedToken,
        ':expires_at' => $expiresAt,
    ]);

    // Build reset link
    $resetLink = BASE_URL . 'pages/reset-password.php?token=' . $rawToken;

    // Send reset email via PHPMailer
    try {
        $htmlBody = emailPasswordReset($user['full_name'], $resetLink);
        sendMediQueueEmail($email, $user['full_name'], 'MediQueue — Password Reset', $htmlBody);
    } catch (Exception $e) {
        error_log('[MediQueue] Password reset email failed: ' . $e->getMessage());
    }
}

// Always return success (security best practice — don't reveal if email exists)
jsonResponse(true, 'If that email is registered, you will receive a password reset link shortly.');
?>
