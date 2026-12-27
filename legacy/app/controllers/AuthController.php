<?php

declare(strict_types=1);

namespace App\Controllers;

use App\Models\JetonRafraichissement;
use App\Models\Patient;
use App\Models\Utilisateur;
use App\Services\AuditService;
use App\Services\AuthService;
use App\Services\GoogleOAuthService;
use App\Services\PortailAuthService;
use App\Services\PortailMailService;

final class AuthController extends Controller
{
    public function connexionForm(): void
    {
        if (!empty($_SESSION['utilisateur_id'])) {
            $this->redirect('/');
        }
        if (!empty($_SESSION['patient_id'])) {
            $this->redirect('/espace');
        }

        $this->view('auth/connexion', [
            'titre' => 'Connexion - CHU Novacare',
            'erreur' => null,
            'messageSucces' => isset($_GET['inscrit']) ? 'Votre compte a ete cree. Connectez-vous pour continuer.' : null,
        ], 'layouts/public');
    }

    public function connexion(): void
    {
        if (!csrf_verify($_POST['_csrf'] ?? null)) {
            http_response_code(403);
            $this->view('errors/403');

            return;
        }

        $email = trim($_POST['email'] ?? '');
        $motDePasse = (string) ($_POST['mot_de_passe'] ?? '');
        $seSouvenirDeMoi = !empty($_POST['se_souvenir']);
        $ip = $_SERVER['REMOTE_ADDR'] ?? '0.0.0.0';
        $userAgent = $_SERVER['HTTP_USER_AGENT'] ?? null;

        if ($email === '' || $motDePasse === '') {
            $this->rendreConnexion('Veuillez renseigner votre identifiant et votre mot de passe.');

            return;
        }

        // Deux realms cloisonnes : si l'e-mail correspond a un compte patient, on l'authentifie comme
        // patient (et on evite de faire compter cette tentative dans l'anti-brute-force du personnel).
        if (Patient::trouverCompteParEmail($email) !== null) {
            $compte = PortailAuthService::authentifier($email, $motDePasse);

            if ($compte === null) {
                $this->rendreConnexion('Identifiant ou mot de passe incorrect.');

                return;
            }

            $this->etablirSessionPatient($compte);
            $this->redirect('/espace');

            return;
        }

        $resultat = AuthService::tenterConnexion($email, $motDePasse, $ip, $userAgent);

        switch ($resultat['statut']) {
            case 'verrouille':
                $this->rendreConnexion("Trop de tentatives echouees. Reessayez dans {$resultat['delai_minutes']} minute(s).");

                return;

            case 'echec_identifiants':
            case 'compte_inactif':
            case 'etablissement_inactif':
                $this->rendreConnexion('Identifiant ou mot de passe incorrect.');

                return;

            case 'requiert_2fa':
                $_SESSION['pending_2fa_utilisateur_id'] = (int) $resultat['utilisateur']['id'];
                $_SESSION['pending_2fa_se_souvenir'] = $seSouvenirDeMoi;
                $this->redirect('/connexion/2fa');

                return;

            case 'succes':
                $this->ouvrirSessionEtRediriger((int) $resultat['utilisateur']['id'], $seSouvenirDeMoi);

                return;
        }
    }

    public function deuxFaForm(): void
    {
        if (empty($_SESSION['pending_2fa_utilisateur_id'])) {
            $this->redirect('/connexion');
        }

        $this->view('auth/deux-fa', [
            'titre' => 'Verification en deux etapes - SGES',
            'erreur' => null,
        ]);
    }

    public function deuxFa(): void
    {
        if (!csrf_verify($_POST['_csrf'] ?? null)) {
            http_response_code(403);
            $this->view('errors/403');

            return;
        }

        $utilisateurId = $_SESSION['pending_2fa_utilisateur_id'] ?? null;

        if ($utilisateurId === null) {
            $this->redirect('/connexion');

            return;
        }

        $utilisateur = Utilisateur::findById((int) $utilisateurId);
        $code = trim($_POST['code'] ?? '');
        $ip = $_SERVER['REMOTE_ADDR'] ?? '0.0.0.0';
        $userAgent = $_SERVER['HTTP_USER_AGENT'] ?? null;

        if ($utilisateur === null || !AuthService::verifierCode2fa($utilisateur, $code, $ip, $userAgent)) {
            $this->view('auth/deux-fa', [
                'titre' => 'Verification en deux etapes - SGES',
                'erreur' => 'Code invalide.',
            ]);

            return;
        }

        $seSouvenirDeMoi = !empty($_SESSION['pending_2fa_se_souvenir']);
        unset($_SESSION['pending_2fa_utilisateur_id'], $_SESSION['pending_2fa_se_souvenir']);

        $this->ouvrirSessionEtRediriger((int) $utilisateur['id'], $seSouvenirDeMoi);
    }

