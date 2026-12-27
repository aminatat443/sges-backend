<?php

declare(strict_types=1);

namespace App\Controllers;

use App\Models\MatriceRbac;
use App\Models\StockArticle;
use App\Services\AuditService;

/**
 * Stock de pharmacie et consommables (#10). Gere par le gestionnaire de stock (complet) et
 * consulte par le pharmacien (lecture + delivrance = sortie). Isolation par etablissement.
 */
final class StockController extends Controller
{
    public function index(): void
    {
        $this->requirePermission('stock', 'view');
        $this->rendreIndex();
    }

    public function create(): void
    {
        $this->requirePermission('stock', 'create');
        $this->view('stock/formulaire', [
            'titre' => 'Nouvel article de stock',
            'article' => null,
            'categories' => StockArticle::CATEGORIES,
            'erreurs' => [],
            'donnees' => [],
        ]);
    }

    public function store(): void
    {
        $this->requirePermission('stock', 'create');
        if (!$this->csrfValide()) {
            return;
        }

        $erreurs = $this->valider($_POST);
        if ($erreurs !== []) {
            $this->view('stock/formulaire', [
                'titre' => 'Nouvel article de stock',
                'article' => null,
                'categories' => StockArticle::CATEGORIES,
                'erreurs' => $erreurs,
                'donnees' => $_POST,
            ]);

            return;
        }

        $id = StockArticle::create([
            'etablissement_id' => (int) $_SESSION['etablissement_id'],
            'categorie' => (string) $_POST['categorie'],
            'nom' => trim((string) $_POST['nom']),
            'code' => trim((string) ($_POST['code'] ?? '')) ?: null,
            'unite' => trim((string) ($_POST['unite'] ?? '')) ?: 'unite',
            'quantite' => max(0, (int) ($_POST['quantite'] ?? 0)),
            'seuil_alerte' => max(0, (int) ($_POST['seuil_alerte'] ?? 0)),
        ]);
        AuditService::enregistrer('stock', 'creation', "Article de stock #{$id} cree");
        $this->redirect('/stock?ok=cree');
    }

    public function edit(int $id): void
    {
        $this->requirePermission('stock', 'update');
        $article = $this->articleDeMonEtablissement($id);
        if ($article === null) {
            $this->redirect('/stock');
        }

        $this->view('stock/formulaire', [
            'titre' => 'Modifier l\'article',
            'article' => $article,
            'categories' => StockArticle::CATEGORIES,
            'erreurs' => [],
            'donnees' => $article,
        ]);
    }

    public function update(int $id): void
    {
        $this->requirePermission('stock', 'update');
        if (!$this->csrfValide()) {
            return;
        }
        $article = $this->articleDeMonEtablissement($id);
        if ($article === null) {
            $this->redirect('/stock');
        }

        $erreurs = $this->valider($_POST);
        if ($erreurs !== []) {
            $this->view('stock/formulaire', [
                'titre' => 'Modifier l\'article',
                'article' => $article,
                'categories' => StockArticle::CATEGORIES,
                'erreurs' => $erreurs,
                'donnees' => $_POST,
            ]);

            return;
        }

        StockArticle::update($id, [
            'categorie' => (string) $_POST['categorie'],
            'nom' => trim((string) $_POST['nom']),
            'code' => trim((string) ($_POST['code'] ?? '')) ?: null,
            'unite' => trim((string) ($_POST['unite'] ?? '')) ?: 'unite',
            'seuil_alerte' => max(0, (int) ($_POST['seuil_alerte'] ?? 0)),
        ]);
        AuditService::enregistrer('stock', 'modification', "Article de stock #{$id} modifie");
        $this->redirect('/stock?ok=modifie');
    }

    public function mouvement(int $id): void
    {
        $this->requirePermission('stock', 'mouvement');
        if (!$this->csrfValide()) {
            return;
        }
        $article = $this->articleDeMonEtablissement($id);
        if ($article === null) {
            $this->redirect('/stock');
        }

        $type = ($_POST['type'] ?? '') === 'entree' ? 'entree' : (($_POST['type'] ?? '') === 'sortie' ? 'sortie' : null);
        $quantite = (int) ($_POST['quantite'] ?? 0);
        if ($type === null || $quantite <= 0) {
            $this->redirect('/stock?erreur=mouvement');
        }

        $ok = StockArticle::enregistrerMouvement(
            $id,
            (int) $_SESSION['etablissement_id'],
            $type,
            $quantite,
            trim((string) ($_POST['motif'] ?? '')) ?: null,
            (int) $_SESSION['utilisateur_id']
        );
        if (!$ok) {
            $this->redirect('/stock?erreur=stock_insuffisant');
        }
        AuditService::enregistrer('stock', 'mouvement', "Mouvement {$type} de {$quantite} sur article #{$id}");
        $this->redirect('/stock?ok=mouvement');
    }

    public function archiver(int $id): void
    {
        $this->requirePermission('stock', 'update');
        if (!$this->csrfValide()) {
            return;
        }
        $article = $this->articleDeMonEtablissement($id);
        if ($article !== null) {
            StockArticle::archiver($id);
            AuditService::enregistrer('stock', 'archivage', "Article de stock #{$id} archive");
        }
        $this->redirect('/stock?ok=archive');
    }

    private function rendreIndex(): void
    {
        $etablissementId = (int) $_SESSION['etablissement_id'];
        $categorie = in_array($_GET['categorie'] ?? '', ['medicament', 'consommable'], true) ? $_GET['categorie'] : null;
        $recherche = trim((string) ($_GET['q'] ?? '')) ?: null;
        $roleId = (int) ($_SESSION['role_id'] ?? 0);

        $this->view('stock/index', [
            'titre' => 'Stock & pharmacie',
            'articles' => StockArticle::listerPourEtablissement($etablissementId, $categorie, $recherche),
            'categories' => StockArticle::CATEGORIES,
            'categorieActive' => $categorie,
            'recherche' => $recherche,
            'nbAlertes' => StockArticle::compterAlertes($etablissementId),
            'peutCreer' => MatriceRbac::estAutorise($roleId, 'stock', 'create'),
            'peutModifier' => MatriceRbac::estAutorise($roleId, 'stock', 'update'),
            'peutMouvement' => MatriceRbac::estAutorise($roleId, 'stock', 'mouvement'),
            'ok' => $_GET['ok'] ?? null,
            'erreur' => $_GET['erreur'] ?? null,
        ]);
    }

    /**
     * @return array<string, mixed>|null
     */
    private function articleDeMonEtablissement(int $id): ?array
    {
        $article = StockArticle::find($id);
        if ($article === null || (int) $article['etablissement_id'] !== (int) $_SESSION['etablissement_id']) {
            return null;
        }

        return $article;
    }

    private function csrfValide(): bool
    {
        if (!csrf_verify($_POST['_csrf'] ?? null)) {
            http_response_code(403);
            $this->view('errors/403');

            return false;
        }

        return true;
    }

    /**
     * @param array<string, mixed> $donnees
     * @return array<string, string>
     */
    private function valider(array $donnees): array
    {
        $erreurs = [];
        if (trim((string) ($donnees['nom'] ?? '')) === '') {
            $erreurs['nom'] = 'Le nom de l\'article est obligatoire.';
        }
        if (!isset(StockArticle::CATEGORIES[$donnees['categorie'] ?? ''])) {
            $erreurs['categorie'] = 'Categorie invalide.';
        }

        return $erreurs;
    }
}
