<?php

declare(strict_types=1);

namespace App\Controllers;

use App\Models\Consultation;
use App\Models\DemandePaiement;
use App\Models\MatriceRbac;
use App\Models\TicketAdmission;
use App\Services\AuditService;
use App\Services\Database;
use PDO;

/**
 * Tickets d'admission (module demo CHU Novacare) : encaissement au guichet avant liberation de la
 * patiente dans la liste d'attente. Modes locaux Espece / Wave / Orange Money (numero de
 * transaction obligatoire pour le mobile). Aucun acces medical (CLAUDE.md §11).
 */
final class TicketController extends Controller
{
    public function index(): void
    {
        $this->requirePermission('tickets', 'view');
        $this->rendreIndex();
    }

    public function store(): void
    {
        $this->requirePermission('tickets', 'create');

        if (!csrf_verify($_POST['_csrf'] ?? null)) {
            http_response_code(403);
            $this->view('errors/403');

            return;
        }

        $etablissementId = (int) $_SESSION['etablissement_id'];

        // L'encaissement est TOUJOURS pilote par une consultation (le caissier ne cree pas de ticket
        // libre) : le patient et le PRIX sont deduits de la consultation, cote serveur. Le caissier
        // choisit uniquement le mode de paiement effectue (Espece / Wave / Orange Money).
        $consultationId = (int) ($_POST['consultation_id'] ?? 0);
        $consultation = $consultationId > 0 ? Consultation::find($consultationId) : null;
        $mode = (string) ($_POST['mode_paiement'] ?? '');

        if ($consultation === null
            || (int) $consultation['etablissement_id'] !== $etablissementId
            || !isset(TicketAdmission::MODES[$mode])
            || TicketAdmission::existePourConsultation($consultationId)) {
            $this->redirect('/tickets');
        }

        $montant = $this->tarifConsultation((int) $consultation['professionnel_id'], $etablissementId);

        $id = TicketAdmission::create([
            'etablissement_id' => $etablissementId,
            'patient_id' => (int) $consultation['patient_id'],
            'consultation_id' => $consultationId,
            'numero_ticket' => TicketAdmission::genererNumero($etablissementId),
            'montant' => $montant,
            'mode_paiement' => $mode,
            'numero_transaction' => null,
            'statut' => 'paye',
            'canal' => 'sur_place',
            'encaisse_par' => (int) $_SESSION['utilisateur_id'],
        ]);
        AuditService::enregistrer('tickets', 'creation', "Ticket d'admission #{$id} encaisse ({$mode}, {$montant} FCFA)");
        $this->redirect('/tickets?ok=1');
    }

    /** Tarif d'une consultation = tarif du praticien (ressource), sinon tarif par defaut. */
    private function tarifConsultation(int $professionnelId, int $etablissementId): float
    {
        $stmt = Database::getConnection()->prepare(
            "SELECT tarif_consultation FROM ressources_planifiables
             WHERE reference_id = :ref AND type = 'professionnel' AND etablissement_id = :e AND deleted_at IS NULL
             LIMIT 1"
        );
        $stmt->execute(['ref' => $professionnelId, 'e' => $etablissementId]);
        $tarif = (float) ($stmt->fetchColumn() ?: 0);

        return $tarif > 0 ? $tarif : 5000.0;
    }

    /**
     * @param array<string, string> $erreurs
     * @param array<string, mixed> $donnees
     */
    private function rendreIndex(array $erreurs = [], array $donnees = []): void
    {
        $etablissementId = (int) $_SESSION['etablissement_id'];
        $this->view('tickets/index', [
            'titre' => "Tickets d'admission",
            'tickets' => TicketAdmission::listerPourEtablissement($etablissementId),
            'consultationsAEncaisser' => Consultation::listerAEncaisser($etablissementId),
            'stats' => TicketAdmission::statistiquesDuJour($etablissementId),
            'modes' => TicketAdmission::MODES,
            'patients' => $this->patientsDisponibles($etablissementId),
            'numeroPropose' => TicketAdmission::genererNumero($etablissementId),
            'peutCreer' => MatriceRbac::estAutorise((int) ($_SESSION['role_id'] ?? 0), 'tickets', 'create'),
            'erreurs' => $erreurs,
            'donnees' => $donnees,
            'enregistre' => ($_GET['ok'] ?? '') === '1',
        ]);
    }

    /**
     * @param array<string, mixed> $donnees
     * @return array<string, string>
     */
    private function valider(array $donnees, int $etablissementId): array
    {
        $erreurs = [];

        $patientId = (int) ($donnees['patient_id'] ?? 0);
        if ($patientId <= 0 || !$this->patientAppartientEtablissement($patientId, $etablissementId)) {
            $erreurs['patient_id'] = 'Patiente obligatoire (de cet etablissement).';
        }
        if (!isset(TicketAdmission::MODES[$donnees['mode_paiement'] ?? ''])) {
            $erreurs['mode_paiement'] = 'Mode de paiement invalide.';
        }
        if (($donnees['montant'] ?? '') === '' || (float) $donnees['montant'] <= 0) {
            $erreurs['montant'] = 'Montant invalide.';
        }
        // Le paiement mobile (Wave / Orange Money) passe par le QR : aucun numero de transaction a saisir.

        return $erreurs;
    }

    private function patientAppartientEtablissement(int $patientId, int $etablissementId): bool
    {
        $stmt = Database::getConnection()->prepare('SELECT 1 FROM patients WHERE id = :p AND etablissement_id = :e AND deleted_at IS NULL');
        $stmt->execute(['p' => $patientId, 'e' => $etablissementId]);

        return $stmt->fetchColumn() !== false;
    }

    /**
     * @return array<int, array<string, mixed>>
     */
    private function patientsDisponibles(int $etablissementId): array
    {
        $stmt = Database::getConnection()->prepare(
            "SELECT id, numero_patient, nom, prenom FROM patients
             WHERE etablissement_id = :e AND statut = 'actif' AND deleted_at IS NULL
             ORDER BY nom, prenom LIMIT 300"
        );
        $stmt->execute(['e' => $etablissementId]);

        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }
}
