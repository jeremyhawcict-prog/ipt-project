<?php
/**
 * MediQueue — Appointments By Status API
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

$sql = "SELECT status, COUNT(*) as count 
        FROM appointments 
        GROUP BY status";

$stmt = $pdo->query($sql);
$results = $stmt->fetchAll(PDO::FETCH_ASSOC);

$labels = [];
$data = [];

foreach ($results as $r) {
    $labels[] = ucfirst($r['status']);
    $data[] = (int) $r['count'];
}

jsonResponse(true, 'Status breakdown retrieved', ['labels' => $labels, 'data' => $data]);
?>
