<?php

declare(strict_types=1);

namespace App\Services;

/**
 * Paiement mobile money (Wave / Orange Money) du portail patient.
 *
 * SIMULE pour l'instant : le "fournisseur" est une page interne (espace/paiement-provider) qui imite
 * l'app Wave / Orange Money. Le flux reel est deja respecte : on redirige le patient vers une URL de
 * paiement, il paie, puis il revient sur le site (reçu). Pour brancher les VRAIES API (Wave Checkout,
 * Orange Money Web Payment), il suffira de remplacer demarrer() par l'appel qui cree une session de
 * paiement chez le fournisseur et retourne son URL de redirection (le reste du flux ne change pas).
 */
final class PaiementService
{
    /**
     * @var array<string, string>
     */
    public const MODES = ['wave' => 'Wave', 'orange_money' => 'Orange Money'];

    public static function estMode(string $mode): bool
    {
        return isset(self::MODES[$mode]);
    }

    public static function libelle(string $mode): string
    {
        return self::MODES[$mode] ?? $mode;
    }

    /**
     * Démarre un paiement et retourne le CHEMIN vers lequel rediriger le patient (page du fournisseur).
     * $type : 'rdv' | 'admission'. $reference : identifiant de l'objet a payer.
     *
     * En production : appeler ici l'API du fournisseur (montant, devise XOF, url de retour/callback) et
     * retourner l'URL de paiement renvoyée par Wave / Orange Money.
     */
    public static function demarrer(string $mode, string $type, string $reference): string
    {
        return '/espace/paiement/' . $type . '/' . rawurlencode($reference) . '?mode=' . $mode;
    }

    /** Référence de transaction (simulée). Remplacée par la référence réelle du fournisseur en prod. */
    public static function referenceTransaction(string $mode): string
    {
        return ($mode === 'wave' ? 'WAVE' : 'OM') . '-' . strtoupper(bin2hex(random_bytes(4)));
    }
}
