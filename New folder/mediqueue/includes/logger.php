<?php
/**
 * MediQueue — Error Logging Utility
 * 
 * Centralized logging for errors, warnings, and important events.
 */

/**
 * Log a message to the MediQueue log file.
 *
 * @param string $level    Log level: 'error', 'warning', 'info', 'debug'
 * @param string $message  The message to log
 * @param array  $context  Optional context data (will be JSON-encoded)
 */
function logMessage(string $level, string $message, array $context = []): void
{
    $logDir = __DIR__ . '/../logs';
    
    // Create logs directory if it doesn't exist
    if (!is_dir($logDir)) {
        @mkdir($logDir, 0755, true);
    }

    // Protect logs directory with .htaccess
    $htaccess = $logDir . '/.htaccess';
    if (!file_exists($htaccess)) {
        @file_put_contents($htaccess, "Deny from all\n");
    }

    $logFile = $logDir . '/mediqueue-' . date('Y-m-d') . '.log';
    
    $timestamp = date('Y-m-d H:i:s');
    $ipAddr = $_SERVER['REMOTE_ADDR'] ?? 'CLI';
    $contextStr = !empty($context) ? ' | ' . json_encode($context) : '';
    
    $logEntry = "[$timestamp] [$level] [$ipAddr] $message$contextStr\n";
    
    @error_log($logEntry, 3, $logFile);
}

/**
 * Log an error.
 */
function logError(string $message, array $context = []): void
{
    logMessage('ERROR', $message, $context);
}

/**
 * Log a warning.
 */
function logWarning(string $message, array $context = []): void
{
    logMessage('WARNING', $message, $context);
}

/**
 * Log an info message.
 */
function logInfo(string $message, array $context = []): void
{
    logMessage('INFO', $message, $context);
}

/**
 * Log a debug message (only in DEBUG mode).
 */
function logDebug(string $message, array $context = []): void
{
    if (DEBUG) {
        logMessage('DEBUG', $message, $context);
    }
}
?>
