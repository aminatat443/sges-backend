<?php

declare(strict_types=1);

namespace App\Models;

use App\Services\Database;

final class Notification
{
    public static function creer(int $utilisateurId, string $titre, string $message, string $type, ?string $lien = null): int
    {
        $pdo = Database::getConnection();
        $stmt = $pdo->prepare(
            'INSERT INTO notifications (utilisateur_id, titre, message, type, lien)
             VALUES (:utilisateur_id, :titre, :message, :type, :lien)'
        );
        $stmt->execute([
            'utilisateur_id' => $utilisateurId,
            'titre' => $titre,
            'message' => $message,
            'type' => $type,
            'lien' => $lien,
        ]);

        return (int) $pdo->lastInsertId("notifications_id_seq");
    }

    public static function listerPourUtilisateur(int $utilisateurId): array
    {
        $stmt = Database::getConnection()->prepare(
            'SELECT * FROM notifications
             WHERE utilisateur_id = :utilisateur_id AND deleted_at IS NULL
             ORDER BY created_at DESC'
        );
        $stmt->execute(['utilisateur_id' => $utilisateurId]);

        return $stmt->fetchAll();
    }

    public static function compterNonLues(int $utilisateurId): int
    {
        $stmt = Database::getConnection()->prepare(
            "SELECT COUNT(*) FROM notifications
             WHERE utilisateur_id = :utilisateur_id AND statut = 'non_lu' AND deleted_at IS NULL"
        );
        $stmt->execute(['utilisateur_id' => $utilisateurId]);

        return (int) $stmt->fetchColumn();
    }

    /**
     * Panneau flottant de la navbar : dernieres notifications, non lues en premier.
     */
    public static function listerRecentes(int $utilisateurId, int $limite = 8): array
    {
        $stmt = Database::getConnection()->prepare(
            "SELECT * FROM notifications
             WHERE utilisateur_id = :utilisateur_id AND deleted_at IS NULL
             ORDER BY (statut = 'non_lu') DESC, created_at DESC, id DESC
             LIMIT " . max(1, $limite)
        );
        $stmt->execute(['utilisateur_id' => $utilisateurId]);

        return $stmt->fetchAll();
    }

    public static function marquerToutLu(int $utilisateurId): void
    {
        $stmt = Database::getConnection()->prepare(
            "UPDATE notifications SET statut = 'lu'
             WHERE utilisateur_id = :utilisateur_id AND statut = 'non_lu' AND deleted_at IS NULL"
        );
        $stmt->execute(['utilisateur_id' => $utilisateurId]);
    }

    /**
     * Protection IDOR : ne marque comme lue que si la notification appartient bien a
     * l'utilisateur demandeur.
     */
    public static function marquerLue(int $id, int $utilisateurId): void
    {
        $stmt = Database::getConnection()->prepare(
            "UPDATE notifications SET statut = 'lu'
             WHERE id = :id AND utilisateur_id = :utilisateur_id"
        );
        $stmt->execute(['id' => $id, 'utilisateur_id' => $utilisateurId]);
    }
}
