<?php

declare(strict_types=1);

namespace App\Models;

use App\Services\Database;

final class JournalEnvoiNotification
{
    public static function enregistrer(int $notificationId, string $canal, string $statutLivraison): void
    {
        $stmt = Database::getConnection()->prepare(
            'INSERT INTO journal_envois_notifications (notification_id, canal, statut_livraison)
             VALUES (:notification_id, :canal, :statut_livraison)'
        );
        $stmt->execute([
            'notification_id' => $notificationId,
            'canal' => $canal,
            'statut_livraison' => $statutLivraison,
        ]);
    }
}