    public function deconnexion(): void
    {
        if (!csrf_verify($_POST['_csrf'] ?? null)) {
            http_response_code(403);
            $this->view('errors/403');

            return;
        }

        if (!empty($_SESSION['utilisateur_id'])) {
            JetonRafraichissement::revokeAllForUser((int) $_SESSION['utilisateur_id']);
            AuditService::enregistrer('auth', 'deconnexion', null, (int) $_SESSION['utilisateur_id']);
        }

        $_SESSION = [];
        session_destroy();

        // Apres deconnexion, tout le monde revient sur le site public (l'accueil CHU Novacare). La connexion
        // se fait ensuite via la modale « Se connecter » du site, superposee a la page.
        $this->redirect('/');
    }

    /**
     * Formulaire d'inscription patient (portail public). Le personnel de sante ne s'inscrit pas :
     * ses comptes sont crees par l'administration.
     */
    public function inscriptionForm(): void
    {
        if (!empty($_SESSION['patient_id'])) {
            $this->redirect('/espace');
        }
        if (!empty($_SESSION['utilisateur_id'])) {
            $this->redirect('/');
        }

        $this->view('auth/inscription', [
            'titre' => 'Créer un compte - CHU Novacare',
            'erreurs' => [],
            'donnees' => [],
        ], 'layouts/public');
    }

    public function inscription(): void
    {
        if (!csrf_verify($_POST['_csrf'] ?? null)) {
            http_response_code(403);
            $this->view('errors/403');

            return;
        }

        $erreurs = PortailAuthService::validerInscription($_POST);

        if ($erreurs !== []) {
            $this->view('auth/inscription', [
                'titre' => 'Créer un compte - CHU Novacare',
                'erreurs' => $erreurs,
                'donnees' => $_POST,
            ], 'layouts/public');

            return;
        }

        $patientId = PortailAuthService::inscrire($_POST);
        AuditService::enregistrer('portail', 'inscription_patient', "Compte patient #{$patientId} cree via le portail");

        $compte = Patient::find($patientId);
        PortailMailService::bienvenue($compte);
        $this->etablirSessionPatient($compte);
        // Le patient connecte revient sur le site (il y voit le hero, etc.) ; son espace est accessible
        // via le menu profil. (Rappel utilisateur : "il va toujours voir le site".)
        $this->redirect('/');
    }

    /**
     * Connexion Google (patients uniquement). Vrai OAuth si config/google.php est renseigne, sinon
     * fallback SIMULE (demonstration).
     */
    public function connexionGoogle(): void
    {
        if (!csrf_verify($_POST['_csrf'] ?? null)) {
            http_response_code(403);
            $this->view('errors/403');

            return;
        }

        if (GoogleOAuthService::estConfigure()) {
            $state = bin2hex(random_bytes(16));
            $_SESSION['google_state'] = $state;
            $this->redirectExterne(GoogleOAuthService::urlAutorisation($state));
        }

        $compte = PortailAuthService::connexionGoogleSimulee();
        AuditService::enregistrer('portail', 'connexion_google', "Connexion Google (simulee) patient #{$compte['id']}");
        $this->etablirSessionPatient($compte);
        $this->redirect('/');
    }

    /** Retour de Google (OAuth) : connecte un compte existant, ou lance la completion du profil. */
    public function googleCallback(): void
    {
        $state = (string) ($_GET['state'] ?? '');
        $attendu = (string) ($_SESSION['google_state'] ?? '');
        unset($_SESSION['google_state']);
        if ($state === '' || !hash_equals($attendu, $state) || !empty($_GET['error']) || empty($_GET['code'])) {
            $this->redirect('/connexion?auth=echec');
        }

        $profil = GoogleOAuthService::recupererProfil((string) $_GET['code']);
        if ($profil === null || $profil['email'] === '') {
            $this->redirect('/connexion?auth=echec');
        }

        // Compte deja lie (google_id) ou dossier existant avec cet e-mail -> connexion directe.
        $compte = Patient::trouverParGoogleId($profil['google_id']) ?? Patient::trouverParEmail($profil['email']);
        if ($compte !== null) {
            if (empty($compte['google_id'])) {
                Patient::lierGoogle((int) $compte['id'], $profil['google_id']);
            }
            Patient::enregistrerConnexionPortail((int) $compte['id']);
            AuditService::enregistrer('portail', 'connexion_google', "Connexion Google patient #{$compte['id']}");
            $this->etablirSessionPatient($compte);
            $this->redirect('/');
        }

        // Nouveau compte : la date de naissance et le sexe sont obligatoires -> ecran de completion.
        $_SESSION['google_pending'] = $profil;
        $this->redirect('/inscription/google');
    }

