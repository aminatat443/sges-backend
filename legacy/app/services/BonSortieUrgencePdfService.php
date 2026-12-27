<?php

declare(strict_types=1);

namespace App\Services;

/**
 * Bon de sortie des urgences au format PDF imprimable (dompdf, logo SGES) : identification du patient,
 * passage (motif, priorite, horaires, medecin), soins realises, consignes et double zone de signature
 * (medecin + patient) afin que le patient signe sa decharge de sortie.
 */
final class BonSortieUrgencePdfService
{
    /**
     * @param array<string, mixed> $passage
     */
    public static function construirePdf(array $passage, string $etablissementNom): string
    {
        return PdfService::genererDepuisHtml(self::html($passage, $etablissementNom));
    }

    /**
     * @param array<string, mixed> $p
     */
    private static function html(array $p, string $etablissementNom): string
    {
        $logo = PdfService::logoDataUri();
        $ech = static fn ($v): string => htmlspecialchars((string) $v, ENT_QUOTES, 'UTF-8');
        $reference = 'BSU-' . str_pad((string) ($p['id'] ?? 0), 6, '0', STR_PAD_LEFT);
        $medecin = trim(($p['medecin_prenom'] ?? '') . ' ' . ($p['medecin_nom'] ?? ''));
        $lit = trim(($p['chambre_nom'] ?? '') . (empty($p['lit_numero']) ? '' : ' - ' . $p['lit_numero']));
        $dateFmt = static fn (?string $d): string => $d ? date('d/m/Y H:i', strtotime($d)) : '-';
        $niveaux = UrgenceService::NIVEAUX_TRIAGE;
        $priorite = isset($p['niveau_triage'], $niveaux[$p['niveau_triage']]) ? $niveaux[$p['niveau_triage']][0] : 'Non trie';

        $duree = '-';
        if (!empty($p['heure_arrivee']) && !empty($p['heure_sortie'])) {
            $minutes = max(0, (int) round((strtotime($p['heure_sortie']) - strtotime($p['heure_arrivee'])) / 60));
            $duree = $minutes >= 60 ? intdiv($minutes, 60) . ' h ' . str_pad((string) ($minutes % 60), 2, '0', STR_PAD_LEFT) : $minutes . ' min';
        }

        $age = '';
        if (!empty($p['date_naissance'])) {
            $age = (string) (new \DateTime($p['date_naissance']))->diff(new \DateTime())->y . ' ans';
        }

        $soins = trim((string) ($p['soins_urgence'] ?? ''));
        $observations = trim((string) ($p['observations_triage'] ?? ''));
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
            table.sign { width:100%; margin-top:40px; border-collapse:collapse; }
            table.sign td { width:50%; text-align:center; vertical-align:top; padding:0 10px; }
            .ligne { border-top:1px solid #94A3B8; padding-top:6px; color:#475569; font-size:11px; margin-top:48px; }
            .mention { font-size:9.5px; color:#94A3B8; text-align:center; margin-top:24px; }
        </style></head><body>
            <table class="entete"><tr>
                <td style="width:60px;">' . $enteteLogo . '</td>
                <td><div class="etab">' . $ech($etablissementNom) . '</div>
                    <div style="color:#475569;font-size:11px;">CHU Novacare</div></td>
                <td class="ref"><div>Reference : ' . $ech($reference) . '</div><div>Edite le : ' . date('d/m/Y') . '</div></td>
            </tr></table>

            <div class="titre">BON DE SORTIE</div>
            <div class="sous">Service des urgences</div>

            <div class="st">Patient</div>
            <table class="k"><tr>
                <td style="width:50%;"><div class="lib">Nom et prenom</div><div class="val">' . $ech(($p['patient_prenom'] ?? '') . ' ' . ($p['patient_nom'] ?? '')) . '</div></td>
                <td><div class="lib">N&deg; dossier</div><div class="val">' . $ech($p['numero_patient'] ?? '-') . '</div></td>
            </tr><tr>
                <td><div class="lib">Date de naissance</div><div class="val">' . $ech(!empty($p['date_naissance']) ? date('d/m/Y', strtotime($p['date_naissance'])) . ($age !== '' ? ' (' . $age . ')' : '') : '-') . '</div></td>
                <td><div class="lib">Priorite de triage</div><div class="val">' . $ech($priorite) . '</div></td>
            </tr></table>

            <div class="st">Passage aux urgences</div>
            <table class="k"><tr>
                <td style="width:50%;"><div class="lib">Arrivee</div><div class="val">' . $ech($dateFmt($p['heure_arrivee'] ?? null)) . '</div></td>
                <td><div class="lib">Sortie</div><div class="val">' . $ech($dateFmt($p['heure_sortie'] ?? null)) . '</div></td>
            </tr><tr>
                <td><div class="lib">Duree de prise en charge</div><div class="val">' . $ech($duree) . '</div></td>
                <td><div class="lib">Box / Lit</div><div class="val">' . $ech($lit !== '' ? $lit : '-') . '</div></td>
            </tr><tr>
                <td><div class="lib">Medecin</div><div class="val">' . $ech($medecin !== '' ? 'Dr ' . $medecin : '-') . '</div></td>
                <td><div class="lib">Orientation</div><div class="val">Retour a domicile</div></td>
            </tr></table>

            <div class="st">Motif d\'admission</div>
            <div class="cr">' . ($ech($p['motif'] ?? '') !== '' ? nl2br($ech($p['motif'])) : '<em style="color:#94A3B8;">Non renseigne.</em>') . '</div>
            ' . ($observations !== '' ? '<div class="st">Observations de triage</div><div class="cr">' . nl2br($ech($observations)) . '</div>' : '') . '

            <div class="st">Soins et actes realises</div>
            <div class="cr">' . ($soins !== '' ? nl2br($ech($soins)) : '<em style="color:#94A3B8;">Aucun soin consigne.</em>') . '</div>

            <div class="st">Consignes de sortie / suivi</div>
            <div class="cr" style="min-height:64px;">&nbsp;</div>

            <table class="sign"><tr>
                <td><div class="ligne">Le medecin des urgences' . ($medecin !== '' ? '<br>Dr ' . $ech($medecin) : '') . '</div></td>
                <td><div class="ligne">Le patient (lu et approuve)</div></td>
            </tr></table>

            <div class="mention">Document genere par SGES. La signature du patient vaut decharge de sortie du service des urgences pour le passage indique.</div>
        </body></html>';
    }
}
