<?php
/**
 * MediQueue — Doctor Availability API
 * GET ?doctor_id=&date=YYYY-MM-DD
 * Returns available time slots for a specific doctor on a given date.
 * 
 * SMART LOGIC:
 * 1. Check if doctor exists and is active
 * 2. If slots don't exist for that date, GENERATE them on-demand
 * 3. Return slots that are NOT booked (is_available = 1)
 */

require_once __DIR__ . '/../../includes/config.php';
require_once __DIR__ . '/../../includes/auth.php';
require_once __DIR__ . '/../../includes/functions.php';
require_once __DIR__ . '/../../includes/logger.php';

if ($_SERVER['REQUEST_METHOD'] !== 'GET') {
    jsonResponse(false, 'Method not allowed.', null, 405);
}

$doctorId = isset($_GET['doctor_id']) ? (int) $_GET['doctor_id'] : 0;
$date     = isset($_GET['date']) ? sanitize($_GET['date']) : '';

if ($doctorId <= 0) {
    jsonResponse(false, 'doctor_id is required.', null, 400);
}

if (empty($date) || !preg_match('/^\d{4}-\d{2}-\d{2}$/', $date)) {
    jsonResponse(false, 'A valid date (YYYY-MM-DD) is required.', null, 400);
}

// Verify date is not in the past
if (strtotime($date) < strtotime('today')) {
    jsonResponse(false, 'Cannot book appointments for past dates.', null, 422);
}

// Get doctor and verify exists + is active
$docStmt = $pdo->prepare('SELECT id, full_name FROM users WHERE id = :id AND role = :role AND is_active = 1 LIMIT 1');
$docStmt->execute([':id' => $doctorId, ':role' => 'doctor']);
$doctor = $docStmt->fetch();

if (!$doctor) {
    jsonResponse(false, 'Doctor not found or inactive.', null, 404);
}

try {
    // Check if any slots exist for this doctor on this date
    $checkStmt = $pdo->prepare('SELECT COUNT(*) as cnt FROM time_slots WHERE doctor_id = :did AND slot_date = :sdate');
    $checkStmt->execute([':did' => $doctorId, ':sdate' => $date]);
    $result = $checkStmt->fetch();
    $slotCount = (int) $result['cnt'];

    // If NO slots exist for this date, GENERATE them on-demand
    if ($slotCount === 0) {
        // Get doctor's profile to respect available days
        $profStmt = $pdo->prepare('SELECT available_days, consultation_duration FROM doctor_profiles WHERE user_id = :uid LIMIT 1');
        $profStmt->execute([':uid' => $doctorId]);
        $profile = $profStmt->fetch();

        $availableDays = [];
        if ($profile && $profile['available_days']) {
            $availableDays = json_decode($profile['available_days'], true) ?: [];
        }

        $durationMinutes = ($profile && $profile['consultation_duration']) ? (int)$profile['consultation_duration'] : 30;

        // Check if doctor works on this day of the week
        $dayOfWeek = date('l', strtotime($date));
        if (!empty($availableDays) && !in_array($dayOfWeek, $availableDays)) {
            jsonResponse(true, 'Available slots retrieved.', [
                'doctor_name'    => $doctor['full_name'],
                'date'           => $date,
                'date_formatted' => formatDate($date),
                'slots'          => [],
                'total_slots'    => 0,
                'note'           => 'Doctor is not available on ' . $dayOfWeek . 's',
            ]);
            exit;
        }

        // Generate slots for this date
        $startHour = 9;
        $endHour = 17;
        $breakStart = 12;
        $breakEnd = 13;

        $pdo->beginTransaction();

        $slotsGenerated = 0;
        $slotMinutes = $startHour * 60;
        $endMinutes = $endHour * 60;

        while ($slotMinutes + $durationMinutes <= $endMinutes) {
            $slotStartHour = floor($slotMinutes / 60);
            $slotStartMin = $slotMinutes % 60;
            $slotEndMinutes = $slotMinutes + $durationMinutes;
            $slotEndHour = floor($slotEndMinutes / 60);
            $slotEndMin = $slotEndMinutes % 60;

            // Skip lunch break
            if ($slotStartHour >= $breakStart && $slotStartHour < $breakEnd) {
                $slotMinutes = $breakEnd * 60;
                continue;
            }

            $startTime = sprintf('%02d:%02d:00', $slotStartHour, $slotStartMin);
            $endTime = sprintf('%02d:%02d:00', $slotEndHour, $slotEndMin);

            $insertStmt = $pdo->prepare(
                'INSERT IGNORE INTO time_slots (doctor_id, slot_date, start_time, end_time, is_available, created_at)
                 VALUES (:did, :sdate, :stime, :etime, 1, NOW())'
            );
            $insertStmt->execute([
                ':did' => $doctorId,
                ':sdate' => $date,
                ':stime' => $startTime,
                ':etime' => $endTime,
            ]);

            if ($insertStmt->rowCount() > 0) {
                $slotsGenerated++;
            }

            $slotMinutes += $durationMinutes;
        }

        $pdo->commit();

        logInfo('Slots auto-generated', [
            'doctor_id' => $doctorId,
            'date' => $date,
            'slots_generated' => $slotsGenerated,
        ]);
    }

    // Now fetch ALL available slots (not booked)
    // A slot is "available" if:
    // 1. It belongs to this doctor
    // 2. It's on the requested date
    // 3. is_available = 1 (hasn't been marked as booked yet)
    $sql = "SELECT 
                ts.id, 
                ts.start_time, 
                ts.end_time,
                ts.is_available,
                CASE WHEN a.id IS NOT NULL THEN 1 ELSE 0 END as is_booked
            FROM time_slots ts
            LEFT JOIN appointments a ON a.slot_id = ts.id AND a.status NOT IN ('cancelled')
            WHERE ts.doctor_id = :did 
              AND ts.slot_date = :sdate
            ORDER BY ts.start_time ASC";

    $stmt = $pdo->prepare($sql);
    $stmt->execute([':did' => $doctorId, ':sdate' => $date]);
    $allSlots = $stmt->fetchAll();

    // Filter to only available slots (not booked)
    $availableSlots = [];
    foreach ($allSlots as $slot) {
        // Slot is available if:
        // - is_available flag is 1 (not manually marked unavailable)
        // - AND there's no active booking for this slot
        if ((int)$slot['is_available'] === 1 && (int)$slot['is_booked'] === 0) {
            $availableSlots[] = [
                'id' => $slot['id'],
                'start_time' => $slot['start_time'],
                'end_time' => $slot['end_time'],
                'start_time_formatted' => formatTime($slot['start_time']),
                'end_time_formatted' => formatTime($slot['end_time']),
            ];
        }
    }

    jsonResponse(true, 'Available slots retrieved.', [
        'doctor_name'    => $doctor['full_name'],
        'date'           => $date,
        'date_formatted' => formatDate($date),
        'slots'          => $availableSlots,
        'total_slots'    => count($availableSlots),
    ]);

} catch (Exception $e) {
    logError('Availability check failed', ['doctor_id' => $doctorId, 'date' => $date, 'error' => $e->getMessage()]);
    jsonResponse(false, 'Failed to retrieve availability.', null, 500);
}
?>
