<?php
/**
 * MediQueue — Reset Password API
 * POST JSON: { token, password, confirm_password }
 */

require_once __DIR__ . '/../../includes/config.php';
require_once __DIR__ . '/../../includes/functions.php';

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    jsonResponse(false, 'Method not allowed.', null, 405);
}

$input = json_decode(file_get_contents('php://input'), true);
if (!$input) {
    jsonResponse(false, 'Invalid request body.', null, 400);
}

$token            = isset($input['token']) ? trim($input['token']) : '';
$password         = isset($input['password']) ? $input['password'] : '';
$confirm_password = isset($input['confirm_password']) ? $input['confirm_password'] : '';

// Validate
if (empty($token)) {
    jsonResponse(false, 'Reset token is missing.', null, 400);
}
if (strlen($password) < 8) {
    jsonResponse(false, 'Password must be at least 8 characters.', null, 422);
}
if ($password !== $confirm_password) {
    jsonResponse(false, 'Passwords do not match.', null, 422);
}

// Hash the raw token to match against stored hashed token
$hashedToken = hash('sha256', $token);

// Find valid, unexpired, unused token
$stmt = $pdo->prepare(
    'SELECT * FROM password_resets
     WHERE token = :token AND used = 0 AND expires_at > NOW()
     ORDER BY created_at DESC LIMIT 1'
);
$stmt->execute([':token' => $hashedToken]);
$resetRecord = $stmt->fetch();

if (!$resetRecord) {
    jsonResponse(false, 'This reset link is invalid or has expired. Please request a new one.', null, 400);
}

// Update user password
$newHash = hashPassword($password);
$stmt = $pdo->prepare('UPDATE users SET password_hash = :hash, updated_at = NOW() WHERE email = :email');
$stmt->execute([
    ':hash'  => $newHash,
    ':email' => $resetRecord['email'],
]);

// Mark token as used
$stmt = $pdo->prepare('UPDATE password_resets SET used = 1 WHERE id = :id');
$stmt->execute([':id' => $resetRecord['id']]);

jsonResponse(true, 'Your password has been reset successfully. Redirecting to login…');
?>
