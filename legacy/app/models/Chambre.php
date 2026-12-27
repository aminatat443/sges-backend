<?php

declare(strict_types=1);

namespace App\Models;

use App\Services\Database;

/**
 * Chambres et salles (table 12 revisee, chapitre 3.9-B) : rattachees a un service, typees (chambre /
 * salle commune / salle d'urgence). Depuis le 22/07/2026, l'etat operationnel (active / nettoyage /
 * hors service) vit au niveau de la CHAMBRE (le lit n'est plus que disponible ou occupe).
 */
final class Chambre
{
    public const STATUTS = ['active' => 'Active', 'nettoyage' => 'En nettoyage', 'hors_service' => 'Hors service'];

    /** Change l'etat d'une chambre (active / nettoyage / hors service). Cantonne a l'etablissement. */
    public static function changerStatut(int $id, string $statut, int $etablissementId): bool
    {
        if (!isset(self::STATUTS[$statut])) {
            return false;
        }
        $stmt = Database::getConnection()->prepare(
            'UPDATE chambres SET statut = :statut, updated_at = CURRENT_TIMESTAMP
             WHERE id = :id AND etablissement_id = :e AND deleted_at IS NULL'
        );
        $stmt->execute(['statut' => $statut, 'id' => $id, 'e' => $etablissementId]);

        return $stmt->rowCount() > 0;
    }

    public static function listerPourService(int $serviceId): array
    {
        $stmt = Database::getConnection()->prepare(
            'SELECT c.*,
                    (SELECT COUNT(*) FROM lits l WHERE l.chambre_id = c.id AND l.deleted_at IS NULL) AS nb_lits
             FROM chambres c
             WHERE c.service_id = :service_id AND c.deleted_at IS NULL
             ORDER BY c.nom ASC'
        );
        $stmt->execute(['service_id' => $serviceId]);

        return $stmt->fetchAll();
    }

    public static function find(int $id): ?array
    {
        $stmt = Database::getConnection()->prepare(
            'SELECT * FROM chambres WHERE id = :id AND deleted_at IS NULL'
        );
        $stmt->execute(['id' => $id]);
        $resultat = $stmt->fetch();

        return $resultat === false ? null : $resultat;
    }

    public static function create(array $data): int
    {
        $pdo = Database::getConnection();
        $stmt = $pdo->prepare(
            'INSERT INTO chambres (etablissement_id, service_id, nom, type_chambre, etage)
             VALUES (:etablissement_id, :service_id, :nom, :type_chambre, :etage)'
        );
        $stmt->execute($data);

        return (int) $pdo->lastInsertId("chambres_id_seq");
    }
}
