<?php

declare(strict_types=1);

namespace App\Controllers;

use App\Services\JournalAccesDossierService;
use App\Services\PatientService;
use InvalidArgumentException;

/**
 * Journal d'acces au dossier patient (3.4.17). Perimetre "de base" : voir
 * DATABASE_SCHEMA.md table 29.
 */
final class JournalAccesController extends Controller
{
    public function index(int $patientId): void
    {
        $this->requirePermission('patients', 'view');

        try {
            $patient = PatientService::trouver($patientId);
        } catch (InvalidArgumentException) {
            http_response_code(404);
            $this->view('errors/404');

            return;
        }

        $this->requireMemeEtablissement((int) $patient['etablissement_id']);
        $this->requirePermission('journal_acces_dossier', 'view');

        $this->view('journal_acces/index', [
            'titre' => 'Journal d\'acces - ' . $patient['prenom'] . ' ' . $patient['nom'],
            'patient' => $patient,
            'evenements' => JournalAccesDossierService::listerPourPatient($patientId),
        ]);
    }
}
