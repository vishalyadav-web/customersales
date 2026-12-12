<?php

namespace App\Middleware;

class CsrfMiddleware
{
    public static function generateToken(): string
    {
        if (empty($_SESSION[CSRF_TOKEN_KEY])) {
            $_SESSION[CSRF_TOKEN_KEY] = bin2hex(random_bytes(32));
        }
        return $_SESSION[CSRF_TOKEN_KEY];
    }

    public static function getToken(): string
    {
        return self::generateToken();
    }

    public static function validateToken(?string $token): bool
    {
        if (empty($token) || empty($_SESSION[CSRF_TOKEN_KEY])) {
            return false;
        }
        return hash_equals($_SESSION[CSRF_TOKEN_KEY], $token);
    }

    public static function requireValidToken(): void
    {
        $method = $_SERVER['REQUEST_METHOD'] ?? 'GET';

        if (in_array($method, ['POST', 'PUT', 'DELETE', 'PATCH'])) {
            $token = $_POST['csrf_token'] ?? null;

            if (!$token && isset($_SERVER[CSRF_HEADER_KEY])) {
                $token = $_SERVER[CSRF_HEADER_KEY];
            }

            // Also check raw json input if application/json
            if (!$token) {
                $rawInput = file_get_contents('php://input');
                if (!empty($rawInput)) {
                    $json = json_decode($rawInput, true);
                    if (is_array($json) && !empty($json['csrf_token'])) {
                        $token = $json['csrf_token'];
                    }
                }
            }

            if (!self::validateToken($token)) {
                $isJson = (
                    (!empty($_SERVER['HTTP_ACCEPT']) && strpos($_SERVER['HTTP_ACCEPT'], 'application/json') !== false) ||
                    (!empty($_SERVER['CONTENT_TYPE']) && strpos($_SERVER['CONTENT_TYPE'], 'application/json') !== false)
                );

                if ($isJson) {
                    http_response_code(403);
                    header('Content-Type: application/json');
                    echo json_encode([
                        'success' => false,
                        'message' => 'Invalid or expired security CSRF token. Please refresh the page and try again.'
                    ]);
                    exit;
                }

                $_SESSION['flash_error'] = 'Invalid or expired security token. Please retry.';
                $referrer = $_SERVER['HTTP_REFERER'] ?? get_base_url() . '/index.php';
                header("Location: {$referrer}");
                exit;
            }
        }
    }
}
