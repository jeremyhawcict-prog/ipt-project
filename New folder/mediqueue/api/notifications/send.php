<?php
/**
 * MediQueue — Send Notification Email API
 * POST JSON: { type, appointment_id }
 * Types: 'booked', 'confirmed', 'cancelled', 'rescheduled', 'reminder'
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

$input = json_decode(file_get_contents('php://input'), true);
if (!$input) {
    jsonResponse(false, 'Invalid request body.', null, 400);
}

$type          = isset($input['type']) ? sanitize($input['type']) : '';
$appointmentId = isset($input['appointment_id']) ? (int) $input['appointment_id'] : 0;

$validTypes = ['booked', 'confirmed', 'cancelled', 'rescheduled', 'reminder'];
if (!in_array($type, $validTypes, true)) {
    jsonResponse(false, 'Invalid type. Must be: ' . implode(', ', $validTypes), null, 422);
}
if ($appointmentId <= 0) {
    jsonResponse(false, 'appointment_id is required.', null, 422);
}

// Fetch appointment with patient + doctor info
$sql = "SELECT
            a.*,
            a.patient_id,
            a.doctor_id,
            p.full_name AS patient_name, p.email AS patient_email,
            d.full_name AS doctor_name, d.email AS doctor_email
        FROM appointments a
        JOIN users p ON p.id = a.patient_id
        JOIN users d ON d.id = a.doctor_id
        WHERE a.id = :id LIMIT 1";

$stmt = $pdo->prepare($sql);
$stmt->execute([':id' => $appointmentId]);
$apt = $stmt->fetch();

if (!$apt) {
    jsonResponse(false, 'Appointment not found.', null, 404);
}

$date   = formatDate($apt['appointment_date']);
$time   = formatTime($apt['start_time']);
$reason = $apt['reason_for_visit'] ?? '';

// Build email based on type
$patientSubject = '';
$patientBody    = '';
$doctorSubject  = '';
$doctorBody     = '';

switch ($type) {
    case 'booked':
        $patientSubject = 'Appointment Booked — ' . $date;
        $patientBody    = emailAppointmentConfirmation($apt['patient_name'], $apt['doctor_name'], $date, $time, $reason);
        $doctorSubject  = 'New Appointment Request — ' . $apt['patient_name'];
        $doctorBody     = emailAppointmentConfirmation($apt['patient_name'], $apt['doctor_name'], $date, $time, $reason);
        break;

    case 'confirmed':
        $patientSubject = 'Appointment Confirmed — ' . $date;
        $patientBody    = emailAppointmentConfirmation($apt['patient_name'], $apt['doctor_name'], $date, $time, $reason);
        break;

    case 'cancelled':
        $patientSubject = 'Appointment Cancelled — ' . $date;
        $patientBody    = emailAppointmentCancellation($apt['patient_name'], $apt['doctor_name'], $date, $time);
        $doctorSubject  = 'Appointment Cancelled — ' . $apt['patient_name'];
        $doctorBody     = emailAppointmentCancellation($apt['patient_name'], $apt['doctor_name'], $date, $time);
        break;

    case 'rescheduled':
        $patientSubject = 'Appointment Rescheduled — ' . $date;
        $patientBody    = emailAppointmentRescheduled($apt['patient_name'], $apt['doctor_name'], $date, $time);
        $doctorSubject  = 'Appointment Rescheduled — ' . $apt['patient_name'];
        $doctorBody     = emailAppointmentRescheduled($apt['patient_name'], $apt['doctor_name'], $date, $time);
        break;

    case 'reminder':
        $patientSubject = 'Appointment Reminder — Tomorrow at ' . $time;
        $patientBody    = emailAppointmentReminder($apt['patient_name'], $apt['doctor_name'], $date, $time);
        break;
}

// Send to patient
$patientSent = false;
if ($patientBody) {
    $patientSent = sendMediQueueEmail($apt['patient_email'], $apt['patient_name'], $patientSubject, $patientBody);

    // Update notification record if one exists
    $notifStmt = $pdo->prepare(
        "UPDATE notifications SET status = :s, sent_at = NOW()
         WHERE appointment_id = :aid AND user_id = :uid
         ORDER BY id DESC LIMIT 1"
    );
    $notifStmt->execute([
        ':s'   => $patientSent ? 'sent' : 'failed',
        ':aid' => $appointmentId,
        ':uid' => $apt['patient_id'],
    ]);
}

// Send to doctor (if applicable)
$doctorSent = false;
if ($doctorBody) {
    $doctorSent = sendMediQueueEmail($apt['doctor_email'], $apt['doctor_name'], $doctorSubject, $doctorBody);

    $notifStmt = $pdo->prepare(
        "UPDATE notifications SET status = :s, sent_at = NOW()
         WHERE appointment_id = :aid AND user_id = :uid
         ORDER BY id DESC LIMIT 1"
    );
    $notifStmt->execute([
        ':s'   => $doctorSent ? 'sent' : 'failed',
        ':aid' => $appointmentId,
        ':uid' => $apt['doctor_id'],
    ]);
}

$allSent = ($patientBody ? $patientSent : true) && ($doctorBody ? $doctorSent : true);

if ($allSent) {
    jsonResponse(true, 'Notification emails sent successfully.');
} else {
    jsonResponse(false, 'Some emails failed to send. Check server logs.', null, 500);
}
?>
