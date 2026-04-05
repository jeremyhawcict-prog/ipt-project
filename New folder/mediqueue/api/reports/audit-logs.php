<?php
/**
 * MediQueue — Audit Logs API
 * GET ?page=1&limit=20&action=login&user_id=5
 */

require_once __DIR__ . '/../../includes/config.php';
require_once __DIR__ . '/../../includes/auth.php';
require_once __DIR__ . '/../../includes/functions.php';

if ($_SERVER['REQUEST_METHOD'] !== 'GET') {
    jsonResponse(false, 'Method not allowed.', null, 405);
}

requireLogin();
requireRole(['admin', 'staff']);

$page   = max(1, (int) ($_GET['page'] ?? 1));
$limit  = max(1, min(100, (int) ($_GET['limit'] ?? 20)));
$offset = ($page - 1) * $limit;

$where  = [];
$params = [];

if (!empty($_GET['action'])) {
    $where[]            = 'al.action LIKE :action';
    $params[':action']  = '%' . $_GET['action'] . '%';
}
if (!empty($_GET['user_id'])) {
    $where[]             = 'al.user_id = :uid';
    $params[':uid']      = (int) $_GET['user_id'];
}
if (!empty($_GET['entity_type'])) {
    $where[]             = 'al.entity_type = :etype';
    $params[':etype']    = $_GET['entity_type'];
}

$whereClause = count($where) > 0 ? 'WHERE ' . implode(' AND ', $where) : '';

// Count total
$countStmt = $pdo->prepare("SELECT COUNT(*) FROM audit_logs al $whereClause");
$countStmt->execute($params);
$total = (int) $countStmt->fetchColumn();

// Fetch logs
$sql = "SELECT al.*, u.full_name as user_name, u.role as user_role
        FROM audit_logs al
        LEFT JOIN users u ON al.user_id = u.id
        $whereClause
        ORDER BY al.id DESC
        LIMIT :lim OFFSET :off";

$stmt = $pdo->prepare($sql);
foreach ($params as $k => $v) {
    $stmt->bindValue($k, $v);
}
$stmt->bindValue(':lim', $limit, PDO::PARAM_INT);
$stmt->bindValue(':off', $offset, PDO::PARAM_INT);
$stmt->execute();
$logs = $stmt->fetchAll();

foreach ($logs as &$log) {
    $log['created_at_formatted'] = date('M j, Y g:i A', strtotime($log['created_at']));
}
unset($log);

$pagination = paginate($total, $limit, $page);

jsonResponse(true, 'Audit logs retrieved.', [
    'logs'       => $logs,
    'pagination' => $pagination,
]);
?>
