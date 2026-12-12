<?php

namespace App\Middleware;

class AuthMiddleware
{
    public static function requireLogin(): void
    {
        if (!self::isAuthenticated()) {
            // Check if API or AJAX request
            $isJson = (
                (!empty($_SERVER['HTTP_ACCEPT']) && strpos($_SERVER['HTTP_ACCEPT'], 'application/json') !== false) ||
                (!empty($_SERVER['CONTENT_TYPE']) && strpos($_SERVER['CONTENT_TYPE'], 'application/json') !== false) ||
                (isset($_SERVER['REQUEST_URI']) && strpos($_SERVER['REQUEST_URI'], '/api/') !== false)
            );

            if ($isJson) {
                http_response_code(401);
                header('Content-Type: application/json');
                echo json_encode([
                    'success' => false,
                    'message' => 'Unauthorized. Please login to continue.'
                ]);
                exit;
            }

            // Save intended target URL
            if (!empty($_SERVER['REQUEST_URI'])) {
                $_SESSION['intended_url'] = $_SERVER['REQUEST_URI'];
            }

            $baseUrl = get_base_url();
            header("Location: {$baseUrl}/login.php");
            exit;
        }

        // Verify session expiration
        $lastActivity = $_SESSION['last_activity'] ?? null;
        if ($lastActivity && (time() - $lastActivity > SESSION_LIFETIME_SECONDS)) {
            session_unset();
            session_destroy();
            $baseUrl = get_base_url();
            header("Location: {$baseUrl}/login.php?expired=1");
            exit;
        }

        $_SESSION['last_activity'] = time();
    }

    public static function requireAdmin(): void
    {
        self::requireLogin();
        $user = self::currentUser();
        if (!$user || ($user['role'] ?? '') !== ROLE_ADMIN) {
            http_response_code(403);
            die("<h1>403 Forbidden</h1><p>You do not have permission to access this resource.</p>");
        }
    }

    public static function isAuthenticated(): bool
    {
        return !empty($_SESSION[SESSION_USER_KEY]);
    }

    public static function currentUser(): ?array
    {
        return $_SESSION[SESSION_USER_KEY] ?? null;
    }
}
