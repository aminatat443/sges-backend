<?php

declare(strict_types=1);

namespace App\Controllers;

use App\Models\Etablissement;
use App\Models\MatriceRbac;
use App\Models\PlanningOperatoire;
use App\Models\Utilisateur;
use App\Services\AuditService;
use App\Services\CompteRenduOperatoirePdfService;
use App\Services\Database;
use DateTimeImmutable;
use PDO;

/**
 * Bloc operatoire (#27). Le chef de chirurgie / l'infirmier major de bloc visualise le planning
 * hebdomadaire, cree/modifie/supprime les interventions et les replanifie par glisser-deposer.
 * Grille horaire jours x heures. Isolation par etablissement.
 */
final class BlocOperatoireController extends Controller
{
    private const HEURE_DEBUT = 7;   // premiere ligne de la grille
    private const HEURE_FIN = 20;    // derniere ligne (exclue)

    public function index(): void
    {
        $this->requirePermission('bloc_operatoire', 'view');
        $etablissementId = (int) $_SESSION['etablissement_id'];

        $reference = $this->dateReference($_GET['semaine'] ?? null);
        $lundi = $reference->modify('monday this week');
        $jours = [];
        for ($i = 0; $i < 7; $i++) {
            $jours[] = $lundi->modify('+' . $i . ' days');
        }

        $operations = PlanningOperatoire::listerPourPeriode(
            $etablissementId,
            $lundi->format('Y-m-d 00:00:00'),
            $lundi->modify('+7 days')->format('Y-m-d 00:00:00')
        );

        // Regroupement par (date, heure entiere) pour le placement dans la grille.
        $parCellule = [];
        foreach ($operations as $op) {
            $dt = new DateTimeImmutable($op['date_prevue']);
            $cle = $dt->format('Y-m-d') . '_' . (int) $dt->format('G');
            $parCellule[$cle][] = $op;
        }

        $roleId = (int) ($_SESSION['role_id'] ?? 0);
        $this->view('bloc/index', [
            'titre' => 'Bloc operatoire',
            'jours' => $jours,
            'lundi' => $lundi,
            'heureDebut' => self::HEURE_DEBUT,
            'heureFin' => self::HEURE_FIN,
            'operationsParCellule' => $parCellule,
            'nbOperations' => count($operations),
            'statuts' => PlanningOperatoire::STATUTS,
            'aujourdhui' => (new DateTimeImmutable('today'))->format('Y-m-d'),
            'semainePrecedente' => $lundi->modify('-7 days')->format('Y-m-d'),
            'semaineSuivante' => $lundi->modify('+7 days')->format('Y-m-d'),
            'aujourdhuiLien' => (new DateTimeImmutable('today'))->format('Y-m-d'),
            'peutGerer' => MatriceRbac::estAutorise($roleId, 'bloc_operatoire', 'update'),
            'peutCreer' => MatriceRbac::estAutorise($roleId, 'bloc_operatoire', 'create'),
            'ok' => $_GET['ok'] ?? null,
        ]);
    }

    public function create(): void
    {
        $this->requirePermission('bloc_operatoire', 'create');
        $this->afficherFormulaire(null);
    }

    public function store(): void
    {
        $this->requirePermission('bloc_operatoire', 'create');
        if (!$this->csrfValide()) {
            return;
        }

        $etablissementId = (int) $_SESSION['etablissement_id'];
        $erreurs = $this->valider($_POST, $etablissementId);
        if ($erreurs !== []) {
            $this->afficherFormulaire(null, $erreurs, $_POST);

            return;
        }

        $id = PlanningOperatoire::create([
            'etablissement_id' => $etablissementId,
            'service_id' => null,
            'patient_id' => (int) $_POST['patient_id'],
            'chirurgien_id' => (int) ($_POST['chirurgien_id'] ?? 0) ?: null,
            'organisateur_id' => (int) $_SESSION['utilisateur_id'],
            'intervention' => trim((string) $_POST['intervention']),
            'salle' => trim((string) ($_POST['salle'] ?? '')) ?: null,
            'date_prevue' => $this->composerDateHeure($_POST),
            'duree_minutes' => (int) ($_POST['duree_minutes'] ?? 0) ?: null,
            'statut' => isset(PlanningOperatoire::STATUTS[$_POST['statut'] ?? '']) ? (string) $_POST['statut'] : 'planifie',
        ]);
        AuditService::enregistrer('bloc_operatoire', 'creation', "Intervention #{$id} planifiee");
        $this->redirect('/bloc?ok=cree');
    }

