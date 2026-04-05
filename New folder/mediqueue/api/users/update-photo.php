<?php
/**
 * MediQueue — Update Photo API
 * POST File: 'photo' field
 */

require_once __DIR__ . '/../../includes/config.php';
require_once __DIR__ . '/../../includes/auth.php';
require_once __DIR__ . '/../../includes/functions.php';

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    jsonResponse(false, 'Method not allowed.', null, 405);
}

requireLogin();

if (!isset($_FILES['photo']) || $_FILES['photo']['error'] !== UPLOAD_ERR_OK) {
    jsonResponse(false, 'Please select a valid image file.', null, 400);
}

$userId = $_SESSION['user_id'];

// Get existing photo to delete (optional cleanup)
$stmt = $pdo->prepare('SELECT profile_photo FROM users WHERE id = :id LIMIT 1');
$stmt->execute([':id' => $userId]);
$user = $stmt->fetch();
$oldPhoto = $user ? $user['profile_photo'] : null;

// Upload new photo
$newPhoto = uploadPhoto($_FILES['photo'], UPLOAD_PATH);

if (!$newPhoto) {
    jsonResponse(false, 'Failed to upload photo. Must be JPG, PNG, GIF, or WebP under 2MB.', null, 422);
}

// Update database
$update = $pdo->prepare('UPDATE users SET profile_photo = :photo, updated_at = NOW() WHERE id = :id');
if ($update->execute([':photo' => $newPhoto, ':id' => $userId])) {
    
    // Delete old photo if exists
    if ($oldPhoto && file_exists(UPLOAD_PATH . $oldPhoto)) {
        @unlink(UPLOAD_PATH . $oldPhoto);
    }
    
    // Update session
    $_SESSION['user_photo'] = $newPhoto;
    jsonResponse(true, 'Profile photo updated.', ['filename' => $newPhoto]);
} else {
    // DB failed, wipe the uploaded file to prevent orphans
    @unlink(UPLOAD_PATH . $newPhoto);
    jsonResponse(false, 'Database error while saving photo.', null, 500);
}
?>
