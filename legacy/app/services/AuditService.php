<?php

declare(strict_types=1);

namespace App\Services;

use App\Models\JournalActivite;

/**
 * Helper d'ecriture minimale du journal d'audit transversal (tache 1.4, 3.27.2).
 * A appeler depuis n'importe quel module lors d'une action sensible (creation, modification,
 * suspension, desactivation, connexion, acces refuse...). Insertion uniquement : conformement a
 * RAU-001, aucune methode de modification ou de suppression n'existe ici ni ne doit en exister.
 */
final class AuditService
{
    public static function enregistrer(
        string $module,
        string $action,
        ?string $description = null,
        ?int $utilisateurId = null
    ): void {
        $utilisateurId ??= $_SESSION['utilisateur_id'] ?? null;
        $adresseIp = $_SERVER['REMOTE_ADDR'] ?? null;

        JournalActivite::enregistrer($utilisateurId, $module, $action, $description, $adresseIp);
    }
}
