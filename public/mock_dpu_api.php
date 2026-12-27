<?php

declare(strict_types=1);

/**
 * Simulateur du DPU national (SENUM SA - datacenter de Diamniadio), module demo CHU Novacare.
 *
 * Fichier AUTONOME (n'utilise pas la base du SIH : il simule un serveur d'Etat distinct, avec
 * un stockage a plat dans storage/dpu/). Il :
 *   - verifie le JWT RS256 (cle publique de l'etablissement) ;
 *   - verifie la signature detachee du corps (X-DPU-Signature, openssl_verify) ;
 *   - applique l'anti-rejeu (X-DPU-Nonce unique + X-DPU-Timestamp dans une fenetre) ;
 *   - simule une coupure SENUM SA (HTTP 503) si le drapeau storage/dpu/offline.flag existe ;
 *   - POST /encounters -> 201 (enregistrement) ; GET /patients/{id}/history -> 200 (historique).
 *
 * Ne JAMAIS utiliser tel quel en production : c'est un bouchon de demonstration.
 */

const DPU_FENETRE_ANTI_REJEU = 300; // secondes

header('Content-Type: application/json; charset=utf-8');

$racine = dirname(__DIR__);
$dossierDpu = $racine . '/storage/dpu';
$cheminClePublique = $racine . '/storage/keys/dpu_public.pem';
@mkdir($dossierDpu, 0775, true);

/** Repond en JSON avec un code HTTP et arrete le script. */
function repondre(int $code, array $corps): never
{
    http_response_code($code);
    echo json_encode($corps, JSON_UNESCAPED_UNICODE | JSON_PRETTY_PRINT);
    exit;
}

/** Recupere les en-tetes HTTP de facon portable (insensible a la casse). */
function entetes(): array
{
    $resultat = [];
    if (function_exists('getallheaders')) {
        foreach (getallheaders() as $cle => $valeur) {
            $resultat[strtolower((string) $cle)] = $valeur;
        }

        return $resultat;
    }
    foreach ($_SERVER as $cle => $valeur) {
        if (str_starts_with($cle, 'HTTP_')) {
            $resultat[strtolower(str_replace('_', '-', substr($cle, 5)))] = $valeur;
        }
    }

    return $resultat;
}

// --- Simulation de coupure SENUM SA (pour la demo PWA offline / HTTP 503) ---------------------
if (is_file($dossierDpu . '/offline.flag')) {
    repondre(503, ['message' => 'SENUM SA temporairement indisponible (maintenance datacenter Diamniadio).']);
}

// --- Chargement de la cle publique de verification --------------------------------------------
if (!is_file($cheminClePublique)) {
    repondre(500, ['message' => 'Cle publique DPU absente cote serveur (storage/keys/dpu_public.pem).']);
}
$clePublique = openssl_pkey_get_public('file://' . $cheminClePublique);
if ($clePublique === false) {
    repondre(500, ['message' => 'Cle publique DPU illisible.']);
}

$h = entetes();
$corpsBrut = file_get_contents('php://input') ?: '';
$methode = $_SERVER['REQUEST_METHOD'] ?? 'GET';
$route = $_SERVER['PATH_INFO'] ?? ($_GET['route'] ?? '/');

// --- 1) Authentification JWT RS256 -----------------------------------------------------------
$auth = $h['authorization'] ?? '';
if (!preg_match('/^Bearer\s+(.+)$/i', (string) $auth, $m)) {
    repondre(401, ['message' => 'JWT manquant (en-tete Authorization: Bearer).']);
}
if (!verifierJwt($m[1], $clePublique)) {
    repondre(401, ['message' => 'JWT invalide ou expire.']);
}

// --- 2) Anti-rejeu : timestamp + nonce -------------------------------------------------------
$nonce = (string) ($h['x-dpu-nonce'] ?? '');
$timestamp = (int) ($h['x-dpu-timestamp'] ?? 0);
if ($nonce === '' || $timestamp === 0) {
    repondre(400, ['message' => 'En-tetes anti-rejeu manquants (X-DPU-Nonce / X-DPU-Timestamp).']);
}
if (abs(time() - $timestamp) > DPU_FENETRE_ANTI_REJEU) {
    repondre(401, ['message' => 'Timestamp hors fenetre : requete rejouee ou horloge desynchronisee.']);
}
if (nonceDejaVu($dossierDpu, $nonce)) {
    repondre(409, ['message' => 'Nonce deja utilise : tentative de rejeu detectee.']);
}

