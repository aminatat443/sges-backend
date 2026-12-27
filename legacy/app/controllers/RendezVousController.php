<?php

declare(strict_types=1);

namespace App\Controllers;

use App\Models\HistoriqueRendezVous;
use App\Models\MatriceRbac;
use App\Models\RappelRendezVous;
use App\Services\AuditService;
use App\Services\CreneauService;
use App\Services\Database;
use App\Services\PatientService;
use App\Services\RendezVousService;
use App\Services\RessourcePlanifiableService;
use App\Services\TransitionInvalideException;
use InvalidArgumentException;

/**
 * Rendez-vous - creation, consultation, modification (3.5.1, 3.5.3, 3.5.4, 3.5.5), confirmation,
 * annulation et report (3.5.6, 3.5.7, 3.5.8), parcours du jour J : check-in, salle d'attente,
 * appel du patient, check-out (3.5.13 a 3.5.16). Perimetre "de base" : voir DATABASE_SCHEMA.md
 * tables 5 et 37.
 */
final class RendezVousController extends Controller
{
    public function index(): void
    {
        $this->requirePermission('rendez_vous', 'view');

        $etablissementId = (int) $_SESSION['etablissement_id'];
        $page = (int) ($_GET['page'] ?? 1);
        $search = $_GET['q'] ?? null;
        $sort = $_GET['tri'] ?? 'date';
        $direction = $_GET['direction'] ?? 'desc';
        $filtres = [
            'statut' => $_GET['statut'] ?? null,
            'date' => $_GET['date'] ?? null,
        ];

        $resultat = RendezVousService::lister($page, $filtres, $search, $sort, $direction, $etablissementId, $this->scopeProfessionnelRessource());

        $this->view('rendez_vous/index', array_merge($resultat, [
            'titre' => 'Rendez-vous',
            'cantonne' => $this->estPraticienCantonne(),
            'filtres' => $filtres,
            'recherche' => $search,
            'tri' => $sort,
            'direction' => $direction,
        ]));
    }

    public function indexPourPatient(int $patientId): void
    {
        $patient = $this->trouverPatientAutorise($patientId, 'view', 'rendez_vous');

        if ($patient === null) {
            return;
        }

        $roleId = (int) ($_SESSION['role_id'] ?? 0);

        $this->view('rendez_vous/patient', [
            'titre' => 'Rendez-vous - ' . $patient['prenom'] . ' ' . $patient['nom'],
            'patient' => $patient,
            'rendezVous' => RendezVousService::listerPourPatient($patientId),
            'peutCreerSerie' => MatriceRbac::estAutorise($roleId, 'rendez_vous', 'serie'),
            'peutCreerUrgence' => MatriceRbac::estAutorise($roleId, 'rendez_vous', 'urgence'),
        ]);
    }

    public function create(int $patientId): void
    {
        $patient = $this->trouverPatientAutorise($patientId, 'create', 'rendez_vous');

        if ($patient === null) {
            return;
        }

        $this->view('rendez_vous/formulaire', [
            'titre' => 'Nouveau rendez-vous',
            'patient' => $patient,
            'rendezVous' => null,
            'erreurs' => [],
            'professionnels' => $this->ressourcesActives((int) $patient['etablissement_id'], 'professionnel'),
            'salles' => $this->ressourcesActives((int) $patient['etablissement_id'], 'salle'),
        ]);
    }

