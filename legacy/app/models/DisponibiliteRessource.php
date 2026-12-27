<?php

declare(strict_types=1);

namespace App\Models;

use App\Services\Database;

/**
 * Contrairement aux autres tables du module Patient (statut archive via Workflow Engine),
 * les disponibilites utilisent un Soft Delete direct : ce sont des creneaux de configuration
 * sans valeur clinique ou d'audit a preserver indefiniment (voir DATABASE_SCHEMA.md table 33).
 */
final class DisponibiliteRessource
{
    public static function listerPourRessource(int $ressourceId): array
    {
        $stmt = Database::getConnection()->prepare(
            'SELECT * FROM disponibilites_ressources WHERE ressource_id = :ressource_id AND deleted_at IS NULL
             ORDER BY type, jour_semaine, date, heure_debut'
        );
        $stmt->execute(['ressource_id' => $ressourceId]);

        return $stmt->fetchAll();
    }

    public static function find(int $id): ?array
    {
        $stmt = Database::getConnection()->prepare(
            'SELECT * FROM disponibilites_ressources WHERE id = :id AND deleted_at IS NULL'
        );
        $stmt->execute(['id' => $id]);
        $resultat = $stmt->fetch();

        return $resultat === false ? null : $resultat;
    }

    public static function create(array $data): int
    {
        $pdo = Database::getConnection();
        $stmt = $pdo->prepare(
            'INSERT INTO disponibilites_ressources (ressource_id, type, jour_semaine, date, heure_debut, heure_fin)
             VALUES (:ressource_id, :type, :jour_semaine, :date, :heure_debut, :heure_fin)'
        );
        $stmt->execute($data);

        return (int) $pdo->lastInsertId("disponibilites_Ressource_id_seq");
    }

    public static function supprimer(int $id): void
    {
        $stmt = Database::getConnection()->prepare(
            'UPDATE disponibilites_ressources SET deleted_at = CURRENT_TIMESTAMP WHERE id = :id AND deleted_at IS NULL'
        );
        $stmt->execute(['id' => $id]);
    }
}
