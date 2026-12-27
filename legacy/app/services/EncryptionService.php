<?php

declare(strict_types=1);

namespace App\Services;

use RuntimeException;

/**
 * Chiffrement applicatif au repos pour les donnees sensibles hors base des mots de passe
 * (ex. secret 2FA), conformement a SECURITY.md 6.2.
 */
final class EncryptionService
{
    public static function encrypt(string $plaintext): string
    {
        $key = self::key();
        $nonce = random_bytes(SODIUM_CRYPTO_SECRETBOX_NONCEBYTES);
        $cipher = sodium_crypto_secretbox($plaintext, $nonce, $key);

        return base64_encode($nonce . $cipher);
    }

    public static function decrypt(string $encoded): string
    {
        $key = self::key();
        $decoded = base64_decode($encoded, true);

        if ($decoded === false || strlen($decoded) < SODIUM_CRYPTO_SECRETBOX_NONCEBYTES) {
            throw new RuntimeException('Donnee chiffree invalide.');
        }

        $nonce = substr($decoded, 0, SODIUM_CRYPTO_SECRETBOX_NONCEBYTES);
        $cipher = substr($decoded, SODIUM_CRYPTO_SECRETBOX_NONCEBYTES);
        $plaintext = sodium_crypto_secretbox_open($cipher, $nonce, $key);

        if ($plaintext === false) {
            throw new RuntimeException('Impossible de dechiffrer la donnee (cle invalide ou donnee corrompue).');
        }

        return $plaintext;
    }

    private static function key(): string
    {
        $config = require SGES_ROOT . '/backend/config/auth.php';
        $encoded = $config['encryption_key'];

        if ($encoded === '') {
            throw new RuntimeException('APP_ENCRYPTION_KEY non configuree.');
        }

        $key = base64_decode($encoded, true);

        if ($key === false || strlen($key) !== SODIUM_CRYPTO_SECRETBOX_KEYBYTES) {
            throw new RuntimeException('APP_ENCRYPTION_KEY invalide (attendu : 32 octets encodes en base64).');
        }

        return $key;
    }
}
