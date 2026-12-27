<?php

declare(strict_types=1);

namespace App\Services;

/**
 * Client de communication securisee vers le DPU national (Dossier Patient Unique) de l'Etat,
 * simule par le datacenter de Diamniadio (SENUM SA) - voir backend/public/mock_dpu_api.php.
 *
 * Securite de transport (module demo CHU Novacare, 16/07/2026) :
 *   - Authentification par JWT signe RS256 (cle privee de l'etablissement) en Bearer ;
 *   - Signature cryptographique DETACHEE du corps (openssl_sign, SHA-256/RSA) en en-tete
 *     X-DPU-Signature, verifiee cote serveur avec la cle publique ;
 *   - Anti-rejeu (replay) : en-tetes X-DPU-Nonce (aleatoire unique) + X-DPU-Timestamp.
 *
 * Aucune exception technique n'est propagee a l'appelant (CLAUDE.md §14) : les erreurs
 * (cle absente, reseau, coupure SENUM SA) sont journalisees et retournees sous forme de
 * tableau structure ['ok' => bool, 'code' => int, 'corps' => array, 'erreur' => ?string].
 */
final class DpuServiceClient
{
    /** Fenetre d'acceptation du timestamp par le serveur (anti-rejeu), en secondes. */
    private const FENETRE_ANTI_REJEU = 300;

    private string $baseUrl;
    private string $cheminClePrivee;
    private string $emetteur;
    private string $audience;
    private string $keyId;

