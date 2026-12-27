<?php

declare(strict_types=1);

namespace App\Services;

use App\Models\DisponibiliteRessource;
use InvalidArgumentException;

/**
 * Disponibilites d'une ressource planifiable (3.5.2). Perimetre "de base" : detection de
 * chevauchement limitee aux creneaux de meme type sur le meme jour (recurrente/recurrente sur
 * le meme jour_semaine, exception/exception a la meme date) - la detection croisee entre
 * une recurrence et une exception tombant le meme jour calendaire est hors perimetre
 * (necessiterait de calculer le jour de semaine d'une date arbitraire a chaque verification,
 * complexite non justifiee pour une premiere version).
 */
final class DisponibiliteService
{
    public static function listerPourRessource(int $ressourceId): array
    {
        return DisponibiliteRessource::listerPourRessource($ressourceId);
    }

    public static function trouver(int $id): array
    {
        $disponibilite = DisponibiliteRessource::find($id);

        if ($disponibilite === null) {
            throw new InvalidArgumentException('Disponibilite introuvable.');
        }

        return $disponibilite;
    }

    /**
     * @return array<string, string>
     */
    public static function valider(int $ressourceId, array $donnees, ?int $excluId = null): array
    {
        $erreurs = [];

        if (!in_array($donnees['type'] ?? '', ['recurrente', 'exception'], true)) {
            $erreurs['type'] = 'Le type est obligatoire.';
        }

        if (($donnees['type'] ?? '') === 'recurrente') {
            $jour = (int) ($donnees['jour_semaine'] ?? 0);
            if ($jour < 1 || $jour > 7) {
                $erreurs['jour_semaine'] = 'Le jour de la semaine est obligatoire.';
            }
        } elseif (($donnees['type'] ?? '') === 'exception' && trim($donnees['date'] ?? '') === '') {
            $erreurs['date'] = 'La date est obligatoire.';
        }

        $heureDebut = $donnees['heure_debut'] ?? '';
        $heureFin = $donnees['heure_fin'] ?? '';

        if ($heureDebut === '' || $heureFin === '') {
            $erreurs['heure_debut'] = 'Les heures de debut et de fin sont obligatoires.';
        } elseif ($heureDebut >= $heureFin) {
            $erreurs['heure_fin'] = "L'heure de fin doit etre posterieure a l'heure de debut.";
        } elseif ($erreurs === [] && self::chevauche($ressourceId, $donnees, $excluId)) {
            $erreurs['heure_debut'] = 'Ce creneau chevauche une disponibilite existante pour cette ressource (regle obligatoire, 3.5.2 : "une ressource ne peut jamais etre reservee deux fois au meme moment").';
        }

        return $erreurs;
    }

    public static function creer(int $ressourceId, array $donnees): int
    {
        return DisponibiliteRessource::create([
            'ressource_id' => $ressourceId,
            'type' => $donnees['type'],
            'jour_semaine' => $donnees['type'] === 'recurrente' ? (int) $donnees['jour_semaine'] : null,
            'date' => $donnees['type'] === 'exception' ? $donnees['date'] : null,
            'heure_debut' => $donnees['heure_debut'],
            'heure_fin' => $donnees['heure_fin'],
        ]);
    }

    public static function supprimer(int $id): void
    {
        DisponibiliteRessource::supprimer($id);
    }

    private static function chevauche(int $ressourceId, array $donnees, ?int $excluId): bool
    {
        foreach (DisponibiliteRessource::listerPourRessource($ressourceId) as $existante) {
            if ($excluId !== null && (int) $existante['id'] === $excluId) {
                continue;
            }

            if ($existante['type'] !== $donnees['type']) {
                continue;
            }

            $memeJour = $donnees['type'] === 'recurrente'
                ? (int) $existante['jour_semaine'] === (int) $donnees['jour_semaine']
                : $existante['date'] === $donnees['date'];

            if (!$memeJour) {
                continue;
            }

            if ($donnees['heure_debut'] < $existante['heure_fin'] && $donnees['heure_fin'] > $existante['heure_debut']) {
                return true;
            }
        }

        return false;
    }
}