    /**
     * Aide a la prise de rendez-vous : renvoie en JSON les creneaux libres d'un professionnel pour
     * une date donnee, afin que le secretaire voie la disponibilite du medecin avant de creer le
     * RDV. Cloisonne par etablissement (jamais l'agenda d'un autre etablissement).
     */
    public function creneaux(): void
    {
        $this->requirePermission('rendez_vous', 'view');

        header('Content-Type: application/json; charset=utf-8');

        $ressourceId = (int) ($_GET['ressource_id'] ?? 0);
        $date = (string) ($_GET['date'] ?? '');
        $exclu = isset($_GET['exclu']) ? (int) $_GET['exclu'] : null;

        if ($ressourceId <= 0 || preg_match('/^\d{4}-\d{2}-\d{2}$/', $date) !== 1) {
            echo json_encode(['creneaux' => []]);

            return;
        }

        try {
            $ressource = RessourcePlanifiableService::trouver($ressourceId);
        } catch (InvalidArgumentException) {
            echo json_encode(['creneaux' => []]);

            return;
        }

        if ((int) $ressource['etablissement_id'] !== (int) ($_SESSION['etablissement_id'] ?? 0)) {
            echo json_encode(['creneaux' => []]);

            return;
        }

        $duree = (int) ($ressource['duree_creneau_minutes'] ?? 0);
        echo json_encode(['creneaux' => CreneauService::libresPourDate($ressourceId, $date, $duree ?: null, $exclu)]);
    }

    public function store(int $patientId): void
    {
        $patient = $this->trouverPatientAutorise($patientId, 'create', 'rendez_vous');

        if ($patient === null) {
            return;
        }

        $this->verifierCsrf();

        $etablissementId = (int) $patient['etablissement_id'];
        $erreurs = RendezVousService::valider($_POST, $etablissementId);

        if ($erreurs !== []) {
            $this->view('rendez_vous/formulaire', [
                'titre' => 'Nouveau rendez-vous',
                'patient' => $patient,
                'rendezVous' => $_POST,
                'erreurs' => $erreurs,
                'professionnels' => $this->ressourcesActives($etablissementId, 'professionnel'),
                'salles' => $this->ressourcesActives($etablissementId, 'salle'),
            ]);

            return;
        }

        $id = RendezVousService::creer($patientId, $etablissementId, $_POST);
        AuditService::enregistrer('rendez_vous', 'creation', "Creation du rendez-vous #{$id} pour le patient #{$patientId}");
        $this->redirect("/rendez-vous/{$id}");
    }

    /**
     * Prise de rendez-vous autonome (secretariat) : le secretaire choisit la patiente, le medecin et
     * un creneau libre, sans partir d'une fiche patient. Formulaire unifie avec un selecteur de patiente.
     */
    public function nouveau(): void
    {
        $this->requirePermission('rendez_vous', 'create');
        $etablissementId = (int) ($_SESSION['etablissement_id'] ?? 0);

        $this->view('rendez_vous/formulaire', [
            'titre' => 'Nouveau rendez-vous',
            'patient' => null,
            'patients' => $this->listerPatientsEtablissement($etablissementId),
            'rendezVous' => null,
            'erreurs' => [],
            'professionnels' => $this->ressourcesActives($etablissementId, 'professionnel'),
            'salles' => $this->ressourcesActives($etablissementId, 'salle'),
        ]);
    }

    /** Enregistrement d'un rendez-vous pris depuis le formulaire autonome (patiente choisie au formulaire). */
    public function nouveauStore(): void
    {
        $this->requirePermission('rendez_vous', 'create');
        $this->verifierCsrf();
        $etablissementId = (int) ($_SESSION['etablissement_id'] ?? 0);
        $patientId = (int) ($_POST['patient_id'] ?? 0);

        $erreurs = RendezVousService::valider($_POST, $etablissementId);
        $patient = null;
        if ($patientId > 0) {
            try {
                $patient = PatientService::trouver($patientId);
            } catch (\Throwable) {
                $patient = null;
            }
        }
        if ($patient === null || (int) $patient['etablissement_id'] !== $etablissementId) {
            $erreurs['patient_id'] = 'Selectionnez une patiente de votre etablissement.';
        }

        if ($erreurs !== []) {
            $this->view('rendez_vous/formulaire', [
                'titre' => 'Nouveau rendez-vous',
                'patient' => null,
                'patients' => $this->listerPatientsEtablissement($etablissementId),
                'rendezVous' => $_POST,
                'erreurs' => $erreurs,
                'professionnels' => $this->ressourcesActives($etablissementId, 'professionnel'),
                'salles' => $this->ressourcesActives($etablissementId, 'salle'),
            ]);

            return;
        }

        $id = RendezVousService::creer($patientId, $etablissementId, $_POST);
        AuditService::enregistrer('rendez_vous', 'creation', "Creation du rendez-vous #{$id} (secretariat, patient #{$patientId})");
        $this->redirect("/rendez-vous/{$id}");
    }

