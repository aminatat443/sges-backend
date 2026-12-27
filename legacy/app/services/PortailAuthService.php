<?php

declare(strict_types=1);

namespace App\Services;

use App\Models\Patient;

/**
 * Authentification du portail patient (18/07/2026). Les patients constituent un realm distinct du
 * personnel : ils s'authentifient contre la table patients (session patient_id) et n'ont AUCUN
 * acces au back-office. Le site public est celui du CHU Novacare (etablissement 5) : les comptes
 * auto-crees y sont rattaches. La connexion Google est SIMULEE pour l'instant (identite demo fixe),
 * branchable sur le vrai OAuth ulterieurement.
 */
final class PortailAuthService
{
    /** Le site public est celui du CHU Novacare : les inscriptions patients y sont rattachees. */
    public const ETABLISSEMENT_PORTAIL = 5;

    /**
     * @param array<string, mixed> $donnees
     * @return array<string, string> erreurs par champ (vide si valide)
     */
    public static function validerInscription(array $donnees): array
    {
        $erreurs = [];

        if (trim((string) ($donnees['prenom'] ?? '')) === '') {
            $erreurs['prenom'] = 'Le prenom est obligatoire.';
        }
        if (trim((string) ($donnees['nom'] ?? '')) === '') {
            $erreurs['nom'] = 'Le nom est obligatoire.';
        }

        $email = trim((string) ($donnees['email'] ?? ''));
        if ($email === '' || filter_var($email, FILTER_VALIDATE_EMAIL) === false) {
            $erreurs['email'] = 'Adresse e-mail invalide.';
        } elseif (Patient::compteExistePourEmail($email)) {
            $erreurs['email'] = 'Un compte existe deja avec cet e-mail. Connectez-vous.';
        }

        if (($donnees['date_naissance'] ?? '') === '' || preg_match('/^\d{4}-\d{2}-\d{2}$/', (string) ($donnees['date_naissance'] ?? '')) !== 1) {
            $erreurs['date_naissance'] = 'La date de naissance est obligatoire.';
        }
        if (!in_array($donnees['sexe'] ?? '', ['M', 'F'], true)) {
            $erreurs['sexe'] = 'Le sexe est obligatoire.';
        }

        $motDePasse = (string) ($donnees['mot_de_passe'] ?? '');
        if (strlen($motDePasse) < 8) {
            $erreurs['mot_de_passe'] = 'Le mot de passe doit contenir au moins 8 caracteres.';
        } elseif ($motDePasse !== (string) ($donnees['mot_de_passe_confirmation'] ?? '')) {
            $erreurs['mot_de_passe_confirmation'] = 'Les mots de passe ne correspondent pas.';
        }

        return $erreurs;
    }

    /**
     * @param array<string, mixed> $donnees
     */
    public static function inscrire(array $donnees): int
    {
        $nom = trim((string) $donnees['nom']);
        $prenom = trim((string) $donnees['prenom']);
        $ddn = (string) $donnees['date_naissance'];
        $tel = trim((string) ($donnees['telephone'] ?? '')) !== '' ? trim((string) $donnees['telephone']) : null;
        $email = trim((string) $donnees['email']);
        $hash = password_hash((string) $donnees['mot_de_passe'], PASSWORD_DEFAULT);

        // Dossier deja present au CHU Novacare (meme identite) ? -> on relie le compte au dossier existant.
        $dossier = Patient::trouverDossierSansCompte($nom, $prenom, $ddn, self::ETABLISSEMENT_PORTAIL);
        if ($dossier !== null) {
            Patient::rattacherCompte((int) $dossier['id'], $hash, 'email', null, $email, $tel);

            return (int) $dossier['id'];
        }

        return Patient::creerCompte([
            'etablissement_id' => self::ETABLISSEMENT_PORTAIL,
            'nom' => $nom,
            'prenom' => $prenom,
            'date_naissance' => $ddn,
            'sexe' => (string) $donnees['sexe'],
            'telephone' => $tel,
            'email' => $email,
            'mot_de_passe' => $hash,
            'auth_provider' => 'email',
            'google_id' => null,
            'groupe_sanguin' => 'inconnu',
            'statut' => 'actif',
        ]);
    }

