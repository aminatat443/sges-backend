<?php

declare(strict_types=1);

namespace App\Controllers;

use App\Models\MatriceRbac;
use App\Services\AssuranceService;
use App\Services\AuditService;
use App\Services\PatientService;
use App\Services\TransitionInvalideException;
use App\Services\WorkflowEngine;
use InvalidArgumentException;

final class AssuranceController extends Controller
{
    public function index(int $patientId): void
    {
        $patient = $this->trouverPatientAutorise($patientId, 'view', 'assurances');

        if ($patient === null) {
            return;
        }

        $assurances = array_map(
            static function (array $assurance): array {
                // "archivee" n'est jamais propose ici : seule la route dediee /archiver,
                // avec sa permission propre, peut y mener (voir AssuranceController::archiver).
                $assurance['transitions_possibles'] = array_values(array_filter(
                    WorkflowEngine::transitionsPossibles('assurance', $assurance['statut']),
                    static fn (string $cible): bool => $cible !== 'archivee'
                ));

                return $assurance;
            },
            AssuranceService::listerPourPatient($patientId)
        );

        $this->view('assurances/index', [
            'titre' => 'Assurances - ' . $patient['prenom'] . ' ' . $patient['nom'],
            'patient' => $patient,
            'assurances' => $assurances,
            'peutModifierStatut' => MatriceRbac::estAutorise((int) ($_SESSION['role_id'] ?? 0), 'assurances', 'update'),
            'peutArchiver' => MatriceRbac::estAutorise((int) ($_SESSION['role_id'] ?? 0), 'assurances', 'desactiver'),
        ]);
    }

    public function create(int $patientId): void
    {
        $patient = $this->trouverPatientAutorise($patientId, 'create', 'assurances');

        if ($patient === null) {
            return;
        }

        $this->view('assurances/formulaire', [
            'titre' => 'Nouvelle assurance',
            'patient' => $patient,
            'assurance' => null,
            'erreurs' => [],
        ]);
    }

    public function store(int $patientId): void
    {
        $patient = $this->trouverPatientAutorise($patientId, 'create', 'assurances');

        if ($patient === null) {
            return;
        }

        $this->verifierCsrf();

        $erreurs = AssuranceService::valider($_POST);

        if ($erreurs !== []) {
            $this->view('assurances/formulaire', [
                'titre' => 'Nouvelle assurance',
                'patient' => $patient,
                'assurance' => $_POST,
                'erreurs' => $erreurs,
            ]);

            return;
        }

        $id = AssuranceService::creer($patientId, $_POST);
        AuditService::enregistrer('assurances', 'creation', "Creation de l'assurance #{$id} pour le patient #{$patientId}");
        $this->redirect("/patients/{$patientId}/assurances");
    }

    public function edit(int $patientId, int $id): void
    {
        $patient = $this->trouverPatientAutorise($patientId, 'update', 'assurances');

        if ($patient === null) {
            return;
        }

        $assurance = $this->trouverAssuranceOu404($id);

        if ($assurance === null) {
            return;
        }

        $this->view('assurances/formulaire', [
            'titre' => 'Modifier l\'assurance',
            'patient' => $patient,
            'assurance' => $assurance,
            'erreurs' => [],
        ]);
    }

    public function update(int $patientId, int $id): void
    {
        $patient = $this->trouverPatientAutorise($patientId, 'update', 'assurances');

        if ($patient === null) {
            return;
        }

        $this->verifierCsrf();

        $assurance = $this->trouverAssuranceOu404($id);

        if ($assurance === null) {
            return;
        }

        $erreurs = AssuranceService::valider($_POST);

        if ($erreurs !== []) {
            $this->view('assurances/formulaire', [
                'titre' => 'Modifier l\'assurance',
                'patient' => $patient,
                'assurance' => $_POST + ['id' => $id],
                'erreurs' => $erreurs,
            ]);

            return;
        }

        AssuranceService::modifier($id, $patientId, $_POST);
        AuditService::enregistrer('assurances', 'modification', "Modification de l'assurance #{$id}");
        $this->redirect("/patients/{$patientId}/assurances");
    }

    /**
     * Transitions de statut non terminales (en_attente_activation/active/suspendue/
     * expiree/refusee). "archivee" est volontairement exclu : accessible uniquement via
     * archiver(), qui exige la permission desactiver ("Archivage : Administrateur", 3.4.13).
     */
    public function changerStatut(int $patientId, int $id, string $cible): void
    {
        $patient = $this->trouverPatientAutorise($patientId, 'update', 'assurances');

        if ($patient === null) {
            return;
        }

        $this->verifierCsrf();

        if ($cible === 'archivee') {
            http_response_code(403);
            $this->view('errors/403');

            return;
        }

        if ($this->trouverAssuranceOu404($id) === null) {
            return;
        }

        try {
            AssuranceService::changerStatut($id, $cible);
        } catch (TransitionInvalideException $exception) {
            AuditService::enregistrer('assurances', 'transition_refusee', $exception->getMessage());
            $this->redirect("/patients/{$patientId}/assurances");

            return;
        }

        AuditService::enregistrer('assurances', 'changement_statut', "Assurance #{$id} : statut change vers {$cible}");
        $this->redirect("/patients/{$patientId}/assurances");
    }

    public function archiver(int $patientId, int $id): void
    {
        $patient = $this->trouverPatientAutorise($patientId, 'desactiver', 'assurances');

        if ($patient === null) {
            return;
        }

        $this->verifierCsrf();

        if ($this->trouverAssuranceOu404($id) === null) {
            return;
        }

        try {
            AssuranceService::changerStatut($id, 'archivee');
        } catch (TransitionInvalideException $exception) {
            AuditService::enregistrer('assurances', 'transition_refusee', $exception->getMessage());
            $this->redirect("/patients/{$patientId}/assurances");

            return;
        }

        AuditService::enregistrer('assurances', 'archivage', "Archivage de l'assurance #{$id}");
        $this->redirect("/patients/{$patientId}/assurances");
    }

    private function trouverPatientAutorise(int $patientId, string $action, string $module = 'patients'): ?array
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

        if ($module !== 'patients' || $action !== 'view') {
            $this->requirePermission($module, $action);
        }

        return $patient;
    }

    private function trouverAssuranceOu404(int $id): ?array
    {
        try {
            return AssuranceService::trouver($id);
        } catch (InvalidArgumentException) {
            http_response_code(404);
            $this->view('errors/404');

            return null;
        }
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