    /**
     * @return array<int, array<string, mixed>>
     */
    private function listerPatientsEtablissement(int $etablissementId): array
    {
        $stmt = Database::getConnection()->prepare(
            "SELECT id, numero_patient, nom, prenom, date_naissance FROM patients
             WHERE etablissement_id = :e AND statut = 'actif' AND deleted_at IS NULL
             ORDER BY nom, prenom LIMIT 500"
        );
        $stmt->execute(['e' => $etablissementId]);

        return $stmt->fetchAll(\PDO::FETCH_ASSOC);
    }

    public function show(int $id): void
    {
        $this->requirePermission('rendez_vous', 'view');

        $rdv = $this->trouverRdvOu404($id);

        if ($rdv === null) {
            return;
        }

        $this->requireMemeEtablissement((int) $rdv['etablissement_id']);

        $roleId = (int) ($_SESSION['role_id'] ?? 0);

        $this->view('rendez_vous/afficher', [
            'titre' => 'Rendez-vous #' . $rdv['id'],
            'rdv' => $rdv,
            'modifiable' => RendezVousService::modifiable($rdv) && MatriceRbac::estAutorise($roleId, 'rendez_vous', 'update'),
            'confirmable' => RendezVousService::confirmable($rdv) && MatriceRbac::estAutorise($roleId, 'rendez_vous', 'confirmer'),
            'annulable' => RendezVousService::annulable($rdv) && MatriceRbac::estAutorise($roleId, 'rendez_vous', 'annuler'),
            'reportable' => RendezVousService::reportable($rdv) && MatriceRbac::estAutorise($roleId, 'rendez_vous', 'reporter'),
            'rappelable' => RendezVousService::rappelable($rdv) && MatriceRbac::estAutorise($roleId, 'rendez_vous', 'rappel'),
            'checkinable' => RendezVousService::checkinable($rdv) && MatriceRbac::estAutorise($roleId, 'rendez_vous', 'checkin'),
            'appelable' => RendezVousService::appelable($rdv) && MatriceRbac::estAutorise($roleId, 'rendez_vous', 'appeler'),
            'cloturable' => RendezVousService::cloturable($rdv) && MatriceRbac::estAutorise($roleId, 'rendez_vous', 'checkout'),
            'reorganisable' => RendezVousService::appelable($rdv) && MatriceRbac::estAutorise($roleId, 'rendez_vous', 'reorganiser'),
            'historique' => HistoriqueRendezVous::listerPourRendezVous($id),
            'rappels' => RappelRendezVous::listerPourRendezVous($id),
            'consultationExistante' => \App\Services\ConsultationService::trouverPourRendezVous($id),
            'peutDemarrerConsultation' => $rdv['statut'] === 'en_consultation'
                && MatriceRbac::estAutorise($roleId, 'consultations', 'create'),
        ]);
    }

    /**
     * 3.5.14 : vue en temps reel des patients arrives (statut arrive), triee par priorite
     * puis heure d'arrivee.
     */
    public function salleAttente(): void
    {
        $this->requirePermission('rendez_vous', 'view');

        $roleId = (int) ($_SESSION['role_id'] ?? 0);
        // "fileAttente" et non "file" : View::renderFile() possede deja une variable locale
        // $file (le chemin de la vue) que extract(..., EXTR_SKIP) refuse d'ecraser.
        $this->view('rendez_vous/salle_attente', [
            'titre' => "Salle d'attente",
            'fileAttente' => RendezVousService::listerSalleAttente((int) $_SESSION['etablissement_id'], $this->scopeProfessionnelRessource()),
            'peutAppeler' => MatriceRbac::estAutorise($roleId, 'rendez_vous', 'appeler'),
            'peutReorganiser' => MatriceRbac::estAutorise($roleId, 'rendez_vous', 'reorganiser'),
        ]);
    }

