<?php

declare(strict_types=1);

namespace App\Services;

/**
 * Génération d'un QR code en data URI (PNG), pour l'inclure dans les documents PDF (dompdf ne peut pas
 * exécuter le JS qui rend les QR côté navigateur). Utilise l'API publique api.qrserver.com. Retourne
 * une chaîne vide en cas d'échec (le document reste valide, sans QR).
 */
final class QrCodeService
{
    public static function dataUri(string $contenu, int $taille = 150): string
    {
        $url = 'https://api.qrserver.com/v1/create-qr-code/?size=' . $taille . 'x' . $taille . '&margin=0&data=' . rawurlencode($contenu);

        $ch = curl_init($url);
        $options = [
            CURLOPT_RETURNTRANSFER => true,
            CURLOPT_TIMEOUT => 8,
        ];
        $ca = self::caBundle();
        if ($ca !== null) {
            $options[CURLOPT_CAINFO] = $ca;
        }
        curl_setopt_array($ch, $options);
        $png = curl_exec($ch);
        $type = (string) curl_getinfo($ch, CURLINFO_CONTENT_TYPE);
        curl_close($ch);

        if (!is_string($png) || $png === '' || strpos($type, 'image') === false) {
            return '';
        }

        return 'data:image/png;base64,' . base64_encode($png);
    }

    private static function caBundle(): ?string
    {
        $candidats = [
            SGES_ROOT . '/backend/storage/cacert.pem',
            'C:/xampp/apache/bin/curl-ca-bundle.crt',
            (string) ini_get('curl.cainfo'),
        ];
        foreach ($candidats as $chemin) {
            if ($chemin !== '' && is_file($chemin)) {
                return $chemin;
            }
        }

        return null;
    }
}
