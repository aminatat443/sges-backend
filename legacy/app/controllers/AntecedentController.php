<?php

declare(strict_types=1);

namespace App\Controllers;

use App\Services\AntecedentService;
use App\Services\AuditService;
use App\Services\PatientService;
use App\Services\TransitionInvalideException;
use InvalidArgumentException;

final class AntecedentController extends Controller
{
    public function index(int $patientId): void
    {
        $patient = $this->trouverPatientAutorise($patientId, 'view', 'antecedents');

        if ($patient === null) {
            return;
        }

        $this->view('antecedents/index', [
            'titre' => 'Antecedents - ' . $patient['prenom'] . ' ' . $patient['nom'],
            'patient' => $patient,
            'antecedents' => AntecedentService::listerPourPatient($patientId),
        ]);
    }

    public function create(int $patientId): void
    {
        $patient = $this->trouverPatientAutorise($patientId, 'create', 'antecedents');

        if ($patient === null) {
            return;
        }

        $this->view('antecedents/formulaire', [
            'titre' => 'Nouvel antecedent',
            'patient' => $patient,
            'antecedent' => null,
            'erreurs' => [],
        ]);
    }

    public function store(int $patientId): void
    {
        $patient = $this->trouverPatientAutorise($patientId, 'create', 'antecedents');

        if ($patient === null) {
            return;
        }

        $this->verifierCsrf();

        $erreurs = AntecedentService::valider($_POST);

        if ($erreurs !== []) {
            $this->view('antecedents/formulaire', [
                'titre' => 'Nouvel antecedent',
                'patient' => $patient,
                'antecedent' => $_POST,
                'erreurs' => $erreurs,
            ]);

            return;
        }

        $id = AntecedentService::creer($patientId, $_POST);
        AuditService::enregistrer('antecedents', 'creation', "Creation de l'antecedent #{$id} pour le patient #{$patientId}");
        $this->redirect("/patients/{$patientId}/antecedents");
    }

    public function edit(int $patientId, int $id): void
    {
        $patient = $this->trouverPatientAutorise($patientId, 'update', 'antecedents');

        if ($patient === null) {
            return;
        }

        $antecedent = $this->trouverAntecedentOu404($id);

        if ($antecedent === null) {
            return;
        }

        $this->view('antecedents/formulaire', [
            'titre' => "Modifier l'antecedent",
            'patient' => $patient,
            'antecedent' => $antecedent,
            'erreurs' => [],
        ]);
    }

    public function update(int $patientId, int $id): void
    {
        $patient = $this->trouverPatientAutorise($patientId, 'update', 'antecedents');

        if ($patient === null) {
            return;
        }

        $this->verifierCsrf();

        $erreurs = AntecedentService::valider($_POST);

        if ($erreurs !== []) {
            $this->view('antecedents/formulaire', [
                'titre' => "Modifier l'antecedent",
                'patient' => $patient,
                'antecedent' => $_POST + ['id' => $id],
                'erreurs' => $erreurs,
            ]);

            return;
        }

        AntecedentService::modifier($id, $_POST);
        AuditService::enregistrer('antecedents', 'modification', "Modification de l'antecedent #{$id}");
        $this->redirect("/patients/{$patientId}/antecedents");
    }

    public function archiver(int $patientId, int $id): void
    {
        $patient = $this->trouverPatientAutorise($patientId, 'desactiver', 'antecedents');

        if ($patient === null) {
            return;
        }

        $this->verifierCsrf();

        try {
            AntecedentService::archiver($id);
        } catch (TransitionInvalideException $exception) {
            AuditService::enregistrer('antecedents', 'transition_refusee', $exception->getMessage());
            $this->redirect("/patients/{$patientId}/antecedents");

            return;
        }

        AuditService::enregistrer('antecedents', 'archivage', "Archivage de l'antecedent #{$id}");
        $this->redirect("/patients/{$patientId}/antecedents");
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

    private function trouverAntecedentOu404(int $id): ?array
    {
        try {
            return AntecedentService::trouver($id);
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
