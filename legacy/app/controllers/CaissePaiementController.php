<?php

declare(strict_types=1);

namespace App\Controllers;

use App\Models\DemandePaiement;
use App\Models\Notification;
use App\Models\TicketAdmission;
use App\Services\AuditService;
use App\Services\PaiementService;

/**
 * Encaissement present iel par QR (22/07/2026). Le caissier genere une demande de paiement mobile et
 * affiche un QR ; le patient le scanne, paie (Wave / Orange Money simule), et le ticket est cree tandis
 * que le caissier est notifie automatiquement, sans saisie de numero de transaction.
 */
final class CaissePaiementController extends Controller
{
    /** Caissier : ecran d'attente avec le QR a presenter au patient. */
    public function attente(string $code): void
    {
        $this->requirePermission('tickets', 'create');
        $demande = DemandePaiement::trouverParCode($code);
        if ($demande === null || (int) $demande['caissier_id'] !== (int) ($_SESSION['utilisateur_id'] ?? 0)) {
            $this->redirect('/tickets');
        }

        $this->view('caisse/qr-attente', [
            'titre' => 'Paiement par QR',
            'demande' => $demande,
            'urlPaiement' => $this->urlAbsolue('/payer/' . $code),
        ]);
    }

    /** Caissier : etat de la demande (polling JSON). */
    public function statut(string $code): void
    {
        $this->requirePermission('tickets', 'create');
        header('Content-Type: application/json; charset=utf-8');
        $demande = DemandePaiement::trouverParCode($code);
        echo json_encode([
            'statut' => $demande['statut'] ?? 'inconnu',
            'ticket_id' => $demande['ticket_id'] ?? null,
        ]);
    }

    /** PUBLIC : le patient scanne le QR et arrive sur l'ecran de paiement (Wave / Orange Money simule). */
    public function payer(string $code): void
    {
        $demande = DemandePaiement::trouverParCode($code);
        if ($demande === null) {
            http_response_code(404);
            $this->view('errors/404', [], 'layouts/public');

            return;
        }

        $this->view('caisse/payer', [
            'titre' => 'Paiement - CHU Novacare',
            'demande' => $demande,
            'code' => $code,
        ], 'layouts/public');
    }

    /** PUBLIC : confirmation du paiement -> creation du ticket + notification automatique du caissier. */
    public function payerConfirmer(string $code): void
    {
        $demande = DemandePaiement::trouverParCode($code);
        if ($demande === null) {
            $this->redirect('/');
        }

        if (!csrf_verify($_POST['_csrf'] ?? null)) {
            http_response_code(403);
            $this->view('errors/403', [], 'layouts/public');

            return;
        }

        // Deja payee : on affiche simplement la confirmation (evite un double encaissement).
        if ($demande['statut'] !== 'en_attente') {
            $this->view('caisse/payer-succes', ['titre' => 'Paiement confirmé', 'demande' => $demande], 'layouts/public');

            return;
        }

        $mode = (string) $demande['mode_paiement'];
        $tx = PaiementService::referenceTransaction($mode);
        $ticketId = TicketAdmission::create([
            'etablissement_id' => (int) $demande['etablissement_id'],
            'patient_id' => (int) $demande['patient_id'],
            'consultation_id' => $demande['consultation_id'] !== null ? (int) $demande['consultation_id'] : null,
            'numero_ticket' => TicketAdmission::genererNumero((int) $demande['etablissement_id']),
            'montant' => (float) $demande['montant'],
            'mode_paiement' => $mode,
            'numero_transaction' => $tx,
            'statut' => 'paye',
            'canal' => 'sur_place',
            'encaisse_par' => (int) $demande['caissier_id'],
        ]);
        DemandePaiement::marquerPaye((int) $demande['id'], $ticketId, $tx);

        // Notification automatique du caissier : confirmation du paiement (sans saisie de transaction).
        $patient = trim(($demande['patient_prenom'] ?? '') . ' ' . ($demande['patient_nom'] ?? ''));
        Notification::creer(
            (int) $demande['caissier_id'],
            'Paiement confirmé',
            'Le paiement de ' . number_format((float) $demande['montant'], 0, ',', ' ') . ' FCFA ('
                . PaiementService::libelle($mode) . ') de ' . $patient . ' est confirmé.',
            'paiement',
            url('/caisse/finances')
        );
        AuditService::enregistrer('tickets', 'encaissement_qr', "Ticket #{$ticketId} encaisse par QR ({$mode})");

        $demande['statut'] = 'paye';
        $this->view('caisse/payer-succes', ['titre' => 'Paiement confirmé', 'demande' => $demande], 'layouts/public');
    }

    /** URL absolue (le QR est scanne depuis un autre appareil : il faut le schema + l'hote). */
    private function urlAbsolue(string $chemin): string
    {
        $secure = (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off')
            || (int) ($_SERVER['SERVER_PORT'] ?? 80) === 443;
        $host = (string) ($_SERVER['HTTP_HOST'] ?? 'localhost');

        return ($secure ? 'https' : 'http') . '://' . $host . url($chemin);
    }
}
