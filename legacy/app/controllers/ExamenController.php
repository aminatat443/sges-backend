<?php

declare(strict_types=1);

namespace App\Controllers;

use App\Models\Consultation;
use App\Models\Examen;
use App\Models\MatriceRbac;
use App\Models\Notification;
use App\Models\Patient;
use App\Models\Utilisateur;
use App\Services\AuditService;
use App\Services\Database;
use App\Services\OrdonnanceExamenPdfService;
use App\Services\PortailMailService;
use PDO;

/**
 * Module Examens / Imagerie & Laboratoire (Lot B). Chaine complete : prescription (medecin depuis
 * la consultation) -> notification au secretariat -> planification -> realisation par le service
 * (Radiologie / IRM / Laboratoire) -> saisie du resultat -> notification + resultat au medecin.
 */
final class ExamenController extends Controller
{
    // ---------------------------------------------------------------- Prescription (medecin)

    public function prescrireForm(int $consultationId): void
    {
        $this->requirePermission('examens', 'create');
        $consultation = $this->consultationAutorisee($consultationId);
        if ($consultation === null) {
            return;
        }

        $this->view('examens/prescrire', [
            'titre' => 'Prescrire un examen',
            'consultation' => $consultation,
            'types' => Examen::TYPES,
            'examens' => Examen::listerPourConsultation($consultationId),
            'erreurs' => [],
            'donnees' => [],
        ]);
    }

    public function prescrire(int $consultationId): void
    {
        $this->requirePermission('examens', 'create');
        if (!csrf_verify($_POST['_csrf'] ?? null)) {
            http_response_code(403);
            $this->view('errors/403');

            return;
        }
        $consultation = $this->consultationAutorisee($consultationId);
        if ($consultation === null) {
            return;
        }

        $type = (string) ($_POST['type_examen'] ?? '');
        $indication = trim((string) ($_POST['indication'] ?? ''));
        $erreurs = [];
        if (!isset(Examen::TYPES[$type])) {
            $erreurs['type_examen'] = 'Choisissez un type d\'examen.';
        }
        if ($indication === '') {
            $erreurs['indication'] = 'L\'indication clinique est obligatoire.';
        }
        if ($erreurs !== []) {
            $this->view('examens/prescrire', [
                'titre' => 'Prescrire un examen',
                'consultation' => $consultation,
                'types' => Examen::TYPES,
                'examens' => Examen::listerPourConsultation($consultationId),
                'erreurs' => $erreurs,
                'donnees' => $_POST,
            ]);

            return;
        }

        $etablissementId = (int) $_SESSION['etablissement_id'];
        // Routage DIRECT vers le service concerne (17/07/2026) : le secretariat n'est plus dans la
        // boucle des examens. L'examen est cree directement "planifie" et apparait aussitot dans la
        // liste de travail du service (Radiologie / IRM / Laboratoire), qui est notifie.
        $serviceId = Examen::serviceCiblePourType($etablissementId, $type);
        // Creneau libre attribue AUTOMATIQUEMENT (le secretariat ne planifie plus les examens).
        $creneau = Examen::prochainCreneau($etablissementId, $serviceId);
        $id = Examen::create([
            'etablissement_id' => $etablissementId,
            'patient_id' => (int) $consultation['patient_id'],
            'consultation_id' => $consultationId,
            'prescripteur_id' => (int) $_SESSION['utilisateur_id'],
            'service_id' => $serviceId,
            'type_examen' => $type,
            'indication' => $indication,
            'precisions' => trim((string) ($_POST['precisions'] ?? '')) ?: null,
            'priorite' => ($_POST['priorite'] ?? '') === 'urgente' ? 'urgente' : 'normale',
            'statut' => 'planifie',
            'date_planifiee' => $creneau,
        ]);

        if ($serviceId !== null) {
            $this->notifierService($serviceId, [
                'patient_prenom' => $consultation['patient_prenom'] ?? '',
                'patient_nom' => $consultation['patient_nom'] ?? '',
            ], $creneau);
        }
        AuditService::enregistrer('examens', 'prescription', "Examen #{$id} ({$type}) route au service, creneau auto {$creneau}");
        $this->redirect('/consultations/' . $consultationId . '/examens?ok=prescrit');
    }

