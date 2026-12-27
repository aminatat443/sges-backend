<?php

declare(strict_types=1);

namespace App\Services;

use RuntimeException;

final class JwtService
{
    public static function encode(array $payload): string
    {
        $secret = self::secret();
        $header = self::base64UrlEncode(json_encode(['alg' => 'HS256', 'typ' => 'JWT'], JSON_UNESCAPED_SLASHES));
        $body = self::base64UrlEncode(json_encode($payload, JSON_UNESCAPED_SLASHES));
        $signature = self::base64UrlEncode(hash_hmac('sha256', $header . '.' . $body, $secret, true));
        return $header . '.' . $body . '.' . $signature;
    }

    public static function decode(string $token): array
    {
        $parts = explode('.', $token);
        if (count($parts) !== 3) {
            throw new RuntimeException('Jeton invalide.');
        }

        [$header, $body, $signature] = $parts;
        $expected = self::base64UrlEncode(hash_hmac(
            'sha256',
            $header . '.' . $body,
            self::secret(),
            true
        ));

        if (!hash_equals($expected, $signature)) {
            throw new RuntimeException('Signature JWT invalide.');
        }

        $payload = json_decode(self::base64UrlDecode($body), true);
        if (!is_array($payload) || (int) ($payload['exp'] ?? 0) < time()) {
            throw new RuntimeException('Jeton expire.');
        }

        return $payload;
    }

    private static function secret(): string
    {
        $secret = (string) ($_ENV['JWT_SECRET'] ?? '');
        if (strlen($secret) < 32) {
            throw new RuntimeException('JWT_SECRET est absent ou trop court.');
        }
        return $secret;
    }

    private static function base64UrlEncode(string $value): string
    {
        return rtrim(strtr(base64_encode($value), '+/', '-_'), '=');
    }

    private static function base64UrlDecode(string $value): string
    {
        return base64_decode(strtr($value, '-_', '+/') . str_repeat('=', (4 - strlen($value) % 4) % 4));
    }
}