    /**
     * 3.5.13 : check-in manuel par l'accueil, horodatage automatique de l'arrivee.
     */
    public function checkin(int $id): void
    {
        $this->requirePermission('rendez_vous', 'checkin');
        $this->verifierCsrf();

        $rdv = $this->trouverRdvOu404($id);

        if ($rdv === null) {
            return;
        }

        $this->requireMemeEtablissement((int) $rdv['etablissement_id']);

        if (!RendezVousService::checkinable($rdv)) {
            $this->redirect("/rendez-vous/{$id}");

            return;
        }

        try {
            RendezVousService::checkin($id);
        } catch (TransitionInvalideException $exception) {
            AuditService::enregistrer('rendez_vous', 'transition_refusee', $exception->getMessage());
            $this->redirect("/rendez-vous/{$id}");

            return;
        }

        AuditService::enregistrer('rendez_vous', 'checkin', "Check-in du patient pour le rendez-vous #{$id}");
        $this->redirect('/salle-attente');
    }

    public function prioriteForm(int $id): void
    {
        $this->requirePermission('rendez_vous', 'reorganiser');

        $rdv = $this->trouverRdvOu404($id);

        if ($rdv === null) {
            return;
        }

        $this->requireMemeEtablissement((int) $rdv['etablissement_id']);

        if (!RendezVousService::appelable($rdv)) {
            $this->redirect('/salle-attente');

            return;
        }

        $this->view('rendez_vous/priorite', [
            'titre' => 'Reorganiser la priorite',
            'rdv' => $rdv,
            'erreurs' => [],
            'priorites' => RendezVousService::PRIORITES_SALLE_ATTENTE,
        ]);
    }

    /**
     * 3.5.14 : "toute reorganisation manuelle de la file est journalisee avec justification"
     * (regle obligatoire) - la justification est enregistree via AuditService.
     */
    public function reorganiserPriorite(int $id): void
    {
        $this->requirePermission('rendez_vous', 'reorganiser');
        $this->verifierCsrf();

        $rdv = $this->trouverRdvOu404($id);

        if ($rdv === null) {
            return;
        }

        $this->requireMemeEtablissement((int) $rdv['etablissement_id']);

        if (!RendezVousService::appelable($rdv)) {
            $this->redirect('/salle-attente');

            return;
        }

        $erreurs = RendezVousService::validerPriorite($_POST);

        if ($erreurs !== []) {
            $this->view('rendez_vous/priorite', [
                'titre' => 'Reorganiser la priorite',
                'rdv' => $rdv,
                'erreurs' => $erreurs,
                'priorites' => RendezVousService::PRIORITES_SALLE_ATTENTE,
            ]);

            return;
        }

        RendezVousService::reorganiserPriorite($id, $_POST['priorite_salle_attente']);
        AuditService::enregistrer(
            'rendez_vous',
            'reorganisation_priorite',
            "Priorite du rendez-vous #{$id} passee de {$rdv['priorite_salle_attente']} a {$_POST['priorite_salle_attente']} (justification : " . trim($_POST['justification']) . ')'
        );
        $this->redirect('/salle-attente');
    }

    /**
     * 3.5.15 : appel du patient, horodatage du debut de consultation.
     */
    public function appeler(int $id): void
    {
        $this->requirePermission('rendez_vous', 'appeler');
        $this->verifierCsrf();

        $rdv = $this->trouverRdvOu404($id);

        if ($rdv === null) {
            return;
        }

        $this->requireMemeEtablissement((int) $rdv['etablissement_id']);

        if (!RendezVousService::appelable($rdv)) {
            $this->redirect("/rendez-vous/{$id}");

            return;
        }

        try {
            RendezVousService::appeler($id);
        } catch (TransitionInvalideException $exception) {
            AuditService::enregistrer('rendez_vous', 'transition_refusee', $exception->getMessage());
            $this->redirect("/rendez-vous/{$id}");

            return;
        }

        AuditService::enregistrer('rendez_vous', 'appel', "Patient appele en consultation pour le rendez-vous #{$id}");
        $this->redirect("/rendez-vous/{$id}");
    }

