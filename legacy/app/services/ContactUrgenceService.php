<?php

declare(strict_types=1);

namespace App\Services;

use App\Models\ContactUrgence;
use InvalidArgumentException;

/**
 * Regles metier du module Contacts d'urgence (3.4.12). Donnee P2 (voir note de
 * classification dans DATABASE_SCHEMA.md table 26), pas de chiffrement au repos.
 */
final class ContactUrgenceService
{
    private const LIENS_PARENTE = [
        'pere', 'mere', 'conjoint', 'epoux', 'epouse', 'frere', 'soeur', 'fils', 'fille',
        'oncle', 'tante', 'cousin', 'ami', 'voisin', 'tuteur', 'employeur', 'autre',
    ];

    private const LIENS_REPRESENTANT_LEGAL = ['pere', 'mere', 'tuteur'];

    public static function listerPourPatient(int $patientId): array
    {
        return ContactUrgence::listerPourPatient($patientId);
    }

    public static function trouver(int $id): array
    {
        $contact = ContactUrgence::find($id);

        if ($contact === null) {
            throw new InvalidArgumentException('Contact d\'urgence introuvable.');
        }

        return $contact;
    }

    /**
     * @return array<string, string>
     */
    public static function valider(array $donnees, int $patientId, ?int $excludeId = null): array
    {
        $erreurs = [];

        if (trim($donnees['nom'] ?? '') === '') {
            $erreurs['nom'] = 'Le nom est obligatoire.';
        }

        if (trim($donnees['prenom'] ?? '') === '') {
            $erreurs['prenom'] = 'Le prenom est obligatoire.';
        }

        if (!in_array($donnees['lien_parente'] ?? '', self::LIENS_PARENTE, true)) {
            $erreurs['lien_parente'] = 'Le lien avec le patient est obligatoire.';
        }

        $telephone = trim($donnees['telephone_principal'] ?? '');

        if ($telephone === '') {
            $erreurs['telephone_principal'] = 'Le telephone principal est obligatoire.';
        } elseif (!preg_match('/^[0-9+ ]{7,20}$/', $telephone)) {
            $erreurs['telephone_principal'] = 'Format de telephone invalide.';
        } elseif (ContactUrgence::existeTelephonePourPatient($patientId, $telephone, $excludeId)) {
            $erreurs['telephone_principal'] = 'Ce numero est deja enregistre pour un autre contact de ce patient.';
        }

        $email = trim($donnees['email'] ?? '');

        if ($email !== '' && filter_var($email, FILTER_VALIDATE_EMAIL) === false) {
            $erreurs['email'] = 'Format d\'email invalide.';
        }

        return $erreurs;
    }

    public static function creer(int $patientId, array $donnees): int
    {
        // Le tout premier contact actif d'un patient devient automatiquement principal
        // (3.4.12 : "Presence d'au moins un contact principal").
        $estPrincipal = !empty($donnees['principal']) || ContactUrgence::compterActifsPourPatient($patientId) === 0;

        if ($estPrincipal) {
            ContactUrgence::retrograderAncienPrincipal($patientId, null);
        }

        return ContactUrgence::create(self::formater($donnees, $estPrincipal) + [
            'patient_id' => $patientId,
            'statut' => 'actif',
        ]);
    }

    public static function modifier(int $id, int $patientId, array $donnees): void
    {
        $estPrincipal = !empty($donnees['principal']);

        if ($estPrincipal) {
            ContactUrgence::retrograderAncienPrincipal($patientId, $id);
        }

        ContactUrgence::update($id, self::formater($donnees, $estPrincipal));
    }

    /**
     * @throws TransitionInvalideException
     */
    public static function archiver(int $id): void
    {
        $contact = self::trouver($id);
        WorkflowEngine::verifierTransition('contact_urgence', $contact['statut'], 'archive');
        ContactUrgence::updateStatut($id, 'archive');
    }

    /**
     * Banniere non bloquante (voir DATABASE_SCHEMA.md table 26) : signale l'absence de
     * representant legal pour un patient mineur, sans empecher la creation du premier contact.
     */
    public static function manqueRepresentantLegal(int $patientId, string $dateNaissance): bool
    {
        $age = (new \DateTime($dateNaissance))->diff(new \DateTime())->y;

        return $age < 18 && !ContactUrgence::aUnRepresentantLegal($patientId);
    }

    private static function formater(array $donnees, bool $estPrincipal): array
    {
        return [
            'nom' => trim($donnees['nom']),
            'prenom' => trim($donnees['prenom']),
            'lien_parente' => $donnees['lien_parente'],
            'telephone_principal' => trim($donnees['telephone_principal']),
            'telephone_secondaire' => trim($donnees['telephone_secondaire'] ?? '') !== '' ? trim($donnees['telephone_secondaire']) : null,
            'whatsapp' => trim($donnees['whatsapp'] ?? '') !== '' ? trim($donnees['whatsapp']) : null,
            'email' => trim($donnees['email'] ?? '') !== '' ? trim($donnees['email']) : null,
            'adresse' => trim($donnees['adresse'] ?? '') !== '' ? trim($donnees['adresse']) : null,
            'profession' => trim($donnees['profession'] ?? '') !== '' ? trim($donnees['profession']) : null,
            'entreprise' => trim($donnees['entreprise'] ?? '') !== '' ? trim($donnees['entreprise']) : null,
            'langue_parlee' => trim($donnees['langue_parlee'] ?? '') !== '' ? trim($donnees['langue_parlee']) : null,
            'commentaires' => trim($donnees['commentaires'] ?? '') !== '' ? trim($donnees['commentaires']) : null,
            'priorite' => $estPrincipal ? 1 : 2,
        ];
    }
}
