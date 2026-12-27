<?php

declare(strict_types=1);

namespace App\Services;

use App\Models\Antecedent;
use InvalidArgumentException;

/**
 * Seul point de chiffrement/dechiffrement des champs sensibles de l'antecedent
 * (SECURITY.md 6.2). Le modele ne manipule que des chaines deja chiffrees.
 */
final class AntecedentService
{
    private const CHAMPS_CHIFFRES = ['libelle', 'commentaires'];

    private const CATEGORIES = ['maladie_chronique', 'chirurgie', 'antecedent_familial', 'psychiatrique', 'obstetrical'];

    // "archive" est un statut terminal (WorkflowEngine) : il ne peut etre atteint que via la
    // route dediee /archiver, jamais via le formulaire de creation/modification standard.
    private const STATUTS = ['actif', 'resolu', 'sous_surveillance', 'critique'];

    public static function listerPourPatient(int $patientId): array
    {
        return array_map(self::dechiffrer(...), Antecedent::listerPourPatient($patientId));
    }

    public static function trouver(int $id): array
    {
        $antecedent = Antecedent::find($id);

        if ($antecedent === null) {
            throw new InvalidArgumentException('Antecedent introuvable.');
        }

        return self::dechiffrer($antecedent);
    }

    /**
     * @return array<string, string>
     */
    public static function valider(array $donnees): array
    {
        $erreurs = [];

        if (trim($donnees['libelle'] ?? '') === '') {
            $erreurs['libelle'] = 'Le libelle est obligatoire.';
        }

        if (!in_array($donnees['categorie'] ?? '', self::CATEGORIES, true)) {
            $erreurs['categorie'] = 'La categorie est obligatoire.';
        }

        if (!in_array($donnees['gravite'] ?? '', ['faible', 'moderee', 'importante', 'critique'], true)) {
            $erreurs['gravite'] = 'La gravite est obligatoire.';
        }

        if (!in_array($donnees['statut'] ?? '', self::STATUTS, true)) {
            $erreurs['statut'] = 'Le statut est obligatoire.';
        }

        return $erreurs;
    }

    public static function creer(int $patientId, array $donnees): int
    {
        return Antecedent::create(self::chiffrer($donnees) + ['patient_id' => $patientId]);
    }

    /**
     * Dossier medical intelligent (13/07/2026) : cree automatiquement un antecedent lorsque
     * la cloture d'une consultation aboutit a un diagnostic. Categorie dediee 'diagnostic'
     * (jamais proposee dans le formulaire manuel), consultation d'origine tracee et servant
     * d'anti-doublon, gravite deduite de la certitude du diagnostic.
     */
    public static function creerDepuisConsultation(array $consultation): void
    {
        $diagnostic = trim((string) ($consultation['diagnostic_principal'] ?? ''));

        if ($diagnostic === '' || Antecedent::existePourConsultation((int) $consultation['id'])) {
            return;
        }

        $commentaires = 'Cree automatiquement a la cloture de la consultation #' . $consultation['id'] . '.';

        if (trim((string) ($consultation['diagnostics_secondaires'] ?? '')) !== '') {
            $commentaires .= ' Diagnostics secondaires : ' . trim((string) $consultation['diagnostics_secondaires']) . '.';
        }

        Antecedent::create([
            'patient_id' => (int) $consultation['patient_id'],
            'consultation_id' => (int) $consultation['id'],
            'categorie' => 'diagnostic',
            'libelle' => EncryptionService::encrypt($diagnostic),
            'gravite' => ($consultation['certitude_diagnostic'] ?? '') === 'confirme' ? 'importante' : 'moderee',
            'statut' => 'actif',
            'date_debut' => $consultation['date_consultation'],
            'commentaires' => EncryptionService::encrypt($commentaires),
        ]);
    }

    public static function modifier(int $id, array $donnees): void
    {
        Antecedent::update($id, self::chiffrer($donnees));
    }

    /**
     * @throws TransitionInvalideException
     */
    public static function archiver(int $id): void
    {
        $antecedent = self::trouver($id);
        WorkflowEngine::verifierTransition('antecedent', $antecedent['statut'], 'archive');
        Antecedent::updateStatut($id, 'archive');
    }

    private static function chiffrer(array $donnees): array
    {
        $resultat = [
            'categorie' => $donnees['categorie'],
            'gravite' => $donnees['gravite'],
            'statut' => $donnees['statut'],
            'date_debut' => trim($donnees['date_debut'] ?? '') !== '' ? $donnees['date_debut'] : null,
        ];

        $resultat['libelle'] = EncryptionService::encrypt(trim($donnees['libelle']));

        $commentaires = trim($donnees['commentaires'] ?? '');
        $resultat['commentaires'] = $commentaires !== '' ? EncryptionService::encrypt($commentaires) : null;

        return $resultat;
    }

    private static function dechiffrer(array $antecedent): array
    {
        foreach (self::CHAMPS_CHIFFRES as $champ) {
            $antecedent[$champ] = $antecedent[$champ] !== null ? EncryptionService::decrypt($antecedent[$champ]) : '';
        }

        return $antecedent;
    }
}
