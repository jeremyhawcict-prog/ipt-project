<?php
/**
 * MediQueue — Patient Volume
 * GET api/reports/patient-volume.php?period=daily|weekly&from=&to=
 *
 * New vs returning patients per period.
 */

require_once __DIR__ . '/../../includes/api_guard.php';

guardApi('GET', true, false, ['admin', 'staff']);

global $pdo;

$period = getGetString('period', 'daily');
$from   = getGetString('from');
$to     = getGetString('to');

// Determine date grouping
$groupExpr = $period === 'weekly'
    ? "CONCAT(YEAR(appointment_date), '-W', LPAD(WEEK(appointment_date, 1), 2, '0'))"
    : "DATE(appointment_date)";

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

// For each period: count distinct patients who have had a PRIOR appointment (returning)
// vs those who have NOT (new).
$sql = "
    SELECT
        {$groupExpr} AS period_label,
        COUNT(DISTINCT a.patient_id) AS total_patients,
        COUNT(DISTINCT CASE
            WHEN (SELECT COUNT(*) FROM appointments a2 WHERE a2.patient_id = a.patient_id AND a2.appointment_date < a.appointment_date) = 0
            THEN a.patient_id END) AS new_patients,
        COUNT(DISTINCT CASE
            WHEN (SELECT COUNT(*) FROM appointments a2 WHERE a2.patient_id = a.patient_id AND a2.appointment_date < a.appointment_date) > 0
            THEN a.patient_id END) AS returning_patients
    FROM appointments a
    WHERE 1=1 {$dateFilter}
    GROUP BY period_label
    ORDER BY period_label ASC
";

$stmt = $pdo->prepare($sql);
$stmt->execute($params);
$rows = $stmt->fetchAll(PDO::FETCH_ASSOC);

// Summary stats
$totalPatients  = (int) $pdo->query("SELECT COUNT(*) FROM users WHERE role = 'patient'")->fetchColumn();
$activePatients = (int) $pdo->query("SELECT COUNT(DISTINCT patient_id) FROM appointments")->fetchColumn();

jsonSuccess([
    'total_patients'  => $totalPatients,
    'active_patients' => $activePatients,
    'period'          => $period,
    'data'            => $rows,
]);