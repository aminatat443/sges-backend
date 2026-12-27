<?php

declare(strict_types=1);

namespace App\Models;

use App\Services\Database;
use PDO;

/**
 * Equipement medical avec cycle de nettoyage / maintenance (#10).
 * Le gestionnaire de stock suit l'etat operationnel et trace chaque nettoyage.
 */
final class Equipement
{
    public const STATUTS = [
        'operationnel' => 'Operationnel',
        'en_nettoyage' => 'En nettoyage',
        'en_maintenance' => 'En maintenance',
        'hors_service' => 'Hors service',
    ];

    /**
     * @return array<int, array<string, mixed>>
     */
    public static function listerPourEtablissement(int $etablissementId, ?string $statut = null, ?string $recherche = null): array
    {
        $conditions = ['etablissement_id = :e', 'deleted_at IS NULL'];
        $params = ['e' => $etablissementId];

        if ($statut !== null && isset(self::STATUTS[$statut])) {
            $conditions[] = 'statut = :s';
            $params['s'] = $statut;
        }
        if ($recherche !== null && trim($recherche) !== '') {
            $conditions[] = '(nom LIKE :q OR code LIKE :q2 OR localisation LIKE :q3)';
            $params['q'] = '%' . $recherche . '%';
            $params['q2'] = '%' . $recherche . '%';
            $params['q3'] = '%' . $recherche . '%';
        }

        $stmt = Database::getConnection()->prepare(
            'SELECT * FROM equipements WHERE ' . implode(' AND ', $conditions)
            . ' ORDER BY (prochain_nettoyage_at IS NOT NULL AND prochain_nettoyage_at <= CURRENT_TIMESTAMP) DESC, nom ASC'
        );
        $stmt->execute($params);

        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }

    public static function find(int $id): ?array
    {
        $stmt = Database::getConnection()->prepare('SELECT * FROM equipements WHERE id = :id AND deleted_at IS NULL');
        $stmt->execute(['id' => $id]);
        $resultat = $stmt->fetch(PDO::FETCH_ASSOC);

        return $resultat === false ? null : $resultat;
    }

    public static function create(array $data): int
    {
        $pdo = Database::getConnection();
        $stmt = $pdo->prepare(
            'INSERT INTO equipements (etablissement_id, nom, code, localisation, statut, frequence_nettoyage_jours)
             VALUES (:etablissement_id, :nom, :code, :localisation, :statut, :frequence_nettoyage_jours)'
        );
        $stmt->execute($data);

        return (int) $pdo->lastInsertId("equipements_id_seq");
    }

    public static function update(int $id, array $data): void
    {
        $stmt = Database::getConnection()->prepare(
            'UPDATE equipements SET nom = :nom, code = :code, localisation = :localisation,
                    statut = :statut, frequence_nettoyage_jours = :frequence_nettoyage_jours
             WHERE id = :id AND deleted_at IS NULL'
        );
        $stmt->execute($data + ['id' => $id]);
    }

    public static function changerStatut(int $id, string $statut): void
    {
        $stmt = Database::getConnection()->prepare('UPDATE equipements SET statut = :s WHERE id = :id AND deleted_at IS NULL');
        $stmt->execute(['s' => $statut, 'id' => $id]);
    }

    public static function archiver(int $id): void
    {
        $stmt = Database::getConnection()->prepare('UPDATE equipements SET deleted_at = CURRENT_TIMESTAMP WHERE id = :id AND deleted_at IS NULL');
        $stmt->execute(['id' => $id]);
    }

    /**
     * Enregistre un nettoyage : journalise, repositionne dernier/prochain nettoyage et
     * remet l'equipement en etat operationnel.
     */
    public static function enregistrerNettoyage(int $equipementId, int $etablissementId, ?int $utilisateurId, ?string $observation): bool
    {
        $pdo = Database::getConnection();
        $pdo->beginTransaction();
        try {
            $stmt = $pdo->prepare('SELECT frequence_nettoyage_jours FROM equipements WHERE id = :id AND etablissement_id = :e AND deleted_at IS NULL FOR UPDATE');
            $stmt->execute(['id' => $equipementId, 'e' => $etablissementId]);
            $ligne = $stmt->fetch(PDO::FETCH_ASSOC);
            if ($ligne === false) {
                $pdo->rollBack();
                return false;
            }

            $frequence = $ligne['frequence_nettoyage_jours'] !== null ? (int) $ligne['frequence_nettoyage_jours'] : null;
            $prochain = $frequence !== null && $frequence > 0
                ? (new \DateTimeImmutable('now'))->modify('+' . $frequence . ' days')->format('Y-m-d H:i:s')
                : null;

            $pdo->prepare(
                "UPDATE equipements SET statut = 'operationnel', dernier_nettoyage_at = CURRENT_TIMESTAMP, prochain_nettoyage_at = :p WHERE id = :id"
            )->execute(['p' => $prochain, 'id' => $equipementId]);

            $pdo->prepare(
                'INSERT INTO nettoyages_equipement (equipement_id, etablissement_id, utilisateur_id, observation)
                 VALUES (:eq, :e, :u, :o)'
            )->execute(['eq' => $equipementId, 'e' => $etablissementId, 'u' => $utilisateurId, 'o' => $observation]);

            $pdo->commit();

            return true;
        } catch (\Throwable $e) {
            $pdo->rollBack();
            throw $e;
        }
    }

    /**
     * @return array<int, array<string, mixed>>
     */
    public static function historiqueNettoyages(int $equipementId, int $limite = 20): array
    {
        $stmt = Database::getConnection()->prepare(
            'SELECT n.*, u.nom AS utilisateur_nom, u.prenom AS utilisateur_prenom
             FROM nettoyages_equipement n
             LEFT JOIN utilisateurs u ON u.id = n.utilisateur_id
             WHERE n.equipement_id = :eq
             ORDER BY n.created_at DESC
             LIMIT ' . (int) $limite
        );
        $stmt->execute(['eq' => $equipementId]);

        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }

    public static function compterNettoyagesDus(int $etablissementId): int
    {
        $stmt = Database::getConnection()->prepare(
            "SELECT COUNT(*) FROM equipements
             WHERE etablissement_id = :e AND deleted_at IS NULL
               AND prochain_nettoyage_at IS NOT NULL AND prochain_nettoyage_at <= CURRENT_TIMESTAMP"
        );
        $stmt->execute(['e' => $etablissementId]);

        return (int) $stmt->fetchColumn();
    }
}
