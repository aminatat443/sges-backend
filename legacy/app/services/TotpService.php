<?php

declare(strict_types=1);

namespace App\Services;

use OTPHP\TOTP;

final class TotpService
{
    public static function genererSecret(string $email): TOTP
    {
        $totp = TOTP::create();
        $totp->setLabel($email);
        $totp->setIssuer('SGES');

        return $totp;
    }

    public static function verifier(string $secretDechiffre, string $code): bool
    {
        $totp = TOTP::createFromSecret($secretDechiffre);

        // Tolerance d'une periode (30s) avant/apres pour absorber le decalage d'horloge du telephone.
        return $totp->verify($code, null, 1);
    }
}
