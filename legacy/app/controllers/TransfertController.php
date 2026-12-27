<?php

declare(strict_types=1);

namespace App\Controllers;

use App\Models\Etablissement;
use App\Services\AuditService;
use App\Services\FicheTransfertPdfService;
use App\Services\PatientService;
use App\Services\TransfertService;
use App\Services\TransitionInvalideException;
use InvalidArgumentException;

/**
 * Transfert inter-etablissements (3.4.15). Perimetre "de base" : voir
 * DATABASE_SCHEMA.md table 19.
 */
final class TransfertController extends Controller
{
    /**
     * Boite de reception etablissement (transferts sortants et entrants) : ne passe pas par
     * trouverPatientAutorise(), l'etablissement destinataire n'ayant pas encore d'acces au
     * patient tant que le transfert n'est pas accepte (voir DATABASE_SCHEMA.md table 19).
     */
    public function index(): void
    {
        $this->requirePermission('transferts', 'view');

        $etablissementId = (int) $_SESSION['etablissement_id'];

        $this->view('transferts/index', [
            'titre' => 'Transferts inter-etablissements',
            'transferts' => TransfertService::listerPourEtablissement($etablissementId),
            'monEtablissementId' => $etablissementId,
        ]);
    }

    public function pourPatient(int $patientId): void
    {
        $patient = $this->trouverPatientAutorise($patientId, 'view', 'transferts');

        if ($patient === null) {
            return;
        }

        $this->view('transferts/patient', [
            'titre' => 'Transferts - ' . $patient['prenom'] . ' ' . $patient['nom'],
            'patient' => $patient,
            'transferts' => TransfertService::listerPourPatient($patientId),
        ]);
    }

    public function create(int $patientId): void
    {
        $patient = $this->trouverPatientAutorise($patientId, 'create', 'transferts');

        if ($patient === null) {
            return;
        }

        $this->view('transferts/formulaire', [
            'titre' => 'Nouveau transfert',
            'patient' => $patient,
            'erreurs' => [],
            'etablissements' => Etablissement::listerAutresQue((int) $patient['etablissement_id']),
        ]);
    }

    public function store(int $patientId): void
    {
        $patient = $this->trouverPatientAutorise($patientId, 'create', 'transferts');

        if ($patient === null) {
            return;
        }

        $this->verifierCsrf();

        $erreurs = TransfertService::valider($_POST, (int) $patient['etablissement_id']);

        if ($erreurs !== []) {
            $this->view('transferts/formulaire', [
                'titre' => 'Nouveau transfert',
                'patient' => $patient,
                'erreurs' => $erreurs,
                'etablissements' => Etablissement::listerAutresQue((int) $patient['etablissement_id']),
            ]);

            return;
        }

        $id = TransfertService::creer($patientId, (int) $patient['etablissement_id'], $_POST, (int) $_SESSION['utilisateur_id']);
        AuditService::enregistrer('transferts', 'creation', "Creation du transfert #{$id} pour le patient #{$patientId}");
        $this->redirect("/patients/{$patientId}/transferts");
    }

    /**
     * Fiche de transfert imprimable (14/07/2026) : document a signer manuellement, sur
     * papier, par le medecin responsable apres impression. Reservee a l'etablissement
     * source (celui qui organise le transfert). Rendue hors layout applicatif.
     */
    public function imprimer(int $id): void
    {
        $this->requirePermission('transferts', 'view');

        try {
            $transfert = TransfertService::trouverComplet($id);
        } catch (InvalidArgumentException) {
            http_response_code(404);
            $this->view('errors/404');

            return;
        }

        if (
            ($_SESSION['role'] ?? null) !== 'super_administrateur'
            && (int) $transfert['etablissement_source_id'] !== (int) ($_SESSION['etablissement_id'] ?? 0)
        ) {
            AuditService::enregistrer('rbac', 'acces_refuse', "Impression d'un transfert hors etablissement source (transfert #{$id})");
            http_response_code(403);
            $this->view('errors/403');

            return;
        }

        AuditService::enregistrer('transferts', 'impression', "Impression de la fiche de transfert #{$id} (signature medecin sur papier)");

        $this->view('transferts/imprimer', ['transfert' => $transfert], null);
    }

