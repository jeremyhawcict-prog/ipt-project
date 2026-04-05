<?php
/**
 * MediQueue — Toggle User Status API
 * POST JSON: { user_id }
 */

require_once __DIR__ . '/../../includes/config.php';
require_once __DIR__ . '/../../includes/auth.php';
require_once __DIR__ . '/../../includes/functions.php';

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    jsonResponse(false, 'Method not allowed.', null, 405);
}

requireLogin();
requireRole(['admin']); // Staff cannot deactivate users, only admins

$input = json_decode(file_get_contents('php://input'), true);
if (!$input) {
    jsonResponse(false, 'Invalid request body.', null, 400);
}

$userId = isset($input['user_id']) ? (int) $input['user_id'] : 0;

if ($userId <= 0) {
    jsonResponse(false, 'Valid user_id is required.', null, 422);
}

if ($userId === $_SESSION['user_id']) {
    jsonResponse(false, 'You cannot deactivate your own account.', null, 403);
}

// Fetch current status
$stmt = $pdo->prepare('SELECT is_active FROM users WHERE id = :id LIMIT 1');
$stmt->execute([':id' => $userId]);
$user = $stmt->fetch();

if (!$user) {
    jsonResponse(false, 'User not found.', null, 404);
}

$newStatus = $user['is_active'] ? 0 : 1;

$update = $pdo->prepare('UPDATE users SET is_active = :status, updated_at = NOW() WHERE id = :id');
if ($update->execute([':status' => $newStatus, ':id' => $userId])) {
    $str = $newStatus ? 'activated' : 'deactivated';
    jsonResponse(true, "User successfully $str.");
} else {
    jsonResponse(false, 'Failed to toggle user status.', null, 500);
}
?>
