<?php

declare(strict_types=1);

namespace App\Controllers;

use App\Models\Etablissement;
use App\Models\ServiceHospitalier;
use App\Models\Utilisateur;
use App\Services\AuditService;
use App\Services\TransitionInvalideException;
use App\Services\UtilisateurService;
use InvalidArgumentException;

final class UtilisateurController extends Controller
{
    public function index(): void
    {
        $this->requirePermission('utilisateurs', 'view');

        $page = (int) ($_GET['page'] ?? 1);
        $search = $_GET['q'] ?? null;
        $sort = $_GET['tri'] ?? 'nom';
        $direction = $_GET['direction'] ?? 'asc';

        $filtres = [
            'role_id' => $_GET['role'] ?? null,
            'etablissement_id' => $_GET['etablissement'] ?? null,
            'statut' => $_GET['statut'] ?? null,
        ];

        $etablissementScope = $this->etablissementScopePourListe();

        $resultat = UtilisateurService::lister($page, $filtres, $search, $sort, $direction, $etablissementScope);

        $this->view('utilisateurs/index', array_merge($resultat, [
            'titre' => 'Gestion des utilisateurs',
            'roles' => UtilisateurService::rolesDisponibles(),
            'etablissements' => Etablissement::listerActifs(),
            'filtres' => $filtres,
            'recherche' => $search,
            'tri' => $sort,
            'direction' => $direction,
            'estAdministrateurEtablissement' => $etablissementScope !== null,
        ]));
    }

    public function create(): void
    {
        $this->requirePermission('utilisateurs', 'create');

        $etablissementCible = $this->etablissementScopePourListe() ?? (int) ($_SESSION['etablissement_id'] ?? 0);
        $this->view('utilisateurs/formulaire', [
            'titre' => 'Nouvel utilisateur',
            'roles' => UtilisateurService::rolesDisponibles(),
            'etablissements' => Etablissement::listerActifs(),
            'utilisateur' => null,
            'erreurs' => [],
            'etablissementImpose' => $this->etablissementScopePourListe(),
        ] + $this->donneesServicesFormulaire($etablissementCible, null, []));
    }

    public function store(): void
    {
        $this->requirePermission('utilisateurs', 'create');
        $this->verifierCsrf();

        $donnees = $_POST;
        $scope = $this->etablissementScopePourListe();
        if ($scope !== null) {
            // Un Administrateur d'etablissement ne peut jamais creer d'utilisateur hors de son
            // propre etablissement, meme en modifiant le champ du formulaire (protection IDOR).
            $donnees['etablissement_id'] = (string) $scope;
        }

        $erreurs = UtilisateurService::valider($donnees);

        if ($erreurs !== []) {
            $this->view('utilisateurs/formulaire', [
                'titre' => 'Nouvel utilisateur',
                'roles' => UtilisateurService::rolesDisponibles(),
                'etablissements' => Etablissement::listerActifs(),
                'utilisateur' => $donnees,
                'erreurs' => $erreurs,
                'etablissementImpose' => $scope,
            ] + $this->donneesServicesFormulaire((int) ($donnees['etablissement_id'] ?? 0), null, $donnees));

            return;
        }

        $resultat = UtilisateurService::creer($donnees);
        Utilisateur::syncServices((int) $resultat['id'], $this->servicesValides($donnees, (int) ($donnees['etablissement_id'] ?? 0)));
        AuditService::enregistrer('utilisateurs', 'creation', "Creation de l'utilisateur #{$resultat['id']}");
        $_SESSION['mot_de_passe_temporaire_affiche'] = $resultat['mot_de_passe_temporaire'];
        $this->redirect("/utilisateurs/{$resultat['id']}");
    }

    public function show(int $id): void
    {
        $this->requirePermission('utilisateurs', 'view');

        $utilisateur = $this->trouverOu404($id);

        if ($utilisateur === null) {
            return;
        }

        $this->requireMemeEtablissement((int) $utilisateur['etablissement_id']);

        $motDePasseTemporaire = $_SESSION['mot_de_passe_temporaire_affiche'] ?? null;
        unset($_SESSION['mot_de_passe_temporaire_affiche']);

        $this->view('utilisateurs/consulter', [
            'titre' => $utilisateur['prenom'] . ' ' . $utilisateur['nom'],
            'utilisateur' => $utilisateur,
            'motDePasseTemporaire' => $motDePasseTemporaire,
        ]);
    }

