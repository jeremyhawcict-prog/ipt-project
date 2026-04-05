<?php
/**
 * MediQueue API — Update Clinic Settings
 * POST /api/settings/update.php
 * Accepts JSON body: { "settings": { "key": "value", ... } }
 */

require_once __DIR__ . '/../../includes/config.php';
require_once __DIR__ . '/../../includes/auth.php';
require_once __DIR__ . '/../../includes/functions.php';

requireLogin();
requireRole(['admin']);

// CSRF validation
$csrfToken = $_SERVER['HTTP_X_CSRF_TOKEN'] ?? '';
if (!validateCsrfToken($csrfToken)) {
    jsonResponse(false, 'CSRF verification failed. Please refresh the page.', null, 403);
}

$input = json_decode(file_get_contents('php://input'), true);

if (empty($input['settings']) || !is_array($input['settings'])) {
    jsonResponse(false, 'No settings provided.', null, 400);
}

// Allowed keys whitelist
$allowedKeys = [
    'clinic_name', 'clinic_address', 'clinic_phone', 'clinic_email',
    'operating_hours_start', 'operating_hours_end',
    'lunch_break_start', 'lunch_break_end',
    'default_slot_duration', 'max_advance_booking_days', 'cancellation_window_hours'
];

try {
    $pdo->beginTransaction();

    $stmt = $pdo->prepare("INSERT INTO clinic_settings (setting_key, setting_value) VALUES (:k, :v)
                           ON DUPLICATE KEY UPDATE setting_value = VALUES(setting_value)");

    $updated = 0;
    foreach ($input['settings'] as $key => $value) {
        if (!in_array($key, $allowedKeys, true)) continue;
        $stmt->execute([':k' => $key, ':v' => trim($value)]);
        $updated++;
    }

    $pdo->commit();

    logAudit($pdo, 'settings_updated', 'settings', null, "Updated $updated setting(s)");

    jsonResponse(true, "Updated $updated setting(s) successfully.");
} catch (PDOException $e) {
    $pdo->rollBack();
    jsonResponse(false, 'Database error.', null, 500);
}
