<?php

declare(strict_types=1);

namespace App\Services;

use App\Models\Examen;
use App\Models\NotificationPatient;
use App\Models\Patient;
use App\Models\RendezVous;
use App\Models\TicketAdmission;

/**
 * Rappels du portail patient CHU Novacare (21/07/2026) : previent le patient de ses rendez-vous,
 * consultations (admissions sans RDV) et examens a venir, par notification interne ET par e-mail.
 *
 * Chaque evenement ne genere qu'UN rappel (dedoublonnage via NotificationPatient::existeRappel),
 * de sorte que la generation peut etre relancee sans risque : a l'ouverture de l'espace patient
 * (generation paresseuse pour le patient courant) ou par une tache planifiee (genererPourTous,
 * cf. bin/envoyer_rappels_patients.php).
 */
final class PortailRappelService
{
    /**
     * Delai de rappel : on previent le patient 1 jour avant l'evenement. La fenetre va d'aujourd'hui
     * a J+1 (inclus), ce qui declenche le rappel « la veille » et rattrape le jour meme si le patient
     * ne s'est pas connecte la veille.
     */
    private const DELAI_RAPPEL_JOURS = 1;

    /**
     * Genere les rappels manquants d'un patient. Retourne le nombre de rappels crees.
     */
    public static function genererPourPatient(int $patientId): int
    {
        $patient = Patient::find($patientId);
        if ($patient === null || (int) ($patient['compte_actif'] ?? 1) !== 1) {
            return 0;
        }

        $aujourdhui = date('Y-m-d');
        $limite = date('Y-m-d', strtotime('+' . self::DELAI_RAPPEL_JOURS . ' days'));

        return self::rappelsRdv($patient, $aujourdhui, $limite)
            + self::rappelsConsultations($patient, $aujourdhui, $limite)
            + self::rappelsExamens($patient, $aujourdhui, $limite);
    }

    /**
     * Genere les rappels de tous les comptes patients actifs (tache planifiee). Retourne le total.
     */
    public static function genererPourTous(): int
    {
        $total = 0;
        $stmt = Database::getConnection()->query(
            "SELECT id FROM patients WHERE compte_actif = 1 AND statut = 'actif' AND deleted_at IS NULL"
        );
        foreach ($stmt->fetchAll() as $ligne) {
            $total += self::genererPourPatient((int) $ligne['id']);
        }

        return $total;
    }

    /**
     * @param array<string, mixed> $patient
     */
    private static function rappelsRdv(array $patient, string $aujourdhui, string $limite): int
    {
        $crees = 0;
        foreach (RendezVous::listerPourPatient((int) $patient['id']) as $rdv) {
            if (!in_array($rdv['statut'], ['en_attente', 'confirme', 'reporte'], true)) {
                continue;
            }
            $date = substr((string) $rdv['date_rdv'], 0, 10);
            if ($date < $aujourdhui || $date > $limite) {
                continue;
            }

            $quand = self::quand($date, $aujourdhui);
            $jour = date('d/m/Y', strtotime($date));
            $heure = substr((string) $rdv['heure_rdv'], 0, 5);
            $praticien = trim((string) ($rdv['professionnel_nom'] ?? ''));
            $avec = $praticien !== '' ? ' avec ' . $praticien : '';

            $crees += self::creer(
                $patient,
                'rappel_rdv',
                'rdv',
                (int) $rdv['id'],
                'Rappel : rendez-vous ' . $quand,
                'Vous avez un rendez-vous le ' . $jour . ' a ' . $heure . $avec . '.',
                '/espace/rendez-vous',
                'Rappel de rendez-vous - CHU Novacare',
                'Petit rappel : vous avez un rendez-vous ' . $quand . ' (' . $jour . ' a ' . $heure . ')' . $avec . '.'
            );
        }

        return $crees;
    }