    public function edit(int $id): void
    {
        $this->requirePermission('bloc_operatoire', 'update');
        $operation = $this->operationDeMonEtablissement($id);
        if ($operation === null) {
            $this->redirect('/bloc');
        }
        $this->afficherFormulaire($operation);
    }

    public function update(int $id): void
    {
        $this->requirePermission('bloc_operatoire', 'update');
        if (!$this->csrfValide()) {
            return;
        }
        $operation = $this->operationDeMonEtablissement($id);
        if ($operation === null) {
            $this->redirect('/bloc');
        }

        $etablissementId = (int) $_SESSION['etablissement_id'];
        $erreurs = $this->valider($_POST, $etablissementId);
        if ($erreurs !== []) {
            $this->afficherFormulaire($operation, $erreurs, $_POST);

            return;
        }

        PlanningOperatoire::update($id, [
            'patient_id' => (int) $_POST['patient_id'],
            'chirurgien_id' => (int) ($_POST['chirurgien_id'] ?? 0) ?: null,
            'intervention' => trim((string) $_POST['intervention']),
            'salle' => trim((string) ($_POST['salle'] ?? '')) ?: null,
            'date_prevue' => $this->composerDateHeure($_POST),
            'duree_minutes' => (int) ($_POST['duree_minutes'] ?? 0) ?: null,
            'statut' => isset(PlanningOperatoire::STATUTS[$_POST['statut'] ?? '']) ? (string) $_POST['statut'] : 'planifie',
        ]);
        AuditService::enregistrer('bloc_operatoire', 'modification', "Intervention #{$id} modifiee");
        $this->redirect('/bloc?ok=modifie');
    }

    /** Reordonnancement du planning (tableau du dashboard) par glisser-deposer (AJAX). JSON. */
    public function reordonner(): void
    {
        $this->requirePermission('bloc_operatoire', 'update');
        header('Content-Type: application/json');

        if (!csrf_verify($_POST['_csrf'] ?? null)) {
            http_response_code(403);
            echo json_encode(['ok' => false, 'message' => 'Jeton invalide']);

            return;
        }

        $ids = $_POST['ids'] ?? [];
        if (!is_array($ids)) {
            $ids = array_filter(explode(',', (string) $ids), static fn ($v) => $v !== '');
        }

        $map = PlanningOperatoire::reordonner($ids, (int) $_SESSION['etablissement_id']);
        if ($map === []) {
            echo json_encode(['ok' => false, 'message' => 'Reordonnancement impossible']);

            return;
        }

        $creneaux = [];
        foreach ($map as $id => $datePrevue) {
            $creneaux[$id] = date('d/m H:i', strtotime($datePrevue));
        }
        AuditService::enregistrer('bloc_operatoire', 'reordonnancement', 'Planning operatoire reordonne (' . count($map) . ' interventions)');
        echo json_encode(['ok' => true, 'creneaux' => $creneaux]);
    }

