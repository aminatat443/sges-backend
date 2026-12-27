<?php

declare(strict_types=1);

namespace App\Models;

use App\Services\Database;

/**
 * Indisponibilites ponctuelles d'une ressource planifiable (3.5.21, table 34). Soft Delete
 * direct comme les disponibilites : la levee d'une indisponibilite la conserve en base
 * ("l'historique des indisponibilites reste consultable", regle obligatoire).
 */
final class Indisponibilite
{
    public static function listerPourRessource(int $ressourceId): array
    {
        $stmt = Database::getConnection()->prepare(
            'SELECT * FROM indisponibilites WHERE ressource_id = :ressource_id AND deleted_at IS NULL
             ORDER BY date_debut DESC'
        );
        $stmt->execute(['ressource_id' => $ressourceId]);

        return $stmt->fetchAll();
    }

    public static function find(int $id): ?array
    {
        $stmt = Database::getConnection()->prepare(
            'SELECT * FROM indisponibilites WHERE id = :id AND deleted_at IS NULL'
        );
        $stmt->execute(['id' => $id]);
        $resultat = $stmt->fetch();

        return $resultat === false ? null : $resultat;
    }

    /**
     * Indisponibilites actives chevauchant une periode donnee - utilise pour le blocage
     * immediat des nouvelles reservations (regle obligatoire, 3.5.21).
     */
    public static function listerActivesPourPeriode(int $ressourceId, string $debut, string $fin): array
    {
        $stmt = Database::getConnection()->prepare(
            'SELECT * FROM indisponibilites
             WHERE ressource_id = :ressource_id AND deleted_at IS NULL
               AND date_debut < :fin AND date_fin > :debut'
        );
        $stmt->execute(['ressource_id' => $ressourceId, 'fin' => $fin, 'debut' => $debut]);

        return $stmt->fetchAll();
    }

    public static function create(array $data): int
    {
        $pdo = Database::getConnection();
        $stmt = $pdo->prepare(
            'INSERT INTO indisponibilites (ressource_id, date_debut, date_fin, motif, commentaire)
             VALUES (:ressource_id, :date_debut, :date_fin, :motif, :commentaire)'
        );
        $stmt->execute($data);

        return (int) $pdo->lastInsertId("indisponibilites_id_seq");
    }

    public static function supprimer(int $id): void
    {
        $stmt = Database::getConnection()->prepare(
            'UPDATE indisponibilites SET deleted_at = CURRENT_TIMESTAMP WHERE id = :id AND deleted_at IS NULL'
        );
        $stmt->execute(['id' => $id]);
    }
}
