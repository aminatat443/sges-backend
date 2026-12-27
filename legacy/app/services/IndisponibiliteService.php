<?php

declare(strict_types=1);

namespace App\Services;

use App\Models\Indisponibilite;
use App\Models\RendezVous;
use InvalidArgumentException;

/**
 * Indisponibilites ponctuelles d'une ressource planifiable (3.5.21, table 34). Perimetre "de
 * base" : voir DATABASE_SCHEMA.md table 34 - ponctuelles uniquement, blocage immediat des
 * nouvelles reservations (verifie dans RendezVousService::validerCreneau()), rendez-vous
 * impactes a traiter ou a confirmer avec justification avant la creation (CLAUDE.md §21).
 */
final class IndisponibiliteService
{
    /**
     * Types d'indisponibilite de 3.5.21.
     *
     * @var array<string, string>
     */
    public const MOTIFS = [
        'conge' => 'Conge',
        'maladie' => 'Maladie',
        'formation' => 'Formation',
        'mission' => 'Mission',
        'maintenance' => "Maintenance d'equipement",
        'fermeture_exceptionnelle' => "Fermeture exceptionnelle d'une salle",
        'greve' => 'Greve ou evenement externe',
        'autre' => 'Autre',
    ];

    public static function listerPourRessource(int $ressourceId): array
    {
        return Indisponibilite::listerPourRessource($ressourceId);
    }

    public static function trouver(int $id): array
    {
        $indisponibilite = Indisponibilite::find($id);

        if ($indisponibilite === null) {
            throw new InvalidArgumentException('Indisponibilite introuvable.');
        }

        return $indisponibilite;
    }

    /**
     * @return array<string, string>
     */
    public static function valider(array $donnees): array
    {
        $erreurs = [];

        if (!array_key_exists($donnees['motif'] ?? '', self::MOTIFS)) {
            $erreurs['motif'] = 'Le motif est obligatoire.';
        }

        $debut = self::normaliserDateHeure($donnees['date_debut'] ?? '');
        $fin = self::normaliserDateHeure($donnees['date_fin'] ?? '');

        if ($debut === null) {
            $erreurs['date_debut'] = 'La date et heure de debut sont obligatoires.';
        }

        if ($fin === null) {
            $erreurs['date_fin'] = 'La date et heure de fin sont obligatoires.';
        } elseif ($debut !== null && $fin <= $debut) {
            $erreurs['date_fin'] = 'La fin doit etre posterieure au debut.';
        }

        return $erreurs;
    }

    /**
     * Rendez-vous actifs chevauchant la periode declaree (3.5.21 : "tout rendez-vous deja
     * existant sur cette periode doit etre traite... avant la validation definitive").
     */
    public static function rdvImpactes(int $ressourceId, array $donnees): array
    {
        return RendezVous::listerActifsPourRessourceEtPeriode(
            $ressourceId,
            (string) self::normaliserDateHeure($donnees['date_debut']),
            (string) self::normaliserDateHeure($donnees['date_fin'])
        );
    }

    public static function creer(int $ressourceId, array $donnees): int
    {
        return Indisponibilite::create([
            'ressource_id' => $ressourceId,
            'date_debut' => self::normaliserDateHeure($donnees['date_debut']),
            'date_fin' => self::normaliserDateHeure($donnees['date_fin']),
            'motif' => $donnees['motif'],
            'commentaire' => trim($donnees['commentaire'] ?? '') !== '' ? trim($donnees['commentaire']) : null,
        ]);
    }

    public static function supprimer(int $id): void
    {
        Indisponibilite::supprimer($id);
    }

    /**
     * Un input HTML datetime-local soumet "Y-m-d\TH:i" ; les colonnes DATETIME attendent
     * "Y-m-d H:i:s" (meme categorie de normalisation que les heures de la tache 3.2).
     */
    public static function normaliserDateHeure(string $valeur): ?string
    {
        $valeur = str_replace('T', ' ', trim($valeur));

        if ($valeur === '') {
            return null;
        }

        $date = \DateTime::createFromFormat('Y-m-d H:i', $valeur) ?: \DateTime::createFromFormat('Y-m-d H:i:s', $valeur);

        return $date === false ? null : $date->format('Y-m-d H:i:s');
    }
}
