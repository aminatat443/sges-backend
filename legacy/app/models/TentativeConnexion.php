<?php

declare(strict_types=1);

namespace App\Models;

use App\Services\Database;

final class TentativeConnexion
{
    public static function enregistrer(string $email, string $ip, bool $reussie, ?string $userAgent): void
    {
        $stmt = Database::getConnection()->prepare(
            'INSERT INTO tentatives_connexion (email, ip, reussie, user_agent)
             VALUES (:email, :ip, :reussie, :user_agent)'
        );
        $stmt->execute([
            'email' => $email,
            'ip' => $ip,
            'reussie' => $reussie ? 1 : 0,
            'user_agent' => $userAgent,
        ]);
    }

    public static function compterEchecsRecents(string $email, string $ip, int $minutes): int
    {
        $stmt = Database::getConnection()->prepare(
            "SELECT COUNT(*) FROM tentatives_connexion
             WHERE (email = :email OR ip = :ip)
               AND reussie = 0
               AND created_at > (CURRENT_TIMESTAMP - (:minutes * INTERVAL '1 minute'))"
        );
        $stmt->bindValue('email', $email);
        $stmt->bindValue('ip', $ip);
        $stmt->bindValue('minutes', $minutes, \PDO::PARAM_INT);
        $stmt->execute();

        return (int) $stmt->fetchColumn();
    }

    /**
     * Historique des connexions d'un compte, par email (cette table n'ayant pas de FK sur un
     * utilisateur_id, elle est interrogeable pour tout compte authentifie par email).
     */
    public static function listerParEmail(string $email, int $limite = 50): array
    {
        $stmt = Database::getConnection()->prepare(
            'SELECT * FROM tentatives_connexion WHERE email = :email ORDER BY created_at DESC LIMIT :limite'
        );
        $stmt->bindValue('email', $email);
        $stmt->bindValue('limite', $limite, \PDO::PARAM_INT);
        $stmt->execute();

        return $stmt->fetchAll();
    }
}