// --- 3) Verification de la signature detachee du corps ---------------------------------------
$signature = base64_decode((string) ($h['x-dpu-signature'] ?? ''), true);
$aVerifier = $corpsBrut . '.' . $nonce . '.' . $timestamp;
if ($signature === false || openssl_verify($aVerifier, $signature, $clePublique, OPENSSL_ALGO_SHA256) !== 1) {
    repondre(401, ['message' => 'Signature cryptographique du message invalide.']);
}
enregistrerNonce($dossierDpu, $nonce);

// --- 4) Routage ------------------------------------------------------------------------------
if ($methode === 'POST' && $route === '/encounters') {
    $encounter = json_decode($corpsBrut, true);
    if (!is_array($encounter) || empty($encounter['id_national_sante'])) {
        repondre(422, ['message' => 'Encounter invalide : id_national_sante requis.']);
    }
    $reference = 'DPU-' . strtoupper(bin2hex(random_bytes(5)));
    $enregistrement = $encounter + ['reference_dpu' => $reference, 'recu_le' => date('c')];

    $fichier = $dossierDpu . '/encounters.json';
    $tous = is_file($fichier) ? (json_decode((string) file_get_contents($fichier), true) ?: []) : [];
    $tous[] = $enregistrement;
    file_put_contents($fichier, json_encode($tous, JSON_UNESCAPED_UNICODE | JSON_PRETTY_PRINT), LOCK_EX);

    repondre(201, [
        'statut' => 'enregistre',
        'reference_dpu' => $reference,
        'id_national_sante' => $encounter['id_national_sante'],
        'message' => 'Encounter enregistre dans le DPU national.',
    ]);
}

if ($methode === 'GET' && preg_match('#^/patients/([^/]+)/history$#', (string) $route, $mm)) {
    $idNational = rawurldecode($mm[1]);
    $fichier = $dossierDpu . '/encounters.json';
    $tous = is_file($fichier) ? (json_decode((string) file_get_contents($fichier), true) ?: []) : [];
    $historique = array_values(array_filter($tous, static fn (array $e): bool => ($e['id_national_sante'] ?? null) === $idNational));

    repondre(200, [
        'id_national_sante' => $idNational,
        'nombre' => count($historique),
        'encounters' => $historique,
    ]);
}

repondre(404, ['message' => 'Route DPU inconnue : ' . $methode . ' ' . $route]);

// =============================================================================================
// Fonctions utilitaires
// =============================================================================================

/** Verifie la signature RS256 et les claims temporels/emetteur d'un JWT. */
function verifierJwt(string $jwt, \OpenSSLAsymmetricKey $clePublique): bool
{
    $parties = explode('.', $jwt);
    if (count($parties) !== 3) {
        return false;
    }
    [$h64, $p64, $s64] = $parties;
    $signature = base64UrlDecode($s64);
    if (openssl_verify($h64 . '.' . $p64, $signature, $clePublique, OPENSSL_ALGO_SHA256) !== 1) {
        return false;
    }
    $payload = json_decode(base64UrlDecode($p64), true);
    if (!is_array($payload)) {
        return false;
    }
    $maintenant = time();
    if (($payload['exp'] ?? 0) < $maintenant || ($payload['nbf'] ?? 0) > $maintenant + 60) {
        return false;
    }

    return ($payload['aud'] ?? '') === ($_ENV['DPU_AUDIENCE'] ?? 'dpu.senum.sn');
}

function nonceDejaVu(string $dossier, string $nonce): bool
{
    $nonces = chargerNonces($dossier);

    return isset($nonces[$nonce]);
}

function enregistrerNonce(string $dossier, string $nonce): void
{
    $nonces = chargerNonces($dossier);
    $limite = time() - DPU_FENETRE_ANTI_REJEU;
    // Purge des nonces expires + ajout du nouveau.
    $nonces = array_filter($nonces, static fn (int $t): bool => $t >= $limite);
    $nonces[$nonce] = time();
    file_put_contents($dossier . '/nonces.json', json_encode($nonces), LOCK_EX);
}

/** @return array<string, int> */
function chargerNonces(string $dossier): array
{
    $fichier = $dossier . '/nonces.json';

    return is_file($fichier) ? (json_decode((string) file_get_contents($fichier), true) ?: []) : [];
}

function base64UrlDecode(string $donnees): string
{
    return (string) base64_decode(strtr($donnees, '-_', '+/'), true);
}