    // ---------------------------------------------------------------- Ordonnance PDF

    public function pdf(int $id): void
    {
        $this->requirePermission('examens', 'view');
        $examen = $this->examenDeMonEtablissement($id);
        if ($examen === null) {
            return;
        }

        AuditService::enregistrer('examens', 'pdf', "Ordonnance d'examen #{$id} telechargee");
        $pdf = OrdonnanceExamenPdfService::construirePdf($examen);
        header('Content-Type: application/pdf');
        header('Content-Disposition: attachment; filename="ordonnance-examen-' . $id . '.pdf"');
        header('Content-Length: ' . strlen($pdf));
        echo $pdf;
    }

    // ---------------------------------------------------------------- Planning (secretaire)

    public function planning(): void
    {
        $this->requirePermission('examens', 'planifier');
        $etablissementId = (int) $_SESSION['etablissement_id'];

        $this->view('examens/planning', [
            'titre' => 'Planning des examens',
            'examens' => Examen::listerAPlanifier($etablissementId),
            'types' => Examen::TYPES,
            'statuts' => Examen::STATUTS,
            'classesStatut' => Examen::CLASSES_STATUT,
            'services' => $this->servicesExamens($etablissementId),
            'ok' => $_GET['ok'] ?? null,
        ]);
    }

    public function planifier(int $id): void
    {
        $this->requirePermission('examens', 'planifier');
        if (!csrf_verify($_POST['_csrf'] ?? null)) {
            http_response_code(403);
            $this->view('errors/403');

            return;
        }
        $examen = $this->examenDeMonEtablissement($id);
        if ($examen === null) {
            return;
        }

        $date = (string) ($_POST['date'] ?? '');
        $heure = preg_match('/^\d{2}:\d{2}$/', (string) ($_POST['heure'] ?? '')) === 1 ? $_POST['heure'] : '09:00';
        if (preg_match('/^\d{4}-\d{2}-\d{2}$/', $date) !== 1) {
            $this->redirect('/examens/planning');

            return;
        }
        $serviceId = (int) ($_POST['service_id'] ?? 0) ?: null;
        Examen::planifier($id, $serviceId, $date . ' ' . $heure . ':00');

        // Notifier le service concerne (personnel rattache) qu'un examen est a realiser.
        $this->notifierService($serviceId ?? (int) ($examen['service_id'] ?? 0), $examen, $date);
        AuditService::enregistrer('examens', 'planification', "Examen #{$id} planifie au {$date} {$heure}");
        $this->redirect('/examens/planning?ok=planifie');
    }

    // ---------------------------------------------------------------- Worklist service (labo / radio)

    public function travail(): void
    {
        $this->requirePermission('examens', 'realiser');
        $serviceIds = Utilisateur::servicesIds((int) $_SESSION['utilisateur_id']);

        $this->view('examens/travail', [
            'titre' => 'Examens a realiser',
            'examens' => Examen::listerPourServices($serviceIds),
            'types' => Examen::TYPES,
            'statuts' => Examen::STATUTS,
            'classesStatut' => Examen::CLASSES_STATUT,
            'aucunService' => $serviceIds === [],
            'ok' => $_GET['ok'] ?? null,
        ]);
    }

    public function demarrer(int $id): void
    {
        $this->requirePermission('examens', 'realiser');
        if (!csrf_verify($_POST['_csrf'] ?? null)) {
            http_response_code(403);
            $this->view('errors/403');

            return;
        }
        $examen = $this->examenDeMonService($id);
        if ($examen === null) {
            $this->redirect('/examens/travail');

            return;
        }
        Examen::demarrer($id, (int) $_SESSION['utilisateur_id']);
        AuditService::enregistrer('examens', 'demarrage', "Examen #{$id} demarre");
        $this->redirect('/examens/travail?ok=demarre');
    }

    public function resultatForm(int $id): void
    {
        $this->requirePermission('examens', 'resultat');
        $examen = $this->examenDeMonService($id);
        if ($examen === null) {
            $this->redirect('/examens/travail');

            return;
        }

        $this->view('examens/resultat', [
            'titre' => 'Saisir le resultat',
            'examen' => $examen,
            'types' => Examen::TYPES,
            'modeles' => OrdonnanceExamenPdfService::MODELES_RESULTAT,
            'erreurs' => [],
            'donnees' => [],
        ]);
    }

