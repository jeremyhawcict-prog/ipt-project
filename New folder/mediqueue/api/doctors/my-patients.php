<?php
/**
 * MediQueue — Doctor's My Patients API
 * GET — Returns list of unique patients seen by this doctor
 */

require_once __DIR__ . '/../../includes/config.php';
require_once __DIR__ . '/../../includes/auth.php';
require_once __DIR__ . '/../../includes/functions.php';

if ($_SERVER['REQUEST_METHOD'] !== 'GET') {
    jsonResponse(false, 'Method not allowed.', null, 405);
}

requireLogin();
requireRole(['doctor']);

$doctorId = $_SESSION['user_id'];

// Get unique patients
$sql = "SELECT 
            p.id AS patient_id, 
            p.full_name, 
            p.phone,
            p.email,
            p.profile_photo,
            COUNT(a.id) AS total_visits,
            MAX(a.appointment_date) AS last_visit_date
        FROM appointments a
        JOIN users p ON a.patient_id = p.id
        WHERE a.doctor_id = :did AND a.status NOT IN ('cancelled')
        GROUP BY p.id, p.full_name, p.phone, p.email, p.profile_photo
        ORDER BY last_visit_date DESC";

$stmt = $pdo->prepare($sql);
$stmt->execute([':did' => $doctorId]);
$patients = $stmt->fetchAll();

foreach ($patients as &$pat) {
    $pat['last_visit_formatted'] = $pat['last_visit_date'] ? formatDate($pat['last_visit_date']) : 'Never';
}
unset($pat);

jsonResponse(true, 'Patients retrieved.', ['patients' => $patients]);
?>
