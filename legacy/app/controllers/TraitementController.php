<?php

declare(strict_types=1);

namespace App\Controllers;

use App\Models\ActeTraitement;
use App\Models\AdministrationTraitement;
use App\Models\MatriceRbac;
use App\Models\Traitement;
use App\Models\Utilisateur;
use App\Services\AuditService;
use App\Services\JournalAccesDossierService;
use App\Services\PatientService;
use App\Services\TraitementService;
use App\Services\TransitionInvalideException;
use InvalidArgumentException;

/**
 * Traitements et soins infirmiers (chapitre 3.9-D, 14/07/2026, perimetre de base) :
 * prescription par le medecin, execution tracee par les infirmiers, statuts automatiques.
 */
final class TraitementController extends Controller
{
    /**
     * Ecran 1 : tableau des traitements (progression + filtres).
     */
    public function index(): void
    {
        $this->requirePermission('traitements', 'view');

        $etablissementId = (int) $_SESSION['etablissement_id'];
        Traitement::actualiserStatutsAutomatiques($etablissementId);

        $scope = $this->scopeProfessionnelUtilisateur();
        $statutFiltre = $_GET['statut'] ?? null;
        $compteurs = Traitement::compterParStatut($etablissementId, $scope);

        $this->view('traitements/index', [
            'titre' => 'Traitements',
            'cantonne' => $this->estPraticienCantonne(),
            'traitements' => array_map(
                static fn (array $t): array => $t + ['progression' => TraitementService::progression($t)],
                Traitement::lister($etablissementId, $statutFiltre, $scope)
            ),
            'compteurs' => $compteurs,
            'statuts' => TraitementService::STATUTS,
            'filtres' => ['statut' => $statutFiltre],
            // Changement de statut inline dans le tableau (menu deroulant).
            'peutStatut' => MatriceRbac::estAutorise((int) ($_SESSION['role_id'] ?? 0), 'traitements', 'statut'),
        ]);
    }

    /**
     * Page dediee "Soins du jour" (14/07/2026) : chaque infirmier ne voit que les soins
     * qui lui sont affectes ; l'infirmier chef (permission affecter) voit tous les soins
     * de l'etablissement et peut les affecter. Filtre par etat (prevus / effectues / restants).
     */
    public function soins(): void
    {
        $this->requirePermission('traitements', 'view');

        $etablissementId = (int) $_SESSION['etablissement_id'];
        $roleId = (int) ($_SESSION['role_id'] ?? 0);
        $peutAffecter = MatriceRbac::estAutorise($roleId, 'traitements', 'affecter');
        $scope = $peutAffecter ? null : (int) $_SESSION['utilisateur_id'];

        $tous = TraitementService::soinsDuJour($etablissementId, $scope);
        $filtre = $_GET['etat'] ?? '';
        // Par defaut (et pour l'ancien alias "restants"), on n'affiche que les soins encore a
        // realiser : c'est la liste de travail de l'infirmier, pas les soins deja termines
        // (visibles via le filtre "effectues" ou "tous").
        $soins = match ($filtre) {
            'effectues' => array_filter($tous, static fn (array $s): bool => $s['etat'] === 'termine'),
            'retard' => array_filter($tous, static fn (array $s): bool => $s['etat'] === 'en_retard'),
            'tous' => $tous,
            default => array_filter($tous, static fn (array $s): bool => $s['etat'] !== 'termine'),
        };

        $titres = [
            'effectues' => 'Soins du jour effectues',
            'retard' => 'Soins du jour en retard',
            'tous' => 'Tous les soins du jour',
            '' => 'Soins du jour a faire',
        ];

        $sousTitre = match ($filtre) {
            'effectues' => 'Liste des soins deja realises aujourd\'hui.',
            'retard' => 'Liste des soins en retard pour aujourd\'hui.',
            'tous' => $peutAffecter
                ? 'Tous les soins prevus aujourd\'hui (a faire et termines). Affectez chaque traitement a un infirmier.'
                : 'Tous vos soins d\'aujourd\'hui (a faire et termines).',
            default => $peutAffecter
                ? 'Les soins encore a realiser aujourd\'hui. Affectez chaque traitement a un infirmier.'
                : 'Les soins qu\'il vous reste a realiser aujourd\'hui.',
        };

        $this->view('soins/index', [
            'titre' => $titres[$filtre] ?? 'Soins du jour a faire',
            'soins' => array_values($soins),
            'filtre' => $filtre,
            'sousTitre' => $sousTitre,
            'stats' => [
                'prevus' => array_sum(array_map(static fn (array $s): int => (int) $s['frequence_par_jour'], $tous)),
                'effectues' => array_sum(array_map(static fn (array $s): int => min((int) $s['faits_du_jour'], (int) $s['frequence_par_jour']), $tous)),
                'restants' => count(array_filter($tous, static fn (array $s): bool => $s['etat'] !== 'termine')),
                'retard' => count(array_filter($tous, static fn (array $s): bool => $s['etat'] === 'en_retard')),
            ],
            'estChef' => $peutAffecter,
            'peutAdministrer' => MatriceRbac::estAutorise($roleId, 'traitements', 'administrer'),
            // L'infirmier chef n'affecte qu'aux infirmiers de SON service (rattachement pivot).
            // Repli sur tout l'etablissement s'il n'est rattache a aucun service.
            'infirmiers' => $peutAffecter
                ? ($this->infirmiersAffectables($etablissementId, (int) $_SESSION['utilisateur_id']))
                : [],
        ]);
    }

