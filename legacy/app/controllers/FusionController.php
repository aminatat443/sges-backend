<?php

declare(strict_types=1);

namespace App\Controllers;

use App\Services\AllergieService;
use App\Services\AntecedentService;
use App\Services\AssuranceService;
use App\Services\AuditService;
use App\Services\ContactUrgenceService;
use App\Services\DocumentMedicalService;
use App\Services\FusionService;
use App\Services\PatientService;
use App\Services\TransitionInvalideException;
use App\Services\VaccinationService;
use InvalidArgumentException;

/**
 * Fusion des doublons (3.4.14). Perimetre "de base" : voir DATABASE_SCHEMA.md table 28.
 */
final class FusionController extends Controller
{
    public function index(int $patientId): void
    {
        $patient = $this->trouverPatientAutorise($patientId, 'view', 'fusions');

        if ($patient === null) {
            return;
        }

        $this->view('fusions/index', [
            'titre' => 'Fusion des doublons - ' . $patient['prenom'] . ' ' . $patient['nom'],
            'patient' => $patient,
            'candidats' => FusionService::detecterCandidats($patient),
        ]);
    }

    public function comparer(int $patientId, int $candidatId): void
    {
        $patient = $this->trouverPatientAutorise($patientId, 'view', 'fusions');

        if ($patient === null) {
            return;
        }

        $candidat = $this->trouverCandidatAutorise($candidatId, $patient);

        if ($candidat === null) {
            return;
        }

        $this->view('fusions/comparer', [
            'titre' => 'Comparaison des dossiers',
            'patient' => $patient,
            'candidat' => $candidat,
            'resume' => [
                $patient['id'] => $this->resumerDonneesLiees($patient['id']),
                $candidat['id'] => $this->resumerDonneesLiees($candidat['id']),
            ],
        ]);
    }

    public function fusionner(int $patientId, int $candidatId): void
    {
        $patient = $this->trouverPatientAutorise($patientId, 'create', 'fusions');

        if ($patient === null) {
            return;
        }

        $candidat = $this->trouverCandidatAutorise($candidatId, $patient);

        if ($candidat === null) {
            return;
        }

        $this->verifierCsrf();

        $motif = trim($_POST['motif'] ?? '');

        if ($motif === '') {
            $this->redirect("/patients/{$patientId}/fusion/comparer/{$candidatId}");

            return;
        }

        $conserverOrigine = ($_POST['conserver'] ?? '') !== 'candidat';
        $conserveId = $conserverOrigine ? $patient['id'] : $candidat['id'];
        $fusionneId = $conserverOrigine ? $candidat['id'] : $patient['id'];

        try {
            FusionService::fusionner($conserveId, $fusionneId, $motif, (int) $_SESSION['utilisateur_id']);
        } catch (TransitionInvalideException $exception) {
            AuditService::enregistrer('fusions', 'transition_refusee', $exception->getMessage());
            $this->redirect("/patients/{$patientId}");

            return;
        }

        AuditService::enregistrer(
            'fusions',
            'fusion',
            "Fusion : patient #{$fusionneId} fusionne dans #{$conserveId} ({$motif})"
        );
        $this->redirect("/patients/{$conserveId}");
    }

    private function resumerDonneesLiees(int $patientId): array
    {
        return [
            'allergies' => count(AllergieService::listerPourPatient($patientId)),
            'antecedents' => count(AntecedentService::listerPourPatient($patientId)),
            'vaccinations' => count(VaccinationService::listerPourPatient($patientId)),
            'documents' => count(DocumentMedicalService::listerPourPatient($patientId)),
            'contacts' => count(ContactUrgenceService::listerPourPatient($patientId)),
            'assurances' => count(AssuranceService::listerPourPatient($patientId)),
        ];
    }

    private function trouverPatientAutorise(int $patientId, string $action, string $module): ?array
    {
        $this->requirePermission('patients', 'view');

        try {
            $patient = PatientService::trouver($patientId);
        } catch (InvalidArgumentException) {
            http_response_code(404);
            $this->view('errors/404');

            return null;
        }

        $this->requireMemeEtablissement((int) $patient['etablissement_id']);

        if (!$this->accesDossierConfidentielAutorise($patient)) {
            return null;
        }
        $this->requirePermission($module, $action);

        return $patient;
    }

    /**
     * Le candidat doit exister et appartenir au meme etablissement que le patient d'origine
     * (la fusion ne franchit jamais les etablissements dans ce perimetre "de base").
     */
    private function trouverCandidatAutorise(int $candidatId, array $patient): ?array
    {
        try {
            $candidat = PatientService::trouver($candidatId);
        } catch (InvalidArgumentException) {
            http_response_code(404);
            $this->view('errors/404');

            return null;
        }

        if ((int) $candidat['etablissement_id'] !== (int) $patient['etablissement_id']) {
            http_response_code(403);
            $this->view('errors/403');

            return null;
        }

        return $candidat;
    }

    private function verifierCsrf(): void
    {
        if (!csrf_verify($_POST['_csrf'] ?? null)) {
            http_response_code(403);
            $this->view('errors/403');
            exit;
        }
    }
}
