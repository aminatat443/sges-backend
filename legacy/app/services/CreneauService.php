<?php

declare(strict_types=1);

namespace App\Services;

use App\Models\DisponibiliteRessource;
use App\Models\RendezVous;
use DateTimeImmutable;

/**
 * Calcul des creneaux libres d'une ressource (professionnel) pour une date donnee : deduits de
 * ses fenetres de disponibilite (recurrentes par jour de semaine + exceptions datees), moins les
 * rendez-vous existants. Sert a l'aide a la prise de rendez-vous (le secretaire voit la
 * disponibilite du medecin avant de creer un RDV) et reprend la logique du planning de semaine.
 */
final class CreneauService
{
    private const DUREE_CRENEAU_DEFAUT = 30;

    /**
     * Heures libres 'H:i' triees pour la date donnee. $excluRdvId permet d'ignorer un rendez-vous
     * (cas de la modification, pour ne pas se marquer occupe soi-meme).
     *
     * @return array<int, string>
     */
    public static function libresPourDate(int $ressourceId, string $date, ?int $dureeCreneau = null, ?int $excluRdvId = null): array
    {
        if ($ressourceId <= 0 || preg_match('/^\d{4}-\d{2}-\d{2}$/', $date) !== 1) {
            return [];
        }

        $duree = ($dureeCreneau !== null && $dureeCreneau > 0) ? $dureeCreneau : self::DUREE_CRENEAU_DEFAUT;
        $dispos = DisponibiliteRessource::listerPourRessource($ressourceId);
        $rdvs = RendezVous::listerPourRessourceEtDate($ressourceId, $date, $excluRdvId);

        $jour = new DateTimeImmutable($date);
        $jourSemaine = (int) $jour->format('N'); // 1 (lundi) -> 7 (dimanche)
        $occupes = self::plagesOccupees($rdvs);

        $creneaux = [];
        foreach ($dispos as $dispo) {
            $correspond = ($dispo['type'] === 'recurrente' && (int) $dispo['jour_semaine'] === $jourSemaine)
                || ($dispo['type'] === 'exception' && $dispo['date'] === $date);
            if (!$correspond) {
                continue;
            }

            $debut = self::versMinutes((string) $dispo['heure_debut']);
            $fin = self::versMinutes((string) $dispo['heure_fin']);
            for ($t = $debut; $t + $duree <= $fin; $t += $duree) {
                if (!self::chevauche($t, $t + $duree, $occupes)) {
                    $creneaux[] = sprintf('%02d:%02d', intdiv($t, 60), $t % 60);
                }
            }
        }

        sort($creneaux);

        return array_values(array_unique($creneaux));
    }

    /**
     * @param array<int, array<string, mixed>> $rdvs
     * @return array<int, array{0:int,1:int}> plages [debut, fin] en minutes
     */
    private static function plagesOccupees(array $rdvs): array
    {
        $plages = [];
        foreach ($rdvs as $rdv) {
            $debut = self::versMinutes((string) $rdv['heure_rdv']);
            $plages[] = [$debut, $debut + (int) ($rdv['duree_minutes'] ?? self::DUREE_CRENEAU_DEFAUT)];
        }

        return $plages;
    }

    /** @param array<int, array{0:int,1:int}> $plages */
    private static function chevauche(int $debut, int $fin, array $plages): bool
    {
        foreach ($plages as [$pDebut, $pFin]) {
            if ($debut < $pFin && $fin > $pDebut) {
                return true;
            }
        }

        return false;
    }

    private static function versMinutes(string $heure): int
    {
        [$h, $m] = array_pad(explode(':', $heure), 2, '0');

        return ((int) $h) * 60 + (int) $m;
    }
}
