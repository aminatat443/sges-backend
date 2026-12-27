<?php

declare(strict_types=1);

namespace App\Controllers;

use App\Models\MatriceRbac;
use App\Services\AuditService;
use App\Services\DisponibiliteService;
use App\Services\IcsService;
use App\Services\IndisponibiliteService;
use App\Services\RendezVousService;
use App\Services\RessourcePlanifiableService;
use App\Services\TransitionInvalideException;
use InvalidArgumentException;

/**
 * Gestion des agendas / ressources planifiables (3.5.2), indisponibilites (3.5.21) et export
 * ICS du planning (3.5.20, perimetre "de base" de la synchronisation externe). Voir
 * DATABASE_SCHEMA.md tables 32/33/34.
 */
final class RessourcePlanifiableController extends Controller
{
    private const JOURS = [1 => 'Lundi', 2 => 'Mardi', 3 => 'Mercredi', 4 => 'Jeudi', 5 => 'Vendredi', 6 => 'Samedi', 7 => 'Dimanche'];

    public function index(): void
    {
        $this->requirePermission('ressources_planifiables', 'view');

        $etablissementId = (int) $_SESSION['etablissement_id'];
        $professionnelsUniquement = $this->gereProfessionnelsUniquement();

        $ressources = RessourcePlanifiableService::listerPourEtablissement($etablissementId);
        if ($professionnelsUniquement) {
            $ressources = array_values(array_filter($ressources, static fn (array $r): bool => $r['type'] === 'professionnel'));
        }

        $this->view('ressources/index', [
            'titre' => $professionnelsUniquement ? 'Agenda des professionnels' : 'Agenda - Ressources planifiables',
            'ressources' => $ressources,
            'professionnelsUniquement' => $professionnelsUniquement,
        ]);
    }

    public function create(): void
    {
        $this->requirePermission('ressources_planifiables', 'create');

        $etablissementId = (int) $_SESSION['etablissement_id'];

        $this->view('ressources/formulaire', [
            'titre' => $this->gereProfessionnelsUniquement() ? 'Nouveau professionnel a planifier' : 'Nouvelle ressource planifiable',
            'ressource' => null,
            'erreurs' => [],
            'professionnels' => RessourcePlanifiableService::professionnelsDisponibles($etablissementId),
            'professionnelsUniquement' => $this->gereProfessionnelsUniquement(),
        ]);
    }

    public function store(): void
    {
        $this->requirePermission('ressources_planifiables', 'create');
        $this->verifierCsrf();

        $etablissementId = (int) $_SESSION['etablissement_id'];
        // Le secretaire ne cree que des ressources "professionnel" : on force le type cote serveur.
        if ($this->gereProfessionnelsUniquement()) {
            $_POST['type'] = 'professionnel';
        }
        $erreurs = RessourcePlanifiableService::valider($_POST);

        if ($erreurs !== []) {
            $this->view('ressources/formulaire', [
                'titre' => $this->gereProfessionnelsUniquement() ? 'Nouveau professionnel a planifier' : 'Nouvelle ressource planifiable',
                'ressource' => $_POST,
                'erreurs' => $erreurs,
                'professionnels' => RessourcePlanifiableService::professionnelsDisponibles($etablissementId),
                'professionnelsUniquement' => $this->gereProfessionnelsUniquement(),
            ]);

            return;
        }

        $id = RessourcePlanifiableService::creer($etablissementId, $_POST);
        AuditService::enregistrer('ressources_planifiables', 'creation', "Creation de la ressource planifiable #{$id}");
        $this->redirect("/agenda/ressources/{$id}");
    }

    public function show(int $id): void
    {
        $ressource = $this->trouverRessourceAutorisee($id, 'view');

        if ($ressource === null) {
            return;
        }

        $this->vueAfficher($ressource);
    }

    private function vueAfficher(array $ressource, array $surcharges = []): void
    {
        $id = (int) $ressource['id'];

        $this->view('ressources/afficher', $surcharges + [
            'titre' => 'Ressource - ' . $ressource['nom'],
            'ressource' => $ressource,
            'disponibilites' => DisponibiliteService::listerPourRessource($id),
            'jours' => self::JOURS,
            'erreurs' => [],
            'peutGerer' => $this->autorise('disponibilites', 'create'),
            'indisponibilites' => IndisponibiliteService::listerPourRessource($id),
            'motifsIndisponibilite' => IndisponibiliteService::MOTIFS,
            'erreursIndisponibilite' => [],
            'peutGererIndisponibilites' => $this->autorise('indisponibilites', 'create'),
            'peutExporterIcs' => $ressource['type'] === 'professionnel' && $this->autorise('ressources_planifiables', 'exporter_ics'),
        ]);
    }