    /**
     * Inscription via Google : le compte est cree avec l'identite Google (email/nom) + la date de
     * naissance et le sexe completes par le patient (obligatoires), sans mot de passe.
     *
     * @param array<string, mixed> $profil profil Google (google_id, email)
     * @param array<string, mixed> $donnees champs completes (nom, prenom, date_naissance, sexe, telephone)
     */
    public static function inscrireGoogle(array $profil, array $donnees): int
    {
        $nom = trim((string) $donnees['nom']);
        $prenom = trim((string) $donnees['prenom']);
        $ddn = (string) $donnees['date_naissance'];
        $tel = trim((string) ($donnees['telephone'] ?? '')) !== '' ? trim((string) $donnees['telephone']) : null;
        $email = trim((string) $profil['email']);
        $googleId = (string) $profil['google_id'];

        // Le patient a-t-il deja un dossier au CHU Novacare (meme nom/prenom/date de naissance) ? -> on le relie.
        $dossier = Patient::trouverDossierSansCompte($nom, $prenom, $ddn, self::ETABLISSEMENT_PORTAIL);
        if ($dossier !== null) {
            Patient::rattacherCompte((int) $dossier['id'], null, 'google', $googleId, $email, $tel);

            return (int) $dossier['id'];
        }

        return Patient::creerCompte([
            'etablissement_id' => self::ETABLISSEMENT_PORTAIL,
            'nom' => $nom,
            'prenom' => $prenom,
            'date_naissance' => $ddn,
            'sexe' => (string) $donnees['sexe'],
            'telephone' => $tel,
            'email' => $email,
            'mot_de_passe' => null,
            'auth_provider' => 'google',
            'google_id' => $googleId,
            'groupe_sanguin' => 'inconnu',
            'statut' => 'actif',
        ]);
    }

    /**
     * @return array<string, mixed>|null le compte patient si les identifiants sont valides, sinon null
     */
    public static function authentifier(string $email, string $motDePasse): ?array
    {
        $compte = Patient::trouverCompteParEmail(trim($email));

        if ($compte === null || empty($compte['mot_de_passe']) || (int) $compte['compte_actif'] !== 1) {
            return null;
        }
        if (!password_verify($motDePasse, (string) $compte['mot_de_passe'])) {
            return null;
        }

        Patient::enregistrerConnexionPortail((int) $compte['id']);

        return $compte;
    }

    /**
     * Connexion Google SIMULEE : identite demo fixe (aucun appel OAuth reel). Cree le compte au premier
     * usage puis s'y connecte. A remplacer par le vrai flux OAuth Google quand les cles seront fournies.
     *
     * @return array<string, mixed>
     */
    public static function connexionGoogleSimulee(): array
    {
        $googleId = 'google-demo-patient';
        $compte = Patient::trouverParGoogleId($googleId);

        if ($compte === null) {
            $id = Patient::creerCompte([
                'etablissement_id' => self::ETABLISSEMENT_PORTAIL,
                'nom' => 'Ndiaye',
                'prenom' => 'Awa',
                'date_naissance' => '1996-05-12',
                'sexe' => 'F',
                'telephone' => null,
                'email' => 'awa.ndiaye.demo@gmail.com',
                'mot_de_passe' => null,
                'auth_provider' => 'google',
                'google_id' => $googleId,
                'groupe_sanguin' => 'inconnu',
                'statut' => 'actif',
            ]);
            $compte = Patient::find($id);
        }

        Patient::enregistrerConnexionPortail((int) $compte['id']);

        return $compte;
    }
}
