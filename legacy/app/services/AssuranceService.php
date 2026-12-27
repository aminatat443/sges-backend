<?php

declare(strict_types=1);

namespace App\Services;

use App\Models\AssurancePatient;
use InvalidArgumentException;

/**
 * Regles metier du module Assurances et prises en charge (3.4.13). Donnee P2 (voir note de
 * classification dans DATABASE_SCHEMA.md table 27), pas de chiffrement au repos.
 */
final class AssuranceService
{
    private const TYPES_COUVERTURE = [
        'assurance_privee', 'mutuelle', 'ipm', 'cmu', 'convention_entreprise', 'gratuite', 'paiement_personnel',
    ];

    public static function listerPourPatient(int $patientId): array
    {
        return AssurancePatient::listerPourPatient($patientId);
    }

    public static function trouver(int $id): array
    {
        $assurance = AssurancePatient::find($id);

        if ($assurance === null) {
            throw new InvalidArgumentException('Assurance introuvable.');
        }

        return $assurance;
    }

    /**
     * @return array<string, string>
     */
    public static function valider(array $donnees): array
    {
        $erreurs = [];

        if (trim($donnees['compagnie'] ?? '') === '') {
            $erreurs['compagnie'] = 'La compagnie est obligatoire.';
        }

        if (!in_array($donnees['type_couverture'] ?? '', self::TYPES_COUVERTURE, true)) {
            $erreurs['type_couverture'] = 'Le type de couverture est obligatoire.';
        }

        if (trim($donnees['numero_assure'] ?? '') === '') {
            $erreurs['numero_assure'] = 'Le numero d\'assure est obligatoire.';
        }

        if (trim($donnees['date_debut'] ?? '') === '') {
            $erreurs['date_debut'] = 'La date de debut est obligatoire.';
        }

        if (trim($donnees['date_fin'] ?? '') === '') {
            $erreurs['date_fin'] = 'La date de fin est obligatoire.';
        } elseif (
            trim($donnees['date_debut'] ?? '') !== ''
            && $donnees['date_fin'] < $donnees['date_debut']
        ) {
            $erreurs['date_fin'] = 'La date de fin ne peut pas preceder la date de debut.';
        }

        $pourcentage = trim($donnees['pourcentage_couverture'] ?? '');

        if ($pourcentage !== '' && ((int) $pourcentage < 0 || (int) $pourcentage > 100)) {
            $erreurs['pourcentage_couverture'] = 'Le pourcentage doit etre compris entre 0 et 100.';
        }

        $emailOrganisme = trim($donnees['email_organisme'] ?? '');

        if ($emailOrganisme !== '' && filter_var($emailOrganisme, FILTER_VALIDATE_EMAIL) === false) {
            $erreurs['email_organisme'] = 'Format d\'email invalide.';
        }

        return $erreurs;
    }

    public static function creer(int $patientId, array $donnees): int
    {
        $estPrincipale = !empty($donnees['principale']);

        if ($estPrincipale) {
            AssurancePatient::retrograderAncienneAssurancePrincipale($patientId, null);
        }

        return AssurancePatient::create(self::formater($donnees, $estPrincipale) + [
            'patient_id' => $patientId,
            'statut' => 'en_attente_activation',
        ]);
    }

    public static function modifier(int $id, int $patientId, array $donnees): void
    {
        $estPrincipale = !empty($donnees['principale']);

        if ($estPrincipale) {
            AssurancePatient::retrograderAncienneAssurancePrincipale($patientId, $id);
        }

        AssurancePatient::update($id, self::formater($donnees, $estPrincipale));
    }

    /**
     * @throws TransitionInvalideException
     */
    public static function changerStatut(int $id, string $statutCible): void
    {
        $assurance = self::trouver($id);
        WorkflowEngine::verifierTransition('assurance', $assurance['statut'], $statutCible);
        AssurancePatient::updateStatut($id, $statutCible);
    }

    private static function formater(array $donnees, bool $estPrincipale): array
    {
        return [
            'type_couverture' => $donnees['type_couverture'],
            'compagnie' => trim($donnees['compagnie']),
            'numero_assure' => trim($donnees['numero_assure']),
            'numero_adherent' => trim($donnees['numero_adherent'] ?? '') !== '' ? trim($donnees['numero_adherent']) : null,
            'numero_police' => trim($donnees['numero_police'] ?? '') !== '' ? trim($donnees['numero_police']) : null,
            'titulaire' => trim($donnees['titulaire'] ?? '') !== '' ? trim($donnees['titulaire']) : null,
            'date_debut' => $donnees['date_debut'],
            'date_fin' => $donnees['date_fin'],
            'pourcentage_couverture' => trim($donnees['pourcentage_couverture'] ?? '') !== '' ? (int) $donnees['pourcentage_couverture'] : null,
            'plafond_annuel' => trim($donnees['plafond_annuel'] ?? '') !== '' ? $donnees['plafond_annuel'] : null,
            'plafond_restant' => trim($donnees['plafond_restant'] ?? '') !== '' ? $donnees['plafond_restant'] : null,
            'franchise' => trim($donnees['franchise'] ?? '') !== '' ? $donnees['franchise'] : null,
            'conditions_particulieres' => trim($donnees['conditions_particulieres'] ?? '') !== '' ? trim($donnees['conditions_particulieres']) : null,
            'commentaires' => trim($donnees['commentaires'] ?? '') !== '' ? trim($donnees['commentaires']) : null,
            'nom_organisme' => trim($donnees['nom_organisme'] ?? '') !== '' ? trim($donnees['nom_organisme']) : null,
            'telephone_organisme' => trim($donnees['telephone_organisme'] ?? '') !== '' ? trim($donnees['telephone_organisme']) : null,
            'email_organisme' => trim($donnees['email_organisme'] ?? '') !== '' ? trim($donnees['email_organisme']) : null,
            'autorisation_requise' => !empty($donnees['autorisation_requise']) ? 1 : 0,
            'autorisation_numero' => trim($donnees['autorisation_numero'] ?? '') !== '' ? trim($donnees['autorisation_numero']) : null,
            'autorisation_date' => trim($donnees['autorisation_date'] ?? '') !== '' ? $donnees['autorisation_date'] : null,
            'autorisation_validite' => trim($donnees['autorisation_validite'] ?? '') !== '' ? $donnees['autorisation_validite'] : null,
            'autorisation_montant' => trim($donnees['autorisation_montant'] ?? '') !== '' ? $donnees['autorisation_montant'] : null,
            'principale' => $estPrincipale ? 1 : 0,
        ];
    }
}