    public function edit(int $id): void
    {
        $ressource = $this->trouverRessourceAutorisee($id, 'update');

        if ($ressource === null) {
            return;
        }

        $this->view('ressources/formulaire', [
            'titre' => 'Modifier la ressource',
            'ressource' => $ressource,
            'erreurs' => [],
            'professionnels' => [],
            'professionnelsUniquement' => $this->gereProfessionnelsUniquement(),
        ]);
    }

    public function update(int $id): void
    {
        $ressource = $this->trouverRessourceAutorisee($id, 'update');

        if ($ressource === null) {
            return;
        }

        $this->verifierCsrf();

        $donnees = $_POST + ['type' => $ressource['type'], 'reference_id' => $ressource['reference_id']];
        $erreurs = RessourcePlanifiableService::valider($donnees);

        if ($erreurs !== []) {
            $this->view('ressources/formulaire', [
                'titre' => 'Modifier la ressource',
                'ressource' => $donnees + ['id' => $id],
                'erreurs' => $erreurs,
                'professionnels' => [],
                'professionnelsUniquement' => $this->gereProfessionnelsUniquement(),
            ]);

            return;
        }

        RessourcePlanifiableService::modifier($id, $donnees);
        AuditService::enregistrer('ressources_planifiables', 'modification', "Modification de la ressource #{$id}");
        $this->redirect("/agenda/ressources/{$id}");
    }

    public function archiver(int $id): void
    {
        $ressource = $this->trouverRessourceAutorisee($id, 'desactiver');

        if ($ressource === null) {
            return;
        }

        $this->verifierCsrf();

        try {
            RessourcePlanifiableService::archiver($id);
        } catch (TransitionInvalideException $exception) {
            AuditService::enregistrer('ressources_planifiables', 'transition_refusee', $exception->getMessage());
            $this->redirect('/agenda/ressources');

            return;
        }

        AuditService::enregistrer('ressources_planifiables', 'archivage', "Archivage de la ressource #{$id}");
        $this->redirect('/agenda/ressources');
    }

    public function reactiver(int $id): void
    {
        $ressource = $this->trouverRessourceAutorisee($id, 'desactiver');

        if ($ressource === null) {
            return;
        }

        $this->verifierCsrf();

        try {
            RessourcePlanifiableService::reactiver($id);
        } catch (TransitionInvalideException $exception) {
            AuditService::enregistrer('ressources_planifiables', 'transition_refusee', $exception->getMessage());
            $this->redirect('/agenda/ressources');

            return;
        }

        AuditService::enregistrer('ressources_planifiables', 'reactivation', "Reactivation de la ressource #{$id}");
        $this->redirect('/agenda/ressources');
    }

    public function storeDisponibilite(int $id): void
    {
        $ressource = $this->trouverRessourceAutorisee($id, 'view');

        if ($ressource === null) {
            return;
        }

        $this->requirePermission('disponibilites', 'create');
        $this->verifierCsrf();

        $erreurs = DisponibiliteService::valider($id, $_POST);

        if ($erreurs !== []) {
            $this->vueAfficher($ressource, ['erreurs' => $erreurs, 'peutGerer' => true]);

            return;
        }

        $disponibiliteId = DisponibiliteService::creer($id, $_POST);
        AuditService::enregistrer('disponibilites', 'creation', "Creation de la disponibilite #{$disponibiliteId} pour la ressource #{$id}");
        $this->redirect("/agenda/ressources/{$id}");
    }

    public function supprimerDisponibilite(int $id, int $disponibiliteId): void
    {
        $ressource = $this->trouverRessourceAutorisee($id, 'view');

        if ($ressource === null) {
            return;
        }

        $this->requirePermission('disponibilites', 'desactiver');
        $this->verifierCsrf();

        try {
            $disponibilite = DisponibiliteService::trouver($disponibiliteId);
        } catch (InvalidArgumentException) {
            http_response_code(404);
            $this->view('errors/404');

            return;
        }

        if ((int) $disponibilite['ressource_id'] !== $id) {
            http_response_code(404);
            $this->view('errors/404');

            return;
        }

        DisponibiliteService::supprimer($disponibiliteId);
        AuditService::enregistrer('disponibilites', 'suppression', "Suppression de la disponibilite #{$disponibiliteId}");
        $this->redirect("/agenda/ressources/{$id}");
    }

