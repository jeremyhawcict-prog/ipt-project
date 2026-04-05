<?php
/**
 * MediQueue API — Get Clinic Settings
 * GET /api/settings/get.php
 * Returns all clinic settings as key-value pairs.
 */

require_once __DIR__ . '/../../includes/config.php';
require_once __DIR__ . '/../../includes/auth.php';
require_once __DIR__ . '/../../includes/functions.php';

requireLogin();
requireRole(['admin', 'staff']);

try {
    $stmt = $pdo->query("SELECT setting_key, setting_value FROM clinic_settings ORDER BY setting_key");
    $rows = $stmt->fetchAll(PDO::FETCH_ASSOC);

    $settings = [];
    foreach ($rows as $row) {
        $settings[$row['setting_key']] = $row['setting_value'];
    }

    jsonResponse(true, 'Settings loaded.', ['settings' => $settings]);
} catch (PDOException $e) {
    jsonResponse(false, 'Database error.', null, 500);
}
