<?php

declare(strict_types=1);

namespace App\Controllers;

use App\Services\AuditService;
use App\Services\ContactUrgenceService;
use App\Services\PatientService;
use App\Services\TransitionInvalideException;
use InvalidArgumentException;

final class ContactUrgenceController extends Controller
{
    public function index(int $patientId): void
    {
        $patient = $this->trouverPatientAutorise($patientId, 'view', 'contacts_urgence');

        if ($patient === null) {
            return;
        }

        $this->view('contacts_urgence/index', [
            'titre' => 'Contacts d\'urgence - ' . $patient['prenom'] . ' ' . $patient['nom'],
            'patient' => $patient,
            'contacts' => ContactUrgenceService::listerPourPatient($patientId),
            'manqueRepresentantLegal' => ContactUrgenceService::manqueRepresentantLegal($patientId, $patient['date_naissance']),
        ]);
    }

    public function create(int $patientId): void
    {
        $patient = $this->trouverPatientAutorise($patientId, 'create', 'contacts_urgence');

        if ($patient === null) {
            return;
        }

        $this->view('contacts_urgence/formulaire', [
            'titre' => 'Nouveau contact d\'urgence',
            'patient' => $patient,
            'contact' => null,
            'erreurs' => [],
        ]);
    }

    public function store(int $patientId): void
    {
        $patient = $this->trouverPatientAutorise($patientId, 'create', 'contacts_urgence');

        if ($patient === null) {
            return;
        }

        $this->verifierCsrf();

        $erreurs = ContactUrgenceService::valider($_POST, $patientId);

        if ($erreurs !== []) {
            $this->view('contacts_urgence/formulaire', [
                'titre' => 'Nouveau contact d\'urgence',
                'patient' => $patient,
                'contact' => $_POST,
                'erreurs' => $erreurs,
            ]);

            return;
        }

        $id = ContactUrgenceService::creer($patientId, $_POST);
        AuditService::enregistrer('contacts_urgence', 'creation', "Creation du contact d'urgence #{$id} pour le patient #{$patientId}");
        $this->redirect("/patients/{$patientId}/contacts-urgence");
    }

    public function edit(int $patientId, int $id): void
    {
        $patient = $this->trouverPatientAutorise($patientId, 'update', 'contacts_urgence');

        if ($patient === null) {
            return;
        }

        $contact = $this->trouverContactOu404($id);

        if ($contact === null) {
            return;
        }

        $this->view('contacts_urgence/formulaire', [
            'titre' => 'Modifier le contact d\'urgence',
            'patient' => $patient,
            'contact' => $contact,
            'erreurs' => [],
        ]);
    }

    public function update(int $patientId, int $id): void
    {
        $patient = $this->trouverPatientAutorise($patientId, 'update', 'contacts_urgence');

        if ($patient === null) {
            return;
        }

        $this->verifierCsrf();

        $erreurs = ContactUrgenceService::valider($_POST, $patientId, $id);

        if ($erreurs !== []) {
            $this->view('contacts_urgence/formulaire', [
                'titre' => 'Modifier le contact d\'urgence',
                'patient' => $patient,
                'contact' => $_POST + ['id' => $id],
                'erreurs' => $erreurs,
            ]);

            return;
        }

        ContactUrgenceService::modifier($id, $patientId, $_POST);
        AuditService::enregistrer('contacts_urgence', 'modification', "Modification du contact d'urgence #{$id}");
        $this->redirect("/patients/{$patientId}/contacts-urgence");
    }

    public function archiver(int $patientId, int $id): void
    {
        $patient = $this->trouverPatientAutorise($patientId, 'desactiver', 'contacts_urgence');

        if ($patient === null) {
            return;
        }

        $this->verifierCsrf();

        if ($this->trouverContactOu404($id) === null) {
            return;
        }

        try {
            ContactUrgenceService::archiver($id);
        } catch (TransitionInvalideException $exception) {
            AuditService::enregistrer('contacts_urgence', 'transition_refusee', $exception->getMessage());
            $this->redirect("/patients/{$patientId}/contacts-urgence");

            return;
        }

        AuditService::enregistrer('contacts_urgence', 'archivage', "Archivage du contact d'urgence #{$id}");
        $this->redirect("/patients/{$patientId}/contacts-urgence");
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

    private function trouverContactOu404(int $id): ?array
    {
        try {
            return ContactUrgenceService::trouver($id);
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
