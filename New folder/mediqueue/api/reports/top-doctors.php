<?php
/**
 * MediQueue — Top Doctors API
 * GET
 */

require_once __DIR__ . '/../../includes/config.php';
require_once __DIR__ . '/../../includes/auth.php';
require_once __DIR__ . '/../../includes/functions.php';

if ($_SERVER['REQUEST_METHOD'] !== 'GET') {
    jsonResponse(false, 'Method not allowed.', null, 405);
}

requireLogin();
requireRole(['admin', 'staff']);

$sql = "SELECT u.full_name, COUNT(a.id) as count 
        FROM appointments a
        JOIN users u ON a.doctor_id = u.id
        GROUP BY a.doctor_id, u.full_name
        ORDER BY count DESC
        LIMIT 5";

$stmt = $pdo->query($sql);
$results = $stmt->fetchAll(PDO::FETCH_ASSOC);

$labels = [];
$data = [];

foreach ($results as $r) {
    $labels[] = 'Dr. ' . explode(' ', $r['full_name'])[0];
    $data[] = (int) $r['count'];
}

jsonResponse(true, 'Top doctors retrieved', ['labels' => $labels, 'data' => $data]);
?>
