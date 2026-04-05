<?php
// Load environment configuration
require_once __DIR__ . '/env.php';

// Database Configuration (from .env or hardcoded fallback)
define('DB_HOST', env('DB_HOST', 'sql200.byethost31.com'));
define('DB_USER', env('DB_USER', 'b31_41481208'));
define('DB_PASS', env('DB_PASS', 'project123'));
define('DB_NAME', env('DB_NAME', 'b31_41481208_MediQueue'));

// Base URL configuration
define('BASE_URL', env('BASE_URL', '/mediqueue/'));

// Site name configuration
define('SITE_NAME', env('SITE_NAME', 'MediQueue'));

// Upload path setup
define('UPLOAD_PATH', __DIR__ . '/../' . env('UPLOAD_PATH', 'assets/uploads/photos/'));
define('MAX_UPLOAD_SIZE', (int) env('MAX_UPLOAD_SIZE', 2097152)); // 2MB default

// Email / SMTP credentials (from .env)
define('MAIL_USER', env('MAIL_USER', 'jamesbenedict551@gmail.com'));
define('MAIL_PASS', env('MAIL_PASS', ''));
define('MAIL_FROM_NAME', env('MAIL_FROM_NAME', 'MediQueue'));
define('MAIL_HOST', env('MAIL_HOST', 'smtp.gmail.com'));
define('MAIL_PORT', (int) env('MAIL_PORT', 587));

// Application Environment
define('APP_ENV', env('APP_ENV', 'production'));
define('DEBUG', env('DEBUG', 'false') === 'true');

// Session Configuration
define('SESSION_LIFETIME', (int) env('SESSION_LIFETIME', 1800)); // 30 minutes default

// Start session if not already started
if (session_status() === PHP_SESSION_NONE) {
    ini_set('session.gc_maxlifetime', SESSION_LIFETIME);
    session_set_cookie_params(SESSION_LIFETIME);
    session_start();
}

// Server-side session expiry check
if (isset($_SESSION['user_id']) && isset($_SESSION['last_activity'])) {
    if (time() - $_SESSION['last_activity'] > SESSION_LIFETIME) {
        session_unset();
        session_destroy();
        if (session_status() === PHP_SESSION_NONE) {
            session_start();
        }
        $_SESSION['flash_error'] = 'Your session has expired. Please log in again.';
    }
}
if (isset($_SESSION['user_id'])) {
    $_SESSION['last_activity'] = time();
}

// Database Connection via PDO
try {
    $dsn = "mysql:host=" . DB_HOST . ";dbname=" . DB_NAME . ";charset=utf8mb4";
    $options = [
        PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
        PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
        PDO::ATTR_EMULATE_PREPARES => false,
    ];
    $pdo = new PDO($dsn, DB_USER, DB_PASS, $options);
} catch (PDOException $e) {
    // Log the actual error for debugging
    error_log('[MediQueue Database Error] ' . $e->getMessage(), 0);
    
    // Show user-friendly message
    if (DEBUG) {
        // Development: show full error
        die("Database connection failed: " . $e->getMessage());
    } else {
        // Production: show generic message
        http_response_code(500);
        header('Content-Type: application/json; charset=utf-8');
        die(json_encode([
            'success' => false,
            'message' => 'Database connection error. Please try again later.',
        ]));
    }
}
?>