<?php
/**
 * MediQueue — Mark Notifications as Read API
 * POST JSON: { notification_id: int } or { all: true }
 */

require_once __DIR__ . '/../../includes/config.php';
require_once __DIR__ . '/../../includes/auth.php';
require_once __DIR__ . '/../../includes/functions.php';

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    jsonResponse(false, 'Method not allowed.', null, 405);
}

requireLogin();

$userId = $_SESSION['user_id'];
$input = json_decode(file_get_contents('php://input'), true);

if (!empty($input['all'])) {
    $stmt = $pdo->prepare('UPDATE notifications SET is_read = 1 WHERE user_id = :uid AND is_read = 0');
    $stmt->execute([':uid' => $userId]);
    jsonResponse(true, 'All notifications marked as read.');
} elseif (!empty($input['notification_id'])) {
    $notifId = (int) $input['notification_id'];
    $stmt = $pdo->prepare('UPDATE notifications SET is_read = 1 WHERE id = :id AND user_id = :uid');
    $stmt->execute([':id' => $notifId, ':uid' => $userId]);
    jsonResponse(true, 'Notification marked as read.');
} else {
    jsonResponse(false, 'notification_id or all=true is required.', null, 422);
}
?>
