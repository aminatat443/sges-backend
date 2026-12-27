<?php

declare(strict_types=1);

namespace App\Services;

/**
 * Connexion / inscription patient avec Google (OAuth 2.0 + OpenID Connect).
 *
 * Flux : le patient est redirige vers Google (urlAutorisation) -> Google le renvoie sur
 * /connexion/google/callback avec un code -> on echange le code contre un jeton (recupererProfil)
 * -> on lit e-mail/prenom/nom (userinfo) et, si possible, la date de naissance (People API).
 *
 * Tant que config/google.php n'a pas de client_id/secret, estConfigure() renvoie false : l'appelant
 * retombe alors sur la connexion Google SIMULEE.
 */
final class GoogleOAuthService
{
    private const SCOPES = 'openid email profile';

    /** @var array<string, mixed>|null */
    private static ?array $config = null;

    /**
     * @return array<string, mixed>
     */
    private static function config(): array
    {
        if (self::$config === null) {
            $fichier = SGES_ROOT . '/backend/config/google.php';
            self::$config = is_file($fichier) ? (array) require $fichier : [];
        }

        return self::$config;
    }

    public static function estConfigure(): bool
    {
        $c = self::config();

        return !empty($c['client_id']) && !empty($c['client_secret']);
    }

    public static function redirectUri(): string
    {
        $c = self::config();
        if (!empty($c['redirect_uri'])) {
            return (string) $c['redirect_uri'];
        }
        $scheme = (($_SERVER['HTTPS'] ?? '') === 'on') ? 'https' : 'http';
        $host = (string) ($_SERVER['HTTP_HOST'] ?? 'localhost');

        return $scheme . '://' . $host . url('/connexion/google/callback');
    }

    public static function urlAutorisation(string $state): string
    {
        $c = self::config();
        $params = [
            'client_id' => (string) $c['client_id'],
            'redirect_uri' => self::redirectUri(),
            'response_type' => 'code',
            'scope' => self::SCOPES,
            'state' => $state,
            'access_type' => 'online',
            'prompt' => 'select_account',
        ];

        return 'https://accounts.google.com/o/oauth2/v2/auth?' . http_build_query($params);
    }

    /**
     * Echange le code d'autorisation et retourne le profil, ou null en cas d'echec.
     *
     * @return array{google_id:string, email:string, prenom:string, nom:string, date_naissance:?string}|null
     */
    public static function recupererProfil(string $code): ?array
    {
        $c = self::config();

        $token = self::poster('https://oauth2.googleapis.com/token', [
            'code' => $code,
            'client_id' => (string) $c['client_id'],
            'client_secret' => (string) $c['client_secret'],
            'redirect_uri' => self::redirectUri(),
            'grant_type' => 'authorization_code',
        ]);
        if (empty($token['access_token'])) {
            return null;
        }
        $accessToken = (string) $token['access_token'];

        $u = self::lire('https://openidconnect.googleapis.com/v1/userinfo', $accessToken);
        if (empty($u['email'])) {
            return null;
        }

        // La date de naissance N'EST PAS demandee a Google (scope sensible / peu fiable) : elle est
        // saisie par le patient a l'etape de completion, ce qui sert aussi a relier son dossier.
        return [
            'google_id' => (string) ($u['sub'] ?? ''),
            'email' => (string) $u['email'],
            'prenom' => (string) ($u['given_name'] ?? ''),
            'nom' => (string) ($u['family_name'] ?? ''),
            'date_naissance' => null,
        ];
    }

    /**
     * Localise un fichier CA (verification SSL). Sous XAMPP/Windows, le PHP d'Apache (C:/php) n'a
     * souvent pas de curl.cainfo : on pointe alors un bundle CA (copie dans storage/), sinon les
     * requetes HTTPS vers Google echouent silencieusement ("unable to get local issuer certificate").
     */
    private static function caBundle(): ?string
    {
        $candidats = [
            SGES_ROOT . '/backend/storage/cacert.pem',
            'C:/xampp/apache/bin/curl-ca-bundle.crt',
            (string) ini_get('curl.cainfo'),
            (string) ini_get('openssl.cafile'),
        ];
        foreach ($candidats as $chemin) {
            if ($chemin !== '' && is_file($chemin)) {
                return $chemin;
            }
        }

        return null;
    }

    /**
     * @param array<int, mixed> $options
     * @return array<string, mixed>
     */
    private static function requeter(string $url, array $options): array
    {
        $ch = curl_init($url);
        $ca = self::caBundle();
        if ($ca !== null) {
            $options[CURLOPT_CAINFO] = $ca;
        }
        curl_setopt_array($ch, $options + [CURLOPT_RETURNTRANSFER => true, CURLOPT_TIMEOUT => 15]);
        $reponse = curl_exec($ch);
        $erreur = curl_error($ch);
        curl_close($ch);

        if (!is_string($reponse) || $reponse === '') {
            if ($erreur !== '') {
                error_log('[GoogleOAuth] curl: ' . $erreur . ' (' . $url . ')');
            }

            return [];
        }

        return (array) (json_decode($reponse, true) ?: []);
    }

    /**
     * @param array<string, string> $donnees
     * @return array<string, mixed>
     */
    private static function poster(string $url, array $donnees): array
    {
        return self::requeter($url, [
            CURLOPT_POST => true,
            CURLOPT_POSTFIELDS => http_build_query($donnees),
            CURLOPT_HTTPHEADER => ['Accept: application/json'],
        ]);
    }

    /**
     * @return array<string, mixed>
     */
    private static function lire(string $url, string $accessToken): array
    {
        return self::requeter($url, [
            CURLOPT_HTTPHEADER => ['Authorization: Bearer ' . $accessToken, 'Accept: application/json'],
        ]);
    }
}
