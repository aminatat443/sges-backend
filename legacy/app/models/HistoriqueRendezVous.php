<?php

declare(strict_types=1);

namespace App\Models;

use App\Services\Database;

final class HistoriqueRendezVous
{
    public static function enregistrer(array $data): void
    {
        $stmt = Database::getConnection()->prepare(
            'INSERT INTO historique_rendez_vous
                (rendez_vous_id, type_evenement, ancien_statut, nouveau_statut, ancienne_date_rdv,
                 ancienne_heure_rdv, motif_categorie, commentaire, utilisateur_id)
             VALUES
                (:rendez_vous_id, :type_evenement, :ancien_statut, :nouveau_statut, :ancienne_date_rdv,
                 :ancienne_heure_rdv, :motif_categorie, :commentaire, :utilisateur_id)'
        );
        $stmt->execute($data);
    }

    public static function listerPourRendezVous(int $rendezVousId): array
    {
        $stmt = Database::getConnection()->prepare(
            'SELECT h.*, u.nom AS utilisateur_nom, u.prenom AS utilisateur_prenom
             FROM historique_rendez_vous h
             INNER JOIN utilisateurs u ON u.id = h.utilisateur_id
             WHERE h.rendez_vous_id = :rendez_vous_id
             ORDER BY h.created_at DESC'
        );
        $stmt->execute(['rendez_vous_id' => $rendezVousId]);

        return $stmt->fetchAll();
    }
}
