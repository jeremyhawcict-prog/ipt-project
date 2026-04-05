<?php
/**
 * MediQueue — Create User API (Admin)
 * POST JSON
 */

require_once __DIR__ . '/../../includes/config.php';
require_once __DIR__ . '/../../includes/auth.php';
require_once __DIR__ . '/../../includes/functions.php';

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    jsonResponse(false, 'Method not allowed.', null, 405);
}

requireLogin();
requireRole(['admin']);

$input = json_decode(file_get_contents('php://input'), true);
if (!$input) {
    jsonResponse(false, 'Invalid request body.', null, 400);
}

// Validation
$fullName = isset($input['full_name']) ? sanitize($input['full_name']) : '';
$email    = isset($input['email']) ? sanitize($input['email']) : '';
$phone    = isset($input['phone']) ? sanitize($input['phone']) : '';
$role     = isset($input['role']) ? sanitize($input['role']) : 'patient';
$password = isset($input['password']) ? $input['password'] : '';

if (empty($fullName) || empty($email) || empty($phone) || empty($password)) {
    jsonResponse(false, 'All required fields must be provided.', null, 422);
}

if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
    jsonResponse(false, 'Invalid email format.', null, 422);
}

if (strlen($password) < 8) {
    jsonResponse(false, 'Password must be at least 8 characters.', null, 422);
}

$allowedRoles = ['admin', 'staff', 'doctor', 'patient'];
if (!in_array($role, $allowedRoles)) {
    jsonResponse(false, 'Invalid role selection.', null, 422);
}

// Check if email exists
$stmt = $pdo->prepare('SELECT id FROM users WHERE email = :email LIMIT 1');
$stmt->execute([':email' => $email]);
if ($stmt->fetch()) {
    jsonResponse(false, 'Email address is already in use.', null, 409);
}

try {
    $pdo->beginTransaction();

    $hash = password_hash($password, PASSWORD_DEFAULT);

    $sql = "INSERT INTO users (full_name, email, phone, password_hash, role) 
            VALUES (:fname, :email, :phone, :hash, :role)";
    $insert = $pdo->prepare($sql);
    $insert->execute([
        ':fname' => $fullName,
        ':email' => $email,
        ':phone' => $phone,
        ':hash'  => $hash,
        ':role'  => $role
    ]);

    $newUserId = $pdo->lastInsertId();

    // If doctor, initialize a blank profile so it doesn't crash other screens conditionally
    if ($role === 'doctor') {
        $pSql = "INSERT INTO doctor_profiles (user_id) VALUES (:uid)";
        $pStmt = $pdo->prepare($pSql);
        $pStmt->execute([':uid' => $newUserId]);
    }

    $pdo->commit();
    jsonResponse(true, ucfirst($role) . ' created successfully.', ['user_id' => $newUserId]);

} catch (Exception $e) {
    $pdo->rollBack();
    error_log("Create User Error: " . $e->getMessage());
    jsonResponse(false, 'Server error while creating user.', null, 500);
}
?>
