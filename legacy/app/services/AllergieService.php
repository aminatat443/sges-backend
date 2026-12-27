<?php

declare(strict_types=1);

namespace App\Services;

use App\Models\Allergie;
use InvalidArgumentException;

/**
 * Seul point de chiffrement/dechiffrement des champs sensibles de l'allergie
 * (SECURITY.md 6.2). Le modele ne manipule que des chaines deja chiffrees.
 */
final class AllergieService
{
    private const CHAMPS_CHIFFRES = ['nom_allergene', 'reaction_observee', 'commentaires'];

    public static function listerPourPatient(int $patientId): array
    {
        return array_map(self::dechiffrer(...), Allergie::listerPourPatient($patientId));
    }

    public static function trouver(int $id): array
    {
        $allergie = Allergie::find($id);

        if ($allergie === null) {
            throw new InvalidArgumentException('Allergie introuvable.');
        }

        return self::dechiffrer($allergie);
    }

    /**
     * @return array<string, string>
     */
    public static function valider(array $donnees): array
    {
        $erreurs = [];

        if (trim($donnees['nom_allergene'] ?? '') === '') {
            $erreurs['nom_allergene'] = "Le nom de l'allergene est obligatoire.";
        }

        if (!in_array($donnees['categorie'] ?? '', ['medicamenteuse', 'alimentaire', 'environnementale', 'chimique', 'autre'], true)) {
            $erreurs['categorie'] = 'La categorie est obligatoire.';
        }

        if (!in_array($donnees['niveau_gravite'] ?? '', ['faible', 'moderee', 'elevee', 'critique'], true)) {
            $erreurs['niveau_gravite'] = 'Le niveau de gravite est obligatoire.';
        }

        return $erreurs;
    }

    public static function creer(int $patientId, array $donnees, ?int $medecinDeclarantId): int
    {
        return Allergie::create(self::chiffrer($donnees) + [
            'patient_id' => $patientId,
            'medecin_declarant_id' => $medecinDeclarantId,
            'statut' => 'actif',
        ]);
    }

    public static function modifier(int $id, array $donnees): void
    {
        Allergie::update($id, self::chiffrer($donnees));
    }

    /**
     * @throws TransitionInvalideException
     */
    public static function archiver(int $id): void
    {
        $allergie = self::trouver($id);
        WorkflowEngine::verifierTransition('allergie', $allergie['statut'], 'archive');
        Allergie::updateStatut($id, 'archive');
    }

    private static function chiffrer(array $donnees): array
    {
        $resultat = [
            'categorie' => $donnees['categorie'],
            'niveau_gravite' => $donnees['niveau_gravite'],
            'date_decouverte' => trim($donnees['date_decouverte'] ?? '') !== '' ? $donnees['date_decouverte'] : null,
            'origine_information' => trim($donnees['origine_information'] ?? '') !== '' ? trim($donnees['origine_information']) : null,
        ];

        // nom_allergene est obligatoire (jamais vide, deja verifie par valider()) ; les
        // autres champs chiffres sont nullable et restent NULL plutot que de chiffrer une
        // chaine vide, pour ne pas fausser la distinction "absent" / "renseigne".
        $resultat['nom_allergene'] = EncryptionService::encrypt(trim($donnees['nom_allergene']));

        foreach (['reaction_observee', 'commentaires'] as $champ) {
            $valeur = trim($donnees[$champ] ?? '');
            $resultat[$champ] = $valeur !== '' ? EncryptionService::encrypt($valeur) : null;
        }

        return $resultat;
    }

    private static function dechiffrer(array $allergie): array
    {
        foreach (self::CHAMPS_CHIFFRES as $champ) {
            $allergie[$champ] = $allergie[$champ] !== null ? EncryptionService::decrypt($allergie[$champ]) : '';
        }

        return $allergie;
    }
}
