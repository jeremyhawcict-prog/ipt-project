<?php
/**
 * MediQueue — Update Appointment API
 * POST JSON: { appointment_id, action, [new_slot_id], [notes] }
 * Actions: confirm, cancel, reschedule, complete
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

$userId        = $_SESSION['user_id'];
$role          = $_SESSION['user_role'];
$appointmentId = isset($input['appointment_id']) ? (int) $input['appointment_id'] : 0;
$action        = isset($input['action']) ? sanitize($input['action']) : '';
$newSlotId     = isset($input['new_slot_id']) ? (int) $input['new_slot_id'] : 0;
$notes         = isset($input['notes']) ? sanitize($input['notes']) : '';

if ($appointmentId <= 0) {
    jsonResponse(false, 'appointment_id is required.', null, 422);
}

$validActions = ['confirm', 'cancel', 'reschedule', 'complete', 'no_show'];
if (!in_array($action, $validActions, true)) {
    jsonResponse(false, 'Invalid action. Must be: ' . implode(', ', $validActions), null, 422);
}

// Fetch appointment
$aptStmt = $pdo->prepare('SELECT * FROM appointments WHERE id = :id LIMIT 1');
$aptStmt->execute([':id' => $appointmentId]);
$appointment = $aptStmt->fetch();

if (!$appointment) {
    jsonResponse(false, 'Appointment not found.', null, 404);
}

// ---- Role-based permission checks ----
$isOwnerPatient = ($role === 'patient' && (int) $appointment['patient_id'] === $userId);
$isOwnerDoctor  = ($role === 'doctor' && (int) $appointment['doctor_id'] === $userId);
$isStaffAdmin   = in_array($role, ['admin', 'staff'], true);

switch ($action) {
    case 'confirm':
        if (!$isStaffAdmin && !$isOwnerDoctor) {
            jsonResponse(false, 'Only the assigned doctor, staff, or admin can confirm appointments.', null, 403);
        }
        break;

    case 'cancel':
        if (!$isOwnerPatient && !$isStaffAdmin) {
            jsonResponse(false, 'You can only cancel your own appointments.', null, 403);
        }
        break;

    case 'reschedule':
        if (!$isOwnerPatient && !$isStaffAdmin) {
            jsonResponse(false, 'You can only reschedule your own appointments.', null, 403);
        }
        if ($newSlotId <= 0) {
            jsonResponse(false, 'new_slot_id is required for rescheduling.', null, 422);
        }
        break;

    case 'complete':
        if (!$isOwnerDoctor && !$isStaffAdmin) {
            jsonResponse(false, 'Only the assigned doctor or staff can mark as completed.', null, 403);
        }
        break;

    case 'no_show':
        if (!$isOwnerDoctor && !$isStaffAdmin) {
            jsonResponse(false, 'Only the assigned doctor, staff, or admin can mark no-show.', null, 403);
        }
        break;
}

// ---- Execute action ----
try {
    $pdo->beginTransaction();

    switch ($action) {

        // ==================== CONFIRM ====================
        case 'confirm':
            if (!in_array($appointment['status'], ['pending', 'rescheduled'], true)) {
                $pdo->rollBack();
                jsonResponse(false, 'Only pending or rescheduled appointments can be confirmed.', null, 422);
            }

            $pdo->prepare('UPDATE appointments SET status = :s, updated_at = NOW() WHERE id = :id')
                ->execute([':s' => 'confirmed', ':id' => $appointmentId]);

            // Notify patient
            logNotification($pdo, $appointment['patient_id'], $appointmentId, 'system',
                'Appointment Confirmed',
                'Your appointment on ' . formatDate($appointment['appointment_date']) . ' at ' . formatTime($appointment['start_time']) . ' has been confirmed.',
                'sent');
            break;

        // ==================== CANCEL ====================
        case 'cancel':
            if (in_array($appointment['status'], ['completed', 'cancelled'], true)) {
                $pdo->rollBack();
                jsonResponse(false, 'This appointment cannot be cancelled.', null, 422);
            }

            // Enforce cancellation window for patients
            if ($isOwnerPatient) {
                $windowHours = 24; // default
                $wStmt = $pdo->prepare("SELECT setting_value FROM clinic_settings WHERE setting_key = 'cancellation_window_hours' LIMIT 1");
                $wStmt->execute();
                $wRow = $wStmt->fetch();
                if ($wRow && is_numeric($wRow['setting_value'])) {
                    $windowHours = (int) $wRow['setting_value'];
                }
                if ($windowHours > 0) {
                    $aptDateTime = $appointment['appointment_date'] . ' ' . $appointment['start_time'];
                    $aptTs = strtotime($aptDateTime);
                    $nowTs = time();
                    $hoursUntil = ($aptTs - $nowTs) / 3600;
                    if ($hoursUntil < $windowHours) {
                        $pdo->rollBack();
                        jsonResponse(false, "Cancellations must be made at least {$windowHours} hours before the appointment.", null, 422);
                    }
                }
            }

            $updateNotes = $appointment['notes'];
            if ($notes) {
                $updateNotes = ($updateNotes ? $updateNotes . "\n" : '') . '[Cancellation] ' . $notes;
            }

            $pdo->prepare('UPDATE appointments SET status = :s, notes = :n, updated_at = NOW() WHERE id = :id')
                ->execute([':s' => 'cancelled', ':n' => $updateNotes, ':id' => $appointmentId]);

            // Release the old slot
            $pdo->prepare('UPDATE time_slots SET is_available = 1 WHERE id = :sid')
                ->execute([':sid' => $appointment['slot_id']]);

            // Notify
            $notifyTarget = $isOwnerPatient ? $appointment['doctor_id'] : $appointment['patient_id'];
            logNotification($pdo, $notifyTarget, $appointmentId, 'system',
                'Appointment Cancelled',
                'The appointment on ' . formatDate($appointment['appointment_date']) . ' at ' . formatTime($appointment['start_time']) . ' has been cancelled.',
                'sent');
            break;

        // ==================== RESCHEDULE ====================
        case 'reschedule':
            if (in_array($appointment['status'], ['completed', 'cancelled'], true)) {
                $pdo->rollBack();
                jsonResponse(false, 'This appointment cannot be rescheduled.', null, 422);
            }

            // Validate new slot
            $newSlotStmt = $pdo->prepare('SELECT * FROM time_slots WHERE id = :id AND is_available = 1 LIMIT 1');
            $newSlotStmt->execute([':id' => $newSlotId]);
            $newSlot = $newSlotStmt->fetch();

            if (!$newSlot) {
                $pdo->rollBack();
                jsonResponse(false, 'The selected new time slot is not available.', null, 409);
            }

            if ((int) $newSlot['doctor_id'] !== (int) $appointment['doctor_id']) {
                $pdo->rollBack();
                jsonResponse(false, 'New slot must belong to the same doctor.', null, 422);
            }

            // Update appointment
            $pdo->prepare(
                'UPDATE appointments SET
                    slot_id = :sid, appointment_date = :adate, start_time = :stime,
                    status = :s, updated_at = NOW()
                 WHERE id = :id'
            )->execute([
                ':sid'   => $newSlotId,
                ':adate' => $newSlot['slot_date'],
                ':stime' => $newSlot['start_time'],
                ':s'     => 'rescheduled',
                ':id'    => $appointmentId,
            ]);

            // Release old slot
            $pdo->prepare('UPDATE time_slots SET is_available = 1 WHERE id = :sid')
                ->execute([':sid' => $appointment['slot_id']]);

            // Lock new slot
            $pdo->prepare('UPDATE time_slots SET is_available = 0 WHERE id = :sid')
                ->execute([':sid' => $newSlotId]);

            // Notify
            $notifyTarget = $isOwnerPatient ? $appointment['doctor_id'] : $appointment['patient_id'];
            logNotification($pdo, $notifyTarget, $appointmentId, 'system',
                'Appointment Rescheduled',
                'The appointment has been rescheduled to ' . formatDate($newSlot['slot_date']) . ' at ' . formatTime($newSlot['start_time']) . '.',
                'sent');
            break;

        // ==================== COMPLETE ====================
        case 'complete':
            if ($appointment['status'] !== 'confirmed') {
                $pdo->rollBack();
                jsonResponse(false, 'Only confirmed appointments can be marked as completed.', null, 422);
            }

            $updateNotes = $appointment['notes'];
            if ($notes) {
                $updateNotes = ($updateNotes ? $updateNotes . "\n" : '') . '[Doctor Notes] ' . $notes;
            }

            $pdo->prepare('UPDATE appointments SET status = :s, notes = :n, updated_at = NOW() WHERE id = :id')
                ->execute([':s' => 'completed', ':n' => $updateNotes, ':id' => $appointmentId]);

            // Notify patient
            logNotification($pdo, $appointment['patient_id'], $appointmentId, 'system',
                'Appointment Completed',
                'Your appointment on ' . formatDate($appointment['appointment_date']) . ' has been marked as completed. You can now leave feedback.',
                'sent');
            break;

        // ==================== NO SHOW ====================
        case 'no_show':
            if ($appointment['status'] !== 'confirmed') {
                $pdo->rollBack();
                jsonResponse(false, 'Only confirmed appointments can be marked as no-show.', null, 422);
            }

            $pdo->prepare('UPDATE appointments SET status = :s, updated_at = NOW() WHERE id = :id')
                ->execute([':s' => 'no_show', ':id' => $appointmentId]);

            // Release the slot
            $pdo->prepare('UPDATE time_slots SET is_available = 1 WHERE id = :sid')
                ->execute([':sid' => $appointment['slot_id']]);

            // Notify patient
            logNotification($pdo, $appointment['patient_id'], $appointmentId, 'system',
                'Marked as No-Show',
                'You were marked as a no-show for your appointment on ' . formatDate($appointment['appointment_date']) . ' at ' . formatTime($appointment['start_time']) . '.',
                'sent');
            break;
    }

    $pdo->commit();

    $actionPast = [
        'confirm'    => 'confirmed',
        'cancel'     => 'cancelled',
        'reschedule' => 'rescheduled',
        'complete'   => 'completed',
        'no_show'    => 'marked as no-show',
    ];

    // --- Send email notifications (non-blocking) ---
    try {
        // Fetch names/emails
        $pStmt = $pdo->prepare('SELECT full_name, email FROM users WHERE id = :id LIMIT 1');
        $pStmt->execute([':id' => $appointment['patient_id']]);
        $patientInfo = $pStmt->fetch();

        $dStmt = $pdo->prepare('SELECT full_name, email FROM users WHERE id = :id LIMIT 1');
        $dStmt->execute([':id' => $appointment['doctor_id']]);
        $doctorInfo = $dStmt->fetch();

        if ($patientInfo && $doctorInfo) {
            $fmtDate = formatDate($appointment['appointment_date']);
            $fmtTime = formatTime($appointment['start_time']);

            switch ($action) {
                case 'confirm':
                    $html = emailAppointmentConfirmation($patientInfo['full_name'], $doctorInfo['full_name'], $fmtDate, $fmtTime, $appointment['reason_for_visit'] ?? '');
                    sendMediQueueEmail($patientInfo['email'], $patientInfo['full_name'], 'Appointment Confirmed — ' . $fmtDate, $html);
                    break;

                case 'cancel':
                    $html = emailAppointmentCancellation($patientInfo['full_name'], $doctorInfo['full_name'], $fmtDate, $fmtTime);
                    sendMediQueueEmail($patientInfo['email'], $patientInfo['full_name'], 'Appointment Cancelled — ' . $fmtDate, $html);
                    sendMediQueueEmail($doctorInfo['email'], $doctorInfo['full_name'], 'Appointment Cancelled — ' . $patientInfo['full_name'], $html);
                    break;

                case 'reschedule':
                    $newFmtDate = formatDate($newSlot['slot_date']);
                    $newFmtTime = formatTime($newSlot['start_time']);
                    $html = emailAppointmentRescheduled($patientInfo['full_name'], $doctorInfo['full_name'], $newFmtDate, $newFmtTime);
                    sendMediQueueEmail($patientInfo['email'], $patientInfo['full_name'], 'Appointment Rescheduled — ' . $newFmtDate, $html);
                    sendMediQueueEmail($doctorInfo['email'], $doctorInfo['full_name'], 'Appointment Rescheduled — ' . $patientInfo['full_name'], $html);
                    break;

                case 'complete':
                    // No specific template for completion, but notify patient
                    $html = emailAppointmentConfirmation($patientInfo['full_name'], $doctorInfo['full_name'], $fmtDate, $fmtTime);
                    sendMediQueueEmail($patientInfo['email'], $patientInfo['full_name'], 'Appointment Completed — You can now leave feedback', $html);
                    break;
            }
        }
    } catch (Exception $mailErr) {
        error_log('[MediQueue] Update email failed: ' . $mailErr->getMessage());
    }

    logAudit($pdo, 'appointment.' . $action, 'appointment', $appointmentId, 'Appointment ' . $actionPast[$action] . ' by user ID ' . $userId);

    jsonResponse(true, 'Appointment ' . $actionPast[$action] . ' successfully.');

} catch (Exception $e) {
    $pdo->rollBack();
    jsonResponse(false, 'Failed to update appointment. Please try again.', null, 500);
}
?>
