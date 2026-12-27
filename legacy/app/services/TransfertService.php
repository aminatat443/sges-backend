<?php

declare(strict_types=1);

namespace App\Services;

use App\Models\Patient;
use App\Models\TransfertDossier;
use InvalidArgumentException;

/**
 * Transfert inter-etablissements (3.4.15). Perimetre "de base" documente dans
 * DATABASE_SCHEMA.md table 19 : le transfert reattache simplement le patient a
 * l'etablissement destinataire, tout l'historique deja construit suit automatiquement
 * (references par patient_id, jamais par etablissement_id).
 */
final class TransfertService
{
    private const PRIORITES = ['normale', 'rapide', 'urgente', 'critique'];

    public static function listerPourPatient(int $patientId): array
    {
        return TransfertDossier::listerPourPatient($patientId);
    }

    public static function listerPourEtablissement(int $etablissementId): array
    {
        return TransfertDossier::listerPourEtablissement($etablissementId);
    }

    public static function trouver(int $id): array
    {
        $transfert = TransfertDossier::find($id);

        if ($transfert === null) {
            throw new InvalidArgumentException('Transfert introuvable.');
        }

        return $transfert;
    }

    public static function trouverComplet(int $id): array
    {
        $transfert = TransfertDossier::findComplet($id);

        if ($transfert === null) {
            throw new InvalidArgumentException('Transfert introuvable.');
        }

        return $transfert;
    }

    /**
     * @return array<string, string>
     */
    public static function valider(array $donnees, int $etablissementSourceId): array
    {
        $erreurs = [];

        $destinataireId = (int) ($donnees['etablissement_destinataire_id'] ?? 0);

        if ($destinataireId <= 0) {
            $erreurs['etablissement_destinataire_id'] = 'L\'etablissement destinataire est obligatoire.';
        } elseif ($destinataireId === $etablissementSourceId) {
            $erreurs['etablissement_destinataire_id'] = 'L\'etablissement destinataire doit etre different de l\'etablissement d\'origine.';
        }

        if (trim($donnees['motif'] ?? '') === '') {
            $erreurs['motif'] = 'Le motif est obligatoire.';
        }

        if (!in_array($donnees['priorite'] ?? '', self::PRIORITES, true)) {
            $erreurs['priorite'] = 'La priorite est obligatoire.';
        }

        return $erreurs;
    }

    public static function creer(int $patientId, int $etablissementSourceId, array $donnees, int $demandePar): int
    {
        return TransfertDossier::create([
            'patient_id' => $patientId,
            'etablissement_source_id' => $etablissementSourceId,
            'etablissement_destinataire_id' => (int) $donnees['etablissement_destinataire_id'],
            'demande_par' => $demandePar,
            'medecin_destinataire_id' => null,
            'motif' => trim($donnees['motif']),
            'priorite' => $donnees['priorite'],
            'observations' => trim($donnees['observations'] ?? '') !== '' ? trim($donnees['observations']) : null,
            'consentement_donne' => !empty($donnees['consentement_donne']) ? 1 : 0,
            'consentement_date' => !empty($donnees['consentement_donne']) ? date('Y-m-d') : null,
            'statut' => 'en_attente',
            'date_demande' => date('Y-m-d'),
        ]);
    }

    /**
     * @throws TransitionInvalideException
     */
    public static function accepter(int $id, int $renduPar): void
    {
        $transfert = self::trouver($id);
        WorkflowEngine::verifierTransition('transfert', $transfert['statut'], 'accepte');

        TransfertDossier::repondre($id, 'accepte', null, $renduPar);
        Patient::reassignerEtablissement((int) $transfert['patient_id'], (int) $transfert['etablissement_destinataire_id']);
    }

    /**
     * @throws TransitionInvalideException
     */
    public static function refuser(int $id, string $motifRefus, int $renduPar): void
    {
        $transfert = self::trouver($id);
        WorkflowEngine::verifierTransition('transfert', $transfert['statut'], 'refuse');

        TransfertDossier::repondre($id, 'refuse', trim($motifRefus), $renduPar);
    }

    /**
     * @throws TransitionInvalideException
     */
    public static function annuler(int $id): void
    {
        $transfert = self::trouver($id);
        WorkflowEngine::verifierTransition('transfert', $transfert['statut'], 'annule');

        TransfertDossier::annuler($id);
    }
}