    /** Replanification par glisser-deposer (AJAX). Repond en JSON. */
    public function deplacer(int $id): void
    {
        $this->requirePermission('bloc_operatoire', 'update');
        header('Content-Type: application/json');

        if (!csrf_verify($_POST['_csrf'] ?? null)) {
            http_response_code(403);
            echo json_encode(['ok' => false, 'message' => 'Jeton invalide']);

            return;
        }

        $operation = $this->operationDeMonEtablissement($id);
        if ($operation === null) {
            http_response_code(404);
            echo json_encode(['ok' => false, 'message' => 'Intervention introuvable']);

            return;
        }

        $date = (string) ($_POST['date'] ?? '');
        $heure = (int) ($_POST['heure'] ?? -1);
        if (preg_match('/^\d{4}-\d{2}-\d{2}$/', $date) !== 1 || $heure < 0 || $heure > 23) {
            http_response_code(422);
            echo json_encode(['ok' => false, 'message' => 'Creneau invalide']);

            return;
        }

        $datePrevue = sprintf('%s %02d:00:00', $date, $heure);
        PlanningOperatoire::deplacer($id, $datePrevue);
        AuditService::enregistrer('bloc_operatoire', 'replanification', "Intervention #{$id} deplacee au {$datePrevue}");
        echo json_encode(['ok' => true, 'date_prevue' => $datePrevue]);
    }

    /** Fiche de suivi d'une intervention (statut, compte-rendu post-op, prescription de soins). */
    public function show(int $id): void
    {
        $this->requirePermission('bloc_operatoire', 'view');
        $operation = $this->operationDeMonEtablissement($id);
        if ($operation === null) {
            $this->redirect('/bloc');
        }

        $roleId = (int) ($_SESSION['role_id'] ?? 0);
        // Un chirurgien ne gere (demarrer / terminer / statut / compte-rendu) que SES interventions ;
        // les autres roles habilites (major de bloc, administration) les gerent toutes.
        $peutGerer = MatriceRbac::estAutorise($roleId, 'bloc_operatoire', 'update') && $this->peutGererOperation($operation);
        $this->view('bloc/afficher', [
            'titre' => 'Suivi de l\'intervention',
            'operation' => $operation,
            'statuts' => PlanningOperatoire::STATUTS,
            'peutGerer' => $peutGerer,
            'peutPrescrire' => $peutGerer && MatriceRbac::estAutorise($roleId, 'traitements', 'create'),
            'modeleCompteRendu' => CompteRenduOperatoirePdfService::MODELE,
            'estProprietaire' => $this->peutGererOperation($operation),
            'ok' => $_GET['ok'] ?? null,
            'erreur' => $_GET['erreur'] ?? null,
        ]);
    }

    /**
     * Un chirurgien ne peut gerer que ses propres interventions (chirurgien_id). Les autres roles
     * habilites a la mise a jour (major de bloc, administration) peuvent gerer toutes les interventions.
     *
     * @param array<string, mixed> $operation
     */
    private function peutGererOperation(array $operation): bool
    {
        if (($_SESSION['role'] ?? '') !== 'chirurgien') {
            return true;
        }

        return (int) ($operation['chirurgien_id'] ?? 0) === (int) $_SESSION['utilisateur_id'];
    }

    /**
     * Interventions effectuees (terminees) durant le mois, avec leur compte-rendu (section sidebar).
     */
    public function effectuees(): void
    {
        $this->requirePermission('bloc_operatoire', 'view');
        $etablissementId = (int) $_SESSION['etablissement_id'];

        $this->view('bloc/effectuees', [
            'titre' => 'Operations effectuees ce mois',
            'operations' => PlanningOperatoire::listerEffectueesDuMois($etablissementId),
        ]);
    }

    /** Compte-rendu operatoire au format PDF (telechargeable / imprimable). */
    public function compteRenduPdf(int $id): void
    {
        $this->requirePermission('bloc_operatoire', 'view');
        $operation = $this->operationDeMonEtablissement($id);
        if ($operation === null) {
            return;
        }

        $etablissement = Etablissement::find((int) $operation['etablissement_id']);
        $pdf = CompteRenduOperatoirePdfService::construirePdf($operation, $etablissement['nom'] ?? 'CHU Novacare');
        AuditService::enregistrer('bloc_operatoire', 'compte_rendu_pdf', "Compte-rendu operatoire #{$id} telecharge (PDF)");
        header('Content-Type: application/pdf');
        header('Content-Disposition: attachment; filename="compte-rendu-operatoire-' . $id . '.pdf"');
        header('Content-Length: ' . strlen($pdf));
        echo $pdf;
    }

