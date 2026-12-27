<?php

declare(strict_types=1);

namespace App\Controllers\Api;

use App\Models\JetonRafraichissement;
use App\Models\Utilisateur;
use App\Services\AuthService;
use App\Services\JsonResponse;
use App\Services\JwtService;

final class AuthController
{
    public function login(): void
    {
        $donnees = $this->corpsJson();
        $email = trim((string) ($donnees['email'] ?? ''));
        $motDePasse = (string) ($donnees['password'] ?? '');
        $ip = $_SERVER['REMOTE_ADDR'] ?? '0.0.0.0';
        $userAgent = $_SERVER['HTTP_USER_AGENT'] ?? null;

        if ($email === '' || $motDePasse === '') {
            JsonResponse::send(['message' => 'email et password sont obligatoires.'], 422);

            return;
        }

        $resultat = AuthService::tenterConnexion($email, $motDePasse, $ip, $userAgent);

        if ($resultat['statut'] === 'requiert_2fa') {
            $code = trim((string) ($donnees['code'] ?? ''));

            if ($code === '' || !AuthService::verifierCode2fa($resultat['utilisateur'], $code, $ip, $userAgent)) {
                JsonResponse::send(['message' => 'Code de double authentification requis.', 'requiert_2fa' => true], 401);

                return;
            }

            $this->emettreReponseJetons($resultat['utilisateur'], $ip, $userAgent);

            return;
        }

        if ($resultat['statut'] !== 'succes') {
            JsonResponse::send(['message' => 'Identifiants invalides.'], 401);

            return;
        }

        $utilisateur = $resultat['utilisateur'];
        $this->emettreReponseJetons($utilisateur, $ip, $userAgent);
    }

    public function logout(): void
    {
        $utilisateurId = $this->utilisateurIdDepuisJeton();

        if ($utilisateurId === null) {
            JsonResponse::send(['message' => 'Non authentifie.'], 401);

            return;
        }

        JetonRafraichissement::revokeAllForUser($utilisateurId);
        JsonResponse::send(['message' => 'Deconnexion reussie.']);
    }

    public function profile(): void
    {
        $utilisateurId = $this->utilisateurIdDepuisJeton();

        if ($utilisateurId === null) {
            JsonResponse::send(['message' => 'Non authentifie.'], 401);

            return;
        }

        $utilisateur = Utilisateur::findById($utilisateurId);

        if ($utilisateur === null) {
            JsonResponse::send(['message' => 'Utilisateur introuvable.'], 404);

            return;
        }

        JsonResponse::send([
            'id' => (int) $utilisateur['id'],
            'nom' => $utilisateur['nom'],
            'prenom' => $utilisateur['prenom'],
            'email' => $utilisateur['email'],
            'role' => $utilisateur['role_nom'],
            'etablissement_id' => (int) $utilisateur['etablissement_id'],
        ]);
    }

    private function emettreReponseJetons(array $utilisateur, string $ip, ?string $userAgent): void
    {
        $accessToken = JwtService::emettreAccessToken(
            (int) $utilisateur['id'],
            $utilisateur['role_nom'],
            (int) $utilisateur['etablissement_id']
        );
        $refreshToken = JwtService::emettreRefreshToken((int) $utilisateur['id'], $userAgent, $ip);

        JsonResponse::send([
            'access_token' => $accessToken,
            'refresh_token' => $refreshToken,
            'utilisateur' => [
                'id' => (int) $utilisateur['id'],
                'nom' => $utilisateur['nom'],
                'prenom' => $utilisateur['prenom'],
                'email' => $utilisateur['email'],
                'role' => $utilisateur['role_nom'],
                'etablissement_id' => (int) $utilisateur['etablissement_id'],
            ],
        ]);
    }

    private function corpsJson(): array
    {
        $brut = file_get_contents('php://input');
        $decode = json_decode($brut ?: '[]', true);

        return is_array($decode) ? $decode : [];
    }

    private function utilisateurIdDepuisJeton(): ?int
    {
        $entete = $_SERVER['HTTP_AUTHORIZATION'] ?? '';

        if (!str_starts_with($entete, 'Bearer ')) {
            return null;
        }

        $jeton = substr($entete, 7);

        try {
            $payload = JwtService::verifierAccessToken($jeton);
        } catch (\RuntimeException) {
            return null;
        }

        return isset($payload['sub']) ? (int) $payload['sub'] : null;
    }
}
