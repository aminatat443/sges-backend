<?php

declare(strict_types=1);

namespace App\Models;

use App\Services\Database;

/**
 * Versions historisees d'une consultation cloturee (3.6.15, RCS-003, table 84). Journal
 * strictement en ajout : l'etat anterieur complet est photographie avant chaque correction,
 * rien n'est jamais ecrase silencieusement.
 */
final class VersionConsultation
{
    public static function enregistrer(int $consultationId, string $motif, array $contenuAvant, int $utilisateurId): void
    {
        $stmt = Database::getConnection()->prepare(
            'INSERT INTO versions_consultations (consultation_id, motif_correction, contenu_avant, utilisateur_id)
             VALUES (:consultation_id, :motif_correction, :contenu_avant, :utilisateur_id)'
        );
        $stmt->execute([
            'consultation_id' => $consultationId,
            'motif_correction' => $motif,
            'contenu_avant' => json_encode($contenuAvant, JSON_UNESCAPED_UNICODE),
            'utilisateur_id' => $utilisateurId,
        ]);
    }

    public static function listerPourConsultation(int $consultationId): array
    {
        $stmt = Database::getConnection()->prepare(
            'SELECT v.*, u.nom AS utilisateur_nom, u.prenom AS utilisateur_prenom
             FROM versions_consultations v
             INNER JOIN utilisateurs u ON u.id = v.utilisateur_id
             WHERE v.consultation_id = :consultation_id
             ORDER BY v.created_at DESC'
        );
        $stmt->execute(['consultation_id' => $consultationId]);

        return $stmt->fetchAll();
    }
}
