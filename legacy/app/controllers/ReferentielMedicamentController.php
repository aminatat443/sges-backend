<?php

declare(strict_types=1);

namespace App\Controllers;

use App\Services\AuditService;
use App\Services\ReferentielMedicamentService;
use InvalidArgumentException;

/**
 * Referentiel des medicaments (3.7.5, table 38). Lecture pour les prescripteurs et le
 * pharmacien ; creation/modification reservees au Super Administrateur, chaque modification
 * journalisee ("toute modification est historisee").
 */
final class ReferentielMedicamentController extends Controller
{
    public function index(): void
    {
        $this->requirePermission('referentiel_medicaments', 'view');

        $recherche = $_GET['q'] ?? null;

        $this->view('referentiel_medicaments/index', [
            'titre' => 'Referentiel des medicaments',
            'medicaments' => ReferentielMedicamentService::lister($recherche),
            'recherche' => $recherche,
        ]);
    }

    public function create(): void
    {
        $this->requirePermission('referentiel_medicaments', 'create');

        $this->view('referentiel_medicaments/formulaire', [
            'titre' => 'Nouveau medicament',
            'medicament' => null,
            'donnees' => [],
            'erreurs' => [],
        ]);
    }

    public function store(): void
    {
        $this->requirePermission('referentiel_medicaments', 'create');
        $this->verifierCsrf();

        $erreurs = ReferentielMedicamentService::valider($_POST);

        if ($erreurs !== []) {
            $this->view('referentiel_medicaments/formulaire', [
                'titre' => 'Nouveau medicament',
                'medicament' => null,
                'donnees' => $_POST,
                'erreurs' => $erreurs,
            ]);

            return;
        }

        $id = ReferentielMedicamentService::creer($_POST);
        AuditService::enregistrer('referentiel_medicaments', 'creation', "Ajout du medicament #{$id} ({$_POST['dci']}) au referentiel");
        $this->redirect('/referentiel-medicaments');
    }

    public function edit(int $id): void
    {
        $this->requirePermission('referentiel_medicaments', 'update');

        $medicament = $this->trouverOu404($id);

        if ($medicament === null) {
            return;
        }

        $this->view('referentiel_medicaments/formulaire', [
            'titre' => 'Modifier le medicament',
            'medicament' => $medicament,
            'donnees' => $medicament,
            'erreurs' => [],
        ]);
    }

    public function update(int $id): void
    {
        $this->requirePermission('referentiel_medicaments', 'update');
        $this->verifierCsrf();

        $medicament = $this->trouverOu404($id);

        if ($medicament === null) {
            return;
        }

        $erreurs = ReferentielMedicamentService::valider($_POST);

        if ($erreurs !== []) {
            $this->view('referentiel_medicaments/formulaire', [
                'titre' => 'Modifier le medicament',
                'medicament' => $medicament,
                'donnees' => $_POST,
                'erreurs' => $erreurs,
            ]);

            return;
        }

        ReferentielMedicamentService::modifier($id, $_POST);
        AuditService::enregistrer('referentiel_medicaments', 'modification', "Modification du medicament #{$id} ({$_POST['dci']}) du referentiel");
        $this->redirect('/referentiel-medicaments');
    }

    private function trouverOu404(int $id): ?array
    {
        try {
            return ReferentielMedicamentService::trouver($id);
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
