<?php
/**
 * MediQueue — Unread Notification Count API
 * GET — returns count of unread notifications for the current user
 */

require_once __DIR__ . '/../../includes/config.php';
require_once __DIR__ . '/../../includes/auth.php';
require_once __DIR__ . '/../../includes/functions.php';

if ($_SERVER['REQUEST_METHOD'] !== 'GET') {
    jsonResponse(false, 'Method not allowed.', null, 405);
}

requireLogin();

$userId = $_SESSION['user_id'];

$stmt = $pdo->prepare(
    'SELECT COUNT(*) as unread FROM notifications WHERE user_id = :uid AND is_read = 0'
);
$stmt->execute([':uid' => $userId]);
$row = $stmt->fetch();

jsonResponse(true, 'OK', ['unread' => (int) ($row['unread'] ?? 0)]);
?>
