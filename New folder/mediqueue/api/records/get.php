<?php
/**
 * MediQueue — Get Patient Record by Appointment
 * GET api/records/get.php?appointment_id=
 */

require_once __DIR__ . '/../../includes/api_guard.php';

guardApi('GET', true, false);

$appointmentId = getGetInt('appointment_id');

if (!$appointmentId) {
    jsonError('appointment_id is required.');
}

$role   = $_SESSION['user_role'];
$userId = (int) $_SESSION['user_id'];

$sql = "SELECT pr.*, doc.full_name AS doctor_name, pat.full_name AS patient_name
        FROM patient_records pr
        JOIN users doc ON doc.id = pr.doctor_id
        JOIN users pat ON pat.id = pr.patient_id
        WHERE pr.appointment_id = ?";

$params = [$appointmentId];

// Patients can only view their own records
if ($role === 'patient') {
    $sql .= ' AND pr.patient_id = ?';
    $params[] = $userId;
} elseif ($role === 'doctor') {
    $sql .= ' AND pr.doctor_id = ?';
    $params[] = $userId;
}

$sql .= ' LIMIT 1';

$stmt = getDB()->prepare($sql);
$stmt->execute($params);
$record = $stmt->fetch();

if (!$record) {
    jsonSuccess(['record' => null], 'No record found.');
}

jsonSuccess(['record' => $record]);
