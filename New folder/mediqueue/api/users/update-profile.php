<?php
/**
 * MediQueue — Update Profile API
 * POST JSON: { full_name, phone, emergency_contact_name, emergency_contact_phone }
 */

require_once __DIR__ . '/../../includes/config.php';
require_once __DIR__ . '/../../includes/auth.php';
require_once __DIR__ . '/../../includes/functions.php';

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    jsonResponse(false, 'Method not allowed.', null, 405);
}

requireLogin();

$input = json_decode(file_get_contents('php://input'), true);
if (!$input) {
    jsonResponse(false, 'Invalid request body.', null, 400);
}

$fullName = isset($input['full_name']) ? sanitize($input['full_name']) : '';
$phone    = isset($input['phone']) ? sanitize($input['phone']) : '';
if (empty($fullName) || empty($phone)) {
    jsonResponse(false, 'Full name and phone number are required.', null, 422);
}

$userId = $_SESSION['user_id'];

// Update database
$stmt = $pdo->prepare(
    'UPDATE users 
     SET full_name = :fname, phone = :phone, updated_at = NOW()
     WHERE id = :id'
);

$success = $stmt->execute([
    ':fname'   => $fullName,
    ':phone'   => $phone,
    ':id'      => $userId,
]);

if ($success) {
    // Update session
    $_SESSION['user_name'] = $fullName;
    jsonResponse(true, 'Profile updated successfully.');
} else {
    jsonResponse(false, 'Failed to update profile.', null, 500);
}
?>
