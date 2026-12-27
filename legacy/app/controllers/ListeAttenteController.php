<?php

declare(strict_types=1);

namespace App\Controllers;

use App\Models\MatriceRbac;
use App\Services\AuditService;
use App\Services\ListeAttenteService;
use App\Services\PatientService;
use App\Services\RessourcePlanifiableService;
use App\Services\TransitionInvalideException;
use InvalidArgumentException;

/**
 * Liste d'attente (3.5.9). Perimetre "de base" : voir DATABASE_SCHEMA.md table 35.
 */
final class ListeAttenteController extends Controller
{
    public function index(): void
    {
        $this->requirePermission('liste_attente', 'view');

        $etablissementId = (int) $_SESSION['etablissement_id'];
        $page = (int) ($_GET['page'] ?? 1);
        $filtres = [
            'statut' => $_GET['statut'] ?? null,
            'priorite' => $_GET['priorite'] ?? null,
        ];

        $resultat = ListeAttenteService::lister($page, $filtres, $etablissementId, $this->scopeProfessionnelRessource());

        $roleId = (int) ($_SESSION['role_id'] ?? 0);

        $this->view('liste_attente/index', array_merge($resultat, [
            'titre' => "Liste d'attente",
            'cantonne' => $this->estPraticienCantonne(),
            'filtres' => $filtres,
            'peutProposer' => MatriceRbac::estAutorise($roleId, 'liste_attente', 'proposer'),
            'peutSatisfaire' => MatriceRbac::estAutorise($roleId, 'liste_attente', 'satisfaire'),
            'peutRefuser' => MatriceRbac::estAutorise($roleId, 'liste_attente', 'refuser'),
            'peutExpirer' => MatriceRbac::estAutorise($roleId, 'liste_attente', 'expirer'),
        ]));
    }

    public function indexPourPatient(int $patientId): void
    {
        $patient = $this->trouverPatientAutorise($patientId, 'view', 'liste_attente');

        if ($patient === null) {
            return;
        }

        $this->view('liste_attente/patient', [
            'titre' => "Liste d'attente - " . $patient['prenom'] . ' ' . $patient['nom'],
            'patient' => $patient,
            'inscriptions' => ListeAttenteService::listerPourPatient($patientId),
        ]);
    }

    public function create(int $patientId): void
    {
        $patient = $this->trouverPatientAutorise($patientId, 'create', 'liste_attente');

        if ($patient === null) {
            return;
        }

        $this->view('liste_attente/formulaire', [
            'titre' => "Inscription en liste d'attente",
            'patient' => $patient,
            'erreurs' => [],
            'professionnels' => $this->professionnelsActifs((int) $patient['etablissement_id']),
        ]);
    }

    public function store(int $patientId): void
    {
        $patient = $this->trouverPatientAutorise($patientId, 'create', 'liste_attente');

        if ($patient === null) {
            return;
        }

        $this->verifierCsrf();

        $etablissementId = (int) $patient['etablissement_id'];
        $erreurs = ListeAttenteService::valider($_POST, $patientId, $etablissementId);

        if ($erreurs !== []) {
            $this->view('liste_attente/formulaire', [
                'titre' => "Inscription en liste d'attente",
                'patient' => $patient,
                'erreurs' => $erreurs,
                'professionnels' => $this->professionnelsActifs($etablissementId),
            ]);

            return;
        }

        $id = ListeAttenteService::creer($patientId, $etablissementId, $_POST);
        AuditService::enregistrer('liste_attente', 'inscription', "Inscription #{$id} en liste d'attente pour le patient #{$patientId}");
        $this->redirect("/patients/{$patientId}/liste-attente");
    }

    public function proposer(int $id): void
    {
        $this->transitionner($id, 'proposer', ListeAttenteService::proposer(...), 'proposition');
    }

    public function satisfaire(int $id): void
    {
        $this->transitionner($id, 'satisfaire', ListeAttenteService::satisfaire(...), 'satisfaction');
    }

    public function refuser(int $id): void
    {
        $this->transitionner($id, 'refuser', ListeAttenteService::refuser(...), 'refus');
    }

    public function expirer(int $id): void
    {
        $this->transitionner($id, 'expirer', ListeAttenteService::expirer(...), 'expiration');
    }

    private function transitionner(int $id, string $permission, callable $action, string $libelleAudit): void
    {
        $this->requirePermission('liste_attente', $permission);
        $this->verifierCsrf();

        $inscription = $this->trouverInscriptionOu404($id);

        if ($inscription === null) {
            return;
        }

        $this->requireMemeEtablissement((int) $inscription['etablissement_id']);

        try {
            $action($id);
        } catch (TransitionInvalideException $exception) {
            AuditService::enregistrer('liste_attente', 'transition_refusee', $exception->getMessage());
            $this->redirect('/liste-attente');

            return;
        }

        AuditService::enregistrer('liste_attente', $libelleAudit, "Inscription #{$id} : {$libelleAudit}");
        $this->redirect('/liste-attente');
    }

    private function professionnelsActifs(int $etablissementId): array
    {
        return array_values(array_filter(
            RessourcePlanifiableService::listerPourEtablissement($etablissementId),
            static fn (array $r): bool => $r['type'] === 'professionnel' && $r['statut'] === 'actif'
        ));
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

    private function trouverInscriptionOu404(int $id): ?array
    {
        try {
            return ListeAttenteService::trouver($id);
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
