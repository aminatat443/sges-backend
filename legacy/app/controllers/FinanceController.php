<?php

declare(strict_types=1);

namespace App\Controllers;

use App\Models\Etablissement as EtablissementService;
use App\Services\CaisseFinanceService;
use App\Services\PdfService;

/**
 * Gestion financiere de la caisse (22/07/2026) : recettes des tickets encaisses, par mois, avec export
 * CSV / PDF pour la comptabilite. Reserve aux roles disposant de la permission tickets (caissier).
 * Portee sur l'etablissement de l'utilisateur.
 */
final class FinanceController extends Controller
{
    public function index(): void
    {
        $this->requirePermission('tickets', 'view');
        $etab = (int) ($_SESSION['etablissement_id'] ?? 0);
        $mois = $this->moisValide($etab);

        $this->view('caisse/finances', [
            'titre' => 'Gestion financière',
            'moisDispo' => CaisseFinanceService::moisDisponibles($etab),
            'mois' => $mois,
            'recap' => CaisseFinanceService::recap($etab, $mois),
            'lignes' => CaisseFinanceService::lignes($etab, $mois),
        ]);
    }

    /** Export CSV (separateur « ; », UTF-8 avec BOM pour Excel) du mois selectionne. */
    public function exportCsv(): void
    {
        $this->requirePermission('tickets', 'view');
        $etab = (int) ($_SESSION['etablissement_id'] ?? 0);
        $mois = $this->moisValide($etab);
        $lignes = CaisseFinanceService::lignes($etab, $mois);
        $modes = ['espece' => 'Espèce', 'wave' => 'Wave', 'orange_money' => 'Orange Money'];

        header('Content-Type: text/csv; charset=utf-8');
        header('Content-Disposition: attachment; filename="recettes-' . $mois . '.csv"');

        $sortie = fopen('php://output', 'w');
        fwrite($sortie, "\xEF\xBB\xBF"); // BOM UTF-8
        fputcsv($sortie, ['Date', 'N° ticket', 'Patient', 'N° dossier', 'Montant (FCFA)', 'Mode', 'Transaction', 'Canal'], ';');
        foreach ($lignes as $l) {
            fputcsv($sortie, [
                date('d/m/Y H:i', strtotime((string) $l['created_at'])),
                (string) $l['numero_ticket'],
                trim(($l['patient_prenom'] ?? '') . ' ' . ($l['patient_nom'] ?? '')),
                (string) ($l['numero_patient'] ?? '-'),
                number_format((float) $l['montant'], 0, ',', ' '),
                $modes[$l['mode_paiement']] ?? (string) $l['mode_paiement'],
                (string) ($l['numero_transaction'] ?? '-'),
                ($l['canal'] ?? 'en_ligne') === 'sur_place' ? 'Guichet' : 'En ligne',
            ], ';');
        }
        fclose($sortie);
    }

    /** Export PDF (etat des recettes) du mois selectionne. */
    public function exportPdf(): void
    {
        $this->requirePermission('tickets', 'view');
        $etab = (int) ($_SESSION['etablissement_id'] ?? 0);
        $mois = $this->moisValide($etab);
        $recap = CaisseFinanceService::recap($etab, $mois);
        $lignes = CaisseFinanceService::lignes($etab, $mois);
        $etablissement = EtablissementService::find($etab);

        $pdf = PdfService::genererDepuisHtml($this->htmlPdf($mois, $recap, $lignes, $etablissement['nom'] ?? 'CHU Novacare'));
        header('Content-Type: application/pdf');
        header('Content-Disposition: attachment; filename="recettes-' . $mois . '.pdf"');
        header('Content-Length: ' . strlen($pdf));
        echo $pdf;
    }

    private function moisValide(int $etab): string
    {
        $dispo = CaisseFinanceService::moisDisponibles($etab);
        $mois = (string) ($_GET['mois'] ?? ($dispo[0] ?? date('Y-m')));

        if (preg_match('/^\d{4}-\d{2}$/', $mois) !== 1) {
            $mois = $dispo[0] ?? date('Y-m');
        }

        return $mois;
    }