    /**
     * 3.5.16 : check-out, horodatage de fin et cloture du rendez-vous.
     */
    public function checkout(int $id): void
    {
        $this->requirePermission('rendez_vous', 'checkout');
        $this->verifierCsrf();

        $rdv = $this->trouverRdvOu404($id);

        if ($rdv === null) {
            return;
        }

        $this->requireMemeEtablissement((int) $rdv['etablissement_id']);

        if (!RendezVousService::cloturable($rdv)) {
            $this->redirect("/rendez-vous/{$id}");

            return;
        }

        try {
            RendezVousService::cloturer($id);
        } catch (TransitionInvalideException $exception) {
            AuditService::enregistrer('rendez_vous', 'transition_refusee', $exception->getMessage());
            $this->redirect("/rendez-vous/{$id}");

            return;
        }

        AuditService::enregistrer('rendez_vous', 'checkout', "Check-out du rendez-vous #{$id}");
        $this->redirect("/rendez-vous/{$id}");
    }

    public function rappeler(int $id): void
    {
        $this->requirePermission('rendez_vous', 'rappel');
        $this->verifierCsrf();

        $rdv = $this->trouverRdvOu404($id);

        if ($rdv === null) {
            return;
        }

        $this->requireMemeEtablissement((int) $rdv['etablissement_id']);

        if (!RendezVousService::rappelable($rdv)) {
            $this->redirect("/rendez-vous/{$id}");

            return;
        }

        RendezVousService::envoyerRappel($id);
        AuditService::enregistrer('rendez_vous', 'rappel', "Rappel envoye pour le rendez-vous #{$id}");
        $this->redirect("/rendez-vous/{$id}");
    }

    public function confirmer(int $id): void
    {
        $this->requirePermission('rendez_vous', 'confirmer');
        $this->verifierCsrf();

        $rdv = $this->trouverRdvOu404($id);

        if ($rdv === null) {
            return;
        }

        $this->requireMemeEtablissement((int) $rdv['etablissement_id']);

        try {
            RendezVousService::confirmer($id, (int) $_SESSION['utilisateur_id']);
        } catch (TransitionInvalideException $exception) {
            AuditService::enregistrer('rendez_vous', 'transition_refusee', $exception->getMessage());
            $this->redirect("/rendez-vous/{$id}");

            return;
        }

        AuditService::enregistrer('rendez_vous', 'confirmation', "Rendez-vous #{$id} confirme");
        $this->redirect("/rendez-vous/{$id}");
    }

    public function annulerForm(int $id): void
    {
        $this->requirePermission('rendez_vous', 'annuler');

        $rdv = $this->trouverRdvOu404($id);

        if ($rdv === null) {
            return;
        }

        $this->requireMemeEtablissement((int) $rdv['etablissement_id']);

        if (!RendezVousService::annulable($rdv)) {
            $this->redirect("/rendez-vous/{$id}");

            return;
        }

        $this->view('rendez_vous/annuler', [
            'titre' => 'Annuler le rendez-vous',
            'rdv' => $rdv,
            'erreurs' => [],
            'motifs' => RendezVousService::MOTIFS_ANNULATION,
        ]);
    }

