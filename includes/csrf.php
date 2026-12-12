<?php
/**
 * CSRF Protection Helper Functions
 */

use App\Middleware\CsrfMiddleware;

function csrf_token(): string
{
    return CsrfMiddleware::getToken();
}

function csrf_field(): string
{
    $token = e(csrf_token());
    return "<input type=\"hidden\" name=\"csrf_token\" value=\"{$token}\">";
}

function verify_csrf(): void
{
    CsrfMiddleware::requireValidToken();
}