    public function edit(int $id): void
    {
        $this->requirePermission('utilisateurs', 'update');

        $utilisateur = $this->trouverOu404($id);

        if ($utilisateur === null) {
            return;
        }

        $this->requireMemeEtablissement((int) $utilisateur['etablissement_id']);

        $this->view('utilisateurs/formulaire', [
            'titre' => 'Modifier ' . $utilisateur['prenom'] . ' ' . $utilisateur['nom'],
            'roles' => UtilisateurService::rolesDisponibles(),
            'etablissements' => Etablissement::listerActifs(),
            'utilisateur' => $utilisateur,
            'erreurs' => [],
            'etablissementImpose' => $this->etablissementScopePourListe(),
        ] + $this->donneesServicesFormulaire((int) $utilisateur['etablissement_id'], (int) $id, []));
    }

    public function update(int $id): void
    {
        $this->requirePermission('utilisateurs', 'update');
        $this->verifierCsrf();

        $utilisateur = $this->trouverOu404($id);

        if ($utilisateur === null) {
            return;
        }

        $this->requireMemeEtablissement((int) $utilisateur['etablissement_id']);

        $donnees = $_POST;
        $scope = $this->etablissementScopePourListe();
        if ($scope !== null) {
            $donnees['etablissement_id'] = (string) $scope;
        }

        $erreurs = UtilisateurService::valider($donnees, $id);

        if ($erreurs !== []) {
            $this->view('utilisateurs/formulaire', [
                'titre' => "Modifier l'utilisateur",
                'roles' => UtilisateurService::rolesDisponibles(),
                'etablissements' => Etablissement::listerActifs(),
                'utilisateur' => $donnees + ['id' => $id],
                'erreurs' => $erreurs,
                'etablissementImpose' => $scope,
            ] + $this->donneesServicesFormulaire((int) ($donnees['etablissement_id'] ?? $utilisateur['etablissement_id']), (int) $id, $donnees));

            return;
        }

        UtilisateurService::modifier($id, $donnees);
        Utilisateur::syncServices($id, $this->servicesValides($donnees, (int) ($donnees['etablissement_id'] ?? $utilisateur['etablissement_id'])));
        AuditService::enregistrer('utilisateurs', 'modification', "Modification de l'utilisateur #{$id}");
        $this->redirect("/utilisateurs/{$id}");
    }

    /**
     * Donnees du multi-select "Services" du formulaire : la liste des services de l'etablissement
     * cible + les services deja selectionnes (soumis apres une erreur, sinon ceux en base).
     */
    private function donneesServicesFormulaire(int $etablissementId, ?int $utilisateurId, array $donnees): array
    {
        $selectionnes = isset($donnees['services']) && is_array($donnees['services'])
            ? array_map('intval', $donnees['services'])
            : ($utilisateurId !== null ? Utilisateur::servicesIds($utilisateurId) : []);

        return [
            'services' => $etablissementId > 0 ? ServiceHospitalier::listerPourEtablissement($etablissementId, true) : [],
            'servicesSelectionnes' => $selectionnes,
        ];
    }

    /**
     * Ne conserve que les services soumis appartenant reellement a l'etablissement (anti-IDOR).
     */
    private function servicesValides(array $donnees, int $etablissementId): array
    {
        if ($etablissementId <= 0) {
            return [];
        }
        $soumis = array_map('intval', (array) ($donnees['services'] ?? []));
        $autorises = array_map(static fn (array $s): int => (int) $s['id'], ServiceHospitalier::listerPourEtablissement($etablissementId, true));

        return array_values(array_intersect($soumis, $autorises));
    }

