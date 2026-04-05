<?php
/**
 * MediQueue — Check Email Availability
 * GET ?email=user@example.com
 * Returns JSON: { available: true|false }
 */

require_once __DIR__ . '/../../includes/config.php';
require_once __DIR__ . '/../../includes/functions.php';

if ($_SERVER['REQUEST_METHOD'] !== 'GET') {
    jsonResponse(false, 'Method not allowed.', null, 405);
}

$email = isset($_GET['email']) ? trim($_GET['email']) : '';

if (empty($email) || !filter_var($email, FILTER_VALIDATE_EMAIL)) {
    header('Content-Type: application/json; charset=utf-8');
    echo json_encode(['available' => false]);
    exit;
}

$stmt = $pdo->prepare('SELECT id FROM users WHERE email = :email LIMIT 1');
$stmt->execute([':email' => $email]);
$exists = $stmt->fetch();

header('Content-Type: application/json; charset=utf-8');
echo json_encode(['available' => !$exists]);
exit;
?>
