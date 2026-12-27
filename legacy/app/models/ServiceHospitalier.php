<?php

declare(strict_types=1);

namespace App\Models;

use App\Services\Database;

/**
 * Services de l'etablissement (table 85, chapitre 3.9-B) : Cardiologie, Pediatrie,
 * Urgences... Fondation des chambres/lits et des hospitalisations.
 */
final class ServiceHospitalier
{
    public static function listerPourEtablissement(int $etablissementId, bool $actifsUniquement = false): array
    {
        $sql = 'SELECT s.*,
                    (SELECT COUNT(*) FROM chambres c WHERE c.service_id = s.id AND c.deleted_at IS NULL) AS nb_chambres,
                    (SELECT COUNT(*) FROM lits l
                       INNER JOIN chambres c2 ON c2.id = l.chambre_id
                     WHERE c2.service_id = s.id AND l.deleted_at IS NULL AND c2.deleted_at IS NULL) AS nb_lits
             FROM services s
             WHERE s.etablissement_id = :etablissement_id AND s.deleted_at IS NULL';

        if ($actifsUniquement) {
            $sql .= " AND s.statut = 'actif'";
        }

        $stmt = Database::getConnection()->prepare($sql . ' ORDER BY s.nom ASC');
        $stmt->execute(['etablissement_id' => $etablissementId]);

        return $stmt->fetchAll();
    }

    public static function find(int $id): ?array
    {
        $stmt = Database::getConnection()->prepare(
            'SELECT * FROM services WHERE id = :id AND deleted_at IS NULL'
        );
        $stmt->execute(['id' => $id]);
        $resultat = $stmt->fetch();

        return $resultat === false ? null : $resultat;
    }

    public static function create(array $data): int
    {
        $pdo = Database::getConnection();
        $stmt = $pdo->prepare(
            "INSERT INTO services (etablissement_id, nom, description, statut)
             VALUES (:etablissement_id, :nom, :description, 'actif')"
        );
        $stmt->execute($data);

        return (int) $pdo->lastInsertId("services_id_seq");
    }

    public static function update(int $id, array $data): void
    {
        $stmt = Database::getConnection()->prepare(
            'UPDATE services SET nom = :nom, description = :description
             WHERE id = :id AND deleted_at IS NULL'
        );
        $stmt->execute($data + ['id' => $id]);
    }

    public static function updateStatut(int $id, string $statut): void
    {
        $stmt = Database::getConnection()->prepare(
            'UPDATE services SET statut = :statut WHERE id = :id AND deleted_at IS NULL'
        );
        $stmt->execute(['statut' => $statut, 'id' => $id]);
    }
}
