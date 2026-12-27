<?php

declare(strict_types=1);

namespace App\Services;

use App\Models\JournalEnvoiNotification;
use App\Models\ModeleNotification;
use App\Models\Notification;
use App\Models\PreferenceNotification;
use App\Models\Utilisateur;

/**
 * Point d'envoi unique et centralise des notifications (RNO-005), version minimale
 * (tache 1.6) : canaux email + in-app uniquement, envoi synchrone (voir DATABASE_SCHEMA.md
 * table 72 pour la justification de l'absence de file d'attente reelle).
 */
final class NotificationService
{
    /** RNO-001 : jamais desactivables par les preferences utilisateur. */
    private const TYPES_CRITIQUES = ['compte_cree', 'changement_statut_compte'];

    private const CANAUX_DISPONIBLES = ['in_app', 'email'];

    public static function envoyer(int $utilisateurId, string $typeEvenement, array $variables = []): void
    {
        $utilisateur = Utilisateur::findById($utilisateurId);

        if ($utilisateur === null) {
            return;
        }

        $canaux = self::determinerCanaux($utilisateurId, $typeEvenement);

        if ($canaux === []) {
            return;
        }

        // Le contenu in-app sert d'ancre (table notifications) pour le journal d'envoi
        // multi-canal (3.19.6), qu'il soit ou non lui-meme dans les canaux retenus.
        $modeleInApp = ModeleNotification::trouver($typeEvenement, 'in_app');
        $titre = $modeleInApp !== null ? self::rendre($modeleInApp['contenu_modele'], $variables) : $typeEvenement;
        $notificationId = Notification::creer($utilisateurId, $titre, $titre, $typeEvenement);

        if (in_array('in_app', $canaux, true)) {
            JournalEnvoiNotification::enregistrer($notificationId, 'in_app', 'livre');
        }

        if (in_array('email', $canaux, true)) {
            $modeleEmail = ModeleNotification::trouver($typeEvenement, 'email');

            if ($modeleEmail !== null) {
                $sujet = $modeleEmail['objet'] ?? $typeEvenement;
                $corps = self::rendre($modeleEmail['contenu_modele'], $variables);
                $reussite = MailService::envoyer($utilisateur['email'], $sujet, $corps);
                JournalEnvoiNotification::enregistrer($notificationId, 'email', $reussite ? 'envoye' : 'echoue');
            }
        }
    }

    /**
     * RNO-001 : les types critiques utilisent toujours tous les canaux disponibles.
     * Pour les autres, l'absence de toute preference vaut "canaux par defaut" ; des que
     * l'utilisateur a defini au moins une preference pour ce type d'evenement, seuls les
     * canaux explicitement listes sont utilises.
     */
    private static function determinerCanaux(int $utilisateurId, string $typeEvenement): array
    {
        if (in_array($typeEvenement, self::TYPES_CRITIQUES, true)) {
            return self::CANAUX_DISPONIBLES;
        }

        $preferences = PreferenceNotification::canauxActifs($utilisateurId, $typeEvenement);

        return $preferences === []
            ? self::CANAUX_DISPONIBLES
            : array_values(array_intersect(self::CANAUX_DISPONIBLES, $preferences));
    }

    private static function rendre(string $modele, array $variables): string
    {
        $recherche = array_map(static fn ($cle) => '{{' . $cle . '}}', array_keys($variables));

        return str_replace($recherche, array_values($variables), $modele);
    }
}
