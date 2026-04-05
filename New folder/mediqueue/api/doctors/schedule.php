<?php
/**
 * MediQueue — Fetch Doctor Weekly Schedule API
 * GET ?doctor_id=&week_start= (YYYY-MM-DD)
 */

require_once __DIR__ . '/../../includes/config.php';
require_once __DIR__ . '/../../includes/auth.php';
require_once __DIR__ . '/../../includes/functions.php';

if ($_SERVER['REQUEST_METHOD'] !== 'GET') {
    jsonResponse(false, 'Method not allowed.', null, 405);
}

requireLogin();

$doctorId  = isset($_GET['doctor_id']) ? (int) $_GET['doctor_id'] : 0;
$weekStart = isset($_GET['week_start']) ? sanitize($_GET['week_start']) : date('Y-m-d');

if ($doctorId <= 0) {
    jsonResponse(false, 'doctor_id is required.', null, 422);
}

// Calculate week end (start + 6 days)
$endDateStr = date('Y-m-d', strtotime($weekStart . ' + 6 days'));

$sql = "SELECT 
            ts.id AS slot_id,
            ts.slot_date,
            ts.start_time,
            ts.end_time,
            ts.is_available,
            a.id AS appointment_id,
            a.status,
            a.reason_for_visit,
            p.full_name AS patient_name
        FROM time_slots ts
        LEFT JOIN appointments a ON a.slot_id = ts.id AND a.status NOT IN ('cancelled')
        LEFT JOIN users p ON p.id = a.patient_id
        WHERE ts.doctor_id = :did AND ts.slot_date BETWEEN :dstart AND :dend
        ORDER BY ts.slot_date ASC, ts.start_time ASC";

$stmt = $pdo->prepare($sql);
$stmt->execute([
    ':did'    => $doctorId,
    ':dstart' => $weekStart,
    ':dend'   => $endDateStr
]);
$slots = $stmt->fetchAll();

// Group slots by date
$schedule = [];
$currentDate = new DateTime($weekStart);

// Initialize array keys for the whole week to ensure all 7 days exist even if empty
for ($i = 0; $i < 7; $i++) {
    $schedule[$currentDate->format('Y-m-d')] = [];
    $currentDate->modify('+1 day');
}

foreach ($slots as $slot) {
    $slot['start_time_formatted'] = formatTime($slot['start_time']);
    $slot['end_time_formatted']   = formatTime($slot['end_time']);
    $slot['is_available']         = (int) $slot['is_available'];
    
    $schedule[$slot['slot_date']][] = $slot;
}

jsonResponse(true, 'Schedule retrieved.', ['schedule' => $schedule]);
?>