    public function annuler(int $id): void
    {
        $this->requirePermission('rendez_vous', 'annuler');
        $this->verifierCsrf();

        $rdv = $this->trouverRdvOu404($id);

        if ($rdv === null) {
            return;
        }

        $this->requireMemeEtablissement((int) $rdv['etablissement_id']);

        if (!RendezVousService::annulable($rdv)) {
            $this->redirect("/rendez-vous/{$id}");

            return;
        }

        $erreurs = RendezVousService::validerMotif($_POST, RendezVousService::MOTIFS_ANNULATION);

        if ($erreurs !== []) {
            $this->view('rendez_vous/annuler', [
                'titre' => 'Annuler le rendez-vous',
                'rdv' => $rdv,
                'erreurs' => $erreurs,
                'motifs' => RendezVousService::MOTIFS_ANNULATION,
            ]);

            return;
        }

        try {
            RendezVousService::annuler($id, $_POST, (int) $_SESSION['utilisateur_id']);
        } catch (TransitionInvalideException $exception) {
            AuditService::enregistrer('rendez_vous', 'transition_refusee', $exception->getMessage());
            $this->redirect("/rendez-vous/{$id}");

            return;
        }

        AuditService::enregistrer('rendez_vous', 'annulation', "Rendez-vous #{$id} annule (motif : {$_POST['motif_categorie']})");
        $this->redirect("/rendez-vous/{$id}");
    }

    public function reporterForm(int $id): void
    {
        $this->requirePermission('rendez_vous', 'reporter');

        $rdv = $this->trouverRdvOu404($id);

        if ($rdv === null) {
            return;
        }

        $this->requireMemeEtablissement((int) $rdv['etablissement_id']);

        if (!RendezVousService::reportable($rdv)) {
            $this->redirect("/rendez-vous/{$id}");

            return;
        }

        $this->view('rendez_vous/reporter', [
            'titre' => 'Reporter le rendez-vous',
            'rdv' => $rdv,
            'erreurs' => [],
            'motifs' => RendezVousService::MOTIFS_REPORT,
        ]);
    }

    public function reporter(int $id): void
    {
        $this->requirePermission('rendez_vous', 'reporter');
        $this->verifierCsrf();

        $rdv = $this->trouverRdvOu404($id);

        if ($rdv === null) {
            return;
        }

        $this->requireMemeEtablissement((int) $rdv['etablissement_id']);

        if (!RendezVousService::reportable($rdv)) {
            $this->redirect("/rendez-vous/{$id}");

            return;
        }

        $erreurs = RendezVousService::validerReport($rdv, $_POST);

        if ($erreurs !== []) {
            $this->view('rendez_vous/reporter', [
                'titre' => 'Reporter le rendez-vous',
                'rdv' => $_POST + $rdv,
                'erreurs' => $erreurs,
                'motifs' => RendezVousService::MOTIFS_REPORT,
            ]);

            return;
        }

        RendezVousService::reporter($id, $_POST, (int) $_SESSION['utilisateur_id']);
        AuditService::enregistrer('rendez_vous', 'report', "Rendez-vous #{$id} reporte (motif : {$_POST['motif_categorie']})");
        $this->redirect("/rendez-vous/{$id}");
    }

    public function edit(int $id): void
    {
        $this->requirePermission('rendez_vous', 'update');

        $rdv = $this->trouverRdvOu404($id);

        if ($rdv === null) {
            return;
        }

        $this->requireMemeEtablissement((int) $rdv['etablissement_id']);

        if (!RendezVousService::modifiable($rdv)) {
            $this->redirect("/rendez-vous/{$id}");

            return;
        }

        $this->view('rendez_vous/formulaire', [
            'titre' => 'Modifier le rendez-vous',
            'patient' => ['id' => $rdv['patient_id'], 'nom' => $rdv['patient_nom'], 'prenom' => $rdv['patient_prenom']],
            'rendezVous' => $rdv,
            'erreurs' => [],
            'professionnels' => $this->ressourcesActives((int) $rdv['etablissement_id'], 'professionnel'),
            'salles' => $this->ressourcesActives((int) $rdv['etablissement_id'], 'salle'),
        ]);
    }

