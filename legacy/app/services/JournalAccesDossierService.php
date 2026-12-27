<?php

declare(strict_types=1);

namespace App\Services;

use App\Models\JournalAccesDossier;

/**
 * Journal d'acces au dossier patient (3.4.17). Complementaire de AuditService (1.4) :
 * voir DATABASE_SCHEMA.md table 29 pour le perimetre exact.
 */
final class JournalAccesDossierService
{
    public static function enregistrer(int $patientId, int $utilisateurId, string $action, ?string $module = null): void
    {
        JournalAccesDossier::enregistrer($patientId, $utilisateurId, $action, $module, $_SERVER['REMOTE_ADDR'] ?? null);
    }

    public static function listerPourPatient(int $patientId): array
    {
        return JournalAccesDossier::listerPourPatient($patientId);
    }
}
