<?php

declare(strict_types=1);

namespace App\Services;

/**
 * Fiche de transfert de patient au format PDF (#12). Genere un vrai PDF (dompdf, logo SGES) a
 * partir des donnees du transfert, a signer par le medecin responsable. Mise en page en tableaux
 * (dompdf ne supporte pas flexbox/grid).
 */
final class FicheTransfertPdfService
{
    private const PRIORITES = [
        'normale' => 'Normale',
        'rapide' => 'Rapide',
        'urgente' => 'Urgente',
        'critique' => 'Critique',
    ];

    /**
     * @param array<string, mixed> $transfert
     */
    public static function construirePdf(array $transfert): string
    {
        return PdfService::genererDepuisHtml(self::html($transfert));
    }

    /**
     * @param array<string, mixed> $transfert
     */
    private static function html(array $transfert): string
    {
        $logo = PdfService::logoDataUri();
        $ech = static fn ($v): string => htmlspecialchars((string) $v, ENT_QUOTES, 'UTF-8');
        $date = static fn (?string $d): string => $d ? date('d/m/Y', strtotime($d)) : '-';

        $age = '';
        if (!empty($transfert['patient_date_naissance'])) {
            $age = ' (' . (new \DateTime($transfert['patient_date_naissance']))->diff(new \DateTime())->y . ' ans)';
        }
        $reference = 'TR-' . str_pad((string) ($transfert['id'] ?? 0), 6, '0', STR_PAD_LEFT);
        $sexe = ($transfert['patient_sexe'] ?? '') === 'M' ? 'Masculin' : (($transfert['patient_sexe'] ?? '') === 'F' ? 'Feminin' : '-');
        $priorite = self::PRIORITES[$transfert['priorite'] ?? ''] ?? ($transfert['priorite'] ?? '-');
        $consentement = (int) ($transfert['consentement_donne'] ?? 0) === 1 ? 'Recueilli' : 'Non renseigne';
        $commune = !empty($transfert['source_commune']) ? $ech($transfert['source_commune']) : '.....................';

        $enteteLogo = $logo !== '' ? '<img src="' . $logo . '" style="height:56px;">' : '<div style="font-size:20px;font-weight:bold;color:#197EAD;">SGES</div>';

        return '<!DOCTYPE html><html><head><meta charset="UTF-8"><style>
            @page { margin: 16mm 16mm; }
            body { font-family: "DejaVu Sans", sans-serif; color: #0F172A; font-size: 12px; }
            .entete { width: 100%; border-bottom: 2px solid #197EAD; padding-bottom: 10px; }
            .entete td { vertical-align: top; }
            .etab-nom { font-size: 15px; font-weight: bold; color: #197EAD; }
            .detail { color: #475569; font-size: 11px; }
            .ref { text-align: right; color: #475569; font-size: 11px; }
            .titre { text-align: center; font-size: 19px; font-weight: bold; letter-spacing: 2px; margin: 22px 0 4px; }
            .sous-titre { text-align: center; color: #475569; font-size: 12px; margin-bottom: 18px; }
            .avert { background: #FEF3C7; color: #92400E; padding: 9px 12px; border-radius: 6px; font-size: 11.5px; margin-bottom: 18px; }
            .section-titre { font-size: 11px; text-transform: uppercase; letter-spacing: .04em; color: #64748B; border-bottom: 1px solid #E2E8F0; padding-bottom: 4px; margin: 18px 0 8px; }
            table.infos { width: 100%; border-collapse: collapse; }
            table.infos td { padding: 4px 6px; font-size: 12px; vertical-align: top; }
            .libelle { font-size: 10px; text-transform: uppercase; letter-spacing: .04em; color: #64748B; }
            .valeur { font-weight: bold; }
            .bloc-etab { background: #F8FAFC; border: 1px solid #E2E8F0; border-radius: 8px; padding: 8px 12px; margin-bottom: 4px; }
            .bloc-etab .nom { font-weight: bold; font-size: 13px; }
            .fleche { text-align: center; color: #197EAD; font-size: 16px; margin: 4px 0; }
            .texte-libre { white-space: pre-wrap; }
            table.signatures { width: 100%; margin-top: 34px; border-collapse: collapse; }
            table.signatures td { width: 50%; vertical-align: top; padding: 0 12px; }
            .role-sign { font-size: 11px; color: #475569; margin-bottom: 4px; }
            .cadre { height: 80px; border: 1px dashed #94A3B8; border-radius: 6px; }
            .mention { font-size: 9.5px; color: #94A3B8; text-align: center; margin-top: 22px; }
        </style></head><body>
            <table class="entete"><tr>
                <td style="width:60px;">' . $enteteLogo . '</td>
                <td>
                    <div class="etab-nom">' . $ech($transfert['etablissement_source_nom'] ?? '') . '</div>'
                    . (!empty($transfert['source_adresse']) ? '<div class="detail">' . $ech($transfert['source_adresse']) . (!empty($transfert['source_commune']) ? ', ' . $ech($transfert['source_commune']) : '') . '</div>' : '')
                    . (!empty($transfert['source_telephone']) ? '<div class="detail">Tel : ' . $ech($transfert['source_telephone']) . '</div>' : '') . '
                </td>
                <td class="ref">
                    <div>Reference : ' . $ech($reference) . '</div>
                    <div>Date : ' . $ech($date($transfert['date_demande'] ?? null)) . '</div>
                </td>
            </tr></table>

            <div class="titre">FICHE DE TRANSFERT</div>
            <div class="sous-titre">Transfert de patient et de dossier medical</div>

            <div class="avert">Ce document doit etre signe manuellement par le medecin responsable avant tout transfert effectif du patient.</div>

            <div class="section-titre">Patient</div>
            <table class="infos"><tr>
                <td style="width:50%;"><div class="libelle">Nom et prenom</div><div class="valeur">' . $ech(($transfert['patient_prenom'] ?? '') . ' ' . ($transfert['patient_nom'] ?? '')) . '</div></td>
                <td style="width:50%;"><div class="libelle">N&deg; dossier</div><div class="valeur">' . $ech($transfert['numero_patient'] ?? '-') . '</div></td>
            </tr><tr>
                <td><div class="libelle">Date de naissance</div><div class="valeur">' . $ech($date($transfert['patient_date_naissance'] ?? null) . $age) . '</div></td>
                <td><div class="libelle">Sexe</div><div class="valeur">' . $ech($sexe) . '</div></td>
            </tr></table>

            <div class="section-titre">Etablissements</div>
            <div class="bloc-etab"><div class="libelle">Etablissement d\'origine</div><div class="nom">' . $ech($transfert['etablissement_source_nom'] ?? '') . '</div></div>
            <div class="fleche">&#8595;</div>
            <div class="bloc-etab"><div class="libelle">Etablissement destinataire</div><div class="nom">' . $ech(($transfert['etablissement_destinataire_nom'] ?? '') . (!empty($transfert['destinataire_commune']) ? ' - ' . $transfert['destinataire_commune'] : '')) . '</div></div>

            <div class="section-titre">Motif et priorite</div>
            <table class="infos"><tr>
                <td style="width:33%;"><div class="libelle">Priorite</div><div class="valeur">' . $ech($priorite) . '</div></td>
                <td style="width:34%;"><div class="libelle">Consentement du patient</div><div class="valeur">' . $ech($consentement) . '</div></td>
                <td style="width:33%;"><div class="libelle">Demande par</div><div class="valeur">' . $ech(($transfert['demandeur_prenom'] ?? '') . ' ' . ($transfert['demandeur_nom'] ?? '')) . '</div></td>
            </tr></table>
            <table class="infos"><tr><td><div class="libelle">Motif</div><div class="valeur texte-libre">' . $ech($transfert['motif'] ?? '') . '</div></td></tr>'
            . (!empty($transfert['observations']) ? '<tr><td><div class="libelle">Observations</div><div class="texte-libre">' . $ech($transfert['observations']) . '</div></td></tr>' : '') . '</table>

            <table class="signatures"><tr>
                <td><div class="role-sign">Medecin responsable (nom, signature et cachet)</div><div class="cadre"></div></td>
                <td><div class="role-sign">Fait a ' . $commune . ', le</div><div class="cadre"></div></td>
            </tr></table>

            <div class="mention">Document genere par le SGES. Le transfert n\'est effectif qu\'apres signature manuelle du medecin responsable et acceptation par l\'etablissement destinataire.</div>
        </body></html>';
    }
}
