<?php

declare(strict_types=1);

namespace App\Services;

/**
 * Bon de sortie d'hospitalisation au format PDF imprimable (dompdf, logo SGES) : identification du
 * patient, sejour (service, lit, medecin, dates), motif et zone de signature du medecin.
 */
final class BonSortiePdfService
{
    /**
     * @param array<string, mixed> $hospitalisation
     */
    public static function construirePdf(array $hospitalisation, string $etablissementNom): string
    {
        return PdfService::genererDepuisHtml(self::html($hospitalisation, $etablissementNom));
    }

    /**
     * @param array<string, mixed> $h
     */
    private static function html(array $h, string $etablissementNom): string
    {
        $logo = PdfService::logoDataUri();
        $ech = static fn ($v): string => htmlspecialchars((string) $v, ENT_QUOTES, 'UTF-8');
        $reference = 'BS-' . str_pad((string) ($h['id'] ?? 0), 6, '0', STR_PAD_LEFT);
        $medecin = trim(($h['medecin_prenom'] ?? '') . ' ' . ($h['medecin_nom'] ?? ''));
        $lit = trim(($h['chambre_nom'] ?? '') . (empty($h['lit_numero']) ? '' : ' - ' . $h['lit_numero']));
        $dateFmt = static fn (?string $d): string => $d ? date('d/m/Y H:i', strtotime($d)) : '-';
        $enteteLogo = $logo !== '' ? '<img src="' . $logo . '" style="height:54px;">' : '<div style="font-size:20px;font-weight:bold;color:#197EAD;">SGES</div>';

        return '<!DOCTYPE html><html><head><meta charset="UTF-8"><style>
            @page { margin: 18mm 16mm; }
            body { font-family: "DejaVu Sans", sans-serif; color: #0F172A; font-size: 12px; }
            .entete { width:100%; border-bottom: 2px solid #197EAD; padding-bottom: 10px; }
            .entete td { vertical-align: top; }
            .etab { font-size: 15px; font-weight: bold; color: #197EAD; }
            .ref { text-align:right; color:#475569; font-size:11px; }
            .titre { text-align:center; font-size:19px; font-weight:bold; letter-spacing:1.5px; margin:22px 0 4px; }
            .sous { text-align:center; color:#475569; font-size:12px; margin-bottom:18px; }
            .st { font-size:11px; text-transform:uppercase; letter-spacing:.04em; color:#64748B; border-bottom:1px solid #E2E8F0; padding-bottom:4px; margin:16px 0 8px; }
            table.k { width:100%; border-collapse:collapse; }
            table.k td { padding:5px 6px; font-size:12px; vertical-align:top; }
            .lib { font-size:10px; text-transform:uppercase; color:#64748B; }
            .val { font-weight:bold; }
            .cr { border:1px solid #E2E8F0; border-radius:8px; padding:12px 14px; line-height:1.55; }
            .sign { margin-top:40px; text-align:right; }
            .ligne { display:inline-block; border-top:1px solid #94A3B8; padding-top:6px; color:#475569; font-size:11px; min-width:240px; text-align:center; }
            .mention { font-size:9.5px; color:#94A3B8; text-align:center; margin-top:24px; }
        </style></head><body>
            <table class="entete"><tr>
                <td style="width:60px;">' . $enteteLogo . '</td>
                <td><div class="etab">' . $ech($etablissementNom) . '</div>
                    <div style="color:#475569;font-size:11px;">CHU Novacare</div></td>
                <td class="ref"><div>Reference : ' . $ech($reference) . '</div><div>Edite le : ' . date('d/m/Y') . '</div></td>
            </tr></table>

            <div class="titre">BON DE SORTIE</div>
            <div class="sous">Hospitalisation</div>

            <div class="st">Patient</div>
            <table class="k"><tr>
                <td style="width:50%;"><div class="lib">Nom et prenom</div><div class="val">' . $ech(($h['patient_prenom'] ?? '') . ' ' . ($h['patient_nom'] ?? '')) . '</div></td>
                <td><div class="lib">N&deg; dossier</div><div class="val">' . $ech($h['numero_patient'] ?? '-') . '</div></td>
            </tr></table>

            <div class="st">Sejour</div>
            <table class="k"><tr>
                <td style="width:50%;"><div class="lib">Service</div><div class="val">' . $ech($h['service_nom'] ?? '-') . '</div></td>
                <td><div class="lib">Chambre / Lit</div><div class="val">' . $ech($lit !== '' ? $lit : '-') . '</div></td>
            </tr><tr>
                <td><div class="lib">Medecin responsable</div><div class="val">' . $ech($medecin !== '' ? 'Dr ' . $medecin : '-') . '</div></td>
                <td><div class="lib">Statut</div><div class="val">' . ($h['statut'] === 'terminee' ? 'Sortie prononcee' : 'En cours') . '</div></td>
            </tr><tr>
                <td><div class="lib">Date d\'admission</div><div class="val">' . $ech($dateFmt($h['date_admission'] ?? null)) . '</div></td>
                <td><div class="lib">Date de sortie</div><div class="val">' . $ech($dateFmt($h['date_sortie'] ?? null)) . '</div></td>
            </tr></table>

            <div class="st">Motif d\'admission</div>
            <div class="cr">' . ($ech($h['motif'] ?? '') !== '' ? nl2br($ech($h['motif'])) : '<em style="color:#94A3B8;">Non renseigne.</em>') . '</div>

            <div class="st">Consignes de sortie / suivi</div>
            <div class="cr" style="min-height:70px;">&nbsp;</div>

            <div class="sign"><div class="ligne">Le medecin responsable' . ($medecin !== '' ? '<br>Dr ' . $ech($medecin) : '') . '</div></div>

            <div class="mention">Document genere par SGES. La sortie definitive vaut decharge de l\'etablissement pour la periode d\'hospitalisation indiquee.</div>
        </body></html>';
    }
}
