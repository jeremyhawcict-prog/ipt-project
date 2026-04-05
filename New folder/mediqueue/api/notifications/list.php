<?php
/**
 * MediQueue — List Notifications API
 * GET ?limit=10
 */

require_once __DIR__ . '/../../includes/config.php';
require_once __DIR__ . '/../../includes/auth.php';
require_once __DIR__ . '/../../includes/functions.php';

if ($_SERVER['REQUEST_METHOD'] !== 'GET') {
    jsonResponse(false, 'Method not allowed.', null, 405);
}

requireLogin();

$userId = $_SESSION['user_id'];
$limit  = isset($_GET['limit']) ? max(1, min(50, (int) $_GET['limit'])) : 10;

// Filter by read status if provided
$readFilter = '';
$params = [':uid' => $userId];
if (isset($_GET['unread_only']) && $_GET['unread_only'] === '1') {
    $readFilter = ' AND is_read = 0';
}

$sql = "SELECT * FROM notifications WHERE user_id = :uid{$readFilter} ORDER BY id DESC LIMIT :lim";
$stmt = $pdo->prepare($sql);
$stmt->bindValue(':uid', $userId, PDO::PARAM_INT);
$stmt->bindValue(':lim', $limit, PDO::PARAM_INT);
$stmt->execute();

$notifications = $stmt->fetchAll();

foreach ($notifications as &$notif) {
    // Format timestamp nicely (e.g., "2 hours ago" or just formatted date/time)
    $sourceTs = $notif['sent_at'] ?? null;
    $ts = $sourceTs ? strtotime($sourceTs) : time();
    $diff = time() - $ts;
    
    if ($diff < 60) {
        $notif['time_ago'] = 'Just now';
    } elseif ($diff < 3600) {
        $notif['time_ago'] = floor($diff / 60) . ' mins ago';
    } elseif ($diff < 86400) {
        $notif['time_ago'] = floor($diff / 3600) . ' hours ago';
    } elseif ($diff < 172800) {
        $notif['time_ago'] = 'Yesterday';
    } else {
        $notif['time_ago'] = date('M j, Y', $ts);
    }
}
unset($notif);

jsonResponse(true, 'Notifications retrieved.', ['notifications' => $notifications]);
?>
