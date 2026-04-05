<?php
/**
 * MediQueue — Environment Variables Loader
 * 
 * Load .env file and populate $_ENV with configuration values.
 * Uses fallback values for backward compatibility with hardcoded config.
 */

function loadEnvironmentFile(string $filePath = null): void
{
    if ($filePath === null) {
        $filePath = __DIR__ . '/../.env';
    }

    if (!file_exists($filePath)) {
        return; // Silently fail if .env doesn't exist
    }

    $lines = file($filePath, FILE_IGNORE_NEW_LINES | FILE_SKIP_EMPTY_LINES);
    
    foreach ($lines as $line) {
        // Skip comments
        if (strpos(trim($line), '#') === 0) {
            continue;
        }

        // Parse KEY=VALUE
        if (strpos($line, '=') !== false) {
            [$key, $value] = explode('=', $line, 2);
            $key = trim($key);
            $value = trim($value, " \t\n\r\0\x0B\"'");

            // Set in $_ENV
            $_ENV[$key] = $value;
        }
    }
}

/**
 * Safely get environment variable with fallback.
 *
 * @param string $key      The environment variable key
 * @param mixed  $default  Default value if not found
 * @return mixed
 */
function env(string $key, $default = null)
{
    return $_ENV[$key] ?? $_SERVER[$key] ?? $default;
}

// ── CRITICAL FIX: Load the .env file on initialization ──
loadEnvironmentFile();


// Load .env on first include
loadEnvironmentFile();
?>
