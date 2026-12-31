<?php

declare(strict_types=1);

namespace App\Middlewares;

final class CorsMiddleware
{
    public static function handle(): void
    {
        $allowed = array_filter(array_map(
            'trim',
            explode(',', $_ENV['CORS_ALLOWED_ORIGINS'] ?? '')
        ));
        $origin = trim((string) ($_SERVER['HTTP_ORIGIN'] ?? ''));
        $method = $_SERVER['REQUEST_METHOD'] ?? 'GET';

        if ($origin !== '') {
            header('Vary: Origin');
        }

        if ($origin !== '' && in_array($origin, $allowed, true)) {
            header('Access-Control-Allow-Origin: ' . $origin);
            header('Access-Control-Allow-Credentials: true');
            header('Access-Control-Allow-Headers: Authorization, Content-Type, X-CSRF-Token');
            header('Access-Control-Allow-Methods: GET, POST, PUT, PATCH, DELETE, OPTIONS');
            header('Access-Control-Max-Age: 600');
        }

        if ($method === 'OPTIONS') {
            if ($origin !== '' && !in_array($origin, $allowed, true)) {
                http_response_code(403);
                exit;
            }
            http_response_code(204);
            exit;
        }
    }
}
