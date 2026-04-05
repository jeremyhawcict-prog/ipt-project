<?php
/**
 * MediQueue — Book Appointment API
 * POST JSON: { doctor_id, slot_id, reason_for_visit }
 */

require_once __DIR__ . '/../../includes/config.php';
require_once __DIR__ . '/../../includes/auth.php';
require_once __DIR__ . '/../../includes/functions.php';
require_once __DIR__ . '/../../includes/mailer.php';
require_once __DIR__ . '/../../includes/email_templates.php';

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    jsonResponse(false, 'Method not allowed.', null, 405);
}

requireLogin();
requireRole(['patient']);

$input = json_decode(file_get_contents('php://input'), true);
if (!$input) {
    jsonResponse(false, 'Invalid request body.', null, 400);
}

$patientId      = $_SESSION['user_id'];
$doctorId       = isset($input['doctor_id']) ? (int) $input['doctor_id'] : 0;
$slotId         = isset($input['slot_id']) ? (int) $input['slot_id'] : 0;
$visitType      = isset($input['visit_type']) ? sanitize($input['visit_type']) : '';
$reasonForVisit = isset($input['reason_for_visit']) ? sanitize($input['reason_for_visit']) : '';

if ($doctorId <= 0 || $slotId <= 0) {
    jsonResponse(false, 'Doctor and time slot are required.', null, 422);
}

// Validate slot exists and is available
$slotStmt = $pdo->prepare(
    'SELECT id, doctor_id, slot_date, start_time, end_time, is_available
     FROM time_slots WHERE id = :id LIMIT 1'
);
$slotStmt->execute([':id' => $slotId]);
$slot = $slotStmt->fetch();

if (!$slot) {
    jsonResponse(false, 'Time slot not found.', null, 404);
}
if ((int) $slot['is_available'] !== 1) {
    jsonResponse(false, 'This time slot is no longer available. Please choose another.', null, 409);
}
if ((int) $slot['doctor_id'] !== $doctorId) {
    jsonResponse(false, 'Slot does not belong to the selected doctor.', null, 422);
}

// Check for conflicting appointment (same patient + doctor + date, not cancelled)
$conflictStmt = $pdo->prepare(
    "SELECT id FROM appointments
     WHERE patient_id = :pid AND doctor_id = :did AND appointment_date = :adate
       AND status NOT IN ('cancelled')
     LIMIT 1"
);
$conflictStmt->execute([
    ':pid'   => $patientId,
    ':did'   => $doctorId,
    ':adate' => $slot['slot_date'],
]);

if ($conflictStmt->fetch()) {
    jsonResponse(false, 'You already have an appointment with this doctor on that date.', null, 409);
}

// Book within a transaction
try {
    $pdo->beginTransaction();

    // Insert appointment
    $insertStmt = $pdo->prepare(
        "INSERT INTO appointments
            (patient_id, doctor_id, slot_id, appointment_date, start_time, status, visit_type, reason_for_visit, created_at)
         VALUES
            (:pid, :did, :sid, :adate, :stime, 'pending', :vtype, :reason, NOW())"
    );
    $insertStmt->execute([
        ':pid'    => $patientId,
        ':did'    => $doctorId,
        ':sid'    => $slotId,
        ':adate'  => $slot['slot_date'],
        ':stime'  => $slot['start_time'],
        ':vtype'  => $visitType,
        ':reason' => $reasonForVisit,
    ]);

    $appointmentId = (int) $pdo->lastInsertId();

    logAudit($pdo, 'appointment.create', 'appointment', $appointmentId, 'Booked with doctor ID ' . $doctorId . ' on ' . $slot['slot_date']);

    // Mark slot as unavailable
    $updateSlot = $pdo->prepare('UPDATE time_slots SET is_available = 0 WHERE id = :id');
    $updateSlot->execute([':id' => $slotId]);

    $pdo->commit();

    // Log notification for the doctor
    logNotification(
        $pdo,
        $doctorId,
        $appointmentId,
        'system',
        'New Appointment Request',
        'A new appointment has been booked for ' . formatDate($slot['slot_date']) . ' at ' . formatTime($slot['start_time']) . '.',
        'pending'
    );

    // Log notification for the patient
    logNotification(
        $pdo,
        $patientId,
        $appointmentId,
        'system',
        'Appointment Submitted',
        'Your appointment request for ' . formatDate($slot['slot_date']) . ' at ' . formatTime($slot['start_time']) . ' has been submitted and is pending confirmation.',
        'sent'
    );

    // Send confirmation emails (non-blocking — failure won't break booking)
    try {
        $fmtDate = formatDate($slot['slot_date']);
        $fmtTime = formatTime($slot['start_time']);

        // Get names
        $pName = $_SESSION['user_name'];
        $dStmt = $pdo->prepare('SELECT full_name, email FROM users WHERE id = :id LIMIT 1');
        $dStmt->execute([':id' => $doctorId]);
        $docInfo = $dStmt->fetch();

        if ($docInfo) {
            // Email to patient
            $patientHtml = emailAppointmentConfirmation($pName, $docInfo['full_name'], $fmtDate, $fmtTime, $reasonForVisit);
            sendMediQueueEmail($_SESSION['user_email'], $pName, 'Appointment Booked — ' . $fmtDate, $patientHtml);

            // Email to doctor
            $doctorHtml = emailAppointmentConfirmation($pName, $docInfo['full_name'], $fmtDate, $fmtTime, $reasonForVisit);
            sendMediQueueEmail($docInfo['email'], $docInfo['full_name'], 'New Appointment — ' . $pName, $doctorHtml);
        }
    } catch (Exception $mailErr) {
        // Log but don't fail the booking
        error_log('[MediQueue] Booking email failed: ' . $mailErr->getMessage());
    }

    jsonResponse(true, 'Appointment booked successfully!', ['appointment_id' => $appointmentId]);

} catch (Exception $e) {
    $pdo->rollBack();
    jsonResponse(false, 'Booking failed. Please try again.', null, 500);
}
?>