    public function enregistrerResultat(int $id): void
    {
        $this->requirePermission('examens', 'resultat');
        if (!csrf_verify($_POST['_csrf'] ?? null)) {
            http_response_code(403);
            $this->view('errors/403');

            return;
        }
        $examen = $this->examenDeMonService($id);
        if ($examen === null) {
            $this->redirect('/examens/travail');

            return;
        }

        $conclusion = trim((string) ($_POST['conclusion'] ?? ''));
        if ($conclusion === '') {
            $this->view('examens/resultat', [
                'titre' => 'Saisir le resultat',
                'examen' => $examen,
                'types' => Examen::TYPES,
                'modeles' => OrdonnanceExamenPdfService::MODELES_RESULTAT,
                'erreurs' => ['conclusion' => 'La conclusion du resultat est obligatoire.'],
                'donnees' => $_POST,
            ]);

            return;
        }

        Examen::enregistrerResultat($id, (int) $_SESSION['utilisateur_id'], $conclusion, trim((string) ($_POST['detail'] ?? '')) ?: null);

        // Notification + resultat au medecin prescripteur.
        if (!empty($examen['prescripteur_id'])) {
            $libelle = Examen::TYPES[$examen['type_examen']] ?? $examen['type_examen'];
            Notification::creer(
                (int) $examen['prescripteur_id'],
                'Resultat d\'examen disponible',
                'Le resultat de l\'examen ' . $libelle . ' de ' . $examen['patient_prenom'] . ' ' . $examen['patient_nom']
                . ' est disponible. Conclusion : ' . $conclusion,
                'examen'
            );
        }
        // Information du patient par e-mail (portail) : son resultat est disponible au telechargement.
        $patient = Patient::find((int) $examen['patient_id']);
        if ($patient !== null) {
            PortailMailService::resultatDisponible($patient, $examen);
        }

        AuditService::enregistrer('examens', 'resultat', "Resultat de l'examen #{$id} enregistre");
        $this->redirect('/examens/travail?ok=resultat');
    }

    // ---------------------------------------------------------------- Suivi (medecin) + detail

    public function mesExamens(): void
    {
        $this->requirePermission('examens', 'view');

        $this->view('examens/mes-examens', [
            'titre' => 'Mes examens prescrits',
            'examens' => Examen::listerPourPrescripteur((int) $_SESSION['utilisateur_id']),
            'types' => Examen::TYPES,
            'statuts' => Examen::STATUTS,
            'classesStatut' => Examen::CLASSES_STATUT,
        ]);
    }

    public function show(int $id): void
    {
        $this->requirePermission('examens', 'view');
        $examen = $this->examenDeMonEtablissement($id);
        if ($examen === null) {
            return;
        }

        $this->view('examens/afficher', [
            'titre' => 'Examen ' . (Examen::TYPES[$examen['type_examen']] ?? ''),
            'examen' => $examen,
            'types' => Examen::TYPES,
            'statuts' => Examen::STATUTS,
            'classesStatut' => Examen::CLASSES_STATUT,
            'peutRealiser' => MatriceRbac::estAutorise((int) ($_SESSION['role_id'] ?? 0), 'examens', 'resultat'),
        ]);
    }

    public function pourConsultation(int $consultationId): void
    {
        $this->requirePermission('examens', 'view');
        $consultation = $this->consultationAutorisee($consultationId);
        if ($consultation === null) {
            return;
        }

        $this->view('examens/consultation', [
            'titre' => 'Examens de la consultation',
            'consultation' => $consultation,
            'examens' => Examen::listerPourConsultation($consultationId),
            'types' => Examen::TYPES,
            'statuts' => Examen::STATUTS,
            'classesStatut' => Examen::CLASSES_STATUT,
            'peutPrescrire' => MatriceRbac::estAutorise((int) ($_SESSION['role_id'] ?? 0), 'examens', 'create'),
            'ok' => $_GET['ok'] ?? null,
        ]);
    }

