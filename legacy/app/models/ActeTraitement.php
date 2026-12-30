<?php

declare(strict_types=1);

namespace App\Models;

use App\Services\Database;

/**
 * Actes d'un traitement (table 89, chapitre 3.9-D) : medicaments, perfusions,
 * injections, soins infirmiers, surveillance, examens, recommandations.
 */
final class ActeTraitement
{
    public static function find(int $id): ?array
    {
        $stmt = Database::getConnection()->prepare(
            'SELECT * FROM actes_traitement WHERE id = :id AND deleted_at IS NULL'
        );
        $stmt->execute(['id' => $id]);
        $resultat = $stmt->fetch();

        return $resultat === false ? null : $resultat;
    }

    public static function listerPourTraitement(int $traitementId): array
    {
        $stmt = Database::getConnection()->prepare(
            "SELECT a.*,
                    (SELECT COUNT(*) FROM administrations_traitement ad
                     WHERE ad.acte_id = a.id AND DATE(ad.created_at) = CURRENT_DATE
                       AND ad.statut = 'administre') AS administrations_du_jour
             FROM actes_traitement a
             WHERE a.traitement_id = :traitement_id AND a.deleted_at IS NULL
             ORDER BY CASE a.type
                          WHEN 'medicament' THEN 1
                          WHEN 'perfusion' THEN 2
                          WHEN 'injection' THEN 3
                          WHEN 'soin_infirmier' THEN 4
                          WHEN 'surveillance' THEN 5
                          WHEN 'examen' THEN 6
                          WHEN 'recommandation' THEN 7
                          ELSE 8
                      END,
                      a.id ASC"
        );
        $stmt->execute(['traitement_id' => $traitementId]);

        return $stmt->fetchAll();
    }

    public static function create(array $data): int
    {
        $data += ['heure_debut' => null, 'duree_minutes' => null];

        $pdo = Database::getConnection();
        $stmt = $pdo->prepare(
            "INSERT INTO actes_traitement
                (traitement_id, type, libelle, details, frequence_par_jour, heure_debut, duree_minutes, duree_jours, statut)
             VALUES
                (:traitement_id, :type, :libelle, :details, :frequence_par_jour, :heure_debut, :duree_minutes, :duree_jours, 'actif')"
        );
        $stmt->execute($data);

        return (int) $pdo->lastInsertId("actes_traitement_id_seq");
    }

    public static function arreter(int $id): void
    {
        $stmt = Database::getConnection()->prepare(
            "UPDATE actes_traitement SET statut = 'arrete' WHERE id = :id AND deleted_at IS NULL"
        );
        $stmt->execute(['id' => $id]);
    }
}