    public function indexPourPatient(int $patientId): void
    {
        $patient = $this->trouverPatientAutorise($patientId, 'view');

        if ($patient === null) {
            return;
        }

        Traitement::actualiserStatutsAutomatiques((int) $patient['etablissement_id']);

        $this->view('traitements/patient', [
            'titre' => 'Traitements - ' . $patient['prenom'] . ' ' . $patient['nom'],
            'patient' => $patient,
            'traitements' => array_map(
                static fn (array $t): array => $t + ['progression' => TraitementService::progression($t)],
                Traitement::listerPourPatient($patientId)
            ),
            'statuts' => TraitementService::STATUTS,
            'peutCreer' => MatriceRbac::estAutorise((int) ($_SESSION['role_id'] ?? 0), 'traitements', 'create'),
        ]);
    }

    /**
     * Ecran 3 : prescription d'un traitement depuis la fiche patient.
     */
    public function create(int $patientId): void
    {
        $patient = $this->trouverPatientAutorise($patientId, 'create');

        if ($patient === null) {
            return;
        }

        $this->vueFormulaire($patient, [], []);
    }

    public function store(int $patientId): void
    {
        $patient = $this->trouverPatientAutorise($patientId, 'create');

        if ($patient === null) {
            return;
        }

        $this->verifierCsrf();

        $erreurs = TraitementService::valider($_POST);

        if ($erreurs !== []) {
            $this->vueFormulaire($patient, $_POST, $erreurs);

            return;
        }

        // Le prescripteur est toujours l'utilisateur courant, jamais soumis.
        $id = TraitementService::creer($patientId, (int) $patient['etablissement_id'], (int) $_SESSION['utilisateur_id'], $_POST);
        AuditService::enregistrer('traitements', 'creation', "Prescription du traitement #{$id} pour le patient #{$patientId}");
        JournalAccesDossierService::enregistrer($patientId, (int) $_SESSION['utilisateur_id'], 'modification', 'traitements');
        $this->redirect("/traitements/{$id}");
    }

    /**
     * Ecran 2 : fiche traitement (actes, administrations, actions de statut).
     */
    public function show(int $id): void
    {
        $traitement = $this->trouverTraitementAutorise($id);

        if ($traitement === null) {
            return;
        }

        $this->vueFiche($traitement);
    }

