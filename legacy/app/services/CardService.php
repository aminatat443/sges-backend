<?php

declare(strict_types=1);

namespace App\Services;

use App\Models\CartePatient;
use InvalidArgumentException;
use RuntimeException;

/**
 * Carte Patient et QR Code (3.4.18). Perimetre "de base" documente dans
 * DATABASE_SCHEMA.md table 30 : carte numerique uniquement, jeton chiffre
 * (EncryptionService, chiffrement authentifie - ni HMAC ni cle dediee supplementaire a
 * gerer) plutot qu'un HMAC maison, ne contenant jamais de donnee medicale ou d'identite.
 */
final class CardService
{
    public static function trouverPrincipale(int $patientId): ?array
    {
        return CartePatient::trouverPrincipalePourPatient($patientId);
    }

    public static function listerHistorique(int $patientId): array
    {
        return CartePatient::listerHistoriquePourPatient($patientId);
    }

    public static function trouver(int $id): array
    {
        $carte = CartePatient::find($id);

        if ($carte === null) {
            throw new InvalidArgumentException('Carte introuvable.');
        }

        return $carte;
    }

    /**
     * Genere la premiere carte d'un patient (3.4.18, "A la creation du DPU, le systeme
     * genere automatiquement... une carte patient numerique").
     */
    public static function creerPourPatient(int $patientId): int
    {
        return self::creerVersion($patientId, 1);
    }

    /**
     * Renouvellement (perte, vol, deterioration...) : nouvelle carte (version incrementee),
     * l'ancienne est desactivee ("L'ancienne carte est automatiquement desactivee", 3.4.18).
     */
    public static function renouveler(int $patientId): int
    {
        $ancienne = CartePatient::trouverPrincipalePourPatient($patientId);
        $nouvelleVersion = $ancienne !== null ? ((int) $ancienne['version']) + 1 : 1;

        $nouvelleId = self::creerVersion($patientId, $nouvelleVersion);

        if ($ancienne !== null) {
            CartePatient::updateStatut((int) $ancienne['id'], 'desactivee');
        }

        return $nouvelleId;
    }

    /**
     * @throws TransitionInvalideException
     */
    public static function changerStatut(int $id, string $statutCible): void
    {
        $carte = self::trouver($id);
        WorkflowEngine::verifierTransition('carte_patient', $carte['statut'], $statutCible);
        CartePatient::updateStatut($id, $statutCible);
    }

    /**
     * Verifie un jeton scanne et retourne la carte correspondante si elle est active et que
     * le jeton correspond bien a sa version courante (une carte renouvelee invalide
     * automatiquement l'ancien jeton, meme si son statut n'avait pas encore ete mis a jour).
     */
    public static function verifierJeton(string $jeton): ?array
    {
        try {
            $payload = json_decode(EncryptionService::decrypt($jeton), true);
        } catch (RuntimeException) {
            return null;
        }

        if (!is_array($payload) || !isset($payload['carte_id'], $payload['patient_id'], $payload['version'])) {
            return null;
        }

        $carte = CartePatient::find((int) $payload['carte_id']);

        if (
            $carte === null
            || $carte['statut'] !== 'active'
            || (int) $carte['patient_id'] !== (int) $payload['patient_id']
            || (int) $carte['version'] !== (int) $payload['version']
        ) {
            return null;
        }

        return $carte;
    }

    private static function creerVersion(int $patientId, int $version): int
    {
        $id = CartePatient::create([
            'patient_id' => $patientId,
            'version' => $version,
            'type' => 'numerique',
            'statut' => 'active',
            'date_emission' => date('Y-m-d'),
        ]);

        $jeton = EncryptionService::encrypt(json_encode([
            'carte_id' => $id,
            'patient_id' => $patientId,
            'version' => $version,
        ]));
        CartePatient::assignerQrCode($id, $jeton);

        return $id;
    }
}
