<?php

declare(strict_types=1);

namespace App\Middlewares;

use App\Services\JwtService;
use App\Services\JsonResponse;
use RuntimeException;

final class JwtAuthMiddleware
{
    public static function payload(): ?array
    {
        $token = $_COOKIE['sges_access'] ?? null;

        if ($token === null && isset($_SERVER['HTTP_AUTHORIZATION'])) {
            if (preg_match('/^Bearer\s+(.+)$/i', $_SERVER['HTTP_AUTHORIZATION'], $matches)) {
                $token = $matches[1];
            }
        }

        if ($token === null) {
            JsonResponse::send(['message' => 'Authentification requise.'], 401, false);
            return null;
        }

        try {
            $payload = JwtService::decode($token);
        } catch (RuntimeException $exception) {
            JsonResponse::send(['message' => $exception->getMessage()], 401, false);
            return null;
        }

        if (($payload['realm'] ?? 'personnel') !== 'personnel') {
            JsonResponse::send(['message' => 'Acces reserve au personnel autorise.'], 403, false);
            return null;
        }

        return $payload;
    }
}
