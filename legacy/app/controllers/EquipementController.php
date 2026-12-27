<?php

declare(strict_types=1);

namespace App\Controllers;

use App\Models\Equipement;
use App\Models\MatriceRbac;
use App\Services\AuditService;

/**
 * Equipements medicaux et cycle de nettoyage (#10). Gere par le gestionnaire de stock.
 * Isolation par etablissement ; aucune suppression physique (archivage via deleted_at).
 */
final class EquipementController extends Controller
{
    public function index(): void
    {
        $this->requirePermission('equipements', 'view');
        $this->rendreIndex();
    }

    public function create(): void
    {
        $this->requirePermission('equipements', 'create');
        $this->view('equipements/formulaire', [
            'titre' => 'Nouvel equipement',
            'equipement' => null,
            'statuts' => Equipement::STATUTS,
            'erreurs' => [],
            'donnees' => [],
        ]);
    }

    public function store(): void
    {
        $this->requirePermission('equipements', 'create');
        if (!$this->csrfValide()) {
            return;
        }

        $erreurs = $this->valider($_POST);
        if ($erreurs !== []) {
            $this->view('equipements/formulaire', [
                'titre' => 'Nouvel equipement',
                'equipement' => null,
                'statuts' => Equipement::STATUTS,
                'erreurs' => $erreurs,
                'donnees' => $_POST,
            ]);

            return;
        }

        $id = Equipement::create([
            'etablissement_id' => (int) $_SESSION['etablissement_id'],
            'nom' => trim((string) $_POST['nom']),
            'code' => trim((string) ($_POST['code'] ?? '')) ?: null,
            'localisation' => trim((string) ($_POST['localisation'] ?? '')) ?: null,
            'statut' => isset(Equipement::STATUTS[$_POST['statut'] ?? '']) ? (string) $_POST['statut'] : 'operationnel',
            'frequence_nettoyage_jours' => ($_POST['frequence_nettoyage_jours'] ?? '') !== '' ? max(0, (int) $_POST['frequence_nettoyage_jours']) : null,
        ]);
        AuditService::enregistrer('equipements', 'creation', "Equipement #{$id} cree");
        $this->redirect('/equipements?ok=cree');
    }

    public function edit(int $id): void
    {
        $this->requirePermission('equipements', 'update');
        $equipement = $this->equipementDeMonEtablissement($id);
        if ($equipement === null) {
            $this->redirect('/equipements');
        }

        $this->view('equipements/formulaire', [
            'titre' => 'Modifier l\'equipement',
            'equipement' => $equipement,
            'statuts' => Equipement::STATUTS,
            'erreurs' => [],
            'donnees' => $equipement,
        ]);
    }

    public function update(int $id): void
    {
        $this->requirePermission('equipements', 'update');
        if (!$this->csrfValide()) {
            return;
        }
        $equipement = $this->equipementDeMonEtablissement($id);
        if ($equipement === null) {
            $this->redirect('/equipements');
        }

        $erreurs = $this->valider($_POST);
        if ($erreurs !== []) {
            $this->view('equipements/formulaire', [
                'titre' => 'Modifier l\'equipement',
                'equipement' => $equipement,
                'statuts' => Equipement::STATUTS,
                'erreurs' => $erreurs,
                'donnees' => $_POST,
            ]);

            return;
        }

        Equipement::update($id, [
            'nom' => trim((string) $_POST['nom']),
            'code' => trim((string) ($_POST['code'] ?? '')) ?: null,
            'localisation' => trim((string) ($_POST['localisation'] ?? '')) ?: null,
            'statut' => isset(Equipement::STATUTS[$_POST['statut'] ?? '']) ? (string) $_POST['statut'] : 'operationnel',
            'frequence_nettoyage_jours' => ($_POST['frequence_nettoyage_jours'] ?? '') !== '' ? max(0, (int) $_POST['frequence_nettoyage_jours']) : null,
        ]);
        AuditService::enregistrer('equipements', 'modification', "Equipement #{$id} modifie");
        $this->redirect('/equipements?ok=modifie');
    }

    public function nettoyer(int $id): void
    {
        $this->requirePermission('equipements', 'nettoyage');
        if (!$this->csrfValide()) {
            return;
        }
        $equipement = $this->equipementDeMonEtablissement($id);
        if ($equipement === null) {
            $this->redirect('/equipements');
        }

        Equipement::enregistrerNettoyage(
            $id,
            (int) $_SESSION['etablissement_id'],
            (int) $_SESSION['utilisateur_id'],
            trim((string) ($_POST['observation'] ?? '')) ?: null
        );
        AuditService::enregistrer('equipements', 'nettoyage', "Nettoyage enregistre pour l'equipement #{$id}");
        $this->redirect('/equipements?ok=nettoyage');
    }

    public function changerStatut(int $id): void
    {
        $this->requirePermission('equipements', 'update');
        if (!$this->csrfValide()) {
            return;
        }
        $equipement = $this->equipementDeMonEtablissement($id);
        if ($equipement === null) {
            $this->redirect('/equipements');
        }

        $statut = isset(Equipement::STATUTS[$_POST['statut'] ?? '']) ? (string) $_POST['statut'] : null;
        if ($statut !== null) {
            Equipement::changerStatut($id, $statut);
            AuditService::enregistrer('equipements', 'statut', "Equipement #{$id} -> {$statut}");
        }
        $this->redirect('/equipements?ok=statut');
    }

    public function archiver(int $id): void
    {
        $this->requirePermission('equipements', 'update');
        if (!$this->csrfValide()) {
            return;
        }
        $equipement = $this->equipementDeMonEtablissement($id);
        if ($equipement !== null) {
            Equipement::archiver($id);
            AuditService::enregistrer('equipements', 'archivage', "Equipement #{$id} archive");
        }
        $this->redirect('/equipements?ok=archive');
    }

    private function rendreIndex(): void
    {
        $etablissementId = (int) $_SESSION['etablissement_id'];
        $statut = isset(Equipement::STATUTS[$_GET['statut'] ?? '']) ? $_GET['statut'] : null;
        $recherche = trim((string) ($_GET['q'] ?? '')) ?: null;
        $roleId = (int) ($_SESSION['role_id'] ?? 0);

        $this->view('equipements/index', [
            'titre' => 'Equipements medicaux',
            'equipements' => Equipement::listerPourEtablissement($etablissementId, $statut, $recherche),
            'statuts' => Equipement::STATUTS,
            'statutActif' => $statut,
            'recherche' => $recherche,
            'nbNettoyagesDus' => Equipement::compterNettoyagesDus($etablissementId),
            'peutCreer' => MatriceRbac::estAutorise($roleId, 'equipements', 'create'),
            'peutModifier' => MatriceRbac::estAutorise($roleId, 'equipements', 'update'),
            'peutNettoyer' => MatriceRbac::estAutorise($roleId, 'equipements', 'nettoyage'),
            'ok' => $_GET['ok'] ?? null,
        ]);
    }

    /**
     * @return array<string, mixed>|null
     */
    private function equipementDeMonEtablissement(int $id): ?array
    {
        $equipement = Equipement::find($id);
        if ($equipement === null || (int) $equipement['etablissement_id'] !== (int) $_SESSION['etablissement_id']) {
            return null;
        }

        return $equipement;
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
            $erreurs['nom'] = 'Le nom de l\'equipement est obligatoire.';
        }

        return $erreurs;
    }
}
