<?php

declare(strict_types=1);

namespace App\Controllers;

use App\Services\AuditService;
use App\Services\DocumentMedicalService;
use App\Services\JournalAccesDossierService;
use App\Services\PatientService;
use App\Services\TransitionInvalideException;
use InvalidArgumentException;

final class DocumentMedicalController extends Controller
{
    public function index(int $patientId): void
    {
        $patient = $this->trouverPatientAutorise($patientId, 'view', 'documents');

        if ($patient === null) {
            return;
        }

        $this->view('documents/index', [
            'titre' => 'Documents - ' . $patient['prenom'] . ' ' . $patient['nom'],
            'patient' => $patient,
            'documents' => DocumentMedicalService::listerPourPatient($patientId),
        ]);
    }

    public function create(int $patientId): void
    {
        $patient = $this->trouverPatientAutorise($patientId, 'create', 'documents');

        if ($patient === null) {
            return;
        }

        $this->view('documents/formulaire', [
            'titre' => 'Ajouter un document',
            'patient' => $patient,
            'document' => null,
            'erreurs' => [],
        ]);
    }

    public function store(int $patientId): void
    {
        $patient = $this->trouverPatientAutorise($patientId, 'create', 'documents');

        if ($patient === null) {
            return;
        }

        $this->verifierCsrf();

        $erreurs = DocumentMedicalService::valider($_POST);
        $erreurFichier = DocumentMedicalService::validerFichier($_FILES['fichier'] ?? null);

        if ($erreurFichier !== null) {
            $erreurs['fichier'] = $erreurFichier;
        }

        if ($erreurs !== []) {
            $this->view('documents/formulaire', [
                'titre' => 'Ajouter un document',
                'patient' => $patient,
                'document' => $_POST,
                'erreurs' => $erreurs,
            ]);

            return;
        }

        $id = DocumentMedicalService::creer(
            $patientId,
            $_POST,
            $_FILES['fichier'],
            (int) $_SESSION['utilisateur_id'],
            (int) $_SESSION['etablissement_id']
        );
        AuditService::enregistrer('documents', 'creation', "Ajout du document #{$id} pour le patient #{$patientId}");
        $this->redirect("/patients/{$patientId}/documents");
    }

    public function edit(int $patientId, int $id): void
    {
        $patient = $this->trouverPatientAutorise($patientId, 'update', 'documents');

        if ($patient === null) {
            return;
        }

        $document = $this->trouverDocumentOu404($id);

        if ($document === null) {
            return;
        }

        $this->view('documents/formulaire', [
            'titre' => 'Modifier le document',
            'patient' => $patient,
            'document' => $document,
            'erreurs' => [],
        ]);
    }

    public function update(int $patientId, int $id): void
    {
        $patient = $this->trouverPatientAutorise($patientId, 'update', 'documents');

        if ($patient === null) {
            return;
        }

        $this->verifierCsrf();

        $document = $this->trouverDocumentOu404($id);

        if ($document === null) {
            return;
        }

        $erreurs = DocumentMedicalService::valider($_POST);

        if ($erreurs !== []) {
            $this->view('documents/formulaire', [
                'titre' => 'Modifier le document',
                'patient' => $patient,
                'document' => $_POST + ['id' => $id],
                'erreurs' => $erreurs,
            ]);

            return;
        }

        DocumentMedicalService::modifier($id, $_POST);
        AuditService::enregistrer('documents', 'modification', "Modification du document #{$id}");
        $this->redirect("/patients/{$patientId}/documents");
    }

    public function archiver(int $patientId, int $id): void
    {
        $patient = $this->trouverPatientAutorise($patientId, 'desactiver', 'documents');

        if ($patient === null) {
            return;
        }

        $this->verifierCsrf();

        if ($this->trouverDocumentOu404($id) === null) {
            return;
        }

        try {
            DocumentMedicalService::archiver($id);
        } catch (TransitionInvalideException $exception) {
            AuditService::enregistrer('documents', 'transition_refusee', $exception->getMessage());
            $this->redirect("/patients/{$patientId}/documents");

            return;
        }

        AuditService::enregistrer('documents', 'archivage', "Archivage du document #{$id}");
        $this->redirect("/patients/{$patientId}/documents");
    }

    /**
     * Sert le fichier dechiffre. Jamais de lien direct vers le fichier stocke (SECURITY.md
     * 7.3) : RBAC/IDOR revalides ici a chaque acces, journalise (3.4.11, "Chaque acces est
     * enregistre dans le journal d'audit").
     */
    public function telecharger(int $patientId, int $id): void
    {
        $patient = $this->trouverPatientAutorise($patientId, 'view', 'documents');

        if ($patient === null) {
            return;
        }

        $document = $this->trouverDocumentOu404($id);

        if ($document === null) {
            return;
        }

        $contenu = DocumentMedicalService::contenuDechiffre($document);
        AuditService::enregistrer('documents', 'telechargement', "Telechargement du document #{$id}");
        JournalAccesDossierService::enregistrer($patientId, (int) $_SESSION['utilisateur_id'], 'telechargement', 'documents');

        header('Content-Type: ' . $document['type_mime']);
        header('Content-Length: ' . strlen($contenu));
        header('Content-Disposition: inline; filename="' . rawurlencode($document['nom_fichier_original']) . '"');
        header('X-Content-Type-Options: nosniff');
        echo $contenu;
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

    private function trouverDocumentOu404(int $id): ?array
    {
        try {
            return DocumentMedicalService::trouver($id);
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