    /**
     * Consultations a venir = tickets d'admission payes sans rendez-vous associe (medecine generale /
     * sage-femme, acces le jour meme). Les tickets lies a un RDV sont couverts par le rappel de RDV.
     *
     * @param array<string, mixed> $patient
     */
    private static function rappelsConsultations(array $patient, string $aujourdhui, string $limite): int
    {
        $crees = 0;
        foreach (TicketAdmission::listerPourPatient((int) $patient['id']) as $ticket) {
            if (($ticket['statut'] ?? '') !== 'paye' || !empty($ticket['rendez_vous_id'])) {
                continue;
            }
            $date = substr((string) ($ticket['date_admission'] ?? ''), 0, 10);
            if ($date === '' || $date < $aujourdhui || $date > $limite) {
                continue;
            }

            $quand = self::quand($date, $aujourdhui);
            $jour = date('d/m/Y', strtotime($date));
            $service = (string) ($ticket['service_libelle'] ?? 'Consultation');

            $crees += self::creer(
                $patient,
                'rappel_consultation',
                'ticket',
                (int) $ticket['id'],
                'Rappel : consultation ' . $quand,
                'Votre consultation (' . $service . ') est prevue le ' . $jour . '. Presentez votre ticket a l\'accueil.',
                '/espace/consultations',
                'Rappel de consultation - CHU Novacare',
                'Petit rappel : votre consultation (' . $service . ') est prevue ' . $quand . ' (' . $jour . '). Munissez-vous de votre ticket.'
            );
        }

        return $crees;
    }

    /**
     * @param array<string, mixed> $patient
     */
    private static function rappelsExamens(array $patient, string $aujourdhui, string $limite): int
    {
        $crees = 0;
        foreach (Examen::listerPourPatient((int) $patient['id']) as $examen) {
            if (!in_array($examen['statut'], ['prescrit', 'planifie'], true)) {
                continue;
            }
            $date = !empty($examen['date_planifiee']) ? substr((string) $examen['date_planifiee'], 0, 10) : '';
            if ($date === '' || $date < $aujourdhui || $date > $limite) {
                continue;
            }

            $quand = self::quand($date, $aujourdhui);
            $jour = date('d/m/Y', strtotime($date));
            $type = Examen::TYPES[$examen['type_examen']] ?? (string) $examen['type_examen'];

            $crees += self::creer(
                $patient,
                'rappel_examen',
                'examen',
                (int) $examen['id'],
                'Rappel : examen ' . $quand,
                'Votre examen (' . $type . ') est programme le ' . $jour . '.',
                '/espace/examens',
                'Rappel d\'examen - CHU Novacare',
                'Petit rappel : votre examen (' . $type . ') est programme ' . $quand . ' (' . $jour . ').'
            );
        }

        return $crees;
    }

    /**
     * Cree le rappel (notification + e-mail) s'il n'existe pas deja pour cet evenement.
     *
     * @param array<string, mixed> $patient
     */
    private static function creer(
        array $patient,
        string $type,
        string $referenceType,
        int $referenceId,
        string $titre,
        string $message,
        string $lien,
        string $sujetMail,
        string $corpsMail
    ): int {
        $patientId = (int) $patient['id'];
        if (NotificationPatient::existeRappel($patientId, $referenceType, $referenceId, $type)) {
            return 0;
        }

        $emailEnvoye = PortailMailService::rappel($patient, $sujetMail, $corpsMail);

        NotificationPatient::creer([
            'patient_id' => $patientId,
            'type' => $type,
            'titre' => $titre,
            'message' => $message,
            'lien' => $lien,
            'reference_type' => $referenceType,
            'reference_id' => $referenceId,
            'canal_email' => $emailEnvoye ? 1 : 0,
        ]);

        return 1;
    }

    /** Formulation temporelle : « aujourd'hui », « demain » ou « le JJ/MM/AAAA ». */
    private static function quand(string $date, string $aujourdhui): string
    {
        if ($date === $aujourdhui) {
            return "aujourd'hui";
        }
        if ($date === date('Y-m-d', strtotime($aujourdhui . ' +1 day'))) {
            return 'demain';
        }

        return 'le ' . date('d/m/Y', strtotime($date));
    }
}
