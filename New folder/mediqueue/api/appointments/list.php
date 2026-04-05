<?php
/**
 * MediQueue — List Appointments API
 * GET ?status=&date=&page=1&limit=10
 * Returns appointments scoped by the current user's role.
 */

require_once __DIR__ . '/../../includes/config.php';
require_once __DIR__ . '/../../includes/auth.php';
require_once __DIR__ . '/../../includes/functions.php';

if ($_SERVER['REQUEST_METHOD'] !== 'GET') {
    jsonResponse(false, 'Method not allowed.', null, 405);
}

requireLogin();

$userId = $_SESSION['user_id'];
$role   = $_SESSION['user_role'];

$status = isset($_GET['status']) ? sanitize($_GET['status']) : '';
$date   = isset($_GET['date']) ? sanitize($_GET['date']) : '';
$page   = isset($_GET['page']) ? max(1, (int) $_GET['page']) : 1;
$limit  = isset($_GET['limit']) ? max(1, min(50, (int) $_GET['limit'])) : 10;

// Build WHERE
$where  = [];
$params = [];

// Scope by role
if ($role === 'patient') {
    $where[]           = 'a.patient_id = :uid';
    $params[':uid']    = $userId;
} elseif ($role === 'doctor') {
    $where[]           = 'a.doctor_id = :uid';
    $params[':uid']    = $userId;
}
// admin/staff see all — no scope filter

// Optional filters
if ($status !== '' && in_array($status, ['pending', 'confirmed', 'completed', 'cancelled', 'rescheduled'], true)) {
    $where[]              = 'a.status = :status';
    $params[':status']    = $status;
}

if ($date !== '' && preg_match('/^\d{4}-\d{2}-\d{2}$/', $date)) {
    $where[]           = 'a.appointment_date = :adate';
    $params[':adate']  = $date;
}

$whereSql = count($where) > 0 ? 'WHERE ' . implode(' AND ', $where) : '';

// Count total
$countSql = "SELECT COUNT(*) FROM appointments a {$whereSql}";
$countStmt = $pdo->prepare($countSql);
$countStmt->execute($params);
$total = (int) $countStmt->fetchColumn();

$pagination = paginate($total, $limit, $page);

// Fetch appointments
$sql = "SELECT
            a.id,
            a.appointment_date,
            a.start_time,
            a.status,
            a.reason_for_visit,
            a.notes,
            a.created_at,
            a.updated_at,
            a.slot_id,
            p.id AS patient_id,
            p.full_name AS patient_name,
            p.email AS patient_email,
            p.phone AS patient_phone,
            p.profile_photo AS patient_photo,
            d.id AS doctor_id,
            d.full_name AS doctor_name,
            d.email AS doctor_email,
            d.profile_photo AS doctor_photo,
            dp.specialization,
            ts.start_time AS slot_start,
            ts.end_time AS slot_end,
            CASE WHEN fb.id IS NULL THEN 0 ELSE 1 END AS has_feedback
        FROM appointments a
        JOIN users p ON p.id = a.patient_id
        JOIN users d ON d.id = a.doctor_id
        LEFT JOIN doctor_profiles dp ON dp.user_id = a.doctor_id
        LEFT JOIN time_slots ts ON ts.id = a.slot_id
        LEFT JOIN feedback fb ON fb.appointment_id = a.id
        {$whereSql}
        ORDER BY a.appointment_date DESC, a.start_time DESC
        LIMIT :lim OFFSET :off";

$stmt = $pdo->prepare($sql);
foreach ($params as $k => $v) {
    $stmt->bindValue($k, $v);
}
$stmt->bindValue(':lim', $pagination['per_page'], PDO::PARAM_INT);
$stmt->bindValue(':off', $pagination['offset'], PDO::PARAM_INT);
$stmt->execute();

$appointments = $stmt->fetchAll();

// Format
foreach ($appointments as &$apt) {
    $apt['appointment_date_formatted'] = formatDate($apt['appointment_date']);
    $apt['start_time_formatted']       = formatTime($apt['start_time']);
    $apt['slot_start_formatted']       = $apt['slot_start'] ? formatTime($apt['slot_start']) : '';
    $apt['slot_end_formatted']         = $apt['slot_end'] ? formatTime($apt['slot_end']) : '';
    $apt['created_at_formatted']       = formatDate($apt['created_at']);
    $apt['has_feedback']               = (int) $apt['has_feedback'] === 1;
}
unset($apt);

jsonResponse(true, 'Appointments retrieved.', [
    'appointments' => $appointments,
    'pagination'   => $pagination,
]);
?>
