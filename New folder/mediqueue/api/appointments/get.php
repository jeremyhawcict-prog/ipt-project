<?php
/**
 * MediQueue — Get Single Appointment API
 * GET ?id=
 * Returns full appointment details with patient, doctor, records, and feedback.
 */

require_once __DIR__ . '/../../includes/config.php';
require_once __DIR__ . '/../../includes/auth.php';
require_once __DIR__ . '/../../includes/functions.php';

if ($_SERVER['REQUEST_METHOD'] !== 'GET') {
    jsonResponse(false, 'Method not allowed.', null, 405);
}

requireLogin();

$appointmentId = isset($_GET['id']) ? (int) $_GET['id'] : 0;
if ($appointmentId <= 0) {
    jsonResponse(false, 'Appointment ID is required.', null, 400);
}

$userId = $_SESSION['user_id'];
$role   = $_SESSION['user_role'];

// Fetch appointment with joins
$sql = "SELECT
            a.*,
            p.full_name AS patient_name,
            p.email AS patient_email,
            p.phone AS patient_phone,
            p.profile_photo AS patient_photo,
            d.full_name AS doctor_name,
            d.email AS doctor_email,
            d.phone AS doctor_phone,
            d.profile_photo AS doctor_photo,
            dp.specialization,
            dp.clinic_address,
            dp.consultation_fee,
            ts.start_time AS slot_start,
            ts.end_time AS slot_end
        FROM appointments a
        JOIN users p ON p.id = a.patient_id
        JOIN users d ON d.id = a.doctor_id
        LEFT JOIN doctor_profiles dp ON dp.user_id = a.doctor_id
        LEFT JOIN time_slots ts ON ts.id = a.slot_id
        WHERE a.id = :id
        LIMIT 1";

$stmt = $pdo->prepare($sql);
$stmt->execute([':id' => $appointmentId]);
$appointment = $stmt->fetch();

if (!$appointment) {
    jsonResponse(false, 'Appointment not found.', null, 404);
}

// Enforce ownership
if ($role === 'patient' && (int) $appointment['patient_id'] !== $userId) {
    jsonResponse(false, 'Access denied.', null, 403);
}
if ($role === 'doctor' && (int) $appointment['doctor_id'] !== $userId) {
    jsonResponse(false, 'Access denied.', null, 403);
}

// Format fields
$appointment['appointment_date_formatted'] = formatDate($appointment['appointment_date']);
$appointment['start_time_formatted']       = formatTime($appointment['start_time']);
$appointment['slot_start_formatted']       = $appointment['slot_start'] ? formatTime($appointment['slot_start']) : '';
$appointment['slot_end_formatted']         = $appointment['slot_end'] ? formatTime($appointment['slot_end']) : '';
$appointment['created_at_formatted']       = formatDate($appointment['created_at']);
$appointment['consultation_fee']           = number_format((float) ($appointment['consultation_fee'] ?? 0), 2);

// Fetch patient records for this appointment
$recStmt = $pdo->prepare(
    'SELECT * FROM patient_records WHERE appointment_id = :aid ORDER BY created_at DESC'
);
$recStmt->execute([':aid' => $appointmentId]);
$appointment['records'] = $recStmt->fetchAll();

foreach ($appointment['records'] as &$rec) {
    $rec['visit_date_formatted'] = formatDate($rec['visit_date']);
}
unset($rec);

// Fetch feedback for this appointment
$fbStmt = $pdo->prepare(
    'SELECT f.*, u.full_name AS patient_name
     FROM feedback f
     JOIN users u ON u.id = f.patient_id
     WHERE f.appointment_id = :aid
     LIMIT 1'
);
$fbStmt->execute([':aid' => $appointmentId]);
$appointment['feedback'] = $fbStmt->fetch() ?: null;

if ($appointment['feedback']) {
    $appointment['feedback']['created_at_formatted'] = formatDate($appointment['feedback']['created_at']);
}

jsonResponse(true, 'Appointment details retrieved.', $appointment);
?>