    private function vueFiche(array $traitement, array $erreursActe = [], array $erreursAdministration = []): void
    {
        $id = (int) $traitement['id'];
        $roleId = (int) ($_SESSION['role_id'] ?? 0);
        $peutStatut = MatriceRbac::estAutorise($roleId, 'traitements', 'statut');

        $this->view('traitements/afficher', [
            'titre' => $traitement['libelle'],
            'traitement' => $traitement,
            'progression' => TraitementService::progression($traitement),
            // Chaque acte quotidien porte son etat du jour (a_faire / en_retard / termine)
            // pour le menu de changement d'etat de la ligne.
            'actes' => array_map(
                static fn (array $acte): array => $acte + ($acte['frequence_par_jour'] !== null && $acte['statut'] === 'actif'
                    ? TraitementService::etatSoin($acte['heure_debut'], (int) ($acte['duree_minutes'] ?? 0), (int) $acte['frequence_par_jour'], (int) $acte['administrations_du_jour'])
                    : ['etat' => null, 'heure_prochaine' => null]),
                ActeTraitement::listerPourTraitement($id)
            ),
            'administrations' => AdministrationTraitement::listerPourTraitement($id),
            'statuts' => TraitementService::STATUTS,
            'typesActe' => TraitementService::TYPES_ACTE,
            'peutModifier' => MatriceRbac::estAutorise($roleId, 'traitements', 'update'),
            'peutStatut' => $peutStatut,
            'peutAdministrer' => $traitement['statut'] === 'en_cours'
                && MatriceRbac::estAutorise($roleId, 'traitements', 'administrer'),
            'transitionsManuel' => $peutStatut
                ? array_values(array_diff(
                    \App\Services\WorkflowEngine::transitionsPossibles('traitement', $traitement['statut']),
                    ['a_renouveler', 'expire'] // transitions automatiques, jamais manuelles
                ))
                : [],
            'erreursActe' => $erreursActe,
            'erreursAdministration' => $erreursAdministration,
        ]);
    }

    public function ajouterActe(int $id): void
    {
        $this->requirePermission('traitements', 'update');
        $this->verifierCsrf();

        $traitement = $this->trouverTraitementAutorise($id);

        if ($traitement === null) {
            return;
        }

        $erreurs = TraitementService::validerActe($_POST);

        if ($erreurs !== []) {
            $this->vueFiche($traitement, $erreurs);

            return;
        }

        $acteId = TraitementService::ajouterActe($id, $_POST);
        AuditService::enregistrer('traitements', 'ajout_acte', "Acte #{$acteId} ({$_POST['type']}) ajoute au traitement #{$id}");
        $this->redirect("/traitements/{$id}");
    }

    public function arreterActe(int $id, int $acteId): void
    {
        $this->requirePermission('traitements', 'update');
        $this->verifierCsrf();

        $traitement = $this->trouverTraitementAutorise($id);

        if ($traitement === null) {
            return;
        }

        $acte = ActeTraitement::find($acteId);

        if ($acte !== null && (int) $acte['traitement_id'] === $id) {
            ActeTraitement::arreter($acteId);
            AuditService::enregistrer('traitements', 'arret_acte', "Acte #{$acteId} arrete (traitement #{$id})");
        }

        $this->redirect("/traitements/{$id}");
    }

    public function administrer(int $id): void
    {
        $this->requirePermission('traitements', 'administrer');
        $this->verifierCsrf();

        $traitement = $this->trouverTraitementAutorise($id);

        if ($traitement === null) {
            return;
        }

        // acte_id/statut peuvent venir de la query string (modale de confirmation du tableau
        // des soins) ; l'observation d'un probleme arrive alors dans "motif".
        $donnees = $_POST + $_GET;
        $erreurs = TraitementService::administrer($id, $donnees, (int) $_SESSION['utilisateur_id']);

        if ($erreurs !== []) {
            $this->vueFiche($traitement, [], $erreurs);

            return;
        }

        $statut = ($donnees['statut'] ?? 'administre') === 'probleme' ? 'probleme signale' : 'administre';
        AuditService::enregistrer('traitements', 'administration', "Acte #{$donnees['acte_id']} {$statut} (traitement #{$id})");
        $this->redirect($this->retourSur("/traitements/{$id}"));
    }

