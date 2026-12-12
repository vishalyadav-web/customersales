<?php
/**
 * Authentication Helper Functions
 */

use App\Middleware\AuthMiddleware;

function is_logged_in(): bool
{
    return AuthMiddleware::isAuthenticated();
}

function current_user(): ?array
{
    return AuthMiddleware::currentUser();
}

function is_admin(): bool
{
    $user = current_user();
    return $user && ($user['role'] ?? '') === ROLE_ADMIN;
}

function login_user(array $user): void
{
    // Prevent session fixation by regenerating session ID
    session_regenerate_id(true);

    $_SESSION[SESSION_USER_KEY] = [
        'id'    => (int)$user['id'],
        'name'  => $user['name'],
        'email' => $user['email'],
        'role'  => $user['role'] ?? 'admin',
    ];
    $_SESSION['last_activity'] = time();
}

function logout_user(): void
{
    $_SESSION = [];

    if (ini_get("session.use_cookies")) {
        $params = session_get_cookie_params();
        setcookie(
            session_name(),
            '',
            time() - 42000,
            $params["path"],
            $params["domain"],
            $params["secure"],
            $params["httponly"]
        );
    }

    session_destroy();
}