    public function update(int $id): void
    {
        $this->requirePermission('rendez_vous', 'update');
        $this->verifierCsrf();

        $rdv = $this->trouverRdvOu404($id);

        if ($rdv === null) {
            return;
        }

        $this->requireMemeEtablissement((int) $rdv['etablissement_id']);

        if (!RendezVousService::modifiable($rdv)) {
            $this->redirect("/rendez-vous/{$id}");

            return;
        }

        $etablissementId = (int) $rdv['etablissement_id'];
        $erreurs = RendezVousService::valider($_POST, $etablissementId, $id);

        if ($erreurs !== []) {
            $this->view('rendez_vous/formulaire', [
                'titre' => 'Modifier le rendez-vous',
                'patient' => ['id' => $rdv['patient_id'], 'nom' => $rdv['patient_nom'], 'prenom' => $rdv['patient_prenom']],
                'rendezVous' => $_POST + ['id' => $id],
                'erreurs' => $erreurs,
                'professionnels' => $this->ressourcesActives($etablissementId, 'professionnel'),
                'salles' => $this->ressourcesActives($etablissementId, 'salle'),
            ]);

            return;
        }

        RendezVousService::modifier($id, $_POST);
        AuditService::enregistrer('rendez_vous', 'modification', "Modification du rendez-vous #{$id}");
        $this->redirect("/rendez-vous/{$id}");
    }

    /**
     * 3.5.17 : formulaire de creation d'une serie de rendez-vous recurrents.
     */
    public function serieForm(int $patientId): void
    {
        $patient = $this->trouverPatientAutorise($patientId, 'serie', 'rendez_vous');

        if ($patient === null) {
            return;
        }

        $this->view('rendez_vous/serie', [
            'titre' => 'Nouvelle serie de rendez-vous recurrents',
            'patient' => $patient,
            'donnees' => [],
            'erreurs' => [],
            'frequences' => RendezVousService::FREQUENCES_SERIE,
            'professionnels' => $this->ressourcesActives((int) $patient['etablissement_id'], 'professionnel'),
            'salles' => $this->ressourcesActives((int) $patient['etablissement_id'], 'salle'),
        ]);
    }

    /**
     * 3.5.17 : creation de la serie. Chaque occurrence est verifiee individuellement - une
     * occurrence en conflit est signalee dans le recapitulatif sans bloquer les autres (regle
     * obligatoire). La portee de l'action est journalisee (nombre d'occurrences creees).
     */
    public function serieStore(int $patientId): void
    {
        $patient = $this->trouverPatientAutorise($patientId, 'serie', 'rendez_vous');

        if ($patient === null) {
            return;
        }

        $this->verifierCsrf();

        $etablissementId = (int) $patient['etablissement_id'];
        $erreurs = RendezVousService::validerSerie($_POST, $etablissementId);

        if ($erreurs !== []) {
            $this->view('rendez_vous/serie', [
                'titre' => 'Nouvelle serie de rendez-vous recurrents',
                'patient' => $patient,
                'donnees' => $_POST,
                'erreurs' => $erreurs,
                'frequences' => RendezVousService::FREQUENCES_SERIE,
                'professionnels' => $this->ressourcesActives($etablissementId, 'professionnel'),
                'salles' => $this->ressourcesActives($etablissementId, 'salle'),
            ]);

            return;
        }

        $resultat = RendezVousService::creerSerie($patientId, $etablissementId, $_POST);

        if ($resultat['serie_id'] === null) {
            $this->view('rendez_vous/serie', [
                'titre' => 'Nouvelle serie de rendez-vous recurrents',
                'patient' => $patient,
                'donnees' => $_POST,
                'erreurs' => ['fin_serie' => 'Aucune occurrence n\'a pu etre creee : toutes sont en conflit. Choisir un autre creneau.'],
                'frequences' => RendezVousService::FREQUENCES_SERIE,
                'professionnels' => $this->ressourcesActives($etablissementId, 'professionnel'),
                'salles' => $this->ressourcesActives($etablissementId, 'salle'),
                'conflits' => $resultat['conflits'],
            ]);

            return;
        }

        AuditService::enregistrer(
            'rendez_vous',
            'creation_serie',
            "Creation de la serie #{$resultat['serie_id']} pour le patient #{$patientId} (portee : "
                . count($resultat['creees']) . ' occurrence(s) creee(s), ' . count($resultat['conflits']) . ' en conflit)'
        );

        $this->view('rendez_vous/serie_resultat', [
            'titre' => 'Serie creee',
            'patient' => $patient,
            'resultat' => $resultat,
        ]);
    }

