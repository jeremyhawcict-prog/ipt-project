<?php
/**
 * MediQueue — Doctor Performance
 * GET api/reports/doctor-performance.php?from=&to=
 *
 * Per-doctor: total appointments, completion rate, avg rating.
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

$sql = "
    SELECT
        u.id,
        u.full_name,
        dp.specialization,
        COUNT(a.id)                                        AS total_appointments,
        SUM(a.status = 'completed')                        AS completed,
        SUM(a.status = 'cancelled')                        AS cancelled,
        CASE WHEN COUNT(a.id) > 0
            THEN ROUND(SUM(a.status = 'completed') / COUNT(a.id) * 100, 1)
            ELSE 0 END                                     AS completion_rate,
        CASE WHEN COUNT(a.id) > 0
            THEN ROUND(SUM(a.status = 'cancelled') / COUNT(a.id) * 100, 1)
            ELSE 0 END                                     AS cancellation_rate,
        ROUND(AVG(f.rating), 1)                            AS avg_rating,
        COUNT(DISTINCT f.id)                               AS total_reviews
    FROM users u
    LEFT JOIN doctor_profiles dp ON dp.user_id = u.id
    LEFT JOIN appointments a     ON a.doctor_id = u.id {$dateFilter}
    LEFT JOIN feedback f         ON f.appointment_id = a.id
    WHERE u.role = 'doctor'
    GROUP BY u.id, u.full_name, dp.specialization
    ORDER BY total_appointments DESC
";

$stmt = $pdo->prepare($sql);
$stmt->execute($params);
$doctors = $stmt->fetchAll(PDO::FETCH_ASSOC);

jsonSuccess(['doctors' => $doctors]);