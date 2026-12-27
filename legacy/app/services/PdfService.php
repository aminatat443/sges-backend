<?php

declare(strict_types=1);

namespace App\Services;

use Dompdf\Dompdf;
use Dompdf\Options;

/**
 * Fabrique de PDF partagee (dompdf) : centralise la configuration du moteur et l'embarquement du
 * logo SGES, pour eviter la duplication entre les documents generes (certificat de deces #15,
 * fiche de transfert #12, ...). CLAUDE.md §5 : eviter la duplication de code.
 */
final class PdfService
{
    /**
     * Genere un PDF A4 portrait a partir d'un document HTML complet (UTF-8).
     */
    public static function genererDepuisHtml(string $html): string
    {
        $options = new Options();
        $options->set('isRemoteEnabled', false);
        $options->set('defaultFont', 'DejaVu Sans');

        $dompdf = new Dompdf($options);
        $dompdf->loadHtml($html, 'UTF-8');
        $dompdf->setPaper('A4', 'portrait');
        $dompdf->render();

        return (string) $dompdf->output();
    }

    /**
     * Logo SGES encode en data-URI (base64) pour un embarquement autonome dans le HTML du PDF
     * (aucune ressource distante n'est chargee par dompdf). Chaine vide si le logo est absent.
     */
    public static function logoDataUri(): string
    {
        $chemin = SGES_ROOT . '/frontend/public/assets/images/logo.png';
        if (!is_file($chemin)) {
            return '';
        }
        $contenu = file_get_contents($chemin);

        return $contenu === false ? '' : 'data:image/png;base64,' . base64_encode($contenu);
    }
}
