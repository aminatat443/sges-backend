<?php

declare(strict_types=1);

namespace App\Controllers;

use App\Models\MatriceRbac;
use App\Models\Utilisateur;
use App\Services\AuditService;
use App\Services\PatientService;
use App\Services\TransitionInvalideException;
use App\Services\VaccinationService;
use App\Services\WorkflowEngine;
use InvalidArgumentException;

/**
 * Roles autorises a administrer un vaccin (3.4.10, "Utilisateurs autorises" - creation),
 * utilises pour peupler le select "Professionnel vaccinateur" du formulaire.
 */
final class VaccinationController extends Controller
{
    private const ROLES_VACCINATEURS = [
        'super_administrateur',
        'administrateur_etablissement',
        'medecin',
        'infirmier',
        'sage_femme',
        'agent_vaccinateur',
    ];

    public function index(int $patientId): void
    {
        $patient = $this->trouverPatientAutorise($patientId, 'view', 'vaccinations');

        if ($patient === null) {
            return;
        }

        $vaccinations = array_map(
            static function (array $vaccination): array {
                $vaccination['transitions_possibles'] = WorkflowEngine::transitionsPossibles('vaccination', $vaccination['statut']);

                return $vaccination;
            },
            VaccinationService::listerPourPatient($patientId)
        );

        $this->view('vaccinations/index', [
            'titre' => 'Vaccinations - ' . $patient['prenom'] . ' ' . $patient['nom'],
            'patient' => $patient,
            'vaccinations' => $vaccinations,
            'peutModifierStatut' => MatriceRbac::estAutorise((int) ($_SESSION['role_id'] ?? 0), 'vaccinations', 'update'),
            'peutArchiver' => MatriceRbac::estAutorise((int) ($_SESSION['role_id'] ?? 0), 'vaccinations', 'desactiver'),
        ]);
    }

    public function create(int $patientId): void
    {
        $patient = $this->trouverPatientAutorise($patientId, 'create', 'vaccinations');

        if ($patient === null) {
            return;
        }

        $this->view('vaccinations/formulaire', [
            'titre' => 'Nouvelle vaccination',
            'patient' => $patient,
            'vaccination' => null,
            'erreurs' => [],
            'professionnels' => Utilisateur::listerParEtablissementEtRoles((int) $patient['etablissement_id'], self::ROLES_VACCINATEURS),
        ]);
    }

    public function store(int $patientId): void
    {
        $patient = $this->trouverPatientAutorise($patientId, 'create', 'vaccinations');

        if ($patient === null) {
            return;
        }

        $this->verifierCsrf();

        $erreurs = VaccinationService::valider($_POST);

        if ($erreurs !== []) {
            $this->view('vaccinations/formulaire', [
                'titre' => 'Nouvelle vaccination',
                'patient' => $patient,
                'vaccination' => $_POST,
                'erreurs' => $erreurs,
                'professionnels' => Utilisateur::listerParEtablissementEtRoles((int) $patient['etablissement_id'], self::ROLES_VACCINATEURS),
            ]);

            return;
        }

        $id = VaccinationService::creer($patientId, $_POST, (int) $_SESSION['etablissement_id']);
        AuditService::enregistrer('vaccinations', 'creation', "Creation de la vaccination #{$id} pour le patient #{$patientId}");
        $this->redirect("/patients/{$patientId}/vaccinations");
    }

    public function edit(int $patientId, int $id): void
    {
        $patient = $this->trouverPatientAutorise($patientId, 'update', 'vaccinations');

        if ($patient === null) {
            return;
        }

        $vaccination = $this->trouverVaccinationOu404($id);

        if ($vaccination === null) {
            return;
        }

        $this->view('vaccinations/formulaire', [
            'titre' => 'Modifier la vaccination',
            'patient' => $patient,
            'vaccination' => $vaccination,
            'erreurs' => [],
            'professionnels' => Utilisateur::listerParEtablissementEtRoles((int) $patient['etablissement_id'], self::ROLES_VACCINATEURS),
        ]);
    }

    public function update(int $patientId, int $id): void
    {
        $patient = $this->trouverPatientAutorise($patientId, 'update', 'vaccinations');

        if ($patient === null) {
            return;
        }

        $this->verifierCsrf();

        $vaccination = $this->trouverVaccinationOu404($id);

        if ($vaccination === null) {
            return;
        }

        // Le statut clinique n'est jamais modifie ici : seule la route dediee
        // changerStatut(), validee par le Workflow Engine, peut le faire.
        $donnees = $_POST;
        $donnees['statut'] = $vaccination['statut'];

        $erreurs = VaccinationService::valider($donnees);

        if ($erreurs !== []) {
            $this->view('vaccinations/formulaire', [
                'titre' => 'Modifier la vaccination',
                'patient' => $patient,
                'vaccination' => $donnees + ['id' => $id],
                'erreurs' => $erreurs,
                'professionnels' => Utilisateur::listerParEtablissementEtRoles((int) $patient['etablissement_id'], self::ROLES_VACCINATEURS),
            ]);

            return;
        }

        VaccinationService::modifier($id, $donnees, (int) $vaccination['etablissement_id']);
        AuditService::enregistrer('vaccinations', 'modification', "Modification de la vaccination #{$id}");
        $this->redirect("/patients/{$patientId}/vaccinations");
    }

    public function changerStatut(int $patientId, int $id, string $cible): void
    {
        $patient = $this->trouverPatientAutorise($patientId, 'update', 'vaccinations');

        if ($patient === null) {
            return;
        }

        $this->verifierCsrf();

        if ($this->trouverVaccinationOu404($id) === null) {
            return;
        }

        try {
            VaccinationService::changerStatut($id, $cible);
        } catch (TransitionInvalideException $exception) {
            AuditService::enregistrer('vaccinations', 'transition_refusee', $exception->getMessage());
            $this->redirect("/patients/{$patientId}/vaccinations");

            return;
        }

        AuditService::enregistrer('vaccinations', 'changement_statut', "Vaccination #{$id} : statut change vers {$cible}");
        $this->redirect("/patients/{$patientId}/vaccinations");
    }

    public function archiver(int $patientId, int $id): void
    {
        $patient = $this->trouverPatientAutorise($patientId, 'desactiver', 'vaccinations');

        if ($patient === null) {
            return;
        }

        $this->verifierCsrf();

        if ($this->trouverVaccinationOu404($id) === null) {
            return;
        }

        VaccinationService::archiver($id);
        AuditService::enregistrer('vaccinations', 'archivage', "Archivage de la vaccination #{$id}");
        $this->redirect("/patients/{$patientId}/vaccinations");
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

    private function trouverVaccinationOu404(int $id): ?array
    {
        try {
            return VaccinationService::trouver($id);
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
