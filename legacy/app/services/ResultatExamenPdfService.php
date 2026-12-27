<?php

declare(strict_types=1);

namespace App\Services;

use App\Models\Examen;

/**
 * Compte rendu d'examen au format PDF imprimable (dompdf, logo CHU Novacare) : identification du patient,
 * examen (type, service, prescripteur, dates), indication et resultat (conclusion + detail), avec la
 * signature du praticien qui a realise l'examen. Telechargeable par le patient depuis son espace
 * lorsque le resultat est disponible (portail, Phase 3, 18/07/2026).
 */
final class ResultatExamenPdfService
{
    /**
     * @param array<string, mixed> $examen
     */
    public static function construirePdf(array $examen, string $etablissementNom): string
    {
        return PdfService::genererDepuisHtml(self::html($examen, $etablissementNom));
    }

    /**
     * @param array<string, mixed> $e
     */
    private static function html(array $e, string $etablissementNom): string
    {
        $logo = PdfService::logoDataUri();
        $ech = static fn ($v): string => htmlspecialchars((string) $v, ENT_QUOTES, 'UTF-8');
        $reference = 'RES-EXA-' . str_pad((string) ($e['id'] ?? 0), 6, '0', STR_PAD_LEFT);
        $type = Examen::TYPES[$e['type_examen']] ?? (string) $e['type_examen'];
        $prescripteur = trim((string) (($e['prescripteur_prenom'] ?? '') . ' ' . ($e['prescripteur_nom'] ?? '')));
        $realisateur = trim((string) (($e['realisateur_prenom'] ?? '') . ' ' . ($e['realisateur_nom'] ?? '')));
        $dateFmt = static fn (?string $d): string => $d ? date('d/m/Y H:i', strtotime($d)) : '-';

        $age = '';
        if (!empty($e['date_naissance'])) {
            $age = (string) (new \DateTime((string) $e['date_naissance']))->diff(new \DateTime())->y . ' ans';
        }
        $sexe = ($e['sexe'] ?? '') === 'M' ? 'Masculin' : (($e['sexe'] ?? '') === 'F' ? 'Feminin' : '-');
        $conclusion = trim((string) ($e['resultat_conclusion'] ?? ''));
        $detail = trim((string) ($e['resultat_detail'] ?? ''));
        $indication = trim((string) ($e['indication'] ?? ''));
        $enteteLogo = $logo !== '' ? '<img src="' . $logo . '" style="height:54px;">' : '<div style="font-size:20px;font-weight:bold;color:#197EAD;">CHU Novacare</div>';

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
            .concl { border-left:4px solid #44B374; background:#F0FAF4; }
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

            <div class="titre">COMPTE RENDU D\'EXAMEN</div>
            <div class="sous">' . $ech($type) . '</div>

            <div class="st">Patient</div>
            <table class="k"><tr>
                <td style="width:50%;"><div class="lib">Nom et prenom</div><div class="val">' . $ech(($e['patient_prenom'] ?? '') . ' ' . ($e['patient_nom'] ?? '')) . '</div></td>
                <td><div class="lib">N&deg; dossier</div><div class="val">' . $ech($e['numero_patient'] ?? '-') . '</div></td>
            </tr><tr>
                <td><div class="lib">Date de naissance</div><div class="val">' . $ech(!empty($e['date_naissance']) ? date('d/m/Y', strtotime((string) $e['date_naissance'])) . ($age !== '' ? ' (' . $age . ')' : '') : '-') . '</div></td>
                <td><div class="lib">Sexe</div><div class="val">' . $ech($sexe) . '</div></td>
            </tr></table>

            <div class="st">Examen</div>
            <table class="k"><tr>
                <td style="width:50%;"><div class="lib">Type</div><div class="val">' . $ech($type) . '</div></td>
                <td><div class="lib">Service</div><div class="val">' . $ech($e['service_nom'] ?? '-') . '</div></td>
            </tr><tr>
                <td><div class="lib">Prescrit par</div><div class="val">' . $ech($prescripteur !== '' ? 'Dr ' . $prescripteur : '-') . '</div></td>
                <td><div class="lib">Realise par</div><div class="val">' . $ech($realisateur !== '' ? $realisateur : '-') . '</div></td>
            </tr><tr>
                <td><div class="lib">Date de prescription</div><div class="val">' . $ech($dateFmt($e['date_prescription'] ?? null)) . '</div></td>
                <td><div class="lib">Date du resultat</div><div class="val">' . $ech($dateFmt($e['date_resultat'] ?? null)) . '</div></td>
            </tr></table>

            ' . ($indication !== '' ? '<div class="st">Indication</div><div class="cr">' . nl2br($ech($indication)) . '</div>' : '') . '

            <div class="st">Resultat - Conclusion</div>
            <div class="cr concl">' . ($conclusion !== '' ? nl2br($ech($conclusion)) : '<em style="color:#94A3B8;">Non renseignee.</em>') . '</div>

            ' . ($detail !== '' ? '<div class="st">Compte rendu detaille</div><div class="cr">' . nl2br($ech($detail)) . '</div>' : '') . '

            <div class="sign"><div class="ligne">Le praticien' . ($realisateur !== '' ? '<br>' . $ech($realisateur) : '') . '</div></div>

            <div class="mention">Document genere par le portail CHU Novacare. Compte rendu a presenter a votre medecin traitant.</div>
        </body></html>';
    }
}
