<?php
/**
 * MediQueue — File-Based Rate Limiter
 * ─────────────────────────────────────────────────────────
 * Uses a JSON file per action to track request counts per IP.
 * Designed for shared hosting (ByetHost) where Redis/Memcached
 * are unavailable.
 *
 * USAGE:
 *   require_once __DIR__ . '/rate_limiter.php';
 *   checkRateLimit('login', 10, 900);   // max 10 attempts per 15 min
 */

/**
 * Enforce a rate limit for the current IP on the given action.
 *
 * @param string $action        Unique action identifier (e.g. 'login', 'register').
 * @param int    $maxRequests   Maximum allowed requests within the window.
 * @param int    $windowSeconds Time window in seconds (default 900 = 15 min).
 */
function checkRateLimit(string $action, int $maxRequests = 10, int $windowSeconds = 900): void
{
    // Determine a writable directory for rate-limit data
    $storageDir = __DIR__ . '/../storage/rate_limits';
    if (!is_dir($storageDir)) {
        @mkdir($storageDir, 0755, true);
    }

    // Protect the storage directory with an .htaccess deny-all
    $htaccess = $storageDir . '/.htaccess';
    if (!file_exists($htaccess)) {
        @file_put_contents($htaccess, "Deny from all\n");
    }

    // Also write an index.php to prevent directory listing as fallback
    $indexFile = $storageDir . '/index.php';
    if (!file_exists($indexFile)) {
        @file_put_contents($indexFile, "<?php // Silence is golden.\n");
    }

    // Sanitize action name for filename safety
    $safeAction = preg_replace('/[^a-zA-Z0-9_-]/', '_', $action);
    $filePath   = $storageDir . '/rate_' . $safeAction . '.json';

    // Get client IP (best-effort behind proxies)
    $ip = $_SERVER['HTTP_X_FORWARDED_FOR'] ?? $_SERVER['HTTP_CLIENT_IP'] ?? $_SERVER['REMOTE_ADDR'] ?? '0.0.0.0';
    // Take only the first IP if comma-separated
    $ip = trim(explode(',', $ip)[0]);
    // Hash the IP to avoid storing raw IPs on disk
    $ipKey = hash('sha256', $ip . $action);

    // Read existing data
    $data = [];
    if (file_exists($filePath)) {
        $raw = @file_get_contents($filePath);
        if ($raw !== false) {
            $decoded = json_decode($raw, true);
            if (is_array($decoded)) {
                $data = $decoded;
            }
        }
    }

    $now = time();
    $windowStart = $now - $windowSeconds;

    // Clean up expired entries for ALL IPs (garbage collection)
    $cleaned = false;
    foreach ($data as $key => $entry) {
        if (is_array($entry) && isset($entry['timestamps'])) {
            $entry['timestamps'] = array_values(array_filter($entry['timestamps'], function ($ts) use ($windowStart) {
                return $ts >= $windowStart;
            }));
            if (empty($entry['timestamps'])) {
                unset($data[$key]);
                $cleaned = true;
            } else {
                $data[$key] = $entry;
            }
        } else {
            unset($data[$key]);
            $cleaned = true;
        }
    }

    // Count current IP's requests within the window
    $currentTimestamps = [];
    if (isset($data[$ipKey]) && is_array($data[$ipKey]['timestamps'])) {
        $currentTimestamps = $data[$ipKey]['timestamps'];
    }

    $requestCount = count($currentTimestamps);

    // Check limit
    if ($requestCount >= $maxRequests) {
        // Calculate retry-after (seconds until the oldest request in window expires)
        $oldestTs   = min($currentTimestamps);
        $retryAfter = max(1, ($oldestTs + $windowSeconds) - $now);

        // Write cleaned data back before exiting
        @file_put_contents($filePath, json_encode($data, JSON_PRETTY_PRINT), LOCK_EX);

        http_response_code(429);
        header('Retry-After: ' . $retryAfter);
        header('Content-Type: application/json; charset=utf-8');
        echo json_encode([
            'success' => false,
            'message' => 'Too many requests. Please try again in ' . ceil($retryAfter / 60) . ' minute(s).',
        ]);
        exit;
    }

    // Record this request
    $currentTimestamps[] = $now;
    $data[$ipKey] = ['timestamps' => $currentTimestamps];

    // Persist
    @file_put_contents($filePath, json_encode($data, JSON_PRETTY_PRINT), LOCK_EX);
}
?>
