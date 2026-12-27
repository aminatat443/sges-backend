<?php

declare(strict_types=1);

namespace App\Services;

use App\Models\Examen;

/**
 * E-mails d'information du portail patient CHU Novacare (Phase 3, 18/07/2026). S'appuie sur MailService
 * (transport de developpement : les e-mails sont ecrits dans storage/logs/mail.log, aucun envoi SMTP
 * reel - a brancher sur un vrai transport le moment venu). Chaque envoi est ignore si le patient n'a
 * pas d'adresse e-mail.
 */
final class PortailMailService
{
    private static function email(array $patient): string
    {
        return trim((string) ($patient['email'] ?? ''));
    }

    private static function nom(array $patient): string
    {
        return trim((string) (($patient['prenom'] ?? '') . ' ' . ($patient['nom'] ?? '')));
    }

    public static function bienvenue(array $patient): void
    {
        $email = self::email($patient);
        if ($email === '') {
            return;
        }

        MailService::envoyer(
            $email,
            'Bienvenue sur le portail CHU Novacare',
            "Bonjour " . self::nom($patient) . ",\n\n"
            . "Votre compte patient CHU Novacare a bien ete cree. Vous pouvez desormais :\n"
            . " - prendre rendez-vous en ligne sur les creneaux libres,\n"
            . " - payer votre ticket de consultation (Wave / Orange Money),\n"
            . " - consulter et telecharger vos resultats d'examens.\n\n"
            . "A bientot,\nLe CHU Novacare."
        );
    }

    /**
     * @param array<string, mixed> $rdv rendez-vous complet (RendezVous::find)
     */
    public static function confirmationRdv(array $patient, array $rdv): void
    {
        $email = self::email($patient);
        if ($email === '') {
            return;
        }

        $date = !empty($rdv['date_rdv']) ? date('d/m/Y', strtotime((string) $rdv['date_rdv'])) : '-';
        $heure = substr((string) ($rdv['heure_rdv'] ?? ''), 0, 5);

        MailService::envoyer(
            $email,
            'Votre rendez-vous au CHU Novacare est enregistre',
            "Bonjour " . self::nom($patient) . ",\n\n"
            . "Votre rendez-vous a bien ete enregistre :\n"
            . " - Praticien : " . (string) ($rdv['professionnel_nom'] ?? '-') . "\n"
            . " - Date : " . $date . " a " . $heure . "\n"
            . " - Motif : " . (string) ($rdv['motif'] ?? '-') . "\n\n"
            . "Il est en attente de confirmation par le secretariat. Pensez a regler votre ticket de "
            . "consultation depuis votre espace.\n\nLe CHU Novacare."
        );
    }

    /**
     * @param array<string, mixed> $rdv rendez-vous complet (RendezVous::find)
     */
    public static function recuPaiement(array $patient, array $rdv, float $montant, string $mode, string $transaction): void
    {
        $email = self::email($patient);
        if ($email === '') {
            return;
        }

        $libelleMode = $mode === 'wave' ? 'Wave' : 'Orange Money';
        $date = !empty($rdv['date_rdv']) ? date('d/m/Y', strtotime((string) $rdv['date_rdv'])) : '-';
        $heure = substr((string) ($rdv['heure_rdv'] ?? ''), 0, 5);

        MailService::envoyer(
            $email,
            'Recu - ticket de consultation CHU Novacare',
            "Bonjour " . self::nom($patient) . ",\n\n"
            . "Nous confirmons le paiement de votre ticket de consultation :\n"
            . " - Montant : " . number_format($montant, 0, ',', ' ') . " FCFA\n"
            . " - Moyen de paiement : " . $libelleMode . "\n"
            . " - Reference de transaction : " . $transaction . "\n"
            . " - Rendez-vous : " . $date . " a " . $heure . " (" . (string) ($rdv['professionnel_nom'] ?? '-') . ")\n\n"
            . "Conservez ce recu. A bientot,\nLe CHU Novacare."
        );
    }

    /**
     * Recu du ticket d'admission directe (medecine generale / sage-femme : sans rendez-vous, au jour).
     */
    public static function recuAdmission(array $patient, string $service, string $jour, float $montant, string $mode, string $transaction): void
    {
        $email = self::email($patient);
        if ($email === '') {
            return;
        }

        $libelleMode = $mode === 'wave' ? 'Wave' : 'Orange Money';
        $jourFmt = $jour !== '' ? date('d/m/Y', strtotime($jour)) : '-';

        MailService::envoyer(
            $email,
            'Recu - ticket d\'admission CHU Novacare',
            "Bonjour " . self::nom($patient) . ",\n\n"
            . "Votre ticket d'admission (consultation sans rendez-vous) est enregistre :\n"
            . " - Service : " . $service . "\n"
            . " - Jour : " . $jourFmt . " (08h00 - 13h00)\n"
            . " - Montant : " . number_format($montant, 0, ',', ' ') . " FCFA\n"
            . " - Moyen de paiement : " . $libelleMode . "\n"
            . " - Reference de transaction : " . $transaction . "\n\n"
            . "Presentez votre recu au vigile pour acceder directement au medecin. A bientot,\nLe CHU Novacare."
        );
    }

    /**
     * @param array<string, mixed> $examen examen complet (Examen::find), avec l'e-mail du patient
     */
    public static function resultatDisponible(array $patient, array $examen): void
    {
        $email = self::email($patient);
        if ($email === '') {
            return;
        }

        $type = Examen::TYPES[$examen['type_examen']] ?? (string) $examen['type_examen'];

        MailService::envoyer(
            $email,
            'Votre resultat d\'examen est disponible - CHU Novacare',
            "Bonjour " . self::nom($patient) . ",\n\n"
            . "Le resultat de votre examen (" . $type . ") est disponible.\n"
            . "Connectez-vous a votre espace CHU Novacare pour le consulter et telecharger le compte rendu (PDF).\n\n"
            . "Le CHU Novacare."
        );
    }

    /**
     * Rappel generique d'un evenement a venir (rendez-vous, consultation, examen). $corps contient
     * deja les details formates. Retourne false si le patient n'a pas d'e-mail (rappel non envoye).
     */
    public static function rappel(array $patient, string $sujet, string $corps): bool
    {
        $email = self::email($patient);
        if ($email === '') {
            return false;
        }

        return MailService::envoyer(
            $email,
            $sujet,
            "Bonjour " . self::nom($patient) . ",\n\n"
            . $corps . "\n\n"
            . "Retrouvez le detail dans votre espace CHU Novacare.\n\n"
            . "Le CHU Novacare."
        );
    }
}
