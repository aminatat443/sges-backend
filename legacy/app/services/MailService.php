<?php

declare(strict_types=1);

namespace App\Services;

/**
 * Transport email de developpement (tache 1.6) : aucun email n'est reellement envoye.
 * Le message complet est ecrit dans storage/logs/mail.log, consultable et verifiable de
 * bout en bout sans necessiter d'identifiants SMTP/API reels. A remplacer par un vrai
 * transport (SMTP, service transactionnel) via config/mail.php le moment venu, sans
 * changer l'appelant (NotificationService).
 */
final class MailService
{
    public static function envoyer(string $destinataire, string $sujet, string $corps): bool
    {
        $logFile = SGES_ROOT . '/backend/storage/logs/mail.log';
        $entree = sprintf(
            "[%s] A: %s | Sujet: %s\n%s\n%s\n",
            date('Y-m-d H:i:s'),
            $destinataire,
            $sujet,
            $corps,
            str_repeat('-', 60)
        );

        return file_put_contents($logFile, $entree, FILE_APPEND | LOCK_EX) !== false;
    }
}
