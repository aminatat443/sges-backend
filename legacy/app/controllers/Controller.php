<?php

declare(strict_types=1);

namespace App\Controllers;

use App\Models\MatriceRbac;
use App\Models\RessourcePlanifiable;
use App\Services\AuditService;
use App\Services\View;

abstract class Controller
{
    /**
     * Roles cliniques cantonnes a leurs propres donnees de travail (CLAUDE.md §11 :
     * "Medecin : acces uniquement a ses patients et consultations" ; "Chirurgien :
     * uniquement aux operations qui lui sont affectees"). Ils ne voient que leurs
     * rendez-vous, consultations, ordonnances, inscriptions en liste d'attente et
     * patients en salle d'attente ; les roles de coordination (secretaire, accueil,
     * administration, infirmier, caissier...) conservent la vue etablissement complete.
     */
    private const ROLES_CANTONNES = ['medecin', 'chirurgien', 'sage_femme', 'urgentiste'];

    protected function view(string $view, array $data = [], ?string $layout = 'layouts/main'): void
    {
        View::render($view, $data, $layout);
    }

    /**
     * True si le role courant est cantonne a ses propres donnees (voir ROLES_CANTONNES).
     */
    protected function estPraticienCantonne(): bool
    {
        return in_array($_SESSION['role'] ?? '', self::ROLES_CANTONNES, true);
    }

    /**
     * Portee "professionnel" pour les listes indexees sur l'utilisateur prescripteur/soignant
     * (consultations, ordonnances) : l'id de l'utilisateur courant s'il est cantonne, sinon
     * null (aucun filtre = vue etablissement).
     */
    protected function scopeProfessionnelUtilisateur(): ?int
    {
        return $this->estPraticienCantonne() ? (int) $_SESSION['utilisateur_id'] : null;
    }

    /**
     * Portee "professionnel" pour les listes indexees sur la ressource planifiable
     * (rendez-vous, salle d'attente, liste d'attente) : l'id de la ressource du praticien
     * courant s'il est cantonne, sinon null. Retourne 0 si le praticien n'a aucune ressource
     * planifiable (il ne possede alors aucun rendez-vous : la liste est logiquement vide).
     */
    protected function scopeProfessionnelRessource(): ?int
    {
        if (!$this->estPraticienCantonne()) {
            return null;
        }

        $ressource = RessourcePlanifiable::trouverProfessionnelPourUtilisateur((int) $_SESSION['utilisateur_id']);

        return $ressource === null ? 0 : (int) $ressource['id'];
    }

    protected function redirect(string $path): never
    {
        header('Location: ' . url($path));
        exit;
    }

    /**
     * Verifie qu'une session utilisateur authentifiee existe, sinon redirige vers /connexion.
     */
    protected function requireAuth(): void
    {
        if (empty($_SESSION['utilisateur_id'])) {
            $this->redirect('/connexion');
        }
    }

    /**
     * Verifie l'authentification PUIS la permission RBAC (module.action, table matrice_rbac,
     * tache 1.3). La verification a lieu avant toute lecture/ecriture (CLAUDE.md §12).
     */
    protected function requirePermission(string $module, string $action): void
    {
        $this->requireAuth();

        $roleId = (int) ($_SESSION['role_id'] ?? 0);

        if (!MatriceRbac::estAutorise($roleId, $module, $action)) {
            AuditService::enregistrer('rbac', 'acces_refuse', "Permission refusee : {$module}.{$action}");
            http_response_code(403);
            $this->view('errors/403');
            exit;
        }
    }

    /**
     * Protection IDOR (SECURITY.md section 5) : un Administrateur d'etablissement ne peut agir
     * que sur les ressources de son propre etablissement. Le Super Administrateur n'est jamais
     * restreint.
     */
    protected function requireMemeEtablissement(int $etablissementIdCible): void
    {
        if (($_SESSION['role'] ?? null) === 'super_administrateur') {
            return;
        }

        if ((int) ($_SESSION['etablissement_id'] ?? 0) !== $etablissementIdCible) {
            AuditService::enregistrer('rbac', 'acces_refuse', "Tentative d'acces hors etablissement (cible={$etablissementIdCible})");
            http_response_code(403);
            $this->view('errors/403');
            exit;
        }
    }

    /**
     * Dossier medical confidentiel (13/07/2026) : lorsqu'un dossier est verrouille par son
     * medecin referent, seuls ce referent, l'administrateur d'etablissement et le super
     * administrateur peuvent le consulter ou le modifier. Toute tentative refusee est
     * journalisee dans le journal d'audit, puis un vrai 403 est rendu.
     *
     * Retourne true si l'acces est autorise ; sinon rend errors/403 et retourne false
     * (l'appelant - typiquement trouverPatientAutorise() - doit alors retourner null).
     */
    protected function accesDossierConfidentielAutorise(array $patient): bool
    {
        if (empty($patient['confidentiel'])) {
            return true;
        }

        $role = $_SESSION['role'] ?? '';
        $utilisateurId = (int) ($_SESSION['utilisateur_id'] ?? 0);

        if (
            in_array($role, ['super_administrateur', 'administrateur_etablissement'], true)
            || $utilisateurId === (int) ($patient['medecin_referent_id'] ?? 0)
        ) {
            return true;
        }

        AuditService::enregistrer(
            'patients',
            'acces_confidentiel_refuse',
            "Tentative d'acces au dossier confidentiel du patient #{$patient['id']} ({$patient['numero_patient']})"
        );
        http_response_code(403);
        $this->view('errors/403');

        return false;
    }
}