    /**
     * Fiche de transfert au format PDF genere (#12). Memes gardes que l'impression : reservee a
     * l'etablissement source. A signer par le medecin responsable.
     */
    public function pdf(int $id): void
    {
        $this->requirePermission('transferts', 'view');

        try {
            $transfert = TransfertService::trouverComplet($id);
        } catch (InvalidArgumentException) {
            http_response_code(404);
            $this->view('errors/404');

            return;
        }

        if (
            ($_SESSION['role'] ?? null) !== 'super_administrateur'
            && (int) $transfert['etablissement_source_id'] !== (int) ($_SESSION['etablissement_id'] ?? 0)
        ) {
            AuditService::enregistrer('rbac', 'acces_refuse', "Telechargement PDF d'un transfert hors etablissement source (transfert #{$id})");
            http_response_code(403);
            $this->view('errors/403');

            return;
        }

        AuditService::enregistrer('transferts', 'pdf', "Telechargement de la fiche de transfert #{$id} (PDF)");

        $pdf = FicheTransfertPdfService::construirePdf($transfert);
        header('Content-Type: application/pdf');
        header('Content-Disposition: attachment; filename="fiche-transfert-' . $id . '.pdf"');
        header('Content-Length: ' . strlen($pdf));
        echo $pdf;
    }

    public function accepter(int $id): void
    {
        $this->requirePermission('transferts', 'repondre');
        $this->verifierCsrf();

        $transfert = $this->trouverTransfertDestinataireAutorise($id);

        if ($transfert === null) {
            return;
        }

        try {
            TransfertService::accepter($id, (int) $_SESSION['utilisateur_id']);
        } catch (TransitionInvalideException $exception) {
            AuditService::enregistrer('transferts', 'transition_refusee', $exception->getMessage());
            $this->redirect('/transferts');

            return;
        }

        AuditService::enregistrer('transferts', 'acceptation', "Transfert #{$id} accepte, patient #{$transfert['patient_id']} rattache");
        $this->redirect('/transferts');
    }

    public function refuser(int $id): void
    {
        $this->requirePermission('transferts', 'repondre');
        $this->verifierCsrf();

        $transfert = $this->trouverTransfertDestinataireAutorise($id);

        if ($transfert === null) {
            return;
        }

        $motif = trim($_POST['motif'] ?? '');

        if ($motif === '') {
            $this->redirect('/transferts');

            return;
        }

        try {
            TransfertService::refuser($id, $motif, (int) $_SESSION['utilisateur_id']);
        } catch (TransitionInvalideException $exception) {
            AuditService::enregistrer('transferts', 'transition_refusee', $exception->getMessage());
            $this->redirect('/transferts');

            return;
        }

        AuditService::enregistrer('transferts', 'refus', "Transfert #{$id} refuse ({$motif})");
        $this->redirect('/transferts');
    }

    public function annuler(int $patientId, int $id): void
    {
        $patient = $this->trouverPatientAutorise($patientId, 'create', 'transferts');

        if ($patient === null) {
            return;
        }

        $this->verifierCsrf();

        try {
            $transfert = TransfertService::trouver($id);
        } catch (InvalidArgumentException) {
            http_response_code(404);
            $this->view('errors/404');

            return;
        }

        if ((int) $transfert['patient_id'] !== $patientId) {
            http_response_code(404);
            $this->view('errors/404');

            return;
        }

        try {
            TransfertService::annuler($id);
        } catch (TransitionInvalideException $exception) {
            AuditService::enregistrer('transferts', 'transition_refusee', $exception->getMessage());
            $this->redirect("/patients/{$patientId}/transferts");

            return;
        }

        AuditService::enregistrer('transferts', 'annulation', "Transfert #{$id} annule");
        $this->redirect("/patients/{$patientId}/transferts");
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
     * Autorisation dediee (pas requireMemeEtablissement, qui compare a l'etablissement du
     * patient) : seul l'etablissement DESTINATAIRE du transfert peut y repondre.
     */
    private function trouverTransfertDestinataireAutorise(int $id): ?array
    {
        try {
            $transfert = TransfertService::trouver($id);
        } catch (InvalidArgumentException) {
            http_response_code(404);
            $this->view('errors/404');

            return null;
        }

        $estSuperAdmin = ($_SESSION['role'] ?? null) === 'super_administrateur';

        if (!$estSuperAdmin && (int) $transfert['etablissement_destinataire_id'] !== (int) $_SESSION['etablissement_id']) {
            AuditService::enregistrer('rbac', 'acces_refuse', "Tentative de reponse a un transfert hors etablissement destinataire (transfert #{$id})");
            http_response_code(403);
            $this->view('errors/403');

            return null;
        }

        return $transfert;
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
