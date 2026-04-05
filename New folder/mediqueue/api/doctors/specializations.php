<?php
/**
 * MediQueue — Specializations List API
 * GET — returns distinct specializations for filter dropdowns.
 */

require_once __DIR__ . '/../../includes/config.php';
require_once __DIR__ . '/../../includes/functions.php';

if ($_SERVER['REQUEST_METHOD'] !== 'GET') {
    jsonResponse(false, 'Method not allowed.', null, 405);
}

$stmt = $pdo->query(
    "SELECT DISTINCT specialization
     FROM doctor_profiles
     WHERE specialization IS NOT NULL AND specialization != ''
     ORDER BY specialization ASC"
);

$specializations = [];
while ($row = $stmt->fetch()) {
    $specializations[] = $row['specialization'];
}

jsonResponse(true, 'Specializations retrieved.', ['specializations' => $specializations]);
?>
