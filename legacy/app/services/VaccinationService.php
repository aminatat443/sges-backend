<?php

declare(strict_types=1);

namespace App\Services;

use App\Models\Vaccination;
use InvalidArgumentException;

/**
 * Regles metier du module Vaccinations (3.4.10). Donnee P2 (SECURITY.md section 3,
 * voir note de classification dans DATABASE_SCHEMA.md table 25) : pas de chiffrement au
 * repos ici, contrairement aux allergies/antecedents (tache 2.2).
 */
final class VaccinationService
{
    private const TYPES = ['pev', 'voyage', 'professionnelle', 'personnalisee'];
    private const VOIES = ['intramusculaire', 'sous_cutanee', 'intradermique', 'orale', 'intranasale', 'autre'];

    // "archive" n'est pas un statut clinique ici : l'archivage est un Soft Delete reel
    // (Vaccination::archiver(), colonne deleted_at), independant de ce champ.
    private const STATUTS = ['administree', 'planifiee', 'reportee', 'annulee', 'incident_vaccinal'];

    public static function listerPourPatient(int $patientId): array
    {
        return Vaccination::listerPourPatient($patientId);
    }

    public static function trouver(int $id): array
    {
        $vaccination = Vaccination::find($id);

        if ($vaccination === null) {
            throw new InvalidArgumentException('Vaccination introuvable.');
        }

        return $vaccination;
    }

    /**
     * @return array<string, string>
     */
    public static function valider(array $donnees): array
    {
        $erreurs = [];

        if (trim($donnees['vaccin'] ?? '') === '') {
            $erreurs['vaccin'] = 'Le nom du vaccin est obligatoire.';
        }

        if (!in_array($donnees['type_vaccination'] ?? '', self::TYPES, true)) {
            $erreurs['type_vaccination'] = 'Le type de vaccination est obligatoire.';
        }

        if (trim($donnees['dose'] ?? '') === '') {
            $erreurs['dose'] = 'La dose est obligatoire.';
        }

        if (trim($donnees['date_administration'] ?? '') === '') {
            $erreurs['date_administration'] = 'La date est obligatoire.';
        }

        if (trim($donnees['numero_lot'] ?? '') === '') {
            $erreurs['numero_lot'] = 'Le numero de lot est obligatoire.';
        }

        if ((int) ($donnees['professionnel_id'] ?? 0) <= 0) {
            $erreurs['professionnel_id'] = 'Le professionnel vaccinateur est obligatoire.';
        }

        if (!in_array($donnees['statut'] ?? '', self::STATUTS, true)) {
            $erreurs['statut'] = 'Le statut est obligatoire.';
        }

        if (
            trim($donnees['voie_administration'] ?? '') !== ''
            && !in_array($donnees['voie_administration'], self::VOIES, true)
        ) {
            $erreurs['voie_administration'] = 'Voie d\'administration invalide.';
        }

        return $erreurs;
    }

    public static function creer(int $patientId, array $donnees, int $etablissementId): int
    {
        return Vaccination::create(self::formater($donnees) + [
            'patient_id' => $patientId,
            'etablissement_id' => $etablissementId,
        ]);
    }

    public static function modifier(int $id, array $donnees, int $etablissementId): void
    {
        Vaccination::update($id, self::formater($donnees) + ['etablissement_id' => $etablissementId]);
    }

    /**
     * @throws TransitionInvalideException
     */
    public static function changerStatut(int $id, string $statutCible): void
    {
        $vaccination = self::trouver($id);
        WorkflowEngine::verifierTransition('vaccination', $vaccination['statut'], $statutCible);
        Vaccination::updateStatut($id, $statutCible);
    }

    public static function archiver(int $id): void
    {
        Vaccination::archiver($id);
    }

    private static function formater(array $donnees): array
    {
        return [
            'type_vaccination' => $donnees['type_vaccination'],
            'vaccin' => trim($donnees['vaccin']),
            'dose' => trim($donnees['dose']),
            'numero_dose' => trim($donnees['numero_dose'] ?? '') !== '' ? (int) $donnees['numero_dose'] : null,
            'date_administration' => $donnees['date_administration'],
            'heure' => trim($donnees['heure'] ?? '') !== '' ? $donnees['heure'] : null,
            'professionnel_id' => (int) $donnees['professionnel_id'],
            'numero_lot' => trim($donnees['numero_lot']),
            'fabricant' => trim($donnees['fabricant'] ?? '') !== '' ? trim($donnees['fabricant']) : null,
            'date_expiration_lot' => trim($donnees['date_expiration_lot'] ?? '') !== '' ? $donnees['date_expiration_lot'] : null,
            'voie_administration' => trim($donnees['voie_administration'] ?? '') !== '' ? $donnees['voie_administration'] : null,
            'site_injection' => trim($donnees['site_injection'] ?? '') !== '' ? trim($donnees['site_injection']) : null,
            'observations' => trim($donnees['observations'] ?? '') !== '' ? trim($donnees['observations']) : null,
            'effets_secondaires' => trim($donnees['effets_secondaires'] ?? '') !== '' ? trim($donnees['effets_secondaires']) : null,
            'statut' => $donnees['statut'],
        ];
    }
}
