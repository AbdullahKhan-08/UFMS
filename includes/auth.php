<?php
/**
 * Session, login, CSRF, and role helpers for UFMS.
 */

declare(strict_types=1);

require_once __DIR__ . '/../config/db.php';

/**
 * Load config once per request.
 */
function app_config(): array
{
    static $config = null;
    if ($config === null) {
        $config = require __DIR__ . '/../config/config.php';
    }
    return $config;
}

/**
 * Build a URL under base_url (e.g. base_path('login.php')).
 */
function base_path(string $path = ''): string
{
    $base = rtrim((string) app_config()['base_url'], '/');
    $path = ltrim($path, '/');
    return $path === '' ? $base . '/' : $base . '/' . $path;
}

/**
 * Start the session if it is not already active.
 */
function start_session(): void
{
    if (session_status() !== PHP_SESSION_ACTIVE) {
        session_start();
    }
}

/**
 * Authenticate by email + password; store user + role_name in session.
 */
function login(string $email, string $password): bool
{
    start_session();

    $sql = 'SELECT u.user_id, u.role_id, u.name, u.email, u.password_hash, u.is_active,
                   r.role_name
            FROM users u
            INNER JOIN roles r ON r.role_id = u.role_id
            WHERE u.email = :email
            LIMIT 1';

    $stmt = db()->prepare($sql);
    $stmt->execute([':email' => $email]);
    $user = $stmt->fetch();

    if (!$user || !(int) $user['is_active']) {
        return false;
    }

    if (!password_verify($password, $user['password_hash'])) {
        return false;
    }

    // Fresh session id after privilege change.
    session_regenerate_id(true);

    $_SESSION['user'] = [
        'user_id'   => (int) $user['user_id'],
        'role_id'   => (int) $user['role_id'],
        'name'      => $user['name'],
        'email'     => $user['email'],
        'role'      => $user['role_name'],
    ];

    return true;
}

/**
 * @return array{user_id:int,role_id:int,name:string,email:string,role:string}|null
 */
function current_user(): ?array
{
    start_session();
    return isset($_SESSION['user']) && is_array($_SESSION['user'])
        ? $_SESSION['user']
        : null;
}

/**
 * Redirect to login when there is no session user.
 */
function require_login(): void
{
    if (current_user() === null) {
        header('Location: ' . base_path('login.php'));
        exit;
    }
}

/**
 * Ensure the logged-in user's role_name is in the allowed list.
 *
 * @param list<string> $roles
 */
function require_role(array $roles): void
{
    require_login();
    $user = current_user();
    if ($user === null || !in_array($user['role'], $roles, true)) {
        http_response_code(403);
        echo 'Forbidden';
        exit;
    }
}

/**
 * Clear the session and regenerate the id.
 */
function logout(): void
{
    start_session();
    $_SESSION = [];

    if (ini_get('session.use_cookies')) {
        $params = session_get_cookie_params();
        setcookie(
            session_name(),
            '',
            time() - 42000,
            $params['path'],
            $params['domain'],
            (bool) $params['secure'],
            (bool) $params['httponly']
        );
    }

    session_destroy();
    session_start();
    session_regenerate_id(true);
}

/**
 * Return (and create if needed) the CSRF token for forms / meta.
 */
function csrf_token(): string
{
    start_session();
    if (empty($_SESSION['csrf']) || !is_string($_SESSION['csrf'])) {
        $_SESSION['csrf'] = bin2hex(random_bytes(32));
    }
    return $_SESSION['csrf'];
}

/**
 * Validate CSRF from POST field "csrf" (or X-CSRF-Token for API calls).
 */
function csrf_check(): bool
{
    start_session();
    $expected = $_SESSION['csrf'] ?? '';
    if (!is_string($expected) || $expected === '') {
        return false;
    }

    $token = $_POST['csrf'] ?? $_SERVER['HTTP_X_CSRF_TOKEN'] ?? '';
    if (!is_string($token) || $token === '') {
        return false;
    }

    return hash_equals($expected, $token);
}

/**
 * Dashboard path for a role_name value.
 */
function role_home(string $role): string
{
    return match ($role) {
        'student' => base_path('student/dashboard.php'),
        'office_operator', 'office_incharge' => base_path('office/dashboard.php'),
        'chairperson', 'registrar', 'management'
            => base_path('admin/overview.php'),
        'super_admin' => base_path('admin/dashboard.php'),
        default => base_path('login.php'),
    };
}

/**
 * Escape output for HTML context.
 */
function e(?string $value): string
{
    return htmlspecialchars((string) $value, ENT_QUOTES, 'UTF-8');
}