    /**
     * @param array{total:float, nombre:int, parMode:array<string, array{libelle:string, montant:float, nombre:int}>} $recap
     * @param array<int, array<string, mixed>> $lignes
     */
    private function htmlPdf(string $mois, array $recap, array $lignes, string $etablissementNom): string
    {
        $ech = static fn ($v): string => htmlspecialchars((string) $v, ENT_QUOTES, 'UTF-8');
        $fmt = static fn (float $m): string => number_format($m, 0, ',', ' ');
        $logo = PdfService::logoDataUri();
        $entete = $logo !== '' ? '<img src="' . $logo . '" style="height:46px;">' : '<div style="font-size:18px;font-weight:bold;color:#197EAD;">CHU Novacare</div>';

        $rangs = '';
        foreach ($recap['parMode'] as $m) {
            $rangs .= '<tr><td>' . $ech($m['libelle']) . '</td><td class="r">' . $ech((string) $m['nombre'])
                . '</td><td class="r">' . $fmt($m['montant']) . ' FCFA</td></tr>';
        }

        $detail = '';
        $modes = ['espece' => 'Espèce', 'wave' => 'Wave', 'orange_money' => 'Orange Money'];
        foreach ($lignes as $l) {
            $detail .= '<tr>'
                . '<td>' . $ech(date('d/m/Y H:i', strtotime((string) $l['created_at']))) . '</td>'
                . '<td>' . $ech($l['numero_ticket']) . '</td>'
                . '<td>' . $ech(trim(($l['patient_prenom'] ?? '') . ' ' . ($l['patient_nom'] ?? ''))) . '</td>'
                . '<td>' . $ech($modes[$l['mode_paiement']] ?? $l['mode_paiement']) . '</td>'
                . '<td class="r">' . $fmt((float) $l['montant']) . '</td>'
                . '</tr>';
        }

        return '<!DOCTYPE html><html><head><meta charset="UTF-8"><style>
            @page { margin: 14mm; }
            body { font-family: "DejaVu Sans", sans-serif; color: #0F172A; font-size: 11px; }
            .entete { width:100%; border-bottom: 2px solid #197EAD; padding-bottom: 8px; margin-bottom: 12px; }
            .entete td { vertical-align: middle; }
            .etab { font-size: 14px; font-weight: bold; color: #197EAD; }
            h1 { font-size: 16px; margin: 6px 0 2px; }
            .sous { color:#475569; margin-bottom:12px; }
            table { width:100%; border-collapse:collapse; margin-bottom:14px; }
            th, td { padding:6px 8px; border-bottom:1px solid #E2E8F0; text-align:left; }
            th { background:#F1F5F9; font-size:10px; text-transform:uppercase; letter-spacing:.03em; }
            td.r, th.r { text-align:right; }
            .total { font-size:14px; font-weight:bold; color:#197EAD; }
            .mention { font-size:9px; color:#94A3B8; text-align:center; margin-top:16px; }
        </style></head><body>
            <table class="entete"><tr>
                <td style="width:56px;">' . $entete . '</td>
                <td><div class="etab">' . $ech($etablissementNom) . '</div>
                    <div style="color:#475569;font-size:10px;">Etat des recettes de caisse</div></td>
                <td style="text-align:right;" class="total">' . $fmt($recap['total']) . ' FCFA</td>
            </tr></table>

            <h1>Recettes &mdash; ' . $ech(CaisseFinanceService::libelleMois($mois)) . '</h1>
            <div class="sous">' . $ech((string) $recap['nombre']) . ' ticket(s) encaisse(s).</div>

            <table>
                <thead><tr><th>Mode de paiement</th><th class="r">Tickets</th><th class="r">Montant</th></tr></thead>
                <tbody>' . $rangs . '
                    <tr><td class="total">Total</td><td class="r total">' . $ech((string) $recap['nombre']) . '</td><td class="r total">' . $fmt($recap['total']) . ' FCFA</td></tr>
                </tbody>
            </table>

            <h1 style="font-size:13px;">Detail des encaissements</h1>
            <table>
                <thead><tr><th>Date</th><th>Ticket</th><th>Patient</th><th>Mode</th><th class="r">Montant</th></tr></thead>
                <tbody>' . ($detail !== '' ? $detail : '<tr><td colspan="5" style="text-align:center;color:#94A3B8;">Aucun encaissement ce mois.</td></tr>') . '</tbody>
            </table>

            <div class="mention">Document genere par le SGES le ' . date('d/m/Y H:i') . '. Etat indicatif des recettes de caisse.</div>
        </body></html>';
    }
}
