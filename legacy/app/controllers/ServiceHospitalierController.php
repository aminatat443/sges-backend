<?php

declare(strict_types=1);

namespace App\Controllers;

use App\Models\Chambre;
use App\Models\ServiceHospitalier;
use App\Services\AuditService;
use App\Services\ServiceHospitalierService;
use App\Services\TransitionInvalideException;
use InvalidArgumentException;

/**
 * Services de l'etablissement (chapitre 3.9-B, ecran 4) : CRUD administratif, chambres
 * avec generation automatique des lits. Reserve a l'administration (RBAC services).
 */
final class ServiceHospitalierController extends Controller
{
    public function index(): void
    {
        $this->requirePermission('services', 'view');

        $this->view('services/index', [
            'titre' => 'Services',
            'services' => ServiceHospitalier::listerPourEtablissement((int) $_SESSION['etablissement_id']),
        ]);
    }

    public function create(): void
    {
        $this->requirePermission('services', 'create');

        $this->view('services/formulaire', [
            'titre' => 'Nouveau service',
            'service' => null,
            'erreurs' => [],
        ]);
    }

    public function store(): void
    {
        $this->requirePermission('services', 'create');
        $this->verifierCsrf();

        $erreurs = ServiceHospitalierService::valider($_POST);

        if ($erreurs !== []) {
            $this->view('services/formulaire', [
                'titre' => 'Nouveau service',
                'service' => $_POST,
                'erreurs' => $erreurs,
            ]);

            return;
        }

        $id = ServiceHospitalierService::creer((int) $_SESSION['etablissement_id'], $_POST);
        AuditService::enregistrer('services', 'creation', "Creation du service #{$id}");
        $this->redirect("/services/{$id}");
    }

    public function show(int $id): void
    {
        $this->requirePermission('services', 'view');

        $service = $this->trouverServiceAutorise($id);

        if ($service === null) {
            return;
        }

        $this->view('services/consulter', [
            'titre' => $service['nom'],
            'service' => $service,
            'chambres' => Chambre::listerPourService($id),
            'typesChambre' => ServiceHospitalierService::TYPES_CHAMBRE,
            'erreursChambre' => [],
        ]);
    }

    public function edit(int $id): void
    {
        $this->requirePermission('services', 'update');

        $service = $this->trouverServiceAutorise($id);

        if ($service === null) {
            return;
        }

        $this->view('services/formulaire', [
            'titre' => 'Modifier ' . $service['nom'],
            'service' => $service,
            'erreurs' => [],
        ]);
    }

    public function update(int $id): void
    {
        $this->requirePermission('services', 'update');
        $this->verifierCsrf();

        $service = $this->trouverServiceAutorise($id);

        if ($service === null) {
            return;
        }

        $erreurs = ServiceHospitalierService::valider($_POST);

        if ($erreurs !== []) {
            $this->view('services/formulaire', [
                'titre' => 'Modifier ' . $service['nom'],
                'service' => $_POST + ['id' => $id],
                'erreurs' => $erreurs,
            ]);

            return;
        }

        ServiceHospitalierService::modifier($id, $_POST);
        AuditService::enregistrer('services', 'modification', "Modification du service #{$id}");
        $this->redirect("/services/{$id}");
    }

    public function changerStatut(int $id): void
    {
        $this->requirePermission('services', 'desactiver');
        $this->verifierCsrf();

        $service = $this->trouverServiceAutorise($id);

        if ($service === null) {
            return;
        }

        $cible = $service['statut'] === 'actif' ? 'archive' : 'actif';

        try {
            ServiceHospitalierService::changerStatut($id, $cible);
        } catch (TransitionInvalideException $exception) {
            AuditService::enregistrer('services', 'transition_refusee', $exception->getMessage());
            $this->redirect("/services/{$id}");
        }

        AuditService::enregistrer('services', $cible === 'archive' ? 'archivage' : 'reactivation', "Service #{$id} : statut {$cible}");
        $this->redirect("/services/{$id}");
    }

    public function storeChambre(int $id): void
    {
        $this->requirePermission('services', 'update');
        $this->verifierCsrf();

        $service = $this->trouverServiceAutorise($id);

        if ($service === null) {
            return;
        }

        $erreurs = ServiceHospitalierService::validerChambre($_POST);

        if ($erreurs !== []) {
            $this->view('services/consulter', [
                'titre' => $service['nom'],
                'service' => $service,
                'chambres' => Chambre::listerPourService($id),
                'typesChambre' => ServiceHospitalierService::TYPES_CHAMBRE,
                'erreursChambre' => $erreurs,
            ]);

            return;
        }

        $chambreId = ServiceHospitalierService::creerChambre((int) $_SESSION['etablissement_id'], $id, $_POST);
        AuditService::enregistrer('services', 'creation_chambre', "Chambre #{$chambreId} creee dans le service #{$id} ({$_POST['nb_lits']} lits)");
        $this->redirect("/services/{$id}");
    }

    private function trouverServiceAutorise(int $id): ?array
    {
        try {
            $service = ServiceHospitalierService::trouver($id);
        } catch (InvalidArgumentException) {
            http_response_code(404);
            $this->view('errors/404');

            return null;
        }

        $this->requireMemeEtablissement((int) $service['etablissement_id']);

        return $service;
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
