<?php
/**
 * MediQueue — Doctors Report (for reports page Doctors tab)
 * GET api/reports/doctors.php
 *
 * Returns: { doctors: [ { full_name, specialization, total_appointments, completed, avg_rating } ] }
 */

require_once __DIR__ . '/../../includes/api_guard.php';

guardApi('GET', true, false, ['admin', 'staff']);

$doctors = getDB()->query(
    "SELECT u.full_name,
            dp.specialization,
            COUNT(a.id) AS total_appointments,
            SUM(CASE WHEN a.status = 'completed' THEN 1 ELSE 0 END) AS completed,
            COALESCE(AVG(f.rating), 0) AS avg_rating
     FROM users u
     LEFT JOIN doctor_profiles dp ON dp.user_id = u.id
     LEFT JOIN appointments a ON a.doctor_id = u.id
     LEFT JOIN feedback f ON f.appointment_id = a.id
     WHERE u.role = 'doctor'
     GROUP BY u.id
     ORDER BY total_appointments DESC"
)->fetchAll();

foreach ($doctors as &$d) {
    $d['total_appointments'] = (int) $d['total_appointments'];
    $d['completed']          = (int) $d['completed'];
    $d['avg_rating']         = round((float) $d['avg_rating'], 1);
}

jsonSuccess(['doctors' => $doctors]);
