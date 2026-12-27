<?php

declare(strict_types=1);

namespace App\Services;

/**
 * Recu d'un ticket (consultation RDV ou admission directe) au format PDF telechargeable (dompdf, logo
 * CHU Novacare) : a presenter au vigile pour acceder directement au medecin. Portail patient.
 */
final class RecuTicketPdfService
{
    /**
     * @param array<string, mixed> $ticket
     */
    public static function construirePdf(array $ticket, string $etablissementNom, string $urlVerification = ''): string
    {
        return PdfService::genererDepuisHtml(self::html($ticket, $etablissementNom, $urlVerification));
    }

    /**
     * @param array<string, mixed> $t
     */
    private static function html(array $t, string $etablissementNom, string $urlVerification = ''): string
    {
        $logo = PdfService::logoDataUri();
        $ech = static fn ($v): string => htmlspecialchars((string) $v, ENT_QUOTES, 'UTF-8');
        $modeLib = ($t['mode_paiement'] ?? '') === 'wave' ? 'Wave' : 'Orange Money';
        $estRdv = !empty($t['date_rdv']);
        $nom = trim((string) (($t['patient_prenom'] ?? '') . ' ' . ($t['patient_nom'] ?? '')));
        $enteteLogo = $logo !== '' ? '<img src="' . $logo . '" style="height:52px;">' : '<div style="font-size:20px;font-weight:bold;color:#197EAD;">CHU Novacare</div>';

        $blocQr = '';
        if ($urlVerification !== '') {
            $qr = QrCodeService::dataUri($urlVerification, 150);
            if ($qr !== '') {
                $blocQr = '<div class="qr">
                    <img src="' . $qr . '" style="width:120px;height:120px;">
                </div>';
            }
        }

        if ($estRdv) {
            $jour = date('d/m/Y', strtotime((string) $t['date_rdv'])) . ' a ' . substr((string) $t['heure_rdv'], 0, 5);
            $ligneJour = '<tr><td class="lib">Rendez-vous</td><td class="val">' . $ech($jour) . '</td></tr>'
                . (!empty($t['praticien_nom']) ? '<tr><td class="lib">Praticien</td><td class="val">' . $ech($t['praticien_nom']) . '</td></tr>' : '');
        } else {
            $jour = !empty($t['date_admission']) ? date('d/m/Y', strtotime((string) $t['date_admission'])) : '-';
            $ligneJour = '<tr><td class="lib">Jour d\'admission</td><td class="val">' . $ech($jour) . '</td></tr>'
                . '<tr><td class="lib">Horaires</td><td class="val">08h00 - 13h00</td></tr>';
        }

        return '<!DOCTYPE html><html><head><meta charset="UTF-8"><style>
            @page { margin: 16mm; }
            body { font-family: "DejaVu Sans", sans-serif; color: #0F172A; font-size: 12px; }
            .entete { width:100%; border-bottom: 2px solid #197EAD; padding-bottom: 10px; }
            .entete td { vertical-align: middle; }
            .etab { font-size: 15px; font-weight: bold; color: #197EAD; }
            .badge { color:#2f8552; font-weight:bold; font-size:11px; }
            .titre { text-align:center; font-size:20px; font-weight:bold; letter-spacing:1.5px; margin:22px 0 2px; }
            .sous { text-align:center; color:#475569; font-size:12px; margin-bottom:6px; }
            .num { text-align:center; font-size:20px; font-weight:bold; color:#197EAD; letter-spacing:1px; border-top:2px dashed #E2E8F0; border-bottom:2px dashed #E2E8F0; padding:10px 0; margin:14px 0; }
            table.k { width:100%; border-collapse:collapse; }
            table.k td { padding:7px 6px; font-size:12.5px; border-bottom:1px solid #F1F5F9; }
            td.lib { color:#64748B; width:45%; }
            td.val { font-weight:bold; text-align:right; }
            .vigile { margin-top:18px; padding:12px 14px; border-radius:8px; background:#EAF6FC; color:#197EAD; font-weight:bold; font-size:12.5px; text-align:center; }
            .qr { text-align:center; margin-top:18px; padding-top:14px; border-top:2px dashed #E2E8F0; }
            .qr-txt { font-size:10.5px; color:#475569; margin-top:6px; }
            .mention { font-size:9.5px; color:#94A3B8; text-align:center; margin-top:18px; }
        </style></head><body>
            <table class="entete"><tr>
                <td style="width:60px;">' . $enteteLogo . '</td>
                <td><div class="etab">' . $ech($etablissementNom) . '</div>
                    <div style="color:#475569;font-size:11px;">CHU Novacare</div></td>
                <td style="text-align:right;"><span class="badge">&#10004; PAYE</span></td>
            </tr></table>

            <div class="titre">' . ($estRdv ? 'TICKET DE CONSULTATION' : 'TICKET D\'ADMISSION') . '</div>
            <div class="sous">Recu &mdash; a presenter a l\'entree</div>
            <div class="num">N&deg; ' . $ech($t['numero_ticket'] ?? '') . '</div>

            <table class="k">
                <tr><td class="lib">Patient</td><td class="val">' . $ech($nom) . '</td></tr>
                <tr><td class="lib">N&deg; dossier</td><td class="val">' . $ech($t['numero_patient'] ?? '-') . '</td></tr>
                <tr><td class="lib">Service</td><td class="val">' . $ech($t['service_libelle'] ?? 'Consultation') . '</td></tr>
                ' . $ligneJour . '
                <tr><td class="lib">Montant</td><td class="val">' . $ech(number_format((float) ($t['montant'] ?? 0), 0, ',', ' ')) . ' FCFA</td></tr>
                <tr><td class="lib">Paiement</td><td class="val">' . $ech($modeLib) . '</td></tr>
                <tr><td class="lib">Reference</td><td class="val">' . $ech($t['numero_transaction'] ?? '-') . '</td></tr>
                <tr><td class="lib">Emis le</td><td class="val">' . $ech(!empty($t['created_at']) ? date('d/m/Y H:i', strtotime((string) $t['created_at'])) : '-') . '</td></tr>
            </table>

            ' . $blocQr . '
            <div class="mention">Document genere par le portail CHU Novacare. Ce recu vaut preuve de paiement.</div>
        </body></html>';
    }
}