    /** Changement direct de statut via le menu deroulant de la fiche de suivi. */
    public function changerStatut(int $id): void
    {
        $this->requirePermission('bloc_operatoire', 'update');
        if (!$this->csrfValide()) {
            return;
        }
        $operation = $this->operationDeMonEtablissement($id);
        if ($operation === null) {
            return;
        }
        if (!$this->peutGererOperation($operation)) {
            $this->redirect('/bloc/' . $id . '?erreur=pas_la_votre');
        }
        $statut = isset(PlanningOperatoire::STATUTS[$_POST['statut'] ?? '']) ? (string) $_POST['statut'] : null;
        if ($statut !== null && $statut !== $operation['statut']) {
            PlanningOperatoire::changerStatut($id, $statut);
            AuditService::enregistrer('bloc_operatoire', 'statut', "Intervention #{$id} -> {$statut} (menu)");
        }
        $this->redirect('/bloc/' . $id . '?ok=statut');
    }

    public function demarrer(int $id): void
    {
        $this->requirePermission('bloc_operatoire', 'update');
        if (!$this->csrfValide()) {
            return;
        }
        $operation = $this->operationDeMonEtablissement($id);
        if ($operation === null) {
            return;
        }
        if (!$this->peutGererOperation($operation)) {
            $this->redirect('/bloc/' . $id . '?erreur=pas_la_votre');
        }
        PlanningOperatoire::demarrer($id);
        AuditService::enregistrer('bloc_operatoire', 'demarrage', "Intervention #{$id} demarree (en cours)");
        $this->redirect('/bloc/' . $id . '?ok=demarree');
    }

    public function terminer(int $id): void
    {
        $this->requirePermission('bloc_operatoire', 'update');
        if (!$this->csrfValide()) {
            return;
        }
        $operation = $this->operationDeMonEtablissement($id);
        if ($operation === null) {
            return;
        }
        if (!$this->peutGererOperation($operation)) {
            $this->redirect('/bloc/' . $id . '?erreur=pas_la_votre');
        }
        PlanningOperatoire::terminer($id, trim((string) ($_POST['compte_rendu'] ?? '')) ?: null);
        AuditService::enregistrer('bloc_operatoire', 'cloture', "Intervention #{$id} terminee (compte-rendu post-op)");
        $this->redirect('/bloc/' . $id . '?ok=terminee');
    }

    /** Enregistrement / mise a jour du compte-rendu post-operatoire seul. */
    public function compteRendu(int $id): void
    {
        $this->requirePermission('bloc_operatoire', 'update');
        if (!$this->csrfValide()) {
            return;
        }
        $operation = $this->operationDeMonEtablissement($id);
        if ($operation === null) {
            return;
        }
        if (!$this->peutGererOperation($operation)) {
            $this->redirect('/bloc/' . $id . '?erreur=pas_la_votre');
        }
        PlanningOperatoire::enregistrerCompteRendu($id, trim((string) ($_POST['compte_rendu'] ?? '')) ?: null);
        AuditService::enregistrer('bloc_operatoire', 'compte_rendu', "Compte-rendu de l'intervention #{$id} enregistre");
        $this->redirect('/bloc/' . $id . '?ok=compte_rendu');
    }

    public function archiver(int $id): void
    {
        $this->requirePermission('bloc_operatoire', 'delete');
        if (!$this->csrfValide()) {
            return;
        }
        $operation = $this->operationDeMonEtablissement($id);
        if ($operation !== null) {
            PlanningOperatoire::archiver($id);
            AuditService::enregistrer('bloc_operatoire', 'suppression', "Intervention #{$id} annulee/archivee");
        }

        // Rester sur la page d'origine si un retour interne sur est fourni (ex. le dashboard).
        $retour = (string) ($_POST['retour'] ?? '');
        if ($retour !== '' && str_starts_with($retour, '/') && !str_starts_with($retour, '//')) {
            $this->redirect($retour);
        }
        $this->redirect('/bloc?ok=archive');
    }

