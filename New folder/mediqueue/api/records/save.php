<?php
/**
 * MediQueue — Save Patient Record API
 * POST JSON: { appointment_id, diagnosis, prescription, notes }
 * Doctor/Staff/Admin only.
 */

require_once __DIR__ . '/../../includes/config.php';
require_once __DIR__ . '/../../includes/auth.php';
require_once __DIR__ . '/../../includes/functions.php';

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    jsonResponse(false, 'Method not allowed.', null, 405);
}

requireLogin();
requireRole(['doctor', 'staff', 'admin']);

$input = json_decode(file_get_contents('php://input'), true);
if (!$input) {
    jsonResponse(false, 'Invalid request body.', null, 400);
}

$appointmentId = isset($input['appointment_id']) ? (int) $input['appointment_id'] : 0;
$diagnosis     = isset($input['diagnosis']) ? sanitize($input['diagnosis']) : '';
$prescription  = isset($input['prescription']) ? sanitize($input['prescription']) : '';
$notes         = isset($input['notes']) ? sanitize($input['notes']) : '';

if ($appointmentId <= 0) {
    jsonResponse(false, 'appointment_id is required.', null, 422);
}

if (empty($diagnosis)) {
    jsonResponse(false, 'Diagnosis is required.', null, 422);
}

// Verify appointment exists and is completed
$aptStmt = $pdo->prepare('SELECT * FROM appointments WHERE id = :id LIMIT 1');
$aptStmt->execute([':id' => $appointmentId]);
$appointment = $aptStmt->fetch();

if (!$appointment) {
    jsonResponse(false, 'Appointment not found.', null, 404);
}

if (!in_array($appointment['status'], ['confirmed', 'completed'], true)) {
    jsonResponse(false, 'Records can only be saved for confirmed or completed appointments.', null, 422);
}

// If doctor role, verify they own this appointment
if ($_SESSION['user_role'] === 'doctor' && (int) $appointment['doctor_id'] !== $_SESSION['user_id']) {
    jsonResponse(false, 'Access denied. This is not your appointment.', null, 403);
}

// Check if record already exists for this appointment
$existsStmt = $pdo->prepare('SELECT id FROM patient_records WHERE appointment_id = :aid LIMIT 1');
$existsStmt->execute([':aid' => $appointmentId]);

if ($existsStmt->fetch()) {
    // Update existing record
    $updateStmt = $pdo->prepare(
        'UPDATE patient_records SET
            diagnosis = :diag, prescription = :presc, notes = :notes
         WHERE appointment_id = :aid'
    );
    $updateStmt->execute([
        ':diag'  => $diagnosis,
        ':presc' => $prescription,
        ':notes' => $notes,
        ':aid'   => $appointmentId,
    ]);

    jsonResponse(true, 'Patient record updated successfully.');
} else {
    // Insert new record
    $insertStmt = $pdo->prepare(
        'INSERT INTO patient_records
            (patient_id, doctor_id, appointment_id, diagnosis, prescription, notes, visit_date, created_at)
         VALUES
            (:pid, :did, :aid, :diag, :presc, :notes, :vdate, NOW())'
    );
    $insertStmt->execute([
        ':pid'   => $appointment['patient_id'],
        ':did'   => $appointment['doctor_id'],
        ':aid'   => $appointmentId,
        ':diag'  => $diagnosis,
        ':presc' => $prescription,
        ':notes' => $notes,
        ':vdate' => $appointment['appointment_date'],
    ]);

    jsonResponse(true, 'Patient record saved successfully.');
}
?>
