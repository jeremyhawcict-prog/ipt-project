<?php
/**
 * MediQueue — Appointments Trend API
 * GET ?days=30
 */

require_once __DIR__ . '/../../includes/config.php';
require_once __DIR__ . '/../../includes/auth.php';
require_once __DIR__ . '/../../includes/functions.php';

if ($_SERVER['REQUEST_METHOD'] !== 'GET') {
    jsonResponse(false, 'Method not allowed.', null, 405);
}

requireLogin();
requireRole(['admin', 'staff']);

$days = isset($_GET['days']) ? max(1, min(365, (int) $_GET['days'])) : 30;

$sql = "SELECT appointment_date, COUNT(*) as apt_count 
        FROM appointments 
        WHERE appointment_date >= DATE_SUB(CURDATE(), INTERVAL :days DAY)
        GROUP BY appointment_date
        ORDER BY appointment_date ASC";

$stmt = $pdo->prepare($sql);
$stmt->bindValue(':days', $days, PDO::PARAM_INT);
$stmt->execute();

$trend = $stmt->fetchAll();

// Fill in missing dates with 0
$data = [];
$labels = [];
$counts = [];

$currentDate = new DateTime("-$days days");
$endDate = new DateTime();

$map = [];
foreach ($trend as $row) {
    $map[$row['appointment_date']] = (int) $row['apt_count'];
}

while ($currentDate <= $endDate) {
    $dateStr = $currentDate->format('Y-m-d');
    $labels[] = $currentDate->format('M j');
    $counts[] = isset($map[$dateStr]) ? $map[$dateStr] : 0;
    $currentDate->modify('+1 day');
}

jsonResponse(true, 'Trend retrieved', ['labels' => $labels, 'data' => $counts]);
?>