    /**
     * Redirection de retour securisee (chemin interne uniquement) apres une action lancee
     * depuis le dashboard ou la page des soins.
     */
    private function retourSur(string $defaut): string
    {
        $retour = (string) ($_POST['retour'] ?? $_GET['retour'] ?? $defaut);

        return (str_starts_with($retour, '/') && !str_starts_with($retour, '//')) ? $retour : $defaut;
    }

    public function changerStatut(int $id): void
    {
        $this->requirePermission('traitements', 'statut');
        $this->verifierCsrf();

        $traitement = $this->trouverTraitementAutorise($id);

        if ($traitement === null) {
            return;
        }

        // L'arret passe par la modale de confirmation generique (motif obligatoire §21),
        // dont l'action porte le statut cible en query string.
        $statutCible = (string) ($_POST['statut'] ?? $_GET['statut'] ?? '');

        try {
            TraitementService::changerStatut($id, $statutCible, $_POST['motif'] ?? null);
        } catch (TransitionInvalideException $exception) {
            AuditService::enregistrer('traitements', 'transition_refusee', $exception->getMessage());
            $this->redirect("/traitements/{$id}");
        }

        AuditService::enregistrer('traitements', 'changement_statut', "Traitement #{$id} : statut {$statutCible}");
        $this->redirect("/traitements/{$id}");
    }

    /**
     * Soignants qu'un infirmier chef peut affecter : ceux de son/ses service(s) (pivot
     * utilisateur_services). Repli sur tout l'etablissement s'il n'est rattache a aucun service.
     *
     * @return array<int, array<string, mixed>>
     */
    private function infirmiersAffectables(int $etablissementId, int $chefId, bool $inclureChef = false): array
    {
        $roles = $inclureChef
            ? ['infirmier', 'infirmier_chef', 'infirmier_urgentiste', 'sage_femme']
            : ['infirmier', 'infirmier_urgentiste', 'sage_femme'];
        $servicesChef = Utilisateur::servicesIds($chefId);

        return $servicesChef === []
            ? Utilisateur::listerParEtablissementEtRoles($etablissementId, $roles)
            : Utilisateur::listerParServicesEtRoles($etablissementId, $servicesChef, $roles);
    }

    /**
     * Affectation d'un traitement (et de ses soins) a un infirmier - par l'infirmier chef.
     */
    public function affecter(int $id): void
    {
        $this->requirePermission('traitements', 'affecter');
        $this->verifierCsrf();

        $traitement = $this->trouverTraitementAutorise($id);

        if ($traitement === null) {
            return;
        }

        $infirmierId = (int) ($_POST['infirmier_id'] ?? 0);

        // L'affecte doit etre un soignant du/des service(s) du chef (repli etablissement si le chef
        // n'est rattache a aucun service). Un chef ne peut pas affecter hors de son service.
        $valide = $infirmierId === 0;
        if (!$valide) {
            foreach ($this->infirmiersAffectables((int) $traitement['etablissement_id'], (int) $_SESSION['utilisateur_id'], true) as $soignant) {
                if ((int) $soignant['id'] === $infirmierId) {
                    $valide = true;
                    break;
                }
            }
        }

        if ($valide) {
            $dejaAffecteAuMeme = (int) ($traitement['infirmier_referent_id'] ?? 0) === $infirmierId;
            TraitementService::affecter($id, $infirmierId > 0 ? $infirmierId : null);
            AuditService::enregistrer('traitements', 'affectation', "Traitement #{$id} affecte a l'infirmier #{$infirmierId}");

            // Notifier l'infirmier nouvellement affecte (jamais si c'est deja lui l'affecte).
            if ($infirmierId > 0 && !$dejaAffecteAuMeme) {
                \App\Models\Notification::creer(
                    $infirmierId,
                    'Soin affecte',
                    'Un soin vous a ete affecte : « ' . $traitement['libelle'] . ' » pour '
                        . $traitement['patient_prenom'] . ' ' . $traitement['patient_nom'] . '.',
                    'soin'
                );
            }
        }

        $this->redirect($this->retourSur("/traitements/{$id}"));
    }

