<?php

declare(strict_types=1);

namespace App\Services;

/**
 * Export ICS du planning d'une ressource professionnel (3.5.20, perimetre "de base" de la
 * synchronisation avec les calendriers externes) : fichier .ics telechargeable, importable
 * dans Google/Outlook/Apple Calendar. Regle obligatoire 3.5.20 : "aucune information medicale
 * n'est jamais transmise a un calendrier externe, uniquement des creneaux et des libelles
 * generiques" - chaque evenement est exporte sous le seul libelle "Occupe", sans identite
 * patient ni motif. Aucune requete sortante vers un service externe (aucune surface SSRF,
 * SECURITY.md section 7).
 */
final class IcsService
{
    private const LIBELLE_GENERIQUE = 'Occupe';

    /**
     * @param array $rendezVous lignes {id, date_rdv, heure_rdv, duree_minutes}
     */
    public static function genererPlanning(array $rendezVous, string $nomCalendrier): string
    {
        $horodatage = gmdate('Ymd\THis\Z');

        $lignes = [
            'BEGIN:VCALENDAR',
            'VERSION:2.0',
            'PRODID:-//SGES//Agenda//FR',
            'CALSCALE:GREGORIAN',
            'X-WR-CALNAME:' . self::echapper($nomCalendrier),
        ];

        foreach ($rendezVous as $rdv) {
            $debut = new \DateTime($rdv['date_rdv'] . ' ' . $rdv['heure_rdv']);
            $fin = (clone $debut)->modify('+' . (int) $rdv['duree_minutes'] . ' minutes');

            $lignes[] = 'BEGIN:VEVENT';
            $lignes[] = 'UID:rendez-vous-' . (int) $rdv['id'] . '@sges';
            $lignes[] = 'DTSTAMP:' . $horodatage;
            $lignes[] = 'DTSTART:' . $debut->format('Ymd\THis');
            $lignes[] = 'DTEND:' . $fin->format('Ymd\THis');
            $lignes[] = 'SUMMARY:' . self::LIBELLE_GENERIQUE;
            $lignes[] = 'END:VEVENT';
        }

        $lignes[] = 'END:VCALENDAR';

        return implode("\r\n", $lignes) . "\r\n";
    }

    private static function echapper(string $texte): string
    {
        return str_replace([\chr(92), ';', ',', "\n"], ['\\\\', '\\;', '\\,', '\\n'], $texte);
    }
}
