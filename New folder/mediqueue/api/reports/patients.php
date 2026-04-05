<?php
/**
 * MediQueue — Patients Report (for reports page Patients tab)
 * GET api/reports/patients.php
 *
 * Returns: { total_patients, active_patients, avg_age, registrations }
 */

require_once __DIR__ . '/../../includes/api_guard.php';

guardApi('GET', true, false, ['admin', 'staff']);

$db = getDB();

// Total patients
$totalPatients = (int) $db->query(
    "SELECT COUNT(*) FROM users WHERE role = 'patient'"
)->fetchColumn();

// Active patients (have at least 1 appointment)
$activePatients = (int) $db->query(
    "SELECT COUNT(DISTINCT patient_id) FROM appointments"
)->fetchColumn();

// Average age
$avgAge = $db->query(
    "SELECT ROUND(AVG(TIMESTAMPDIFF(YEAR, date_of_birth, CURDATE()))) AS avg_age
     FROM users
     WHERE role = 'patient' AND date_of_birth IS NOT NULL AND date_of_birth != '0000-00-00'"
)->fetchColumn();

// Monthly registrations (last 12 months)
$registrations = $db->query(
    "SELECT DATE_FORMAT(created_at, '%Y-%m') AS month, COUNT(*) AS count
     FROM users
     WHERE role = 'patient' AND created_at >= DATE_SUB(CURDATE(), INTERVAL 12 MONTH)
     GROUP BY month
     ORDER BY month ASC"
)->fetchAll();

jsonSuccess([
    'total_patients'  => $totalPatients,
    'active_patients' => $activePatients,
    'avg_age'         => $avgAge ?: null,
    'registrations'   => $registrations,
]);
