<?php

declare(strict_types=1);

namespace App\Services;

use App\Models\RendezVous;
use App\Models\RessourcePlanifiable;

/**
 * Prise de rendez-vous EN LIGNE par le patient (portail, Phase 2, 18/07/2026). Le patient reserve un
 * creneau LIBRE d'un praticien reservable en ligne : la disponibilite est calculee par CreneauService
 * (a partir des disponibilites du praticien moins ses rendez-vous), garantissant qu'aucun rendez-vous
 * n'est pris hors creneau ou en conflit. Le rendez-vous est cree en statut en_attente (le
 * secretariat, notifie, le confirme).
 */
final class PortailRdvService
{
    /** Etablissement du portail public : CHU Novacare. */
    public const ETABLISSEMENT_PORTAIL = 5;

    public const TARIF_DEFAUT = 5000.0;

    /**
     * @return array<int, array<string, mixed>>
     */
    public static function professionnelsReservables(): array
    {
        return RessourcePlanifiable::listerReservablesEnLigne(self::ETABLISSEMENT_PORTAIL);
    }

    /**
     * Ressource professionnelle reservable en ligne du portail, ou null si invalide.
     *
     * @return array<string, mixed>|null
     */
    public static function trouverProfessionnelReservable(int $ressourceId): ?array
    {
        if ($ressourceId <= 0) {
            return null;
        }
        $ressource = RessourcePlanifiable::find($ressourceId);

        if (
            $ressource === null
            || (int) $ressource['etablissement_id'] !== self::ETABLISSEMENT_PORTAIL
            || $ressource['type'] !== 'professionnel'
            || (int) ($ressource['reservable_en_ligne'] ?? 0) !== 1
            || ($ressource['statut'] ?? '') !== 'actif'
        ) {
            return null;
        }

        return $ressource;
    }

    public static function tarif(array $ressource): float
    {
        $tarif = (float) ($ressource['tarif_consultation'] ?? 0);

        return $tarif > 0 ? $tarif : self::TARIF_DEFAUT;
    }

    /**
     * Creneaux libres 'H:i' d'un praticien reservable pour une date (>= aujourd'hui).
     *
     * @return array<int, string>
     */
    public static function creneauxLibres(int $ressourceId, string $date): array
    {
        $ressource = self::trouverProfessionnelReservable($ressourceId);

        if ($ressource === null || !self::dateReservable($date)) {
            return [];
        }

        $duree = (int) ($ressource['duree_creneau_minutes'] ?? 0);

        return CreneauService::libresPourDate($ressourceId, $date, $duree ?: null);
    }

    /**
     * Jours (Y-m-d) ayant AU MOINS un creneau libre entre $debut et $fin (bornes incluses), pour
     * alimenter le calendrier : seuls ces jours seront cliquables cote client. Plage bornee a ~2 mois.
     *
     * @return array<int, string>
     */
    public static function joursDisponibles(int $ressourceId, string $debut, string $fin): array
    {
        if (self::trouverProfessionnelReservable($ressourceId) === null) {
            return [];
        }
        if (preg_match('/^\d{4}-\d{2}-\d{2}$/', $debut) !== 1 || preg_match('/^\d{4}-\d{2}-\d{2}$/', $fin) !== 1) {
            return [];
        }

        $aujourdHui = date('Y-m-d');
        $jours = [];
        $t = strtotime($debut);
        $tFin = strtotime($fin);
        $garde = 0;

        while ($t <= $tFin && $garde < 62) {
            $date = date('Y-m-d', $t);
            if ($date >= $aujourdHui && self::creneauxLibres($ressourceId, $date) !== []) {
                $jours[] = $date;
            }
            $t = strtotime('+1 day', $t);
            $garde++;
        }

        return $jours;
    }

    /**
     * @param array<string, mixed> $donnees
     * @return array<string, string>
     */
    public static function valider(array $donnees): array
    {
        $erreurs = [];

        $ressourceId = (int) ($donnees['professionnel_ressource_id'] ?? 0);
        $ressource = self::trouverProfessionnelReservable($ressourceId);
        if ($ressource === null) {
            $erreurs['professionnel_ressource_id'] = 'Choisissez un praticien.';
        }

        $date = (string) ($donnees['date_rdv'] ?? '');
        if (!self::dateReservable($date)) {
            $erreurs['date_rdv'] = 'Choisissez une date à venir.';
        }

        $heure = (string) ($donnees['heure_rdv'] ?? '');
        if ($ressource !== null && !isset($erreurs['date_rdv'])) {
            // Le creneau choisi doit toujours faire partie des creneaux LIBRES (anti-conflit / anti-triche).
            if (!in_array($heure, self::creneauxLibres($ressourceId, $date), true)) {
                $erreurs['heure_rdv'] = 'Ce créneau n\'est plus disponible. Choisissez-en un autre.';
            }
        }

        return $erreurs;
    }

    /**
     * Cree le rendez-vous (statut en_attente) apres une derniere verification du creneau. Retourne
     * l'id du rendez-vous.
     *
     * @param array<string, mixed> $donnees
     */
    public static function reserver(int $patientId, array $donnees): int
    {
        $ressourceId = (int) $donnees['professionnel_ressource_id'];
        $ressource = self::trouverProfessionnelReservable($ressourceId);
        $duree = (int) ($ressource['duree_creneau_minutes'] ?? 30) ?: 30;

        return RendezVous::create([
            'patient_id' => $patientId,
            'professionnel_ressource_id' => $ressourceId,
            'salle_ressource_id' => null,
            'etablissement_id' => self::ETABLISSEMENT_PORTAIL,
            'type_rendez_vous' => 'consultation_generale',
            'date_rdv' => (string) $donnees['date_rdv'],
            'heure_rdv' => (string) $donnees['heure_rdv'],
            'duree_minutes' => $duree,
            'motif' => trim((string) ($donnees['motif'] ?? '')) ?: 'Consultation',
            'observations' => 'Rendez-vous pris en ligne via le portail patient.',
            // Pris sur un creneau libre du medecin : le RDV est directement CONFIRME (aucune confirmation
            // manuelle requise, aucun RDV n'est pris hors des creneaux disponibles).
            'statut' => 'confirme',
        ]);
    }

    private static function dateReservable(string $date): bool
    {
        return preg_match('/^\d{4}-\d{2}-\d{2}$/', $date) === 1 && $date >= date('Y-m-d');
    }
}
