<?php
/**
 * MediQueue — Authentication & Session Helpers
 * Included by all pages that require user authentication.
 */

require_once __DIR__ . '/config.php';

/**
 * Check if a user is currently logged in.
 * @return bool
 */
function isLoggedIn(): bool
{
    return isset($_SESSION['user_id']);
}

/**
 * Require the user to be logged in.
 * Redirects to the login page and exits if not authenticated.
 */
function requireLogin(): void
{
    if (!isLoggedIn()) {
        header('Location: ' . BASE_URL . 'pages/login.php');
        exit;
    }
}

/**
 * Require the logged-in user to have one of the specified roles.
 * Redirects to the appropriate dashboard if the role does not match.
 *
 * @param array $roles Allowed roles, e.g. ['admin', 'doctor']
 */
function requireRole(array $roles): void
{
    requireLogin();

    if (!in_array($_SESSION['user_role'], $roles, true)) {
        header('Location: ' . BASE_URL . 'pages/' . getRedirectByRole());
        exit;
    }
}

/**
 * Get the full user row for the currently logged-in user.
 * Caches the result in $_SESSION['user_data'] to avoid repeated DB queries.
 *
 * @return array|null Associative array of user data, or null if not logged in.
 */
function getCurrentUser(): ?array
{
    if (!isLoggedIn()) {
        return null;
    }

    // Return cached data if available
    if (isset($_SESSION['user_data'])) {
        return $_SESSION['user_data'];
    }

    global $pdo;

    $stmt = $pdo->prepare('SELECT * FROM users WHERE id = :id AND is_active = 1 LIMIT 1');
    $stmt->execute([':id' => $_SESSION['user_id']]);
    $user = $stmt->fetch();

    if ($user) {
        // Remove password hash from cached session data for safety
        unset($user['password_hash']);
        $_SESSION['user_data'] = $user;
    }

    return $user ?: null;
}

/**
 * Log a user in by setting the required session variables.
 *
 * @param array $user The user row from the database.
 */
function loginUser(array $user): void
{
    // Regenerate session ID to prevent session fixation attacks
    session_regenerate_id(true);

    $_SESSION['user_id']    = (int) $user['id'];
    $_SESSION['user_role']  = $user['role'];
    $_SESSION['user_name']  = $user['full_name'];
    $_SESSION['user_email'] = $user['email'];
}

/**
 * Log the current user out.
 * Destroys the session and redirects to the login page.
 */
function logoutUser(): void
{
    $_SESSION = [];

    if (ini_get('session.use_cookies')) {
        $params = session_get_cookie_params();
        setcookie(
            session_name(),
            '',
            time() - 42000,
            $params['path'],
            $params['domain'],
            $params['secure'],
            $params['httponly']
        );
    }

    session_destroy();
    header('Location: ' . BASE_URL . 'pages/login.php');
    exit;
}

/**
 * Check if the currently logged-in user has a specific role.
 *
 * @param string $role The role to check against.
 * @return bool
 */
function hasRole(string $role): bool
{
    return isLoggedIn() && isset($_SESSION['user_role']) && $_SESSION['user_role'] === $role;
}

/**
 * Get the dashboard redirect path based on the current user's role.
 *
 * @return string Relative path from /pages/ to the appropriate dashboard.
 */
function getRedirectByRole(): string
{
    if (!isLoggedIn() || !isset($_SESSION['user_role'])) {
        return 'login.php';
    }

    switch ($_SESSION['user_role']) {
        case 'patient':
            return 'patient/dashboard.php';
        case 'doctor':
            return 'doctor/dashboard.php';
        case 'admin':
        case 'staff':
            return 'admin/dashboard.php';
        default:
            return 'login.php';
    }
}
?>
