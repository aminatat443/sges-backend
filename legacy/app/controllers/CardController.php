<?php

declare(strict_types=1);

namespace App\Controllers;

use App\Models\ContactUrgence;
use App\Models\MatriceRbac;
use App\Services\AllergieService;
use App\Services\AuditService;
use App\Services\CardService;
use App\Services\JournalAccesDossierService;
use App\Services\PatientService;
use App\Services\TransitionInvalideException;
use InvalidArgumentException;

/**
 * Carte Patient et QR Code (3.4.18). Perimetre "de base" : voir DATABASE_SCHEMA.md table 30.
 */
final class CardController extends Controller
{
    public function show(int $patientId): void
    {
        $patient = $this->trouverPatientAutorise($patientId, 'view', 'cartes_patients');

        if ($patient === null) {
            return;
        }

        // Infos vitales d'urgence sur la carte : contact d'urgence prioritaire + allergies.
        // Les allergies ne sont exposees qu'aux roles ayant l'acces medical (le secretaire ne les voit pas).
        $roleId = (int) ($_SESSION['role_id'] ?? 0);
        $peutVoirAllergies = MatriceRbac::estAutorise($roleId, 'allergies', 'view');
        $contacts = ContactUrgence::listerPourPatient($patientId);

        $this->view('cartes/afficher', [
            'titre' => 'Carte patient - ' . $patient['prenom'] . ' ' . $patient['nom'],
            'patient' => $patient,
            'carte' => CardService::trouverPrincipale($patientId),
            'historique' => CardService::listerHistorique($patientId),
            'contactUrgence' => $contacts[0] ?? null,
            'peutVoirAllergies' => $peutVoirAllergies,
            'allergies' => $peutVoirAllergies ? AllergieService::listerPourPatient($patientId) : [],
        ]);
    }

    public function renouveler(int $patientId): void
    {
        $patient = $this->trouverPatientAutorise($patientId, 'create', 'cartes_patients');

        if ($patient === null) {
            return;
        }

        $this->verifierCsrf();

        $id = CardService::renouveler($patientId);
        AuditService::enregistrer('cartes_patients', 'renouvellement', "Renouvellement de la carte du patient #{$patientId} (nouvelle carte #{$id})");
        $this->redirect("/patients/{$patientId}/carte");
    }

    public function suspendre(int $patientId): void
    {
        $this->changerStatutCartePrincipale($patientId, 'suspendue', 'suspension');
    }

    public function reactiver(int $patientId): void
    {
        $this->changerStatutCartePrincipale($patientId, 'active', 'reactivation');
    }

    public function desactiver(int $patientId): void
    {
        $this->changerStatutCartePrincipale($patientId, 'desactivee', 'desactivation');
    }

    /**
     * "Scanner" (3.4.18) : simule la lecture d'un QR Code en acceptant directement le jeton.
     * Ouvre le dossier patient si le jeton est valide et que l'utilisateur y est autorise.
     */
    public function verifier(): void
    {
        $this->requirePermission('patients', 'view');

        $jeton = $_GET['jeton'] ?? '';
        $carte = $jeton !== '' ? CardService::verifierJeton($jeton) : null;

        if ($carte === null) {
            http_response_code(404);
            $this->view('errors/404');

            return;
        }

        $patientId = (int) $carte['patient_id'];

        try {
            $patient = PatientService::trouver($patientId);
        } catch (InvalidArgumentException) {
            http_response_code(404);
            $this->view('errors/404');

            return;
        }

        $this->requireMemeEtablissement((int) $patient['etablissement_id']);

        if (!$this->accesDossierConfidentielAutorise($patient)) {
            return;
        }

        AuditService::enregistrer('cartes_patients', 'scan', "Carte #{$carte['id']} scannee pour le patient #{$patientId}");
        JournalAccesDossierService::enregistrer($patientId, (int) $_SESSION['utilisateur_id'], 'consultation', 'cartes_patients');

        $this->redirect("/patients/{$patientId}");
    }

    private function changerStatutCartePrincipale(int $patientId, string $statutCible, string $libelleAction): void
    {
        $patient = $this->trouverPatientAutorise($patientId, 'desactiver', 'cartes_patients');

        if ($patient === null) {
            return;
        }

        $this->verifierCsrf();

        $carte = CardService::trouverPrincipale($patientId);

        if ($carte === null) {
            $this->redirect("/patients/{$patientId}/carte");

            return;
        }

        try {
            CardService::changerStatut((int) $carte['id'], $statutCible);
        } catch (TransitionInvalideException $exception) {
            AuditService::enregistrer('cartes_patients', 'transition_refusee', $exception->getMessage());
            $this->redirect("/patients/{$patientId}/carte");

            return;
        }

        AuditService::enregistrer('cartes_patients', $libelleAction, "Carte #{$carte['id']} : {$libelleAction}");
        $this->redirect("/patients/{$patientId}/carte");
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

    private function verifierCsrf(): void
    {
        if (!csrf_verify($_POST['_csrf'] ?? null)) {
            http_response_code(403);
            $this->view('errors/403');
            exit;
        }
    }
}
