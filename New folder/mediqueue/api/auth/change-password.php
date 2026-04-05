<?php
/**
 * MediQueue — Change Password API
 * POST JSON: { old_password, new_password, confirm_password }
 */

require_once __DIR__ . '/../../includes/config.php';
require_once __DIR__ . '/../../includes/auth.php';
require_once __DIR__ . '/../../includes/functions.php';

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    jsonResponse(false, 'Method not allowed.', null, 405);
}

requireLogin();

$input = json_decode(file_get_contents('php://input'), true);
if (!$input) {
    jsonResponse(false, 'Invalid request body.', null, 400);
}

$oldPass = isset($input['old_password']) ? $input['old_password'] : '';
$newPass = isset($input['new_password']) ? $input['new_password'] : '';
$confirm = isset($input['confirm_password']) ? $input['confirm_password'] : '';

if (empty($oldPass) || empty($newPass) || empty($confirm)) {
    jsonResponse(false, 'All password fields are required.', null, 422);
}

if ($newPass !== $confirm) {
    jsonResponse(false, 'New passwords do not match.', null, 422);
}

if (strlen($newPass) < 8) {
    jsonResponse(false, 'New password must be at least 8 characters long.', null, 422);
}

$userId = $_SESSION['user_id'];

// Verify old password
$stmt = $pdo->prepare('SELECT password_hash FROM users WHERE id = :id LIMIT 1');
$stmt->execute([':id' => $userId]);
$user = $stmt->fetch();

if (!$user || !password_verify($oldPass, $user['password_hash'])) {
    jsonResponse(false, 'Incorrect current password.', null, 401);
}

// Update password
$newHash = password_hash($newPass, PASSWORD_DEFAULT);
$update = $pdo->prepare('UPDATE users SET password_hash = :hash, updated_at = NOW() WHERE id = :id');

if ($update->execute([':hash' => $newHash, ':id' => $userId])) {
    jsonResponse(true, 'Password updated successfully.');
} else {
    jsonResponse(false, 'Failed to update password.', null, 500);
}
?>
