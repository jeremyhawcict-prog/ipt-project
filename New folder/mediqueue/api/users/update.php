<?php
/**
 * MediQueue — Update User API (Admin/Staff)
 * POST JSON
 */

require_once __DIR__ . '/../../includes/config.php';
require_once __DIR__ . '/../../includes/auth.php';
require_once __DIR__ . '/../../includes/functions.php';

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    jsonResponse(false, 'Method not allowed.', null, 405);
}

requireLogin();
requireRole(['admin', 'staff']);

$input = json_decode(file_get_contents('php://input'), true);
if (!$input) {
    jsonResponse(false, 'Invalid request body.', null, 400);
}

$id       = isset($input['id']) ? (int) $input['id'] : 0;
$fullName = isset($input['full_name']) ? sanitize($input['full_name']) : '';
$phone    = isset($input['phone']) ? sanitize($input['phone']) : '';
$role     = isset($input['role']) ? sanitize($input['role']) : '';

if ($id <= 0 || empty($fullName) || empty($phone) || empty($role)) {
    jsonResponse(false, 'User ID, Name, Phone, and Role are required.', null, 422);
}

$allowedRoles = ['admin', 'staff', 'doctor', 'patient'];
if (!in_array($role, $allowedRoles)) {
    jsonResponse(false, 'Invalid role selection.', null, 422);
}

// Basic protection so Staff cannot elevate someone to Admin, or edit Admins
if ($_SESSION['user_role'] === 'staff') {
    if ($role === 'admin') {
         jsonResponse(false, 'Staff cannot assign the Admin role.', null, 403);
    }
    
    $checkStmt = $pdo->prepare('SELECT role FROM users WHERE id = :id');
    $checkStmt->execute([':id' => $id]);
    $targetUser = $checkStmt->fetch();
    
    if ($targetUser && $targetUser['role'] === 'admin') {
         jsonResponse(false, 'Staff cannot edit Admin accounts.', null, 403);
    }
}

try {
    $pdo->beginTransaction();

    $update = $pdo->prepare("UPDATE users SET full_name = :fname, phone = :phone, role = :role, updated_at = NOW() WHERE id = :id");
    $update->execute([
        ':fname' => $fullName,
        ':phone' => $phone,
        ':role'  => $role,
        ':id'    => $id
    ]);

    // If role was flipped to doctor and they don't have a profile, instantiate one
    if ($role === 'doctor') {
        $pCheck = $pdo->prepare('SELECT id FROM doctor_profiles WHERE user_id = :uid');
        $pCheck->execute([':uid' => $id]);
        if (!$pCheck->fetch()) {
            $pSql = "INSERT INTO doctor_profiles (user_id) VALUES (:uid)";
            $pStmt = $pdo->prepare($pSql);
            $pStmt->execute([':uid' => $id]);
        }
    }

    $pdo->commit();
    jsonResponse(true, 'User updated successfully.');

} catch (Exception $e) {
    $pdo->rollBack();
    error_log("Update User Error: " . $e->getMessage());
    jsonResponse(false, 'Server error while updating user.', null, 500);
}
?>
