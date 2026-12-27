<?php

declare(strict_types=1);

namespace App\Models;

use App\Services\Database;

final class ModeleNotification
{
    public static function trouver(string $typeEvenement, string $canal, string $langue = 'fr'): ?array
    {
        $stmt = Database::getConnection()->prepare(
            'SELECT * FROM modeles_notifications
             WHERE type_evenement = :type_evenement AND canal = :canal AND langue = :langue AND deleted_at IS NULL'
        );
        $stmt->execute([
            'type_evenement' => $typeEvenement,
            'canal' => $canal,
            'langue' => $langue,
        ]);
        $resultat = $stmt->fetch();

        return $resultat === false ? null : $resultat;
    }
}
