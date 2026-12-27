<?php

declare(strict_types=1);

namespace App\Services;

use App\Models\Examen;

/**
 * Ordonnance d'examen (Lot B) au format PDF imprimable (dompdf, logo SGES). Fournit aussi des
 * modeles de resultats simules par type d'examen (aide a la saisie cote laboratoire / imagerie).
 */
final class OrdonnanceExamenPdfService
{
    /** Conclusions simulees proposees a la saisie du resultat, par type d'examen. */
    public const MODELES_RESULTAT = [
        'radiographie' => 'Pas de lesion osseuse traumatique visible. Interlignes articulaires conserves. Absence d\'epanchement.',
        'scanner' => 'Absence d\'anomalie de densite significative. Pas de processus expansif ni de saignement. Structures dans les limites de la normale.',
        'irm' => 'Absence d\'anomalie de signal parenchymateux. Pas de prise de contraste pathologique ni de processus expansif.',
        'echographie' => 'Echostructure normale des organes explores. Absence d\'epanchement ou de masse. Vascularisation conservee.',
        'analyse_biologique' => 'NFS : lignees dans les normes. CRP : 12 mg/L (legerement elevee). Ionogramme sanguin normal. Fonction renale conservee.',
        'autre' => 'Examen realise. Resultats dans les limites de la normale.',
    ];

    /**
     * @param array<string, mixed> $examen
     */
    public static function construirePdf(array $examen): string
    {
        return PdfService::genererDepuisHtml(self::html($examen));
    }

    /**
     * @param array<string, mixed> $examen
     */
    private static function html(array $examen): string
    {
        $logo = PdfService::logoDataUri();
        $ech = static fn ($v): string => htmlspecialchars((string) $v, ENT_QUOTES, 'UTF-8');
        $typeLibelle = Examen::TYPES[$examen['type_examen']] ?? ($examen['type_examen'] ?? '-');
        $reference = 'EX-' . str_pad((string) ($examen['id'] ?? 0), 6, '0', STR_PAD_LEFT);
        $age = !empty($examen['date_naissance']) ? ' (' . (new \DateTimeImmutable($examen['date_naissance']))->diff(new \DateTimeImmutable())->y . ' ans)' : '';
        $sexe = ($examen['sexe'] ?? '') === 'M' ? 'Masculin' : (($examen['sexe'] ?? '') === 'F' ? 'Feminin' : '-');
        $prescripteur = trim(($examen['prescripteur_prenom'] ?? '') . ' ' . ($examen['prescripteur_nom'] ?? ''));
        $enteteLogo = $logo !== '' ? '<img src="' . $logo . '" style="height:56px;">' : '<div style="font-size:20px;font-weight:bold;color:#197EAD;">SGES</div>';
        $urgent = ($examen['priorite'] ?? '') === 'urgente';

        return '<!DOCTYPE html><html><head><meta charset="UTF-8"><style>
            @page { margin: 20mm 18mm; }
            body { font-family: "DejaVu Sans", sans-serif; color: #0F172A; font-size: 12px; }
            .entete { width:100%; border-bottom: 2px solid #197EAD; padding-bottom: 10px; }
            .entete td { vertical-align: top; }
            .etab { font-size: 15px; font-weight: bold; color: #197EAD; }
            .ref { text-align:right; color:#475569; font-size:11px; }
            .titre { text-align:center; font-size:19px; font-weight:bold; letter-spacing:1.5px; margin:22px 0 4px; }
            .sous { text-align:center; color:#475569; font-size:12px; margin-bottom:18px; }
            .urgent { display:inline-block; background:#FEE2E2; color:#991B1B; font-weight:bold; padding:3px 10px; border-radius:999px; font-size:11px; }
            .st { font-size:11px; text-transform:uppercase; letter-spacing:.04em; color:#64748B; border-bottom:1px solid #E2E8F0; padding-bottom:4px; margin:16px 0 8px; }
            table.k { width:100%; border-collapse:collapse; }
            table.k td { padding:5px 6px; font-size:12px; vertical-align:top; }
            .lib { font-size:10px; text-transform:uppercase; color:#64748B; }
            .val { font-weight:bold; }
            .cadre { border:1px solid #E2E8F0; border-radius:8px; padding:12px 14px; margin-top:6px; }
            .type-examen { font-size:16px; font-weight:bold; color:#197EAD; }
            .sign { margin-top:40px; text-align:right; }
            .ligne { display:inline-block; border-top:1px solid #94A3B8; padding-top:6px; color:#475569; font-size:11px; min-width:240px; text-align:center; }
            .mention { font-size:9.5px; color:#94A3B8; text-align:center; margin-top:26px; }
        </style></head><body>
            <table class="entete"><tr>
                <td style="width:60px;">' . $enteteLogo . '</td>
                <td><div class="etab">CHU Novacare</div>
                    <div style="color:#475569;font-size:11px;">CHU Novacare</div></td>
                <td class="ref"><div>Reference : ' . $ech($reference) . '</div><div>Date : ' . $ech(date('d/m/Y', strtotime((string) ($examen['date_prescription'] ?? 'now')))) . '</div></td>
            </tr></table>

            <div class="titre">ORDONNANCE D\'EXAMEN</div>
            <div class="sous">Demande d\'examen complementaire' . ($urgent ? ' &nbsp; <span class="urgent">URGENT</span>' : '') . '</div>

            <div class="st">Patient</div>
            <table class="k"><tr>
                <td style="width:50%;"><div class="lib">Nom et prenom</div><div class="val">' . $ech(($examen['patient_prenom'] ?? '') . ' ' . ($examen['patient_nom'] ?? '')) . '</div></td>
                <td><div class="lib">N&deg; dossier</div><div class="val">' . $ech($examen['numero_patient'] ?? '-') . '</div></td>
            </tr><tr>
                <td><div class="lib">Date de naissance</div><div class="val">' . $ech((!empty($examen['date_naissance']) ? date('d/m/Y', strtotime($examen['date_naissance'])) : '-') . $age) . '</div></td>
                <td><div class="lib">Sexe</div><div class="val">' . $ech($sexe) . '</div></td>
            </tr></table>

            <div class="st">Examen demande</div>
            <div class="cadre">
                <div class="type-examen">' . $ech($typeLibelle) . '</div>
                <div style="margin-top:8px;"><span class="lib">Indication clinique :</span> ' . $ech($examen['indication'] ?? '-') . '</div>'
                . (!empty($examen['precisions']) ? '<div style="margin-top:6px;"><span class="lib">Precisions :</span> ' . $ech($examen['precisions']) . '</div>' : '')
                . (!empty($examen['service_nom']) ? '<div style="margin-top:6px;"><span class="lib">Service :</span> ' . $ech($examen['service_nom']) . '</div>' : '') . '
            </div>

            <div class="sign"><div class="ligne">Le medecin prescripteur' . ($prescripteur !== '' ? '<br><strong>Dr ' . $ech($prescripteur) . '</strong>' : '') . '</div></div>

            <div class="mention">Document genere par le SGES. Ordonnance a presenter au service concerne (Radiologie / IRM / Laboratoire).</div>
        </body></html>';
    }
}