    public function suspendre(int $id): void
    {
        $this->requirePermission('utilisateurs', 'desactiver');
        $this->verifierCsrf();

        $utilisateur = $this->trouverOu404($id);
        if ($utilisateur === null) {
            return;
        }
        $this->requireMemeEtablissement((int) $utilisateur['etablissement_id']);

        $motif = trim($_POST['motif'] ?? '');
        if ($motif === '') {
            // Le champ est deja "required" cote client (voir app.js) ; ce controle serveur est
            // une defense en profondeur - on n'applique aucun changement d'etat si contourne.
            $this->redirect("/utilisateurs/{$id}");

            return;
        }

        try {
            UtilisateurService::suspendre($id, $motif);
        } catch (TransitionInvalideException $exception) {
            AuditService::enregistrer('utilisateurs', 'transition_refusee', $exception->getMessage());
            $this->redirect("/utilisateurs/{$id}");

            return;
        }

        AuditService::enregistrer('utilisateurs', 'suspension', "Suspension de l'utilisateur #{$id} - motif : {$motif}");
        $this->redirect("/utilisateurs/{$id}");
    }

    public function reactiver(int $id): void
    {
        $this->requirePermission('utilisateurs', 'desactiver');
        $this->verifierCsrf();

        $utilisateur = $this->trouverOu404($id);
        if ($utilisateur === null) {
            return;
        }
        $this->requireMemeEtablissement((int) $utilisateur['etablissement_id']);

        try {
            UtilisateurService::reactiver($id);
        } catch (TransitionInvalideException $exception) {
            AuditService::enregistrer('utilisateurs', 'transition_refusee', $exception->getMessage());
            $this->redirect("/utilisateurs/{$id}");

            return;
        }

        AuditService::enregistrer('utilisateurs', 'reactivation', "Reactivation de l'utilisateur #{$id}");
        $this->redirect("/utilisateurs/{$id}");
    }

    public function desactiver(int $id): void
    {
        $this->requirePermission('utilisateurs', 'desactiver');
        $this->verifierCsrf();

        $utilisateur = $this->trouverOu404($id);
        if ($utilisateur === null) {
            return;
        }
        $this->requireMemeEtablissement((int) $utilisateur['etablissement_id']);

        $motif = trim($_POST['motif'] ?? '');
        if ($motif === '') {
            // Le champ est deja "required" cote client (voir app.js) ; ce controle serveur est
            // une defense en profondeur - on n'applique aucun changement d'etat si contourne.
            $this->redirect("/utilisateurs/{$id}");

            return;
        }

        try {
            UtilisateurService::desactiver($id, $motif);
        } catch (TransitionInvalideException $exception) {
            AuditService::enregistrer('utilisateurs', 'transition_refusee', $exception->getMessage());
            $this->redirect("/utilisateurs/{$id}");

            return;
        }

        AuditService::enregistrer('utilisateurs', 'desactivation', "Desactivation de l'utilisateur #{$id} - motif : {$motif}");
        $this->redirect('/utilisateurs');
    }

    public function reinitialiserMotDePasse(int $id): void
    {
        $this->requirePermission('utilisateurs', 'update');
        $this->verifierCsrf();

        $utilisateur = $this->trouverOu404($id);
        if ($utilisateur === null) {
            return;
        }
        $this->requireMemeEtablissement((int) $utilisateur['etablissement_id']);

        $resultat = UtilisateurService::reinitialiserMotDePasse($id);
        AuditService::enregistrer('utilisateurs', 'reinitialisation_mot_de_passe', "Reinitialisation du mot de passe de l'utilisateur #{$id}");
        $_SESSION['mot_de_passe_temporaire_affiche'] = $resultat['mot_de_passe_temporaire'];
        $this->redirect("/utilisateurs/{$id}");
    }

    /**
     * Un Administrateur d'etablissement est toujours cantonne a son propre etablissement
     * (3.3.2) ; null signifie "aucune restriction" (Super Administrateur, Directeur en lecture).
     */
    private function etablissementScopePourListe(): ?int
    {
        if (($_SESSION['role'] ?? null) === 'administrateur_etablissement') {
            return (int) $_SESSION['etablissement_id'];
        }

        return null;
    }

    private function trouverOu404(int $id): ?array
    {
        try {
            return UtilisateurService::trouver($id);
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
