<?php
/**
 * MediQueue — Overview Report (aggregated for reports page)
 * GET api/reports/overview.php
 *
 * Returns: { monthly, specializations, daily }
 */

require_once __DIR__ . '/../../includes/api_guard.php';

guardApi('GET', true, false, ['admin', 'staff']);

$db = getDB();

// Monthly appointments (last 12 months)
$monthly = $db->query(
    "SELECT DATE_FORMAT(appointment_date, '%Y-%m') AS month, COUNT(*) AS count
     FROM appointments
     WHERE appointment_date >= DATE_SUB(CURDATE(), INTERVAL 12 MONTH)
     GROUP BY month
     ORDER BY month ASC"
)->fetchAll();

// Specialization distribution
$specializations = $db->query(
    "SELECT COALESCE(dp.specialization, 'General') AS specialization, COUNT(a.id) AS count
     FROM appointments a
     JOIN time_slots ts ON a.slot_id = ts.id
     JOIN users u ON u.id = ts.doctor_id
     LEFT JOIN doctor_profiles dp ON dp.user_id = u.id
     GROUP BY dp.specialization
     ORDER BY count DESC"
)->fetchAll();

// Daily trend (last 30 days) — gap-filled
$daily = $db->query(
    "SELECT d.date, COALESCE(c.cnt, 0) AS count
     FROM (
       SELECT DATE_SUB(CURDATE(), INTERVAL n DAY) AS date
       FROM (
         SELECT  0 AS n UNION SELECT  1 UNION SELECT  2 UNION SELECT  3 UNION SELECT  4
         UNION SELECT  5 UNION SELECT  6 UNION SELECT  7 UNION SELECT  8 UNION SELECT  9
         UNION SELECT 10 UNION SELECT 11 UNION SELECT 12 UNION SELECT 13 UNION SELECT 14
         UNION SELECT 15 UNION SELECT 16 UNION SELECT 17 UNION SELECT 18 UNION SELECT 19
         UNION SELECT 20 UNION SELECT 21 UNION SELECT 22 UNION SELECT 23 UNION SELECT 24
         UNION SELECT 25 UNION SELECT 26 UNION SELECT 27 UNION SELECT 28 UNION SELECT 29
       ) nums
     ) d
     LEFT JOIN (
       SELECT appointment_date, COUNT(*) AS cnt FROM appointments GROUP BY appointment_date
     ) c ON c.appointment_date = d.date
     ORDER BY d.date ASC"
)->fetchAll();

jsonSuccess([
    'monthly'         => $monthly,
    'specializations' => $specializations,
    'daily'           => $daily,
]);
