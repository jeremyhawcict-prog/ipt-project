<?php
/**
 * MediQueue — Appointment Summary Report API
 * GET ?from=YYYY-MM-DD&to=YYYY-MM-DD
 */

require_once __DIR__ . '/../../includes/config.php';
require_once __DIR__ . '/../../includes/auth.php';
require_once __DIR__ . '/../../includes/functions.php';

if ($_SERVER['REQUEST_METHOD'] !== 'GET') {
	jsonResponse(false, 'Method not allowed.', null, 405);
}

requireLogin();
requireRole(['admin', 'staff']);

$from = isset($_GET['from']) ? sanitize($_GET['from']) : date('Y-m-d', strtotime('-30 days'));
$to   = isset($_GET['to']) ? sanitize($_GET['to']) : date('Y-m-d');

if (!validateDate($from) || !validateDate($to)) {
	jsonResponse(false, 'Invalid date range.', null, 422);
}

if ($from > $to) {
	jsonResponse(false, 'The start date must be before or equal to the end date.', null, 422);
}

$sql = "SELECT appointment_date, status, COUNT(*) AS total
		FROM appointments
		WHERE appointment_date BETWEEN :from_date AND :to_date
		GROUP BY appointment_date, status
		ORDER BY appointment_date ASC";

$stmt = $pdo->prepare($sql);
$stmt->execute([
	':from_date' => $from,
	':to_date'   => $to,
]);

$rows = $stmt->fetchAll();

$totals = [
	'total' => 0,
	'pending' => 0,
	'confirmed' => 0,
	'completed' => 0,
	'cancelled' => 0,
	'rescheduled' => 0,
];

$dailyMap = [];

foreach ($rows as $row) {
	$date = $row['appointment_date'];
	$status = $row['status'];
	$count = (int) $row['total'];

	$totals['total'] += $count;
	if (isset($totals[$status])) {
		$totals[$status] += $count;
	}

	if (!isset($dailyMap[$date])) {
		$dailyMap[$date] = [
			'date' => $date,
			'total' => 0,
			'pending' => 0,
			'confirmed' => 0,
			'completed' => 0,
			'cancelled' => 0,
			'rescheduled' => 0,
		];
	}

	$dailyMap[$date]['total'] += $count;
	if (isset($dailyMap[$date][$status])) {
		$dailyMap[$date][$status] += $count;
	}
}

$labels = [];
$chartData = [];
$daily = [];

$cursor = new DateTime($from);
$end = new DateTime($to);

while ($cursor <= $end) {
	$dateKey = $cursor->format('Y-m-d');

	if (!isset($dailyMap[$dateKey])) {
		$dailyMap[$dateKey] = [
			'date' => $dateKey,
			'total' => 0,
			'pending' => 0,
			'confirmed' => 0,
			'completed' => 0,
			'cancelled' => 0,
			'rescheduled' => 0,
		];
	}

	$labels[] = $cursor->format('M j');
	$chartData[] = $dailyMap[$dateKey]['total'];
	$daily[] = $dailyMap[$dateKey];

	$cursor->modify('+1 day');
}

jsonResponse(true, 'Appointment summary generated.', [
	'from' => $from,
	'to' => $to,
	'totals' => $totals,
	'daily' => $daily,
	'chart' => [
		'labels' => $labels,
		'data' => $chartData,
	],
]);

?>
