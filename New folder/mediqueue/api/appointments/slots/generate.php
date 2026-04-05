<?php
/**
 * MediQueue — Generate Time Slots API
 * POST (admin/staff only)
 * JSON: { doctor_id, from_date, to_date, start_hour, end_hour,
 *         duration_minutes, break_start, break_end }
 *
 * Generates time slots for a doctor across a date range,
 * respecting their available_days and a lunch break window.
 */

require_once __DIR__ . '/../../../includes/config.php';
require_once __DIR__ . '/../../../includes/auth.php';
require_once __DIR__ . '/../../../includes/functions.php';

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    jsonResponse(false, 'Method not allowed.', null, 405);
}

requireLogin();

$role = $_SESSION['user_role'] ?? '';
if (!in_array($role, ['admin', 'staff', 'doctor'], true)) {
    jsonResponse(false, 'Access denied.', null, 403);
}

$input = json_decode(file_get_contents('php://input'), true);
if (!$input) {
    jsonResponse(false, 'Invalid request body.', null, 400);
}

// Read and validate params
$doctorId        = isset($input['doctor_id']) ? (int) $input['doctor_id'] : 0;
$fromDate        = isset($input['from_date']) ? sanitize($input['from_date']) : (isset($input['start_date']) ? sanitize($input['start_date']) : '');
$toDate          = isset($input['to_date']) ? sanitize($input['to_date']) : (isset($input['end_date']) ? sanitize($input['end_date']) : '');
$startHour       = isset($input['start_hour']) ? (int) $input['start_hour'] : 9;
$endHour         = isset($input['end_hour']) ? (int) $input['end_hour'] : 17;
$durationMinutes = isset($input['duration_minutes']) ? (int) $input['duration_minutes'] : (isset($input['duration']) ? (int) $input['duration'] : 30);
$breakStart      = isset($input['break_start']) ? (int) $input['break_start'] : (isset($input['break_start_hour']) ? (int) $input['break_start_hour'] : 12);
$breakEnd        = isset($input['break_end']) ? (int) $input['break_end'] : (isset($input['break_end_hour']) ? (int) $input['break_end_hour'] : 13);

$errors = [];

if ($doctorId <= 0)                                   $errors[] = 'doctor_id is required.';
if (!preg_match('/^\d{4}-\d{2}-\d{2}$/', $fromDate))  $errors[] = 'from_date must be YYYY-MM-DD.';
if (!preg_match('/^\d{4}-\d{2}-\d{2}$/', $toDate))    $errors[] = 'to_date must be YYYY-MM-DD.';
if ($startHour < 0 || $startHour > 23)                 $errors[] = 'start_hour must be 0–23.';
if ($endHour <= $startHour || $endHour > 24)           $errors[] = 'end_hour must be after start_hour.';
if ($durationMinutes < 10 || $durationMinutes > 120)   $errors[] = 'duration_minutes must be 10–120.';
if ($fromDate > $toDate)                               $errors[] = 'from_date must be on or before to_date.';

if (!empty($errors)) {
    jsonResponse(false, 'Validation failed.', ['errors' => $errors], 422);
}

if ($role === 'doctor' && $doctorId !== (int) $_SESSION['user_id']) {
    jsonResponse(false, 'Doctors can only generate slots for their own account.', null, 403);
}

// Verify doctor exists
$docStmt = $pdo->prepare('SELECT id, full_name FROM users WHERE id = :id AND role = :role AND is_active = 1 LIMIT 1');
$docStmt->execute([':id' => $doctorId, ':role' => 'doctor']);
$doctor = $docStmt->fetch();

if (!$doctor) {
    jsonResponse(false, 'Doctor not found or inactive.', null, 404);
}

// Get available_days from doctor_profiles
$profStmt = $pdo->prepare('SELECT available_days FROM doctor_profiles WHERE user_id = :uid LIMIT 1');
$profStmt->execute([':uid' => $doctorId]);
$profile = $profStmt->fetch();

$availableDays = [];
if ($profile && $profile['available_days']) {
    $availableDays = json_decode($profile['available_days'], true) ?: [];
}

// Map day names to PHP's date('l') output for comparison
// available_days stores: ["Monday","Wednesday","Friday"]

// Prepare INSERT IGNORE statement
$insertSql = "INSERT IGNORE INTO time_slots (doctor_id, slot_date, start_time, end_time, is_available, created_at)
              VALUES (:did, :sdate, :stime, :etime, 1, NOW())";
$insertStmt = $pdo->prepare($insertSql);

$slotsCreated = 0;
$daysProcessed = 0;

$currentDate = new DateTime($fromDate);
$endDate     = new DateTime($toDate);
$endDate->modify('+1 day'); // inclusive

try {
    $pdo->beginTransaction();

    while ($currentDate < $endDate) {
        $dayName = $currentDate->format('l');
        $dateStr = $currentDate->format('Y-m-d');

        if (!empty($availableDays) && !in_array($dayName, $availableDays, true)) {
            $currentDate->modify('+1 day');
            continue;
        }

        $daysProcessed++;
        $slotMinutes = $startHour * 60;
        $endMinutes  = $endHour * 60;

        while ($slotMinutes + $durationMinutes <= $endMinutes) {
            $slotStartHour = floor($slotMinutes / 60);
            $slotStartMin  = $slotMinutes % 60;
            $slotEndMinutes = $slotMinutes + $durationMinutes;
            $slotEndHour    = floor($slotEndMinutes / 60);
            $slotEndMin     = $slotEndMinutes % 60;

            if ($slotStartHour >= $breakStart && $slotStartHour < $breakEnd) {
                $slotMinutes = $breakEnd * 60;
                continue;
            }

            $startTime = sprintf('%02d:%02d:00', $slotStartHour, $slotStartMin);
            $endTime   = sprintf('%02d:%02d:00', $slotEndHour, $slotEndMin);

            $insertStmt->execute([
                ':did'   => $doctorId,
                ':sdate' => $dateStr,
                ':stime' => $startTime,
                ':etime' => $endTime,
            ]);

            if ($insertStmt->rowCount() > 0) {
                $slotsCreated++;
            }
            $slotMinutes = $slotEndMinutes;
        }

        $currentDate->modify('+1 day');
    }

    $pdo->commit();
} catch (Exception $e) {
    if ($pdo->inTransaction()) {
        $pdo->rollBack();
    }
    jsonResponse(false, 'Database Error: ' . $e->getMessage(), null, 500);
}

jsonResponse(true, "{$slotsCreated} slots generated across {$daysProcessed} day(s) for {$doctor['full_name']}.", [
    'slots_created'  => $slotsCreated,
    'days_processed' => $daysProcessed,
    'doctor_name'    => $doctor['full_name'],
]);
?>
