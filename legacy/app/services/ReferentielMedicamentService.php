<?php

declare(strict_types=1);

namespace App\Services;

use App\Models\ReferentielMedicament;
use InvalidArgumentException;

/**
 * Referentiel des medicaments (3.7.5, table 38) - administre manuellement par le Super
 * Administrateur, chaque modification etant journalisee (voir controleur).
 */
final class ReferentielMedicamentService
{
    public static function lister(?string $recherche): array
    {
        return ReferentielMedicament::lister($recherche);
    }

    public static function trouver(int $id): array
    {
        $medicament = ReferentielMedicament::find($id);

        if ($medicament === null) {
            throw new InvalidArgumentException('Medicament introuvable.');
        }

        return $medicament;
    }

    /**
     * @return array<string, string>
     */
    public static function valider(array $donnees): array
    {
        $erreurs = [];

        if (trim($donnees['dci'] ?? '') === '') {
            $erreurs['dci'] = 'La DCI est obligatoire.';
        }

        if (!in_array($donnees['statut_generique'] ?? '', ['generique', 'princeps'], true)) {
            $erreurs['statut_generique'] = 'Statut invalide.';
        }

        if (!in_array($donnees['statut_controle'] ?? '', ['libre', 'sur_ordonnance', 'securise'], true)) {
            $erreurs['statut_controle'] = 'Statut de controle invalide.';
        }

        return $erreurs;
    }

    public static function creer(array $donnees): int
    {
        return ReferentielMedicament::create(self::formater($donnees));
    }

    public static function modifier(int $id, array $donnees): void
    {
        ReferentielMedicament::update($id, self::formater($donnees));
    }

    private static function formater(array $donnees): array
    {
        $texte = static fn (string $champ): ?string => trim($donnees[$champ] ?? '') !== '' ? trim($donnees[$champ]) : null;

        return [
            'dci' => trim($donnees['dci']),
            'nom_commercial' => $texte('nom_commercial'),
            'classe_therapeutique' => $texte('classe_therapeutique'),
            'formes_disponibles' => $texte('formes_disponibles'),
            'dosages_disponibles' => $texte('dosages_disponibles'),
            'statut_generique' => $donnees['statut_generique'],
            'statut_controle' => $donnees['statut_controle'],
            'contre_indications' => $texte('contre_indications'),
            'interactions_referencees' => $texte('interactions_referencees'),
        ];
    }
}
