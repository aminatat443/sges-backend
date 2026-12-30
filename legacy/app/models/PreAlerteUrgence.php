<?php

declare(strict_types=1);

namespace App\Models;

use App\Services\Database;

/**
 * Pre-alerte SAMU : patient annonce « en route » vers les urgences (aucune donnee nominative).
 * Voir migration 0141. Sert au dashboard SAMU et a preparer le service des urgences.
 */
final class PreAlerteUrgence
{
    public const NIVEAUX = ['reanimation', 'tres_urgent', 'urgent', 'moins_urgent', 'non_urgent'];
    public const STATUTS = ['en_route', 'arrive', 'annule'];

    /** @param array<string, mixed> $donnees */
    public static function creer(array $donnees): int
    {
        $pdo = Database::getConnection();
        $stmt = $pdo->prepare(
            'INSERT INTO pre_alertes_urgence
                (etablissement_id, motif, niveau_triage, age_estime, sexe, moyen_transport, eta_minutes, cree_par)
             VALUES (:etablissement_id, :motif, :niveau_triage, :age_estime, :sexe, :moyen_transport, :eta_minutes, :cree_par)'
        );
        $stmt->execute([
            'etablissement_id' => $donnees['etablissement_id'],
            'motif' => $donnees['motif'],
            'niveau_triage' => $donnees['niveau_triage'],
            'age_estime' => $donnees['age_estime'] ?? null,
            'sexe' => $donnees['sexe'] ?? null,
            'moyen_transport' => $donnees['moyen_transport'] ?? null,
            'eta_minutes' => $donnees['eta_minutes'] ?? null,
            'cree_par' => $donnees['cree_par'] ?? null,
        ]);

        return (int) $pdo->lastInsertId("pre_alertes_urgence_id_seq");
    }

    /**
     * Pre-alertes encore « en route » d'un etablissement, les plus graves d'abord.
     *
     * @return array<int, array<string, mixed>>
     */
    public static function listerEnRoute(int $etablissementId): array
    {
        $stmt = Database::getConnection()->prepare(
            "SELECT * FROM pre_alertes_urgence
             WHERE etablissement_id = :etablissement_id AND statut = 'en_route' AND deleted_at IS NULL
             ORDER BY CASE niveau_triage
                          WHEN 'reanimation' THEN 1
                          WHEN 'tres_urgent' THEN 2
                          WHEN 'urgent' THEN 3
                          WHEN 'moins_urgent' THEN 4
                          WHEN 'non_urgent' THEN 5
                          ELSE 0
                      END,
                      created_at"
        );
        $stmt->execute(['etablissement_id' => $etablissementId]);

        return $stmt->fetchAll();
    }

    /** @return array<string, mixed>|null */
    public static function trouver(int $id): ?array
    {
        $stmt = Database::getConnection()->prepare(
            'SELECT * FROM pre_alertes_urgence WHERE id = :id AND deleted_at IS NULL'
        );
        $stmt->execute(['id' => $id]);
        $ligne = $stmt->fetch();

        return $ligne === false ? null : $ligne;
    }

    /** Passe la pre-alerte a « arrive » ou « annule » (fin de suivi). */
    public static function changerStatut(int $id, string $statut): bool
    {
        if (!in_array($statut, self::STATUTS, true)) {
            return false;
        }

        $stmt = Database::getConnection()->prepare(
            'UPDATE pre_alertes_urgence SET statut = :statut WHERE id = :id AND deleted_at IS NULL'
        );

        return $stmt->execute(['statut' => $statut, 'id' => $id]);
    }
}
