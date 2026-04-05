<?php
/**
 * MediQueue — Appointment Summary
 * GET api/reports/appointment-summary.php?from=&to=
 *
 * Returns totals by status + daily breakdown.
 */

require_once __DIR__ . '/../../includes/api_guard.php';

guardApi('GET', true, false, ['admin', 'staff']);

global $pdo;

$from = getGetString('from');
$to   = getGetString('to');

$where  = [];
$params = [];

if ($from && isValidDate($from)) {
    $where[]  = 'appointment_date >= ?';
    $params[] = $from;
}
if ($to && isValidDate($to)) {
    $where[]  = 'appointment_date <= ?';
    $params[] = $to;
}

$whereSql = $where ? 'WHERE ' . implode(' AND ', $where) : '';

// Totals by status
$sqlStatus = "SELECT status, COUNT(*) AS count FROM appointments {$whereSql} GROUP BY status";
$stmt = $pdo->prepare($sqlStatus);
$stmt->execute($params);
$byStatus = $stmt->fetchAll(PDO::FETCH_ASSOC);

$total = $completed = $cancelled = $pending = $confirmed = 0;
foreach ($byStatus as $row) {
    $total += (int) $row['count'];
    match ($row['status']) {
        'completed' => $completed = (int) $row['count'],
        'cancelled' => $cancelled = (int) $row['count'],
        'pending'   => $pending   = (int) $row['count'],
        'confirmed' => $confirmed = (int) $row['count'],
        default     => null,
    };
}

$completionRate = $total > 0 ? round(($completed / $total) * 100, 1) : 0;

// Daily breakdown
$sqlDaily = "SELECT appointment_date AS date, COUNT(*) AS count FROM appointments {$whereSql} GROUP BY appointment_date ORDER BY appointment_date ASC";
$stmt2 = $pdo->prepare($sqlDaily);
$stmt2->execute($params);
$daily = $stmt2->fetchAll(PDO::FETCH_ASSOC);

jsonSuccess([
    'total'           => $total,
    'completed'       => $completed,
    'cancelled'       => $cancelled,
    'pending'         => $pending,
    'confirmed'       => $confirmed,
    'completion_rate' => $completionRate,
    'by_status'       => $byStatus,
    'daily'           => $daily,
]);