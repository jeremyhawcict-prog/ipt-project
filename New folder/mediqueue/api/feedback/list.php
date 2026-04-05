<?php
/**
 * MediQueue — List Feedback API
 * GET ?doctor_id=
 * Public endpoint — no auth required.
 * Returns all feedback for a doctor with average rating and total reviews.
 */

require_once __DIR__ . '/../../includes/config.php';
require_once __DIR__ . '/../../includes/functions.php';

if ($_SERVER['REQUEST_METHOD'] !== 'GET') {
    jsonResponse(false, 'Method not allowed.', null, 405);
}

$doctorId = isset($_GET['doctor_id']) ? (int) $_GET['doctor_id'] : 0;

if ($doctorId <= 0) {
    jsonResponse(false, 'doctor_id is required.', null, 400);
}

// Verify doctor exists
$docStmt = $pdo->prepare('SELECT full_name FROM users WHERE id = :id AND role = :role LIMIT 1');
$docStmt->execute([':id' => $doctorId, ':role' => 'doctor']);
$doctor = $docStmt->fetch();

if (!$doctor) {
    jsonResponse(false, 'Doctor not found.', null, 404);
}

// Get aggregate stats
$statsStmt = $pdo->prepare(
    'SELECT ROUND(AVG(rating), 1) AS average_rating, COUNT(*) AS total_reviews
     FROM feedback WHERE doctor_id = :did'
);
$statsStmt->execute([':did' => $doctorId]);
$stats = $statsStmt->fetch();

// Get individual reviews
$sql = "SELECT
            f.id,
            f.rating,
            f.comments,
            f.created_at,
            u.full_name AS patient_name,
            u.profile_photo AS patient_photo
        FROM feedback f
        JOIN users u ON u.id = f.patient_id
        WHERE f.doctor_id = :did
        ORDER BY f.created_at DESC";

$stmt = $pdo->prepare($sql);
$stmt->execute([':did' => $doctorId]);
$reviews = $stmt->fetchAll();

foreach ($reviews as &$rev) {
    $rev['created_at_formatted'] = formatDate($rev['created_at']);
    $rev['rating']               = (int) $rev['rating'];
}
unset($rev);

jsonResponse(true, 'Feedback retrieved.', [
    'doctor_name'    => $doctor['full_name'],
    'average_rating' => (float) ($stats['average_rating'] ?? 0),
    'total_reviews'  => (int) ($stats['total_reviews'] ?? 0),
    'reviews'        => $reviews,
]);
?>