    public function annuler(int $id): void
    {
        $this->requirePermission('examens', 'annuler');
        if (!csrf_verify($_POST['_csrf'] ?? null)) {
            http_response_code(403);
            $this->view('errors/403');

            return;
        }
        $examen = $this->examenDeMonEtablissement($id);
        if ($examen !== null && (int) $examen['prescripteur_id'] === (int) $_SESSION['utilisateur_id']) {
            Examen::annuler($id);
            AuditService::enregistrer('examens', 'annulation', "Examen #{$id} annule");
        }
        $this->redirect('/examens/mes-examens');
    }

    // ---------------------------------------------------------------- Helpers

    /**
     * @return array<string, mixed>|null
     */
    private function consultationAutorisee(int $consultationId): ?array
    {
        $consultation = Consultation::find($consultationId);
        if ($consultation === null || (int) $consultation['etablissement_id'] !== (int) $_SESSION['etablissement_id']) {
            http_response_code(404);
            $this->view('errors/404');

            return null;
        }

        return $consultation;
    }

    /**
     * @return array<string, mixed>|null
     */
    private function examenDeMonEtablissement(int $id): ?array
    {
        $examen = Examen::find($id);
        if ($examen === null || (int) $examen['etablissement_id'] !== (int) $_SESSION['etablissement_id']) {
            http_response_code(404);
            $this->view('errors/404');

            return null;
        }

        return $examen;
    }

    /**
     * Examen appartenant a un service rattache a l'utilisateur (garde pour labo / radio).
     *
     * @return array<string, mixed>|null
     */
    private function examenDeMonService(int $id): ?array
    {
        $examen = Examen::find($id);
        if ($examen === null || (int) $examen['etablissement_id'] !== (int) $_SESSION['etablissement_id']) {
            return null;
        }
        $serviceIds = Utilisateur::servicesIds((int) $_SESSION['utilisateur_id']);
        if (!in_array((int) $examen['service_id'], array_map('intval', $serviceIds), true)) {
            return null;
        }

        return $examen;
    }

    /**
     * @param array<string, mixed> $consultation
     */
    private function notifierSecretariat(int $etablissementId, array $consultation, string $libelleType, int $examenId): void
    {
        $message = 'Nouvel examen a planifier : ' . $libelleType . ' pour ' . $consultation['patient_prenom'] . ' ' . $consultation['patient_nom']
            . '. A planifier dans le planning des examens.';
        foreach (Utilisateur::listerParEtablissementEtRoles($etablissementId, ['secretaire', 'agent_accueil']) as $secretaire) {
            Notification::creer((int) $secretaire['id'], 'Examen a planifier', $message, 'examen');
        }
    }

    /**
     * @param array<string, mixed> $examen
     */
    private function notifierService(int $serviceId, array $examen, string $date): void
    {
        if ($serviceId <= 0) {
            return;
        }
        $stmt = Database::getConnection()->prepare(
            'SELECT us.utilisateur_id FROM utilisateur_services us
             INNER JOIN utilisateurs u ON u.id = us.utilisateur_id
             WHERE us.service_id = :s AND u.deleted_at IS NULL AND u.statut = \'actif\''
        );
        $stmt->execute(['s' => $serviceId]);
        $quand = date('d/m/Y \a H\hi', strtotime($date));
        $message = 'Nouvel examen a realiser le ' . $quand . ' : ' . trim(($examen['patient_prenom'] ?? '') . ' ' . ($examen['patient_nom'] ?? '')) . '.';
        foreach ($stmt->fetchAll(PDO::FETCH_COLUMN) as $utilisateurId) {
            Notification::creer((int) $utilisateurId, 'Examen a realiser', $message, 'examen', url('/examens/travail'));
        }
    }

    /**
     * @return array<int, array<string, mixed>>
     */
    private function servicesExamens(int $etablissementId): array
    {
        $stmt = Database::getConnection()->prepare(
            "SELECT id, nom FROM services WHERE etablissement_id = :e AND deleted_at IS NULL AND statut = 'actif'
               AND nom IN ('Radiologie', 'IRM', 'Laboratoire') ORDER BY nom"
        );
        $stmt->execute(['e' => $etablissementId]);

        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }
}
