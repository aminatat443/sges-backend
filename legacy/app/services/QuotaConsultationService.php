<?php

declare(strict_types=1);

namespace App\Services;

/**
 * Gestion des quotas de consultations (21/07/2026). Chaque service dispose d'une capacite quotidienne
 * repartie entre les consultations reservables EN LIGNE (portail) et celles reservees aux patients qui
 * achetent leur ticket SUR PLACE (guichet). Quand le quota en ligne d'un service pour un jour donne est
 * atteint, la reservation en ligne est bloquee pour ce jour : les places restantes sont reservees au
 * guichet. Table quotas_consultations + colonne tickets_admission.canal.
 */
final class QuotaConsultationService
{
    /**
     * Configuration de quota d'un service (ou null si aucun quota n'est defini = reservation illimitee).
     *
     * @return array<string, mixed>|null
     */
    public static function pour(int $etablissementId, string $slug): ?array
    {
        $stmt = Database::getConnection()->prepare(
            'SELECT * FROM quotas_consultations
             WHERE etablissement_id = :e AND service_slug = :s AND actif = 1 AND deleted_at IS NULL
             LIMIT 1'
        );
        $stmt->execute(['e' => $etablissementId, 's' => $slug]);
        $ligne = $stmt->fetch();

        return $ligne === false ? null : $ligne;
    }

    /** Nombre de tickets EN LIGNE deja payes pour ce service, ce jour. */
    public static function comptesEnLigne(int $etablissementId, string $serviceLibelle, string $jour): int
    {
        $stmt = Database::getConnection()->prepare(
            "SELECT COUNT(*) FROM tickets_admission
             WHERE etablissement_id = :e AND service_libelle = :lib AND date_admission = :jour
               AND statut = 'paye' AND canal = 'en_ligne' AND deleted_at IS NULL"
        );
        $stmt->execute(['e' => $etablissementId, 'lib' => $serviceLibelle, 'jour' => $jour]);

        return (int) $stmt->fetchColumn();
    }

    /**
     * Places EN LIGNE restantes pour ce service ce jour. null = pas de quota configure (illimite).
     */
    public static function placesRestantes(int $etablissementId, string $slug, string $jour): ?int
    {
        $quota = self::pour($etablissementId, $slug);
        if ($quota === null) {
            return null;
        }
        $utilisees = self::comptesEnLigne($etablissementId, (string) $quota['service_libelle'], $jour);

        return max(0, (int) $quota['quota_en_ligne'] - $utilisees);
    }

    /** Le quota en ligne de ce service pour ce jour est-il atteint ? */
    public static function complet(int $etablissementId, string $slug, string $jour): bool
    {
        $restantes = self::placesRestantes($etablissementId, $slug, $jour);

        return $restantes !== null && $restantes <= 0;
    }

    /**
     * Places restantes indexees par jour, pour une liste de jours (affichage du formulaire).
     *
     * @param array<int, string> $jours dates 'Y-m-d'
     * @return array<string, int|null>
     */
    public static function placesParJour(int $etablissementId, string $slug, array $jours): array
    {
        $map = [];
        foreach ($jours as $jour) {
            $map[$jour] = self::placesRestantes($etablissementId, $slug, $jour);
        }

        return $map;
    }

    // ------------------------------------------------------------------ Administration (back-office)

    /**
     * Liste des quotas d'un etablissement (configuration back-office).
     *
     * @return array<int, array<string, mixed>>
     */
    public static function listerPourEtablissement(int $etablissementId): array
    {
        $stmt = Database::getConnection()->prepare(
            'SELECT * FROM quotas_consultations
             WHERE etablissement_id = :e AND deleted_at IS NULL
             ORDER BY service_libelle'
        );
        $stmt->execute(['e' => $etablissementId]);

        return $stmt->fetchAll();
    }

    /** Met a jour les quotas d'un service (scope etablissement pour eviter toute modification hors perimetre). */
    public static function mettreAJour(int $id, int $etablissementId, int $quotaEnLigne, int $quotaSurPlace): void
    {
        $stmt = Database::getConnection()->prepare(
            'UPDATE quotas_consultations
             SET quota_en_ligne = :en_ligne, quota_sur_place = :sur_place, updated_at = CURRENT_TIMESTAMP
             WHERE id = :id AND etablissement_id = :e AND deleted_at IS NULL'
        );
        $stmt->execute([
            'en_ligne' => max(0, $quotaEnLigne),
            'sur_place' => max(0, $quotaSurPlace),
            'id' => $id,
            'e' => $etablissementId,
        ]);
    }

    /**
     * Cree, si absente, une ligne de quota par defaut pour chaque service « ticket » du portail
     * (medecine generale, sage-femme...), afin qu'ils apparaissent toujours dans l'ecran de gestion.
     */
    public static function assurerServicesPortail(int $etablissementId): void
    {
        $pdo = Database::getConnection();
        $stmt = $pdo->prepare(
            'INSERT INTO quotas_consultations (etablissement_id, service_slug, service_libelle, quota_en_ligne, quota_sur_place)
             SELECT :e, :slug, :lib, 200, 100 FROM DUAL
             WHERE NOT EXISTS (
                 SELECT 1 FROM quotas_consultations
                 WHERE etablissement_id = :e2 AND service_slug = :slug2 AND deleted_at IS NULL
             )'
        );
        foreach (\App\Controllers\AccueilController::services() as $service) {
            if (($service['type'] ?? '') !== 'ticket') {
                continue;
            }
            $stmt->execute([
                'e' => $etablissementId, 'slug' => $service['slug'], 'lib' => $service['titre'],
                'e2' => $etablissementId, 'slug2' => $service['slug'],
            ]);
        }
    }
}