    /**
     * @param array<string, mixed>|null $operation
     * @param array<string, string> $erreurs
     * @param array<string, mixed> $donnees
     */
    private function afficherFormulaire(?array $operation, array $erreurs = [], array $donnees = []): void
    {
        $etablissementId = (int) $_SESSION['etablissement_id'];
        $this->view('bloc/formulaire', [
            'titre' => $operation === null ? 'Nouvelle intervention' : 'Modifier l\'intervention',
            'operation' => $operation,
            'donnees' => $donnees !== [] ? $donnees : ($operation ?? []),
            'erreurs' => $erreurs,
            'statuts' => PlanningOperatoire::STATUTS,
            'chirurgiens' => Utilisateur::listerParEtablissementEtRoles($etablissementId, ['chirurgien']),
            'patients' => $this->patientsDisponibles($etablissementId),
        ]);
    }

    private function composerDateHeure(array $donnees): string
    {
        $date = (string) ($donnees['date'] ?? '');
        $heure = (string) ($donnees['heure'] ?? '08:00');
        if (preg_match('/^\d{4}-\d{2}-\d{2}$/', $date) !== 1) {
            $date = (new DateTimeImmutable('today'))->format('Y-m-d');
        }
        if (preg_match('/^\d{2}:\d{2}$/', $heure) !== 1) {
            $heure = '08:00';
        }

        return $date . ' ' . $heure . ':00';
    }

    private function dateReference(?string $valeur): DateTimeImmutable
    {
        if (is_string($valeur) && preg_match('/^\d{4}-\d{2}-\d{2}$/', $valeur) === 1) {
            $date = DateTimeImmutable::createFromFormat('!Y-m-d', $valeur);
            if ($date !== false) {
                return $date;
            }
        }

        return new DateTimeImmutable('today');
    }

    /**
     * @return array<string, mixed>|null
     */
    private function operationDeMonEtablissement(int $id): ?array
    {
        $operation = PlanningOperatoire::find($id);
        if ($operation === null || (int) $operation['etablissement_id'] !== (int) $_SESSION['etablissement_id']) {
            return null;
        }

        return $operation;
    }

    /**
     * @return array<int, array<string, mixed>>
     */
    private function patientsDisponibles(int $etablissementId): array
    {
        $stmt = Database::getConnection()->prepare(
            "SELECT id, numero_patient, nom, prenom, date_naissance FROM patients
             WHERE etablissement_id = :e AND statut = 'actif' AND deleted_at IS NULL
             ORDER BY nom, prenom LIMIT 500"
        );
        $stmt->execute(['e' => $etablissementId]);

        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }

    private function csrfValide(): bool
    {
        if (!csrf_verify($_POST['_csrf'] ?? null)) {
            http_response_code(403);
            $this->view('errors/403');

            return false;
        }

        return true;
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
            $erreurs['patient_id'] = 'Patient obligatoire (de cet etablissement).';
        }
        if (trim((string) ($donnees['intervention'] ?? '')) === '') {
            $erreurs['intervention'] = 'L\'intitule de l\'intervention est obligatoire.';
        }
        if (preg_match('/^\d{4}-\d{2}-\d{2}$/', (string) ($donnees['date'] ?? '')) !== 1) {
            $erreurs['date'] = 'Date invalide.';
        }

        return $erreurs;
    }

    private function patientAppartientEtablissement(int $patientId, int $etablissementId): bool
    {
        $stmt = Database::getConnection()->prepare('SELECT 1 FROM patients WHERE id = :p AND etablissement_id = :e AND deleted_at IS NULL');
        $stmt->execute(['p' => $patientId, 'e' => $etablissementId]);

        return $stmt->fetchColumn() !== false;
    }
}
