<?php
/**
 * MediQueue — Fix Seed Account Passwords
 * Run this once in the browser to reset all seed account passwords to 'Admin@1234'.
 * DELETE THIS FILE after use.
 */

require_once __DIR__ . '/includes/config.php';
require_once __DIR__ . '/includes/functions.php';

$password = 'Admin@1234';
$hash = password_hash($password, PASSWORD_DEFAULT);

echo "<h2>MediQueue — Password Fix</h2><pre>";

// Update ALL seed accounts with a proper hash
$seedEmails = [
    'admin@mediqueue.com',
    'jeremy.admin@mediqueue.com',
    'ana.reyes@mediqueue.com',
    'marco.santos@mediqueue.com',
    'liza.cruz@mediqueue.com',
    'jeremy.doctor@mediqueue.com',
    'maria.clara@gmail.com',
    'juan.carlos@gmail.com',
    'angelica.tan@gmail.com',
    'jose.bautista@gmail.com',
    'sofia.garcia@gmail.com',
];

$stmt = $pdo->prepare("UPDATE users SET password_hash = :hash, is_active = 1 WHERE email = :email");

foreach ($seedEmails as $email) {
    $stmt->execute([':hash' => $hash, ':email' => $email]);
    $affected = $stmt->rowCount();
    if ($affected > 0) {
        echo "✅ Fixed: $email\n";
    } else {
        echo "⚠️  Not found: $email (may not have been imported)\n";
    }
}

echo "\n✅ Done! All seed accounts now use password: Admin@1234\n";
echo "\nTest logins:\n";
echo "  Admin:   admin@mediqueue.com / Admin@1234\n";
echo "  Doctor:  ana.reyes@mediqueue.com / Admin@1234\n";
echo "  Patient: maria.clara@gmail.com / Admin@1234\n";
echo "\n⚠️  DELETE this file after use!</pre>";
