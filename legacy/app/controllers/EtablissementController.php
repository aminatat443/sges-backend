<?php

declare(strict_types=1);

namespace App\Controllers;

use App\Services\AuditService;
use App\Services\EtablissementService;
use App\Services\TransitionInvalideException;
use InvalidArgumentException;

final class EtablissementController extends Controller
{
    public function index(): void
    {
        $this->requirePermission('etablissements', 'view');

        // 3.2.3 : l'Administrateur d'etablissement n'a acces qu'a son propre etablissement,
        // pas a une liste - on l'y redirige directement plutot que d'afficher une liste a 1 ligne.
        if (($_SESSION['role'] ?? null) === 'administrateur_etablissement') {
            $this->redirect('/etablissements/' . $_SESSION['etablissement_id']);

            return;
        }

        $page = (int) ($_GET['page'] ?? 1);
        $search = $_GET['q'] ?? null;
        $sort = $_GET['tri'] ?? 'nom';
        $direction = $_GET['direction'] ?? 'asc';

        $filtres = [
            'type_etablissement_id' => $_GET['type'] ?? null,
            'region' => $_GET['region'] ?? null,
            'departement' => $_GET['departement'] ?? null,
            'commune' => $_GET['commune'] ?? null,
            'statut' => $_GET['statut'] ?? null,
        ];

        $resultat = EtablissementService::lister($page, $filtres, $search, $sort, $direction);

        $this->view('etablissements/index', array_merge($resultat, [
            'titre' => 'Gestion des etablissements',
            'types' => EtablissementService::typesDisponibles(),
            'regions' => EtablissementService::regionsDisponibles(),
            'filtres' => $filtres,
            'recherche' => $search,
            'tri' => $sort,
            'direction' => $direction,
        ]));
    }

    public function create(): void
    {
        $this->requirePermission('etablissements', 'create');

        $this->view('etablissements/formulaire', [
            'titre' => 'Nouvel etablissement',
            'types' => EtablissementService::typesDisponibles(),
            'etablissement' => null,
            'erreurs' => [],
        ]);
    }

    public function store(): void
    {
        $this->requirePermission('etablissements', 'create');
        $this->verifierCsrf();

        $erreurs = EtablissementService::valider($_POST);

        if ($erreurs !== []) {
            $this->view('etablissements/formulaire', [
                'titre' => 'Nouvel etablissement',
                'types' => EtablissementService::typesDisponibles(),
                'etablissement' => $_POST,
                'erreurs' => $erreurs,
            ]);

            return;
        }

        $id = EtablissementService::creer($_POST);
        AuditService::enregistrer('etablissements', 'creation', "Creation de l'etablissement #{$id}");
        $this->redirect("/etablissements/{$id}");
    }

    public function show(int $id): void
    {
        $this->requirePermission('etablissements', 'view');

        $etablissement = $this->trouverOu404($id);

        if ($etablissement === null) {
            return;
        }

        $this->requireMemeEtablissement((int) $etablissement['id']);

        $this->view('etablissements/consulter', [
            'titre' => $etablissement['nom'],
            'etablissement' => $etablissement,
        ]);
    }

    public function edit(int $id): void
    {
        $this->requirePermission('etablissements', 'update');

        $etablissement = $this->trouverOu404($id);

        if ($etablissement === null) {
            return;
        }

        $this->requireMemeEtablissement((int) $etablissement['id']);

        $this->view('etablissements/formulaire', [
            'titre' => 'Modifier ' . $etablissement['nom'],
            'types' => EtablissementService::typesDisponibles(),
            'etablissement' => $etablissement,
            'erreurs' => [],
        ]);
    }

    public function update(int $id): void
    {
        $this->requirePermission('etablissements', 'update');
        $this->verifierCsrf();

        $etablissement = $this->trouverOu404($id);

        if ($etablissement === null) {
            return;
        }

        $this->requireMemeEtablissement((int) $etablissement['id']);

        $erreurs = EtablissementService::valider($_POST, $id);

        if ($erreurs !== []) {
            $this->view('etablissements/formulaire', [
                'titre' => "Modifier l'etablissement",
                'types' => EtablissementService::typesDisponibles(),
                'etablissement' => $_POST + ['id' => $id],
                'erreurs' => $erreurs,
            ]);

            return;
        }

        EtablissementService::modifier($id, $_POST);
        AuditService::enregistrer('etablissements', 'modification', "Modification de l'etablissement #{$id}");
        $this->redirect("/etablissements/{$id}");
    }

    public function desactiver(int $id): void
    {
        $this->requirePermission('etablissements', 'desactiver');
        $this->verifierCsrf();

        $etablissement = $this->trouverOu404($id);

        if ($etablissement === null) {
            return;
        }

        $this->requireMemeEtablissement((int) $etablissement['id']);

        try {
            EtablissementService::desactiver($id);
        } catch (TransitionInvalideException $exception) {
            AuditService::enregistrer('etablissements', 'transition_refusee', $exception->getMessage());
            $this->redirect("/etablissements/{$id}");

            return;
        }

        AuditService::enregistrer('etablissements', 'desactivation', "Desactivation de l'etablissement #{$id}");
        $this->redirect("/etablissements/{$id}");
    }

    public function reactiver(int $id): void
    {
        $this->requirePermission('etablissements', 'desactiver');
        $this->verifierCsrf();

        $etablissement = $this->trouverOu404($id);

        if ($etablissement === null) {
            return;
        }

        $this->requireMemeEtablissement((int) $etablissement['id']);

        try {
            EtablissementService::reactiver($id);
        } catch (TransitionInvalideException $exception) {
            AuditService::enregistrer('etablissements', 'transition_refusee', $exception->getMessage());
            $this->redirect("/etablissements/{$id}");

            return;
        }

        AuditService::enregistrer('etablissements', 'reactivation', "Reactivation de l'etablissement #{$id}");
        $this->redirect("/etablissements/{$id}");
    }

    private function trouverOu404(int $id): ?array
    {
        try {
            return EtablissementService::trouver($id);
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
