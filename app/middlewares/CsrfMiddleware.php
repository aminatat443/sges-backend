<?php

declare(strict_types=1);

namespace App\Middlewares;

use App\Services\JsonResponse;

final class CsrfMiddleware
{
    public static function handleMutatingRequest(): bool
    {
        $method = $_SERVER['REQUEST_METHOD'] ?? 'GET';
        if (!in_array($method, ['POST', 'PUT', 'PATCH', 'DELETE'], true)) {
            return true;
        }

        $path = parse_url($_SERVER['REQUEST_URI'], PHP_URL_PATH) ?: '';
        if ($path === '/api/v1/auth/login') {
            return true;
        }

        $cookie = $_COOKIE['sges_csrf'] ?? '';
        $header = $_SERVER['HTTP_X_CSRF_TOKEN'] ?? '';
        if ($cookie === '' || $header === '' || !hash_equals($cookie, $header)) {
            JsonResponse::send(['message' => 'Jeton CSRF invalide.'], 403, false);
            return false;
        }

        return true;
    }
}