    public function __construct(
        ?string $baseUrl = null,
        ?string $cheminClePrivee = null,
        ?string $emetteur = null,
        ?string $audience = null,
        ?string $keyId = null,
    ) {
        // Valeurs par defaut surchargeable via .env (aucun secret en dur).
        $scheme = (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off') ? 'https' : 'http';
        $host = $_SERVER['HTTP_HOST'] ?? 'localhost';
        $basePath = defined('BASE_PATH') ? BASE_PATH : '';
        $defaultUrl = $scheme . '://' . $host . $basePath . '/mock_dpu_api.php';
        $this->baseUrl = rtrim($baseUrl ?? ($_ENV['DPU_API_URL'] ?? $defaultUrl), '/');
        $this->cheminClePrivee = $cheminClePrivee ?? ($_ENV['DPU_CLE_PRIVEE'] ?? SGES_ROOT . '/backend/storage/keys/dpu_private.pem');
        $this->emetteur = $emetteur ?? ($_ENV['DPU_EMETTEUR'] ?? 'sges.chu-fann.sn');
        $this->audience = $audience ?? ($_ENV['DPU_AUDIENCE'] ?? 'dpu.senum.sn');
        $this->keyId = $keyId ?? ($_ENV['DPU_KEY_ID'] ?? 'chu-fann-2026');
    }

    /**
     * Transmet un resume clinique (Encounter) au DPU national. HTTP 201 attendu en cas de succes.
     *
     * @param array<string, mixed> $encounter Resume normalise (patient, acte, praticien, diagnostic...).
     * @return array{ok: bool, code: int, corps: array<string, mixed>, erreur: ?string}
     */
    public function envoyerEncounter(array $encounter): array
    {
        return $this->requete('POST', '/encounters', $encounter);
    }

    /**
     * Recupere l'historique officiel d'un patient depuis le DPU national. HTTP 200 attendu.
     *
     * @return array{ok: bool, code: int, corps: array<string, mixed>, erreur: ?string}
     */
    public function recupererHistorique(string $idNationalSante): array
    {
        return $this->requete('GET', '/patients/' . rawurlencode($idNationalSante) . '/history', null);
    }

    /**
     * Effectue la requete signee vers le DPU. Le corps (pour POST) est signe de facon detachee.
     *
     * @param array<string, mixed>|null $corps
     * @return array{ok: bool, code: int, corps: array<string, mixed>, erreur: ?string}
     */
    private function requete(string $methode, string $chemin, ?array $corps): array
    {
        $clePrivee = $this->chargerClePrivee();
        if ($clePrivee === null) {
            return $this->echec(0, "Cle privee DPU introuvable ou illisible ({$this->cheminClePrivee}).");
        }

        $corpsJson = $corps === null ? '' : json_encode($corps, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
        $nonce = bin2hex(random_bytes(16));
        $timestamp = (string) time();

        // Signature detachee du corps (openssl_sign RSA + SHA-256), encodee en base64.
        $signature = '';
        if (!openssl_sign($corpsJson . '.' . $nonce . '.' . $timestamp, $signatureBrute, $clePrivee, OPENSSL_ALGO_SHA256)) {
            return $this->echec(0, 'Echec de la signature cryptographique du message.');
        }
        $signature = base64_encode($signatureBrute);

        $jwt = $this->genererJwt($clePrivee);
        if ($jwt === null) {
            return $this->echec(0, 'Echec de generation du JWT RS256.');
        }

        $entetes = [
            'Content-Type: application/json',
            'Accept: application/json',
            'Authorization: Bearer ' . $jwt,
            'X-DPU-KeyId: ' . $this->keyId,
            'X-DPU-Nonce: ' . $nonce,
            'X-DPU-Timestamp: ' . $timestamp,
            'X-DPU-Signature: ' . $signature,
        ];

        return $this->executerCurl($methode, $this->baseUrl . $chemin, $corpsJson, $entetes);
    }

    /**
     * Genere un JWT signe RS256 (header.payload.signature) pour l'authentification.
     */
    private function genererJwt(\OpenSSLAsymmetricKey $clePrivee): ?string
    {
        $maintenant = time();
        $header = ['alg' => 'RS256', 'typ' => 'JWT', 'kid' => $this->keyId];
        $payload = [
            'iss' => $this->emetteur,
            'aud' => $this->audience,
            'iat' => $maintenant,
            'nbf' => $maintenant,
            'exp' => $maintenant + self::FENETRE_ANTI_REJEU,
            'jti' => bin2hex(random_bytes(8)),
        ];

        $segments = [
            $this->base64UrlEncode(json_encode($header, JSON_UNESCAPED_SLASHES)),
            $this->base64UrlEncode(json_encode($payload, JSON_UNESCAPED_SLASHES)),
        ];
        $aSigner = implode('.', $segments);

        if (!openssl_sign($aSigner, $signature, $clePrivee, OPENSSL_ALGO_SHA256)) {
            return null;
        }

        return $aSigner . '.' . $this->base64UrlEncode($signature);
    }

    /**
     * @return array{ok: bool, code: int, corps: array<string, mixed>, erreur: ?string}
     */
    private function executerCurl(string $methode, string $url, string $corpsJson, array $entetes): array
    {
        $ch = curl_init();
        curl_setopt_array($ch, [
            CURLOPT_URL => $url,
            CURLOPT_CUSTOMREQUEST => $methode,
            CURLOPT_RETURNTRANSFER => true,
            CURLOPT_TIMEOUT => 15,
            CURLOPT_CONNECTTIMEOUT => 8,
            CURLOPT_HTTPHEADER => $entetes,
            // En production, ces deux options DOIVENT rester a true (TLS reel du datacenter).
            CURLOPT_SSL_VERIFYPEER => filter_var($_ENV['DPU_VERIFY_TLS'] ?? 'true', FILTER_VALIDATE_BOOL),
            CURLOPT_SSL_VERIFYHOST => 2,
        ]);
        if ($methode === 'POST') {
            curl_setopt($ch, CURLOPT_POSTFIELDS, $corpsJson);
        }

        $reponse = curl_exec($ch);
        $code = (int) curl_getinfo($ch, CURLINFO_HTTP_CODE);
        $erreurCurl = curl_error($ch);
        curl_close($ch);

        if ($reponse === false) {
            // 503 signale par le mock = SENUM SA indisponible ; erreur reseau = coupure.
            return $this->echec(0, 'Communication DPU impossible : ' . ($erreurCurl !== '' ? $erreurCurl : 'reponse vide'));
        }

        $corps = json_decode((string) $reponse, true);
        $corps = is_array($corps) ? $corps : ['brut' => (string) $reponse];

        return [
            'ok' => $code >= 200 && $code < 300,
            'code' => $code,
            'corps' => $corps,
            'erreur' => $code >= 200 && $code < 300 ? null : ($corps['message'] ?? "Code HTTP {$code}"),
        ];
    }

    private function chargerClePrivee(): ?\OpenSSLAsymmetricKey
    {
        if (!is_file($this->cheminClePrivee) || !is_readable($this->cheminClePrivee)) {
            return null;
        }
        $cle = openssl_pkey_get_private('file://' . $this->cheminClePrivee);

        return $cle === false ? null : $cle;
    }

    private function base64UrlEncode(string $donnees): string
    {
        return rtrim(strtr(base64_encode($donnees), '+/', '-_'), '=');
    }

    /**
     * @return array{ok: bool, code: int, corps: array<string, mixed>, erreur: string}
     */
    private function echec(int $code, string $message): array
    {
        // Journalisation technique (jamais exposee brute a l'utilisateur, CLAUDE.md §14).
        error_log('[DpuServiceClient] ' . $message);

        return ['ok' => false, 'code' => $code, 'corps' => [], 'erreur' => $message];
    }
}
