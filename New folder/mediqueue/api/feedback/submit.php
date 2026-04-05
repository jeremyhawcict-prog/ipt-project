<?php
/**
 * MediQueue — Submit Feedback API
 * POST JSON: { appointment_id, rating, comments }
 * Patient only — must own the appointment and it must be completed.
 */

require_once __DIR__ . '/../../includes/config.php';
require_once __DIR__ . '/../../includes/auth.php';
require_once __DIR__ . '/../../includes/functions.php';

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    jsonResponse(false, 'Method not allowed.', null, 405);
}

requireLogin();
requireRole(['patient']);

$input = json_decode(file_get_contents('php://input'), true);
if (!$input) {
    jsonResponse(false, 'Invalid request body.', null, 400);
}

$patientId     = $_SESSION['user_id'];
$appointmentId = isset($input['appointment_id']) ? (int) $input['appointment_id'] : 0;
$rating        = isset($input['rating']) ? (int) $input['rating'] : 0;
$comments      = isset($input['comments']) ? sanitize($input['comments']) : '';

// Validate
if ($appointmentId <= 0) {
    jsonResponse(false, 'appointment_id is required.', null, 422);
}
if ($rating < 1 || $rating > 5) {
    jsonResponse(false, 'Rating must be between 1 and 5.', null, 422);
}

// Verify appointment exists, is completed, and belongs to this patient
$aptStmt = $pdo->prepare(
    'SELECT * FROM appointments WHERE id = :id AND patient_id = :pid LIMIT 1'
);
$aptStmt->execute([':id' => $appointmentId, ':pid' => $patientId]);
$appointment = $aptStmt->fetch();

if (!$appointment) {
    jsonResponse(false, 'Appointment not found or access denied.', null, 404);
}

if ($appointment['status'] !== 'completed') {
    jsonResponse(false, 'Feedback can only be submitted for completed appointments.', null, 422);
}

// Check no existing feedback (UNIQUE constraint backup)
$existsStmt = $pdo->prepare('SELECT id FROM feedback WHERE appointment_id = :aid LIMIT 1');
$existsStmt->execute([':aid' => $appointmentId]);

if ($existsStmt->fetch()) {
    jsonResponse(false, 'You have already submitted feedback for this appointment.', null, 409);
}

// Insert feedback
$insertStmt = $pdo->prepare(
    'INSERT INTO feedback (patient_id, doctor_id, appointment_id, rating, comments, created_at)
     VALUES (:pid, :did, :aid, :rating, :comments, NOW())'
);
$insertStmt->execute([
    ':pid'      => $patientId,
    ':did'      => $appointment['doctor_id'],
    ':aid'      => $appointmentId,
    ':rating'   => $rating,
    ':comments' => $comments,
]);

jsonResponse(true, 'Thank you! Your feedback has been submitted.');
?>
