<?php
/**
 * MediQueue — Cancellation Report
 * GET api/reports/cancellation.php?from=&to=
 *
 * Per-doctor cancellation rate + peak cancellation day of week.
 */

require_once __DIR__ . '/../../includes/api_guard.php';

guardApi('GET', true, false, ['admin', 'staff']);

global $pdo;

$from = getGetString('from');
$to   = getGetString('to');

$dateFilter = '';
$params     = [];

if ($from && isValidDate($from)) {
    $dateFilter .= ' AND a.appointment_date >= ?';
    $params[]    = $from;
}
if ($to && isValidDate($to)) {
    $dateFilter .= ' AND a.appointment_date <= ?';
    $params[]    = $to;
}

// Per-doctor cancellation rates
$sqlDoctors = "
    SELECT
        u.id,
        u.full_name,
        dp.specialization,
        COUNT(a.id)                                        AS total_appointments,
        SUM(a.status = 'cancelled')                        AS cancelled,
        CASE WHEN COUNT(a.id) > 0
            THEN ROUND(SUM(a.status = 'cancelled') / COUNT(a.id) * 100, 1)
            ELSE 0 END                                     AS cancellation_rate
    FROM users u
    LEFT JOIN doctor_profiles dp ON dp.user_id = u.id
    LEFT JOIN appointments a     ON a.doctor_id = u.id {$dateFilter}
    WHERE u.role = 'doctor'
    GROUP BY u.id, u.full_name, dp.specialization
    ORDER BY cancellation_rate DESC
";

$stmt = $pdo->prepare($sqlDoctors);
$stmt->execute($params);
$doctors = $stmt->fetchAll(PDO::FETCH_ASSOC);

// Peak cancellation day of week
$sqlPeak = "
    SELECT
        DAYNAME(appointment_date) AS day_name,
        COUNT(*) AS count
    FROM appointments
    WHERE status = 'cancelled' " . str_replace('a.appointment_date', 'appointment_date', $dateFilter) . "
    GROUP BY day_name
    ORDER BY count DESC
    LIMIT 1
";

$stmtPeak = $pdo->prepare($sqlPeak);
$stmtPeak->execute($params);
$peakDay = $stmtPeak->fetch(PDO::FETCH_ASSOC);

// Overall cancellation stats
$totalCancelled = (int) array_sum(array_column($doctors, 'cancelled'));
$totalAppts     = (int) array_sum(array_column($doctors, 'total_appointments'));
$overallRate    = $totalAppts > 0 ? round(($totalCancelled / $totalAppts) * 100, 1) : 0;

jsonSuccess([
    'overall_cancellation_rate' => $overallRate,
    'total_cancelled'           => $totalCancelled,
    'peak_day'                  => $peakDay ? $peakDay['day_name'] : null,
    'peak_day_count'            => $peakDay ? (int) $peakDay['count'] : 0,
    'doctors'                   => $doctors,
]);