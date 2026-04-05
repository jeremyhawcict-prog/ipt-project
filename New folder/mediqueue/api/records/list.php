<?php
/**
 * MediQueue — List Patient Records API
 * GET ?patient_id= (optional — admin/doctor use this; patients default to own)
 */

require_once __DIR__ . '/../../includes/config.php';
require_once __DIR__ . '/../../includes/auth.php';
require_once __DIR__ . '/../../includes/functions.php';

if ($_SERVER['REQUEST_METHOD'] !== 'GET') {
    jsonResponse(false, 'Method not allowed.', null, 405);
}

requireLogin();

$userId    = $_SESSION['user_id'];
$role      = $_SESSION['user_role'];
$patientId = isset($_GET['patient_id']) ? (int) $_GET['patient_id'] : 0;

// Enforce: patients can only see own records
if ($role === 'patient') {
    $patientId = $userId;
} elseif ($patientId <= 0 && $role === 'doctor') {
    // Doctor must specify patient_id, or we return records for all their patients
    // For now, return all records where they are the doctor
}

// Build query
$where  = [];
$params = [];

if ($patientId > 0) {
    $where[]          = 'pr.patient_id = :pid';
    $params[':pid']   = $patientId;
}

if ($role === 'doctor' && $patientId <= 0) {
    $where[]          = 'pr.doctor_id = :did';
    $params[':did']   = $userId;
}

$whereSql = count($where) > 0 ? 'WHERE ' . implode(' AND ', $where) : '';

$sql = "SELECT
            pr.id,
            pr.patient_id,
            pr.doctor_id,
            pr.appointment_id,
            pr.diagnosis,
            pr.prescription,
            pr.notes,
            pr.visit_date,
            pr.created_at,
            d.full_name AS doctor_name,
            dp.specialization,
            p.full_name AS patient_name
        FROM patient_records pr
        JOIN users d ON d.id = pr.doctor_id
        JOIN users p ON p.id = pr.patient_id
        LEFT JOIN doctor_profiles dp ON dp.user_id = pr.doctor_id
        {$whereSql}
        ORDER BY pr.visit_date DESC, pr.created_at DESC";

$stmt = $pdo->prepare($sql);
$stmt->execute($params);
$records = $stmt->fetchAll();

// Format
foreach ($records as &$rec) {
    $rec['visit_date_formatted']  = formatDate($rec['visit_date']);
    $rec['created_at_formatted']  = formatDate($rec['created_at']);
}
unset($rec);

jsonResponse(true, 'Records retrieved.', ['records' => $records, 'total' => count($records)]);
?>
