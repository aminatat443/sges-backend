<?php

declare(strict_types=1);

namespace App\Services;

use App\Models\PlanningOperatoire;

/**
 * Compte-rendu operatoire au format PDF imprimable (dompdf, logo SGES), structure de maniere
 * realiste (identification, equipe, intervention, compte-rendu operatoire, suites, signature).
 */
final class CompteRenduOperatoirePdfService
{
    /**
     * Modele de compte-rendu post-operatoire pre-rempli (structure realiste, a completer).
     */
    public const MODELE = "DIAGNOSTIC PRE-OPERATOIRE :\n\nDIAGNOSTIC POST-OPERATOIRE :\n\n"
        . "TYPE D'ANESTHESIE :\n\nINSTALLATION / VOIE D'ABORD :\n\n"
        . "COMPTE-RENDU OPERATOIRE (deroulement, gestes realises) :\n\n"
        . "INCIDENTS PER-OPERATOIRES :\n\nPERTES SANGUINES ESTIMEES :\n\n"
        . "DRAINAGE / MATERIEL LAISSE EN PLACE :\n\nSUITES OPERATOIRES IMMEDIATES :\n\n"
        . "PRESCRIPTIONS POST-OPERATOIRES / SURVEILLANCE :\n";

    /**
     * @param array<string, mixed> $operation
     */
    public static function construirePdf(array $operation, string $etablissementNom): string
    {
        return PdfService::genererDepuisHtml(self::html($operation, $etablissementNom));
    }

    /**
     * @param array<string, mixed> $operation
     */
    private static function html(array $operation, string $etablissementNom): string
    {
        $logo = PdfService::logoDataUri();
        $ech = static fn ($v): string => htmlspecialchars((string) $v, ENT_QUOTES, 'UTF-8');
        $reference = 'CRO-' . str_pad((string) ($operation['id'] ?? 0), 6, '0', STR_PAD_LEFT);
        $chirurgien = trim(($operation['chirurgien_prenom'] ?? '') . ' ' . ($operation['chirurgien_nom'] ?? ''));
        $age = !empty($operation['date_naissance']) ? ' (' . (new \DateTimeImmutable($operation['date_naissance']))->diff(new \DateTimeImmutable())->y . ' ans)' : '';
        $sexe = ($operation['sexe'] ?? '') === 'M' ? 'Masculin' : (($operation['sexe'] ?? '') === 'F' ? 'Feminin' : '-');
        $statut = PlanningOperatoire::STATUTS[$operation['statut'] ?? ''] ?? ($operation['statut'] ?? '-');
        $enteteLogo = $logo !== '' ? '<img src="' . $logo . '" style="height:54px;">' : '<div style="font-size:20px;font-weight:bold;color:#197EAD;">SGES</div>';
        $compteRendu = trim((string) ($operation['compte_rendu'] ?? ''));
        $corpsCr = $compteRendu !== '' ? nl2br($ech($compteRendu)) : '<em style="color:#94A3B8;">Compte-rendu non renseigne.</em>';

        return '<!DOCTYPE html><html><head><meta charset="UTF-8"><style>
            @page { margin: 18mm 16mm; }
            body { font-family: "DejaVu Sans", sans-serif; color: #0F172A; font-size: 12px; }
            .entete { width:100%; border-bottom: 2px solid #197EAD; padding-bottom: 10px; }
            .entete td { vertical-align: top; }
            .etab { font-size: 15px; font-weight: bold; color: #197EAD; }
            .ref { text-align:right; color:#475569; font-size:11px; }
            .titre { text-align:center; font-size:19px; font-weight:bold; letter-spacing:1.5px; margin:20px 0 4px; }
            .sous { text-align:center; color:#475569; font-size:12px; margin-bottom:16px; }
            .st { font-size:11px; text-transform:uppercase; letter-spacing:.04em; color:#64748B; border-bottom:1px solid #E2E8F0; padding-bottom:4px; margin:16px 0 8px; }
            table.k { width:100%; border-collapse:collapse; }
            table.k td { padding:4px 6px; font-size:12px; vertical-align:top; }
            .lib { font-size:10px; text-transform:uppercase; color:#64748B; }
            .val { font-weight:bold; }
            .cr { border:1px solid #E2E8F0; border-radius:8px; padding:12px 14px; line-height:1.55; white-space:normal; }
            .sign { margin-top:34px; text-align:right; }
            .ligne { display:inline-block; border-top:1px solid #94A3B8; padding-top:6px; color:#475569; font-size:11px; min-width:240px; text-align:center; }
            .mention { font-size:9.5px; color:#94A3B8; text-align:center; margin-top:22px; }
        </style></head><body>
            <table class="entete"><tr>
                <td style="width:60px;">' . $enteteLogo . '</td>
                <td><div class="etab">' . $ech($etablissementNom) . '</div>
                    <div style="color:#475569;font-size:11px;">CHU Novacare</div></td>
                <td class="ref"><div>Reference : ' . $ech($reference) . '</div><div>Edite le : ' . date('d/m/Y') . '</div></td>
            </tr></table>

            <div class="titre">COMPTE-RENDU OPERATOIRE</div>
            <div class="sous">' . $ech($operation['intervention'] ?? '') . '</div>

            <div class="st">Patient</div>
            <table class="k"><tr>
                <td style="width:50%;"><div class="lib">Nom et prenom</div><div class="val">' . $ech(($operation['patient_prenom'] ?? '') . ' ' . ($operation['patient_nom'] ?? '')) . '</div></td>
                <td><div class="lib">N&deg; dossier</div><div class="val">' . $ech($operation['numero_patient'] ?? '-') . '</div></td>
            </tr><tr>
                <td><div class="lib">Date de naissance</div><div class="val">' . $ech((!empty($operation['date_naissance']) ? date('d/m/Y', strtotime($operation['date_naissance'])) : '-') . $age) . '</div></td>
                <td><div class="lib">Sexe</div><div class="val">' . $ech($sexe) . '</div></td>
            </tr></table>

            <div class="st">Intervention</div>
            <table class="k"><tr>
                <td style="width:50%;"><div class="lib">Chirurgien</div><div class="val">' . ($chirurgien !== '' ? 'Dr ' . $ech($chirurgien) : '-') . '</div></td>
                <td><div class="lib">Salle</div><div class="val">' . $ech($operation['salle'] ?? '-') . '</div></td>
            </tr><tr>
                <td><div class="lib">Date / heure</div><div class="val">' . $ech(!empty($operation['date_prevue']) ? date('d/m/Y a H\hi', strtotime($operation['date_prevue'])) : '-') . '</div></td>
                <td><div class="lib">Duree</div><div class="val">' . $ech(!empty($operation['duree_minutes']) ? $operation['duree_minutes'] . ' min' : '-') . ' &nbsp;·&nbsp; Statut : ' . $ech($statut) . '</div></td>
            </tr></table>

            <div class="st">Compte-rendu operatoire</div>
            <div class="cr">' . $corpsCr . '</div>

            <div class="sign"><div class="ligne">Le chirurgien' . ($chirurgien !== '' ? '<br><strong>Dr ' . $ech($chirurgien) . '</strong>' : '') . '</div></div>

            <div class="mention">Document genere par le SGES. Compte-rendu operatoire a verser au dossier medical du patient.</div>
        </body></html>';
    }
}
