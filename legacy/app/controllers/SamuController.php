<?php

declare(strict_types=1);

namespace App\Controllers;

use App\Models\Notification;
use App\Models\PreAlerteUrgence;
use App\Models\Utilisateur;
use App\Services\AuditService;
use App\Services\PortailRdvService;
use App\Services\SamuService;
use App\Services\UrgenceService;

/**
 * Tableau de bord SAMU (Phase 4, 18/07/2026) : situation temps reel des urgences du CHU Novacare
 * (lits disponibles, saturation) et pre-alertes des patients « en route » (22/07/2026). Reserve au
 * role samu et aux administrateurs (samu.view). Aucune donnee nominative de patient n'est exposee.
 */
final class SamuController extends Controller
{
    /** Le SAMU du portail supervise les urgences du CHU Novacare. */
    private const ETABLISSEMENT = PortailRdvService::ETABLISSEMENT_PORTAIL;

    public function index(): void
    {
        $this->requirePermission('samu', 'view');

        $this->view('samu/index', [
            'titre' => 'Situation des urgences - SAMU',
            'situation' => SamuService::situationUrgences(),
            'preAlertes' => PreAlerteUrgence::listerEnRoute(self::ETABLISSEMENT),
            'niveaux' => UrgenceService::NIVEAUX_TRIAGE,
        ]);
    }

    /** Flux JSON temps reel (rafraichissement du dashboard SAMU sans rechargement). */
    public function fluxJson(): void
    {
        $this->requirePermission('samu', 'view');
        header('Content-Type: application/json; charset=utf-8');

        echo json_encode([
            'situation' => SamuService::situationUrgences(),
            'preAlertes' => PreAlerteUrgence::listerEnRoute(self::ETABLISSEMENT),
            'maj' => date('H:i:s'),
        ]);
    }

    /** Le regulateur SAMU annonce un patient en route vers les urgences. */
    public function creerPreAlerte(): void
    {
        $this->requirePermission('samu', 'view');
        $this->verifierCsrf();

        $motif = trim((string) ($_POST['motif'] ?? ''));
        $niveau = (string) ($_POST['niveau_triage'] ?? '');

        // Donnees minimales requises : sans motif ni niveau valide, on ne cree rien.
        if ($motif === '' || !in_array($niveau, PreAlerteUrgence::NIVEAUX, true)) {
            $this->redirect('/samu');
        }

        $age = ($_POST['age_estime'] ?? '') !== '' ? max(0, min(130, (int) $_POST['age_estime'])) : null;
        $sexe = in_array($_POST['sexe'] ?? '', ['M', 'F'], true) ? (string) $_POST['sexe'] : null;
        $transport = trim((string) ($_POST['moyen_transport'] ?? ''));
        $eta = ($_POST['eta_minutes'] ?? '') !== '' ? max(0, min(600, (int) $_POST['eta_minutes'])) : null;

        $id = PreAlerteUrgence::creer([
            'etablissement_id' => self::ETABLISSEMENT,
            'motif' => mb_substr($motif, 0, 255),
            'niveau_triage' => $niveau,
            'age_estime' => $age,
            'sexe' => $sexe,
            'moyen_transport' => $transport !== '' ? mb_substr($transport, 0, 100) : null,
            'eta_minutes' => $eta,
            'cree_par' => ((int) ($_SESSION['utilisateur_id'] ?? 0)) ?: null,
        ]);

        $this->notifierUrgences($motif, $niveau, $eta);
        AuditService::enregistrer('samu', 'pre_alerte', "Pre-alerte #{$id} : {$motif} ({$niveau})");

        $this->redirect('/samu');
    }

    /** Cloture d'une pre-alerte : le patient est arrive, ou l'alerte est annulee. */
    public function changerStatutPreAlerte(int $id): void
    {
        $this->requirePermission('samu', 'view');
        $this->verifierCsrf();

        $alerte = PreAlerteUrgence::trouver($id);
        if ($alerte === null || (int) $alerte['etablissement_id'] !== self::ETABLISSEMENT) {
            $this->redirect('/samu');
        }

        $statut = (string) ($_POST['statut'] ?? '');
        if (in_array($statut, ['arrive', 'annule'], true)) {
            PreAlerteUrgence::changerStatut($id, $statut);
            AuditService::enregistrer('samu', 'pre_alerte_' . $statut, "Pre-alerte #{$id}");
        }

        $this->redirect('/samu');
    }

    /** Previent le personnel des urgences de Fann pour qu'il prepare l'accueil. */
    private function notifierUrgences(string $motif, string $niveau, ?int $eta): void
    {
        $libelle = UrgenceService::NIVEAUX_TRIAGE[$niveau][0] ?? $niveau;
        $delai = $eta !== null ? " Arrivee estimee dans ~{$eta} min." : '';

        // Urgentistes, infirmiers urgentistes ET infirmier en chef (coordination) sont prevenus.
        foreach (Utilisateur::listerParEtablissementEtRoles(self::ETABLISSEMENT, ['urgentiste', 'infirmier_urgentiste', 'infirmier_chef']) as $urgentiste) {
            Notification::creer(
                (int) $urgentiste['id'],
                'Patient en route (SAMU)',
                "Le SAMU annonce un patient en route : {$motif} ({$libelle})." . $delai . ' Merci de preparer l\'accueil.',
                'urgence',
                url('/urgences')
            );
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
