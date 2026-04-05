<?php
/**
 * MediQueue — Appointments Report (for reports page Appointments tab)
 * GET api/reports/appointments.php?date_from=&date_to=
 *
 * Returns: { total, completed, cancelled, completion_rate, by_status }
 */

require_once __DIR__ . '/../../includes/api_guard.php';

guardApi('GET', true, false, ['admin', 'staff']);

$from = getGetString('date_from');
$to   = getGetString('date_to');

if (!$from || !$to) {
    jsonError('date_from and date_to are required.');
}

$db = getDB();

// Totals
$stmt = $db->prepare(
    "SELECT COUNT(*) AS total,
            SUM(CASE WHEN status = 'completed' THEN 1 ELSE 0 END) AS completed,
            SUM(CASE WHEN status = 'cancelled' THEN 1 ELSE 0 END) AS cancelled
     FROM appointments
     WHERE appointment_date BETWEEN ? AND ?"
);
$stmt->execute([$from, $to]);
$totals = $stmt->fetch();

$total    = (int) $totals['total'];
$completed = (int) $totals['completed'];
$cancelled = (int) $totals['cancelled'];
$rate      = $total > 0 ? round(($completed / $total) * 100, 1) : 0;

// By status
$stmt2 = $db->prepare(
    "SELECT status, COUNT(*) AS count
     FROM appointments
     WHERE appointment_date BETWEEN ? AND ?
     GROUP BY status
     ORDER BY FIELD(status, 'pending', 'confirmed', 'completed', 'cancelled')"
);
$stmt2->execute([$from, $to]);
$byStatus = $stmt2->fetchAll();

jsonSuccess([
    'total'           => $total,
    'completed'       => $completed,
    'cancelled'       => $cancelled,
    'completion_rate' => $rate,
    'by_status'       => $byStatus,
]);
