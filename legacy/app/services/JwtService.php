<?php

declare(strict_types=1);

namespace App\Services;

use App\Models\JetonRafraichissement;
use DateTimeImmutable;
use Firebase\JWT\JWT;
use Firebase\JWT\Key;
use RuntimeException;
use Throwable;

final class JwtService
{
    /**
     * Algorithme fige explicitement et verifie a chaque decodage : ne jamais faire confiance
     * a l'algorithme porte par le jeton lui-meme (attaque de confusion d'algorithme, SECURITY.md 4.5).
     */
    private const ALGORITHME = 'HS256';

    public static function emettreAccessToken(int $utilisateurId, string $role, int $etablissementId): string
    {
        $config = self::config();
        $maintenant = time();

        $payload = [
            'sub' => $utilisateurId,
            'role' => $role,
            'etablissement_id' => $etablissementId,
            'iat' => $maintenant,
            'exp' => $maintenant + $config['jwt_ttl'],
        ];

        return JWT::encode($payload, $config['jwt_secret'], self::ALGORITHME);
    }

    public static function verifierAccessToken(string $jeton): array
    {
        $config = self::config();

        try {
            $decoded = JWT::decode($jeton, new Key($config['jwt_secret'], self::ALGORITHME));
        } catch (Throwable $exception) {
            throw new RuntimeException('Jeton invalide ou expire.', previous: $exception);
        }

        return (array) $decoded;
    }

    public static function emettreRefreshToken(int $utilisateurId, ?string $userAgent, ?string $ip): string
    {
        $config = self::config();
        $jetonBrut = bin2hex(random_bytes(32));
        $hache = hash('sha256', $jetonBrut);
        $expireA = (new DateTimeImmutable())->modify('+' . $config['jwt_refresh_ttl'] . ' seconds');

        JetonRafraichissement::create($utilisateurId, $hache, $expireA, $userAgent, $ip);

        return $jetonBrut;
    }

    public static function verifierEtRevoquerRefreshToken(string $jetonBrut): ?array
    {
        $hache = hash('sha256', $jetonBrut);
        $jeton = JetonRafraichissement::findValidByHash($hache);

        if ($jeton === null) {
            return null;
        }

        JetonRafraichissement::revoke((int) $jeton['id']);

        return $jeton;
    }

    private static function config(): array
    {
        return require SGES_ROOT . '/backend/config/auth.php';
    }
}
