<?php
/**
 * MediQueue — Dashboard Stats Report API
 * GET
 */

require_once __DIR__ . '/../../includes/config.php';
require_once __DIR__ . '/../../includes/auth.php';
require_once __DIR__ . '/../../includes/functions.php';

if ($_SERVER['REQUEST_METHOD'] !== 'GET') {
    jsonResponse(false, 'Method not allowed.', null, 405);
}

requireLogin();
requireRole(['admin', 'staff']);

$stats = [
    'total_users'             => 0,
    'total_doctors'           => 0,
    'total_patients'          => 0,
    'appointments_today'      => 0,
    'appointments_this_month' => 0,
    'completion_rate'         => 0,
    'cancellation_rate'       => 0,
    'average_rating'          => 0,
];

// Users
$uStmt = $pdo->query("SELECT role, COUNT(*) as count FROM users GROUP BY role");
while ($r = $uStmt->fetch()) {
    $stats['total_users'] += $r['count'];
    if ($r['role'] === 'doctor') $stats['total_doctors'] += $r['count'];
    if ($r['role'] === 'patient') $stats['total_patients'] += $r['count'];
}

// Appointments - FIX: Use SQL aggregation for performance
$today = date('Y-m-d');
$firstOfMonth = date('Y-m-01');

$sql = "SELECT 
    COUNT(*) as total_count,
    SUM(IF(appointment_date = :today, 1, 0)) as today_count,
    SUM(IF(appointment_date >= :first_month, 1, 0)) as month_count,
    SUM(IF(status = 'completed', 1, 0)) as completed_count,
    SUM(IF(status = 'cancelled', 1, 0)) as cancelled_count
FROM appointments";

$stmt = $pdo->prepare($sql);
$stmt->execute([
    ':today' => $today,
    ':first_month' => $firstOfMonth
]);

$result = $stmt->fetch();

$totalApts = (int) $result['total_count'];
$stats['appointments_today'] = (int) $result['today_count'];
$stats['appointments_this_month'] = (int) $result['month_count'];
$completed = (int) $result['completed_count'];
$cancelled = (int) $result['cancelled_count'];

if ($totalApts > 0) {
    $stats['completion_rate']   = round(($completed / $totalApts) * 100, 1);
    $stats['cancellation_rate'] = round(($cancelled / $totalApts) * 100, 1);
}

// Rating
$rStmt = $pdo->query("SELECT AVG(rating) as avg_r FROM feedback");
$avgR = $rStmt->fetchColumn();
$stats['average_rating'] = $avgR ? round($avgR, 1) : 0;

jsonResponse(true, 'Stats retrieved', $stats);
?>
