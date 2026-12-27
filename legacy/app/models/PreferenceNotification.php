<?php

declare(strict_types=1);

namespace App\Models;

use App\Services\Database;
use PDO;

final class PreferenceNotification
{
    /**
     * Canaux explicitement actives par l'utilisateur pour ce type d'evenement.
     * Tableau vide si aucune preference n'a ete definie (voir NotificationService pour
     * l'interpretation : absence de preference = canaux par defaut du modele).
     */
    public static function canauxActifs(int $utilisateurId, string $typeEvenement): array
    {
        $stmt = Database::getConnection()->prepare(
            'SELECT canal_active FROM preferences_notifications
             WHERE utilisateur_id = :utilisateur_id AND type_evenement = :type_evenement AND deleted_at IS NULL'
        );
        $stmt->execute(['utilisateur_id' => $utilisateurId, 'type_evenement' => $typeEvenement]);

        return $stmt->fetchAll(PDO::FETCH_COLUMN);
    }
}
