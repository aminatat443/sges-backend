<?php

declare(strict_types=1);

namespace App\Services;

use App\Models\Etablissement;
use App\Models\TentativeConnexion;
use App\Models\Utilisateur;

final class AuthService
{
    private const FENETRE_MINUTES = 15;
    private const MAX_TENTATIVES = 5;
    private const ROLES_2FA_OBLIGATOIRE = ['super_administrateur', 'administrateur_etablissement', 'comptable'];

    /**
     * @return array{statut: string, utilisateur?: array, delai_minutes?: int}
     * statut : 'succes' | 'requiert_2fa' | 'verrouille' | 'echec_identifiants' | 'compte_inactif' | 'etablissement_inactif'
     */
    public static function tenterConnexion(string $email, string $motDePasse, string $ip, ?string $userAgent): array
    {
        $email = mb_strtolower(trim($email));

        $echecsRecents = TentativeConnexion::compterEchecsRecents($email, $ip, self::FENETRE_MINUTES);
        if ($echecsRecents >= self::MAX_TENTATIVES) {
            return ['statut' => 'verrouille', 'delai_minutes' => self::delaiVerrouillage($echecsRecents)];
        }

        $utilisateur = Utilisateur::findByEmail($email);

        if ($utilisateur === null || !password_verify($motDePasse, $utilisateur['mot_de_passe'])) {
            TentativeConnexion::enregistrer($email, $ip, false, $userAgent);

            return ['statut' => 'echec_identifiants'];
        }

        if ($utilisateur['statut'] !== 'actif') {
            TentativeConnexion::enregistrer($email, $ip, false, $userAgent);

            return ['statut' => 'compte_inactif'];
        }

        $etablissement = Etablissement::find((int) $utilisateur['etablissement_id']);
        if ($etablissement === null || $etablissement['statut'] !== 'actif') {
            TentativeConnexion::enregistrer($email, $ip, false, $userAgent);

            return ['statut' => 'etablissement_inactif'];
        }

        if ((bool) $utilisateur['deux_fa_active']) {
            return ['statut' => 'requiert_2fa', 'utilisateur' => $utilisateur];
        }

        TentativeConnexion::enregistrer($email, $ip, true, $userAgent);
        Utilisateur::updateDerniereConnexion((int) $utilisateur['id']);

        return ['statut' => 'succes', 'utilisateur' => $utilisateur];
    }

    public static function verifierCode2fa(array $utilisateur, string $code, string $ip, ?string $userAgent): bool
    {
        if ($utilisateur['secret_2fa'] === null) {
            return false;
        }

        $secretDechiffre = EncryptionService::decrypt($utilisateur['secret_2fa']);
        $valide = TotpService::verifier($secretDechiffre, $code);

        TentativeConnexion::enregistrer($utilisateur['email'], $ip, $valide, $userAgent);

        if ($valide) {
            Utilisateur::updateDerniereConnexion((int) $utilisateur['id']);
        }

        return $valide;
    }

    public static function roleExigeDeux2fa(string $roleNom): bool
    {
        return in_array($roleNom, self::ROLES_2FA_OBLIGATOIRE, true);
    }

    /**
     * Etablit une session pleinement authentifiee (a n'appeler qu'une fois toutes les
     * verifications - mot de passe, statut, 2FA si obligatoire - effectuees avec succes).
     */
    public static function etablirSession(array $utilisateur, bool $seSouvenirDeMoi): void
    {
        // Prevention de la fixation de session (SECURITY.md 4.4).
        session_regenerate_id(true);

        if ($seSouvenirDeMoi) {
            $parametres = session_get_cookie_params();
            setcookie(session_name(), session_id(), [
                'expires' => time() + 30 * 24 * 60 * 60,
                'path' => $parametres['path'],
                'secure' => $parametres['secure'],
                'httponly' => $parametres['httponly'],
                'samesite' => $parametres['samesite'],
            ]);
        }

        $_SESSION['utilisateur_id'] = $utilisateur['id'];
        $_SESSION['nom_complet'] = $utilisateur['prenom'] . ' ' . $utilisateur['nom'];
        $_SESSION['role'] = $utilisateur['role_nom'];
        $_SESSION['role_id'] = $utilisateur['role_id'];
        $_SESSION['etablissement_id'] = $utilisateur['etablissement_id'];
        $_SESSION['connecte_le'] = date('Y-m-d H:i:s');

        $_SESSION['jwt_access_token'] = JwtService::emettreAccessToken(
            (int) $utilisateur['id'],
            $utilisateur['role_nom'],
            (int) $utilisateur['etablissement_id']
        );

        $ip = $_SERVER['REMOTE_ADDR'] ?? '0.0.0.0';
        $userAgent = $_SERVER['HTTP_USER_AGENT'] ?? null;
        $refreshToken = JwtService::emettreRefreshToken((int) $utilisateur['id'], $userAgent, $ip);

        setcookie('refresh_token', $refreshToken, [
            'expires' => time() + 1209600,
            'path' => '/',
            'secure' => ($_SERVER['HTTPS'] ?? '') === 'on',
            'httponly' => true,
            'samesite' => 'Lax',
        ]);
    }

    private static function delaiVerrouillage(int $echecsRecents): int
    {
        return match (true) {
            $echecsRecents < 10 => 1,
            $echecsRecents < 15 => 5,
            default => 15,
        };
    }
}