    /**
     * 3.5.18 : formulaire simplifie de rendez-vous d'urgence (informations minimales).
     */
    public function urgenceForm(int $patientId): void
    {
        $patient = $this->trouverPatientAutorise($patientId, 'urgence', 'rendez_vous');

        if ($patient === null) {
            return;
        }

        $this->view('rendez_vous/urgence', [
            'titre' => "Rendez-vous d'urgence",
            'patient' => $patient,
            'donnees' => [],
            'erreurs' => [],
            'gravites' => RendezVousService::GRAVITES_URGENCE,
            'professionnels' => $this->ressourcesActives((int) $patient['etablissement_id'], 'professionnel'),
        ]);
    }

    /**
     * 3.5.18 : creation immediate, jamais bloquee par un conflit (regle obligatoire).
     * L'insertion prioritaire est journalisee avec sa justification ; les rendez-vous en
     * conflit sont signales a l'ecran pour reprogrammation manuelle (report, 3.3).
     */
    public function urgenceStore(int $patientId): void
    {
        $patient = $this->trouverPatientAutorise($patientId, 'urgence', 'rendez_vous');

        if ($patient === null) {
            return;
        }

        $this->verifierCsrf();

        $etablissementId = (int) $patient['etablissement_id'];
        $erreurs = RendezVousService::validerUrgence($_POST, $etablissementId);

        if ($erreurs !== []) {
            $this->view('rendez_vous/urgence', [
                'titre' => "Rendez-vous d'urgence",
                'patient' => $patient,
                'donnees' => $_POST,
                'erreurs' => $erreurs,
                'gravites' => RendezVousService::GRAVITES_URGENCE,
                'professionnels' => $this->ressourcesActives($etablissementId, 'professionnel'),
            ]);

            return;
        }

        $id = RendezVousService::creerUrgence($patientId, $etablissementId, $_POST);

        AuditService::enregistrer(
            'rendez_vous',
            'creation_urgence',
            "Creation du rendez-vous d'urgence #{$id} pour le patient #{$patientId} (gravite : {$_POST['gravite']}, justification : " . trim($_POST['justification']) . ')'
        );

        $rdv = RendezVousService::trouver($id);

        $this->view('rendez_vous/urgence_resultat', [
            'titre' => "Rendez-vous d'urgence cree",
            'patient' => $patient,
            'rdv' => $rdv,
            'conflits' => RendezVousService::conflitsAvecRdv($rdv),
        ]);
    }

    private function ressourcesActives(int $etablissementId, string $type): array
    {
        return array_values(array_filter(
            RessourcePlanifiableService::listerPourEtablissement($etablissementId),
            static fn (array $r): bool => $r['type'] === $type && $r['statut'] === 'actif'
        ));
    }

    private function trouverPatientAutorise(int $patientId, string $action, string $module): ?array
    {
        $this->requirePermission('patients', 'view');

        try {
            $patient = PatientService::trouver($patientId);
        } catch (InvalidArgumentException) {
            http_response_code(404);
            $this->view('errors/404');

            return null;
        }

        $this->requireMemeEtablissement((int) $patient['etablissement_id']);

        if (!$this->accesDossierConfidentielAutorise($patient)) {
            return null;
        }
        $this->requirePermission($module, $action);

        return $patient;
    }

    private function trouverRdvOu404(int $id): ?array
    {
        try {
            return RendezVousService::trouver($id);
        } catch (InvalidArgumentException) {
            http_response_code(404);
            $this->view('errors/404');

            return null;
        }
    }

    private function verifierCsrf(): void
    {
        if (!csrf_verify($_POST['_csrf'] ?? null)) {
            http_response_code(403);
            $this->view('errors/403');
            exit;
        }
    }
}
