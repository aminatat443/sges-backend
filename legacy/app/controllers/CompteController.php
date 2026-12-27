<?php

declare(strict_types=1);

namespace App\Controllers;

use App\Models\DemandeCompte;
use App\Models\Notification;
use App\Models\Utilisateur;
use App\Services\AuditService;

/**
 * Section "Mon compte" (#11). L'utilisateur consulte ses informations et soumet une demande de
 * modification qui notifie l'administrateur ; celui-ci la traite (acceptee/refusee) et notifie
 * en retour. L'utilisateur ne modifie jamais lui-meme ses informations sensibles.
 */
final class CompteController extends Controller
{
    private const ROLES_ADMIN = ['super_administrateur', 'administrateur_etablissement'];

    public function index(): void
    {
        $this->requireAuth();
        $utilisateur = Utilisateur::findById((int) $_SESSION['utilisateur_id']);

        $this->view('compte/index', [
            'titre' => 'Mon compte',
            'utilisateur' => $utilisateur,
            'champs' => DemandeCompte::CHAMPS,
            'statuts' => DemandeCompte::STATUTS,
            'demandes' => DemandeCompte::listerPourUtilisateur((int) $_SESSION['utilisateur_id']),
            'ok' => $_GET['ok'] ?? null,
            'erreurs' => [],
            'donnees' => [],
        ]);
    }

    public function demander(): void
    {
        $this->requireAuth();
        if (!csrf_verify($_POST['_csrf'] ?? null)) {
            http_response_code(403);
            $this->view('errors/403');

            return;
        }

        $utilisateur = Utilisateur::findById((int) $_SESSION['utilisateur_id']);
        $champ = (string) ($_POST['champ'] ?? '');
        $valeurSouhaitee = trim((string) ($_POST['valeur_souhaitee'] ?? ''));
        $motif = trim((string) ($_POST['motif'] ?? ''));

        $erreurs = [];
        if (!isset(DemandeCompte::CHAMPS[$champ])) {
            $erreurs['champ'] = 'Choisissez un element a modifier.';
        }
        if ($valeurSouhaitee === '' && $champ !== 'autre') {
            $erreurs['valeur_souhaitee'] = 'Indiquez la nouvelle valeur souhaitee.';
        }
        if ($champ === 'autre' && $motif === '') {
            $erreurs['motif'] = 'Precisez votre demande dans le motif.';
        }

        if ($erreurs !== []) {
            $this->view('compte/index', [
                'titre' => 'Mon compte',
                'utilisateur' => $utilisateur,
                'champs' => DemandeCompte::CHAMPS,
                'statuts' => DemandeCompte::STATUTS,
                'demandes' => DemandeCompte::listerPourUtilisateur((int) $_SESSION['utilisateur_id']),
                'ok' => null,
                'erreurs' => $erreurs,
                'donnees' => $_POST,
            ]);

            return;
        }

        $etablissementId = (int) ($utilisateur['etablissement_id'] ?? $_SESSION['etablissement_id'] ?? 0) ?: null;
        $valeurActuelle = $champ !== 'autre' ? (string) ($utilisateur[$champ] ?? '') : null;

        $id = DemandeCompte::create([
            'utilisateur_id' => (int) $_SESSION['utilisateur_id'],
            'etablissement_id' => $etablissementId,
            'champ' => $champ,
            'valeur_actuelle' => $valeurActuelle !== '' ? $valeurActuelle : null,
            'valeur_souhaitee' => $valeurSouhaitee !== '' ? $valeurSouhaitee : '(voir motif)',
            'motif' => $motif !== '' ? $motif : null,
        ]);

        $this->notifierAdmins($etablissementId, $utilisateur, $champ, $valeurSouhaitee, $id);
        AuditService::enregistrer('compte', 'demande_modification', "Demande de modification de compte #{$id} ({$champ})");
        $this->redirect('/compte?ok=1');
    }

    public function demandes(): void
    {
        $this->exigerAdmin();
        $etablissementId = (int) $_SESSION['etablissement_id'];
        $statut = isset(DemandeCompte::STATUTS[$_GET['statut'] ?? '']) ? $_GET['statut'] : null;

        $this->view('compte/demandes', [
            'titre' => 'Demandes de modification de compte',
            'demandes' => DemandeCompte::listerPourEtablissement($etablissementId, $statut),
            'statuts' => DemandeCompte::STATUTS,
            'champs' => DemandeCompte::CHAMPS,
            'statutActif' => $statut,
            'ok' => $_GET['ok'] ?? null,
        ]);
    }

    public function traiter(int $id): void
    {
        $this->exigerAdmin();
        if (!csrf_verify($_POST['_csrf'] ?? null)) {
            http_response_code(403);
            $this->view('errors/403');

            return;
        }

        $demande = DemandeCompte::find($id);
        if ($demande === null || (int) ($demande['etablissement_id'] ?? 0) !== (int) $_SESSION['etablissement_id']) {
            $this->redirect('/compte/demandes');

            return;
        }

        $statut = in_array($_POST['decision'] ?? '', ['traitee', 'refusee'], true) ? (string) $_POST['decision'] : null;
        if ($statut === null) {
            $this->redirect('/compte/demandes');

            return;
        }

        $reponse = trim((string) ($_POST['reponse'] ?? '')) ?: null;
        DemandeCompte::traiter($id, $statut, (int) $_SESSION['utilisateur_id'], $reponse);

        // Notifier le demandeur du resultat.
        $libelleChamp = DemandeCompte::CHAMPS[$demande['champ']] ?? $demande['champ'];
        $titre = $statut === 'traitee' ? 'Demande de modification acceptee' : 'Demande de modification refusee';
        $message = "Votre demande de modification (" . $libelleChamp . ") a ete " . ($statut === 'traitee' ? 'acceptee' : 'refusee') . '.';
        if ($reponse !== null) {
            $message .= ' Message de l\'administrateur : ' . $reponse;
        }
        Notification::creer((int) $demande['utilisateur_id'], $titre, $message, 'demande_compte');
        AuditService::enregistrer('compte', 'demande_traitee', "Demande de compte #{$id} -> {$statut}");
        $this->redirect('/compte/demandes?ok=traitee');
    }

    /**
     * @param array<string, mixed>|null $utilisateur
     */
    private function notifierAdmins(?int $etablissementId, ?array $utilisateur, string $champ, string $valeurSouhaitee, int $demandeId): void
    {
        if ($etablissementId === null) {
            return;
        }
        $nomDemandeur = trim(($utilisateur['prenom'] ?? '') . ' ' . ($utilisateur['nom'] ?? '')) ?: 'Un utilisateur';
        $libelleChamp = DemandeCompte::CHAMPS[$champ] ?? $champ;
        $titre = 'Nouvelle demande de modification de compte';
        $message = $nomDemandeur . ' demande la modification de : ' . $libelleChamp
            . ($valeurSouhaitee !== '' ? ' -> ' . $valeurSouhaitee : '') . '. A traiter dans les demandes de compte.';

        foreach (Utilisateur::listerParEtablissementEtRoles($etablissementId, ['administrateur_etablissement']) as $admin) {
            Notification::creer((int) $admin['id'], $titre, $message, 'demande_compte');
        }
    }

    private function exigerAdmin(): void
    {
        $this->requireAuth();
        if (!in_array($_SESSION['role'] ?? '', self::ROLES_ADMIN, true)) {
            http_response_code(403);
            $this->view('errors/403');
            exit;
        }
    }
}
