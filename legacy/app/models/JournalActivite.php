<?php

declare(strict_types=1);

namespace App\Models;

use App\Services\Database;

final class JournalActivite
{
    public static function enregistrer(
        ?int $utilisateurId,
        string $module,
        string $action,
        ?string $description,
        ?string $adresseIp
    ): void {
        $stmt = Database::getConnection()->prepare(
            'INSERT INTO journaux_activites (utilisateur_id, action, module, description, adresse_ip)
             VALUES (:utilisateur_id, :action, :module, :description, :adresse_ip)'
        );
        $stmt->execute([
            'utilisateur_id' => $utilisateurId,
            'action' => $action,
            'module' => $module,
            'description' => $description,
            'adresse_ip' => $adresseIp,
        ]);
    }

    /**
     * Dernieres actions de l'utilisateur connecte (fil "Mon activite recente" du
     * dashboard). Volontairement limite a ses propres actions : aucune donnee
     * d'un autre utilisateur n'est exposee, quel que soit le role.
     *
     * @return array<int, array<string, mixed>>
     */
    public static function listerRecentsPourUtilisateur(int $utilisateurId, int $limite = 8): array
    {
        $stmt = Database::getConnection()->prepare(
            'SELECT action, module, description, created_at
             FROM journaux_activites
             WHERE utilisateur_id = :utilisateur_id
             ORDER BY created_at DESC, id DESC
             LIMIT ' . max(1, $limite)
        );
        $stmt->execute(['utilisateur_id' => $utilisateurId]);

        return $stmt->fetchAll() ?: [];
    }
}