    /**
     * 3.5.21 : declaration d'une indisponibilite ponctuelle. Regle obligatoire : "tout
     * rendez-vous deja existant sur cette periode doit etre traite (reporte ou reaffecte)
     * avant la validation definitive de l'indisponibilite, sauf urgence justifiee" -
     * application de CLAUDE.md §21 : blocage par defaut avec affichage des rendez-vous
     * impactes, poursuite possible uniquement avec une justification explicite journalisee.
     */
    public function storeIndisponibilite(int $id): void
    {
        $ressource = $this->trouverRessourceAutorisee($id, 'view');

        if ($ressource === null) {
            return;
        }

        $this->requirePermission('indisponibilites', 'create');
        $this->verifierCsrf();

        $erreurs = IndisponibiliteService::valider($_POST);

        if ($erreurs !== []) {
            $this->vueAfficher($ressource, ['erreursIndisponibilite' => $erreurs, 'peutGererIndisponibilites' => true]);

            return;
        }

        $rdvImpactes = IndisponibiliteService::rdvImpactes($id, $_POST);
        $confirmationJustifiee = ($_POST['confirmation_impactes'] ?? '') === '1' && trim($_POST['justification'] ?? '') !== '';

        if ($rdvImpactes !== [] && !$confirmationJustifiee) {
            $this->view('ressources/indisponibilite_confirmation', [
                'titre' => 'Rendez-vous impactes par cette indisponibilite',
                'ressource' => $ressource,
                'rdvImpactes' => $rdvImpactes,
                'donnees' => $_POST,
                'motifs' => IndisponibiliteService::MOTIFS,
                'justificationManquante' => ($_POST['confirmation_impactes'] ?? '') === '1',
            ]);

            return;
        }

        $indisponibiliteId = IndisponibiliteService::creer($id, $_POST);

        $description = "Declaration de l'indisponibilite #{$indisponibiliteId} pour la ressource #{$id} (motif : {$_POST['motif']})";
        if ($rdvImpactes !== []) {
            $description .= ' malgre ' . count($rdvImpactes) . ' rendez-vous impacte(s) non traites (justification : ' . trim($_POST['justification']) . ')';
        }

        AuditService::enregistrer('indisponibilites', 'creation', $description);
        $this->redirect("/agenda/ressources/{$id}");
    }

    /**
     * 3.5.21 : levee d'une indisponibilite (Soft Delete - "l'historique des indisponibilites
     * reste consultable", regle obligatoire).
     */
    public function leverIndisponibilite(int $id, int $indisponibiliteId): void
    {
        $ressource = $this->trouverRessourceAutorisee($id, 'view');

        if ($ressource === null) {
            return;
        }

        $this->requirePermission('indisponibilites', 'desactiver');
        $this->verifierCsrf();

        try {
            $indisponibilite = IndisponibiliteService::trouver($indisponibiliteId);
        } catch (InvalidArgumentException) {
            http_response_code(404);
            $this->view('errors/404');

            return;
        }

        if ((int) $indisponibilite['ressource_id'] !== $id) {
            http_response_code(404);
            $this->view('errors/404');

            return;
        }

        IndisponibiliteService::supprimer($indisponibiliteId);
        AuditService::enregistrer('indisponibilites', 'levee', "Levee de l'indisponibilite #{$indisponibiliteId} de la ressource #{$id}");
        $this->redirect("/agenda/ressources/{$id}");
    }

    /**
     * 3.5.20 (perimetre "de base") : export ICS du planning d'une ressource professionnel -
     * libelles generiques uniquement, aucune donnee medicale ni identite patient (regle
     * obligatoire ; voir IcsService).
     */
    public function exporterIcs(int $id): void
    {
        $ressource = $this->trouverRessourceAutorisee($id, 'exporter_ics');

        if ($ressource === null) {
            return;
        }

        if ($ressource['type'] !== 'professionnel') {
            http_response_code(404);
            $this->view('errors/404');

            return;
        }

        $ics = IcsService::genererPlanning(
            RendezVousService::listerAVenirPourRessource($id),
            'SGES - ' . $ressource['nom']
        );

        AuditService::enregistrer('ressources_planifiables', 'export_ics', "Export ICS du planning de la ressource #{$id}");

        header('Content-Type: text/calendar; charset=utf-8');
        header('Content-Disposition: attachment; filename="planning-sges-' . $id . '.ics"');
        echo $ics;
    }

    private function trouverRessourceAutorisee(int $id, string $action): ?array
    {
        $this->requirePermission('ressources_planifiables', $action);

        try {
            $ressource = RessourcePlanifiableService::trouver($id);
        } catch (InvalidArgumentException) {
            http_response_code(404);
            $this->view('errors/404');

            return null;
        }

        $this->requireMemeEtablissement((int) $ressource['etablissement_id']);

        // Le secretaire medical ne gere que l'agenda des professionnels : tout acces a une
        // salle/equipement lui est refuse (404), meme en acces direct par URL (17/07/2026).
        if ($this->gereProfessionnelsUniquement() && $ressource['type'] !== 'professionnel') {
            http_response_code(404);
            $this->view('errors/404');

            return null;
        }

        return $ressource;
    }

    /** Le secretaire medical (et l'agent d'accueil) ne planifient que les professionnels, pas les salles/equipements. */
    private function gereProfessionnelsUniquement(): bool
    {
        return in_array($_SESSION['role'] ?? '', ['secretaire', 'agent_accueil'], true);
    }

    private function autorise(string $module, string $action): bool
    {
        return MatriceRbac::estAutorise((int) ($_SESSION['role_id'] ?? 0), $module, $action);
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
