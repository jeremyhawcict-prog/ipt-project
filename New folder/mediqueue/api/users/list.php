<?php
/**
 * MediQueue — List Users API
 * GET ?role=&search=&page=&limit=
 */

require_once __DIR__ . '/../../includes/config.php';
require_once __DIR__ . '/../../includes/auth.php';
require_once __DIR__ . '/../../includes/functions.php';

if ($_SERVER['REQUEST_METHOD'] !== 'GET') {
    jsonResponse(false, 'Method not allowed.', null, 405);
}

requireLogin();
requireRole(['admin', 'staff']);

$role   = isset($_GET['role']) ? sanitize($_GET['role']) : '';
$search = isset($_GET['search']) ? sanitize($_GET['search']) : '';
$page   = isset($_GET['page']) ? max(1, (int)$_GET['page']) : 1;
$limit  = isset($_GET['limit']) ? max(1, min(100, (int)$_GET['limit'])) : 15;

$where = ["1=1"];
$params = [];

if ($role && in_array($role, ['admin', 'staff', 'doctor', 'patient'])) {
    $where[] = "role = :role";
    $params[':role'] = $role;
}

if ($search) {
    $where[] = "(full_name LIKE :search OR email LIKE :search)";
    $params[':search'] = '%' . $search . '%';
}

$whereClause = implode(' AND ', $where);

// Count total
$countSql = "SELECT COUNT(*) FROM users WHERE $whereClause";
$countStmt = $pdo->prepare($countSql);
$countStmt->execute($params);
$total = (int) $countStmt->fetchColumn();

$pagination = paginate($total, $limit, $page);

// Fetch paginated users
$query = "SELECT id, full_name, email, phone, role, is_active, created_at, profile_photo
          FROM users
          WHERE $whereClause
          ORDER BY created_at DESC
          LIMIT :lim OFFSET :off";

$stmt = $pdo->prepare($query);
foreach ($params as $key => $val) {
    $stmt->bindValue($key, $val);
}
$stmt->bindValue(':lim', $pagination['per_page'], PDO::PARAM_INT);
$stmt->bindValue(':off', $pagination['offset'], PDO::PARAM_INT);
$stmt->execute();

$rows = $stmt->fetchAll();

// Format output
foreach ($rows as &$row) {
    $row['joined_formatted'] = formatDate($row['created_at']);
    $row['is_active'] = (bool) $row['is_active'];
}
unset($row);

jsonResponse(true, 'Users retrieved successfully.', [
    'users'      => $rows,
    'pagination' => $pagination
]);
?>
