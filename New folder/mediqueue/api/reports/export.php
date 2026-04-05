<?php
/**
 * MediQueue — Export Reports API
 * GET ?type={appointments|cancellations|performance}&from=YYYY-MM-DD&to=YYYY-MM-DD
 */

require_once __DIR__ . '/../../includes/config.php';
require_once __DIR__ . '/../../includes/auth.php';
require_once __DIR__ . '/../../includes/functions.php';

if ($_SERVER['REQUEST_METHOD'] !== 'GET') {
    jsonResponse(false, 'Method not allowed.', null, 405);
}

requireLogin();
requireRole(['admin', 'staff']);

$type = isset($_GET['type']) ? sanitize($_GET['type']) : 'appointments';
$from = isset($_GET['from']) ? sanitize($_GET['from']) : date('Y-m-d', strtotime('-30 days'));
$to   = isset($_GET['to']) ? sanitize($_GET['to']) : date('Y-m-d');

if (!validateDate($from) || !validateDate($to)) {
    die('Invalid date range.');
}

$filename = "mediqueue_export_{$type}_" . date('Ymd_His') . ".csv";

// Set CSV headers
header('Content-Type: text/csv; charset=utf-8');
header('Content-Disposition: attachment; filename="' . $filename . '"');
header('Pragma: no-cache');
header('Expires: 0');

$output = fopen('php://output', 'w');

if ($type === 'appointments' || $type === 'cancellations') {
    fputcsv($output, ['Appointment ID', 'Date', 'Time', 'Patient Name', 'Patient Email', 'Doctor Name', 'Doctor Specialization', 'Status', 'Reason for Visit', 'Notes']);
    
    $statusFilter = ($type === 'cancellations') ? "AND a.status = 'cancelled'" : "";
    
    $sql = "SELECT a.id, a.appointment_date, a.start_time, 
                   p.full_name as patient_name, p.email as patient_email,
                   d.full_name as doctor_name, dp.specialization,
                   a.status, a.reason_for_visit, a.notes
            FROM appointments a
            JOIN users p ON a.patient_id = p.id
            JOIN users d ON a.doctor_id = d.id
            LEFT JOIN doctor_profiles dp ON d.id = dp.user_id
            WHERE a.appointment_date BETWEEN :from_date AND :to_date
            $statusFilter
            ORDER BY a.appointment_date DESC, a.start_time DESC";
            
    $stmt = $pdo->prepare($sql);
    $stmt->execute([':from_date' => $from, ':to_date' => $to]);
    
    while ($row = $stmt->fetch(PDO::FETCH_ASSOC)) {
        fputcsv($output, [
            $row['id'],
            $row['appointment_date'],
            $row['start_time'],
            $row['patient_name'],
            $row['patient_email'],
            $row['doctor_name'],
            $row['specialization'],
            ucfirst($row['status']),
            $row['reason_for_visit'] ?? 'N/A',
            $row['notes'] ?? 'N/A'
        ]);
    }

} elseif ($type === 'performance') {
    fputcsv($output, ['Doctor Name', 'Specialization', 'Total Appointments', 'Completed', 'Cancelled', 'No Shows / Pending']);
    
    $sql = "SELECT d.full_name as doctor_name, dp.specialization,
                   COUNT(a.id) as total_appointments,
                   SUM(CASE WHEN a.status = 'completed' THEN 1 ELSE 0 END) as completed,
                   SUM(CASE WHEN a.status = 'cancelled' THEN 1 ELSE 0 END) as cancelled,
                   SUM(CASE WHEN a.status IN ('pending', 'confirmed', 'rescheduled') THEN 1 ELSE 0 END) as other_status
            FROM users d
            JOIN doctor_profiles dp ON d.id = dp.user_id
            LEFT JOIN appointments a ON d.id = a.doctor_id AND a.appointment_date BETWEEN :from_date AND :to_date
            WHERE d.role = 'doctor'
            GROUP BY d.id
            ORDER BY completed DESC";
            
    $stmt = $pdo->prepare($sql);
    $stmt->execute([':from_date' => $from, ':to_date' => $to]);
    
    while ($row = $stmt->fetch(PDO::FETCH_ASSOC)) {
        fputcsv($output, [
            $row['doctor_name'],
            $row['specialization'] ?? 'N/A',
            $row['total_appointments'],
            $row['completed'],
            $row['cancelled'],
            $row['other_status']
        ]);
    }
} else {
    fputcsv($output, ['Error: Invalid Export Type']);
}

fclose($output);
exit();
?>
