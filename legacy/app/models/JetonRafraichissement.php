<?php

declare(strict_types=1);

namespace App\Models;

use App\Services\Database;
use DateTimeImmutable;

final class JetonRafraichissement
{
    public static function create(
        int $utilisateurId,
        string $jetonHache,
        DateTimeImmutable $expireA,
        ?string $userAgent,
        ?string $ip
    ): int {
        $pdo = Database::getConnection();
        $stmt = $pdo->prepare(
            'INSERT INTO jetons_rafraichissement (utilisateur_id, jeton_hache, expire_a, user_agent, adresse_ip)
             VALUES (:utilisateur_id, :jeton_hache, :expire_a, :user_agent, :adresse_ip)'
        );
        $stmt->execute([
            'utilisateur_id' => $utilisateurId,
            'jeton_hache' => $jetonHache,
            'expire_a' => $expireA->format('Y-m-d H:i:s'),
            'user_agent' => $userAgent,
            'adresse_ip' => $ip,
        ]);

        return (int) $pdo->lastInsertId('jetons_rafraichissement_id_seq');
    }

    public static function findValidByHash(string $jetonHache): ?array
    {
        $stmt = Database::getConnection()->prepare(
            'SELECT * FROM jetons_rafraichissement
             WHERE jeton_hache = :jeton_hache AND revoque = FALSE AND expire_a > CURRENT_TIMESTAMP'
        );
        $stmt->execute(['jeton_hache' => $jetonHache]);
        $result = $stmt->fetch();

        return $result === false ? null : $result;
    }

    public static function revoke(int $id): void
    {
        $stmt = Database::getConnection()->prepare(
            'UPDATE jetons_rafraichissement SET revoque = TRUE WHERE id = :id'
        );
        $stmt->execute(['id' => $id]);
    }

    public static function revokeAllForUser(int $utilisateurId): void
    {
        $stmt = Database::getConnection()->prepare(
            'UPDATE jetons_rafraichissement SET revoque = TRUE WHERE utilisateur_id = :utilisateur_id AND revoque = FALSE'
        );
        $stmt->execute(['utilisateur_id' => $utilisateurId]);
    }
}
