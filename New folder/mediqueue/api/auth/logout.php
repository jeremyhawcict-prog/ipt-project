<?php
/**
 * MediQueue — Logout
 * Destroys session and redirects to login page.
 */

require_once __DIR__ . '/../../includes/config.php';
require_once __DIR__ . '/../../includes/auth.php';

logoutUser();
// logoutUser() handles redirect + exit
?>
