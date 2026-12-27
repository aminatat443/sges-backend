<?php

declare(strict_types=1);

namespace App\Controllers;

use App\Services\AllergieService;
use App\Services\AuditService;
use App\Services\PatientService;
use App\Services\TransitionInvalideException;
use InvalidArgumentException;

final class AllergieController extends Controller
{
    public function index(int $patientId): void
    {
        $patient = $this->trouverPatientAutorise($patientId, 'view', 'allergies');

        if ($patient === null) {
            return;
        }

        $this->view('allergies/index', [
            'titre' => 'Allergies - ' . $patient['prenom'] . ' ' . $patient['nom'],
            'patient' => $patient,
            'allergies' => AllergieService::listerPourPatient($patientId),
        ]);
    }

    public function create(int $patientId): void
    {
        $patient = $this->trouverPatientAutorise($patientId, 'create', 'allergies');

        if ($patient === null) {
            return;
        }

        $this->view('allergies/formulaire', [
            'titre' => 'Nouvelle allergie',
            'patient' => $patient,
            'allergie' => null,
            'erreurs' => [],
        ]);
    }

    public function store(int $patientId): void
    {
        $patient = $this->trouverPatientAutorise($patientId, 'create', 'allergies');

        if ($patient === null) {
            return;
        }

        $this->verifierCsrf();

        $erreurs = AllergieService::valider($_POST);

        if ($erreurs !== []) {
            $this->view('allergies/formulaire', [
                'titre' => 'Nouvelle allergie',
                'patient' => $patient,
                'allergie' => $_POST,
                'erreurs' => $erreurs,
            ]);

            return;
        }

        $medecinDeclarantId = ($_SESSION['role'] ?? null) === 'medecin' ? (int) $_SESSION['utilisateur_id'] : null;
        $id = AllergieService::creer($patientId, $_POST, $medecinDeclarantId);
        AuditService::enregistrer('allergies', 'creation', "Creation de l'allergie #{$id} pour le patient #{$patientId}");
        $this->redirect("/patients/{$patientId}/allergies");
    }

    public function edit(int $patientId, int $id): void
    {
        $patient = $this->trouverPatientAutorise($patientId, 'update', 'allergies');

        if ($patient === null) {
            return;
        }

        $allergie = $this->trouverAllergieOu404($id);

        if ($allergie === null) {
            return;
        }

        $this->view('allergies/formulaire', [
            'titre' => "Modifier l'allergie",
            'patient' => $patient,
            'allergie' => $allergie,
            'erreurs' => [],
        ]);
    }

    public function update(int $patientId, int $id): void
    {
        $patient = $this->trouverPatientAutorise($patientId, 'update', 'allergies');

        if ($patient === null) {
            return;
        }

        $this->verifierCsrf();

        $erreurs = AllergieService::valider($_POST);

        if ($erreurs !== []) {
            $this->view('allergies/formulaire', [
                'titre' => "Modifier l'allergie",
                'patient' => $patient,
                'allergie' => $_POST + ['id' => $id],
                'erreurs' => $erreurs,
            ]);

            return;
        }

        AllergieService::modifier($id, $_POST);
        AuditService::enregistrer('allergies', 'modification', "Modification de l'allergie #{$id}");
        $this->redirect("/patients/{$patientId}/allergies");
    }

    public function archiver(int $patientId, int $id): void
    {
        $patient = $this->trouverPatientAutorise($patientId, 'desactiver', 'allergies');

        if ($patient === null) {
            return;
        }

        $this->verifierCsrf();

        try {
            AllergieService::archiver($id);
        } catch (TransitionInvalideException $exception) {
            AuditService::enregistrer('allergies', 'transition_refusee', $exception->getMessage());
            $this->redirect("/patients/{$patientId}/allergies");

            return;
        }

        AuditService::enregistrer('allergies', 'archivage', "Archivage de l'allergie #{$id}");
        $this->redirect("/patients/{$patientId}/allergies");
    }

    /**
     * Charge le patient parent, verifie sa portee etablissement (IDOR) puis la permission
     * RBAC demandee. $module permet de verifier une permission differente de "patients"
     * (ex. "allergies") une fois l'acces au patient lui-meme confirme.
     */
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

    private function trouverAllergieOu404(int $id): ?array
    {
        try {
            return AllergieService::trouver($id);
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