    /**
     * Observation medicale sur un acte du traitement (medecin / prescripteur) : tracee dans le
     * journal des administrations (statut 'observation', hors avancement) et notifiee a
     * l'infirmier referent du traitement (chapitre 3.9-D, 15/07/2026).
     */
    public function observer(int $id): void
    {
        $this->requirePermission('traitements', 'update');
        $this->verifierCsrf();

        $traitement = $this->trouverTraitementAutorise($id);

        if ($traitement === null) {
            return;
        }

        $acteId = (int) ($_POST['acte_id'] ?? $_GET['acte_id'] ?? 0);
        $observation = trim((string) ($_POST['motif'] ?? ''));
        $acte = ActeTraitement::find($acteId);

        if ($observation === '' || $acte === null || (int) $acte['traitement_id'] !== $id) {
            $this->redirect($this->retourSur("/traitements/{$id}"));

            return;
        }

        AdministrationTraitement::create([
            'traitement_id' => $id,
            'acte_id' => $acteId,
            'administre_par' => (int) $_SESSION['utilisateur_id'],
            'statut' => 'observation',
            'observations' => mb_substr($observation, 0, 255),
        ]);
        AuditService::enregistrer('traitements', 'observation', "Observation medicale sur l'acte #{$acteId} (traitement #{$id})");

        // Notifier l'infirmier referent (s'il existe et n'est pas l'auteur de l'observation).
        $referentId = (int) ($traitement['infirmier_referent_id'] ?? 0);
        if ($referentId > 0 && $referentId !== (int) $_SESSION['utilisateur_id']) {
            \App\Models\Notification::creer(
                $referentId,
                'Observation medicale sur un soin',
                'Une observation a ete ajoutee sur « ' . $acte['libelle'] . ' » ('
                    . $traitement['patient_prenom'] . ' ' . $traitement['patient_nom'] . ') : '
                    . mb_strimwidth($observation, 0, 120, '...'),
                'soin'
            );
        }

        $this->redirect($this->retourSur("/traitements/{$id}"));
    }

    public function renouveler(int $id): void
    {
        $this->requirePermission('traitements', 'statut');
        $this->verifierCsrf();

        $traitement = $this->trouverTraitementAutorise($id);

        if ($traitement === null) {
            return;
        }

        try {
            $erreurs = TraitementService::renouveler($id, trim($_POST['date_fin_prevue'] ?? ''));
        } catch (TransitionInvalideException $exception) {
            AuditService::enregistrer('traitements', 'transition_refusee', $exception->getMessage());
            $this->redirect("/traitements/{$id}");
        }

        if ($erreurs === []) {
            AuditService::enregistrer('traitements', 'renouvellement', "Traitement #{$id} renouvele jusqu'au {$_POST['date_fin_prevue']}");
        }

        $this->redirect("/traitements/{$id}");
    }

    private function vueFormulaire(array $patient, array $donnees, array $erreurs): void
    {
        $this->view('traitements/formulaire', [
            'titre' => 'Prescrire un traitement - ' . $patient['prenom'] . ' ' . $patient['nom'],
            'patient' => $patient,
            'infirmiers' => Utilisateur::listerParEtablissementEtRoles(
                (int) $patient['etablissement_id'],
                ['infirmier', 'infirmier_urgentiste', 'sage_femme']
            ),
            'donnees' => $donnees,
            'erreurs' => $erreurs,
        ]);
    }

    private function trouverTraitementAutorise(int $id): ?array
    {
        $this->requirePermission('traitements', 'view');

        try {
            $traitement = TraitementService::trouver($id);
        } catch (InvalidArgumentException) {
            http_response_code(404);
            $this->view('errors/404');

            return null;
        }

        $this->requireMemeEtablissement((int) $traitement['etablissement_id']);

        return $traitement;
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

        $this->requirePermission('traitements', $action);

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
