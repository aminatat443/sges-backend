<?php

declare(strict_types=1);

namespace App\Models;

use App\Services\Database;

final class RappelRendezVous
{
    public static function enregistrer(int $rendezVousId, string $canal, string $statutEnvoi): void
    {
        $stmt = Database::getConnection()->prepare(
            'INSERT INTO rappels_rendez_vous (rendez_vous_id, canal, statut_envoi)
             VALUES (:rendez_vous_id, :canal, :statut_envoi)'
        );
        $stmt->execute([
            'rendez_vous_id' => $rendezVousId,
            'canal' => $canal,
            'statut_envoi' => $statutEnvoi,
        ]);
    }

    public static function listerPourRendezVous(int $rendezVousId): array
    {
        $stmt = Database::getConnection()->prepare(
            'SELECT * FROM rappels_rendez_vous WHERE rendez_vous_id = :rendez_vous_id ORDER BY date_envoi DESC'
        );
        $stmt->execute(['rendez_vous_id' => $rendezVousId]);

        return $stmt->fetchAll();
    }
}
