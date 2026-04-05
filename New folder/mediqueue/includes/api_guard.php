<?php
/**
 * MediQueue — API Security Guard
 * ─────────────────────────────────────────────────────────
 * Include at the very top of every API endpoint file AFTER
 * requiring config.php + functions.php.
 *
 * USAGE (at top of any api/*.php file):
 *   define('API_EXPECTED_METHOD', 'POST');   // or 'GET'
 *   define('API_SKIP_CSRF', true);           // optional — skip CSRF for login/register
 *   require_once __DIR__ . '/../../includes/config.php';
 *   require_once __DIR__ . '/../../includes/functions.php';
 *   require_once __DIR__ . '/../../includes/api_guard.php';
 */

// ── Security Headers ──────────────────────────────────────
header('Content-Type: application/json; charset=utf-8');
header('X-Content-Type-Options: nosniff');
header('X-Frame-Options: SAMEORIGIN');
header('X-XSS-Protection: 1; mode=block');
header('Referrer-Policy: strict-origin-when-cross-origin');
header('Strict-Transport-Security: max-age=31536000; includeSubDomains; preload');
header('Content-Security-Policy: default-src \'self\'');
header('Permissions-Policy: geolocation=(), microphone=(), camera=()');

// ── Method Enforcement ────────────────────────────────────
$method = $_SERVER['REQUEST_METHOD'];

if (defined('API_EXPECTED_METHOD')) {
    if ($method !== API_EXPECTED_METHOD) {
        http_response_code(405);
        echo json_encode([
            'success' => false,
            'message' => 'Method Not Allowed. Expected ' . API_EXPECTED_METHOD . '.',
        ]);
        exit;
    }
}

// ── CSRF Token Validation (state-changing requests) ───────
$stateChangingMethods = ['POST', 'PUT', 'DELETE', 'PATCH'];

if (in_array($method, $stateChangingMethods, true) && !defined('API_SKIP_CSRF')) {
    $csrfToken = $_SERVER['HTTP_X_CSRF_TOKEN'] ?? '';

    if (function_exists('validateCsrfToken')) {
        if (!validateCsrfToken($csrfToken)) {
            http_response_code(403);
            echo json_encode([
                'success' => false,
                'message' => 'CSRF verification failed. Please refresh the page and try again.',
            ]);
            exit;
        }
    }
}
?>