    /** Ecran "Completer mon inscription" apres une premiere connexion Google (nouveau patient). */
    public function inscriptionGoogleForm(): void
    {
        if (empty($_SESSION['google_pending'])) {
            $this->redirect('/connexion');
        }

        $this->view('auth/inscription-google', [
            'titre' => 'Compléter mon inscription - CHU Novacare',
            'profil' => $_SESSION['google_pending'],
            'erreurs' => [],
            'donnees' => [],
        ], 'layouts/public');
    }

    public function inscriptionGoogle(): void
    {
        if (!csrf_verify($_POST['_csrf'] ?? null)) {
            http_response_code(403);
            $this->view('errors/403');

            return;
        }
        $profil = $_SESSION['google_pending'] ?? null;
        if ($profil === null) {
            $this->redirect('/connexion');
        }

        $donnees = $_POST + ['prenom' => $profil['prenom'], 'nom' => $profil['nom']];
        $erreurs = [];
        if (trim((string) ($donnees['prenom'] ?? '')) === '') {
            $erreurs['prenom'] = 'Le prénom est obligatoire.';
        }
        if (trim((string) ($donnees['nom'] ?? '')) === '') {
            $erreurs['nom'] = 'Le nom est obligatoire.';
        }
        if (preg_match('/^\d{4}-\d{2}-\d{2}$/', (string) ($donnees['date_naissance'] ?? '')) !== 1) {
            $erreurs['date_naissance'] = 'La date de naissance est obligatoire.';
        }
        if (!in_array($donnees['sexe'] ?? '', ['M', 'F'], true)) {
            $erreurs['sexe'] = 'Le sexe est obligatoire.';
        }

        if ($erreurs !== []) {
            $this->view('auth/inscription-google', [
                'titre' => 'Compléter mon inscription - CHU Novacare',
                'profil' => $profil,
                'erreurs' => $erreurs,
                'donnees' => $_POST,
            ], 'layouts/public');

            return;
        }

        $patientId = PortailAuthService::inscrireGoogle($profil, $donnees);
        unset($_SESSION['google_pending']);
        AuditService::enregistrer('portail', 'inscription_google', "Compte patient #{$patientId} cree via Google");

        $compte = Patient::find($patientId);
        PortailMailService::bienvenue($compte);
        $this->etablirSessionPatient($compte);
        $this->redirect('/');
    }

    /** Redirection vers une URL EXTERNE (Google) sans passer par url() (qui prefixe le chemin de l'app). */
    private function redirectExterne(string $url): never
    {
        header('Location: ' . $url);
        exit;
    }

    private function rendreConnexion(string $erreur): void
    {
        $this->view('auth/connexion', [
            'titre' => 'Connexion - CHU Novacare',
            'erreur' => $erreur,
            'messageSucces' => null,
        ], 'layouts/public');
    }

    /**
     * Ouvre une session PATIENT (realm distinct du personnel : jamais de utilisateur_id, donc aucun
     * acces au back-office). Le patient est identifie par patient_id.
     *
     * @param array<string, mixed> $compte
     */
    private function etablirSessionPatient(array $compte): void
    {
        session_regenerate_id(true);
        $_SESSION['patient_id'] = (int) $compte['id'];
        $_SESSION['patient_nom_complet'] = trim(($compte['prenom'] ?? '') . ' ' . ($compte['nom'] ?? ''));
        $_SESSION['type_compte'] = 'patient';
        $_SESSION['connecte_le'] = date('Y-m-d H:i:s');
        AuditService::enregistrer('portail', 'connexion_patient', "Connexion patient #{$compte['id']}");
    }

    private function ouvrirSessionEtRediriger(int $utilisateurId, bool $seSouvenirDeMoi): void
    {
        $utilisateur = Utilisateur::findById($utilisateurId);

        if ($utilisateur === null) {
            $this->redirect('/connexion');

            return;
        }

        $exige2fa = AuthService::roleExigeDeux2fa($utilisateur['role_nom']);

        // 2FA obligatoire pour ce role mais pas encore configuree : ne PAS ouvrir de session
        // complete (aucun acces ne doit etre possible tant que le 2FA n'est pas actif), seulement
        // un marqueur temporaire identifiant qui doit terminer la configuration.
        if ($exige2fa && !(bool) $utilisateur['deux_fa_active']) {
            $_SESSION['pending_2fa_setup_utilisateur_id'] = (int) $utilisateur['id'];
            $_SESSION['pending_2fa_setup_se_souvenir'] = $seSouvenirDeMoi;
            $this->redirect('/parametres/2fa/configurer');

            return;
        }

        AuthService::etablirSession($utilisateur, $seSouvenirDeMoi);
        AuditService::enregistrer('auth', 'connexion_reussie');
        $this->redirect('/');
    }
}
