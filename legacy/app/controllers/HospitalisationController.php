<?php

declare(strict_types=1);

namespace App\Controllers;

use App\Models\Chambre;
use App\Models\Hospitalisation;
use App\Models\Lit;
use App\Models\MatriceRbac;
use App\Models\ServiceHospitalier;
use App\Services\AuditService;
use App\Services\HospitalisationService;
use App\Services\JournalAccesDossierService;
use App\Services\PatientService;
use App\Services\ServiceHospitalierService;
use App\Services\TransitionInvalideException;
use InvalidArgumentException;

/**
 * Hospitalisations (chapitre 3.9-B, 13/07/2026, perimetre de base) : vue temps reel des
 * lits, admissions depuis la fiche patient, sorties, transferts de lit, etats de lits.
 */
final class HospitalisationController extends Controller
{
    /** Le transfert de lit est une action de soins reservee au personnel infirmier. */
    private const ROLES_INFIRMIER = ['infirmier', 'infirmier_chef', 'infirmier_urgentiste', 'sage_femme'];

    private function estInfirmier(): bool
    {
        return in_array($_SESSION['role'] ?? '', self::ROLES_INFIRMIER, true);
    }

    /**
     * Ecran 1 : vue temps reel des lits + patients hospitalises.
     */
    public function index(): void
    {
        $this->requirePermission('hospitalisations', 'view');

        $etablissementId = (int) $_SESSION['etablissement_id'];
        $roleId = (int) ($_SESSION['role_id'] ?? 0);
        $filtres = [
            'service_id' => $_GET['service'] ?? null,
            'type_chambre' => $_GET['type'] ?? null,
            'statut' => $_GET['statut'] ?? null,
        ];

        // L'infirmier / la secretaire rattache(e) a un ou plusieurs services ne voit que les lits
        // (et hospitalisations) de SES services (verrou serveur). Le multi-services couvre le cas
        // d'un sous-effectif ou une meme personne assure plusieurs services (chapitre 3.9-B).
        $serviceVerrouille = false;
        $servicesUtilisateur = [];
        if (in_array($_SESSION['role'] ?? '', ['infirmier', 'infirmier_chef', 'infirmier_urgentiste', 'sage_femme', 'secretaire', 'agent_accueil'], true)) {
            $servicesUtilisateur = \App\Models\Utilisateur::servicesIds((int) $_SESSION['utilisateur_id']);
            if ($servicesUtilisateur !== []) {
                $filtres['service_ids'] = $servicesUtilisateur;
                $filtres['service_id'] = null; // le rattachement multi-services prime sur le filtre unique
                $serviceVerrouille = true;
            }
        }

        $this->view('hospitalisations/index', [
            'titre' => 'Lits',
            'serviceVerrouille' => $serviceVerrouille,
            'servicesUtilisateur' => $servicesUtilisateur,
            'lits' => Lit::listerPourEtablissement($etablissementId, $filtres),
            'statistiquesLits' => Lit::compterParStatut($etablissementId),
            'hospitalisations' => Hospitalisation::listerEnCours(
                $etablissementId,
                !empty($filtres['service_id']) ? (int) $filtres['service_id'] : null,
                $serviceVerrouille ? $servicesUtilisateur : null
            ),
            'services' => ServiceHospitalier::listerPourEtablissement($etablissementId, true),
            'typesChambre' => ServiceHospitalierService::TYPES_CHAMBRE,
            'libellesStatutLit' => HospitalisationService::LIBELLES_STATUT_LIT,
            'filtres' => $filtres,
            'peutGererLits' => MatriceRbac::estAutorise($roleId, 'hospitalisations', 'lit_statut'),
            'peutSortir' => MatriceRbac::estAutorise($roleId, 'hospitalisations', 'sortir'),
        ]);
    }

    /**
     * "Hospitalisation" du medecin (tous services) : la liste de SES patients actuellement
     * hospitalises (dont il est le medecin responsable), avec acces a leur fiche de sejour.
     */
    public function mesPatients(): void
    {
        $this->requirePermission('hospitalisations', 'view');

        $etablissementId = (int) $_SESSION['etablissement_id'];
        $this->view('hospitalisations/mes_patients', [
            'titre' => 'Mes patients hospitalises',
            'hospitalisations' => Hospitalisation::listerPourMedecin($etablissementId, (int) $_SESSION['utilisateur_id']),
        ]);
    }

    /**
     * Ecran 2 : admission depuis la fiche patient.
     */
    public function create(int $patientId): void
    {
        $patient = $this->trouverPatientAutorise($patientId, 'admettre');

        if ($patient === null) {
            return;
        }

        // Le changement de service resoumet le formulaire en GET pour recharger les lits libres.
        $this->vueAdmission($patient, $_GET, []);
    }

    public function store(int $patientId): void
    {
        $patient = $this->trouverPatientAutorise($patientId, 'admettre');

        if ($patient === null) {
            return;
        }

        $this->verifierCsrf();

        $etablissementId = (int) $patient['etablissement_id'];
        $erreurs = HospitalisationService::validerAdmission($_POST, $patientId, $etablissementId);

        if ($erreurs !== []) {
            $this->vueAdmission($patient, $_POST, $erreurs);

            return;
        }

        $id = HospitalisationService::admettre($patientId, $etablissementId, (int) $_POST['medecin_id'], $_POST);
        AuditService::enregistrer('hospitalisations', 'admission', "Admission #{$id} du patient #{$patientId} (lit #{$_POST['lit_id']})");
        JournalAccesDossierService::enregistrer($patientId, (int) $_SESSION['utilisateur_id'], 'modification', 'hospitalisations');
        $this->redirect("/hospitalisations/{$id}");
    }

    /**
     * Ecran 3 : fiche hospitalisation.
     */
    public function show(int $id): void
    {
        $hospitalisation = $this->trouverHospitalisationAutorisee($id);

        if ($hospitalisation === null) {
            return;
        }

        $roleId = (int) ($_SESSION['role_id'] ?? 0);
        $enCours = $hospitalisation['statut'] === 'en_cours';
        $peutTransferer = $enCours && $this->estInfirmier() && MatriceRbac::estAutorise($roleId, 'hospitalisations', 'transferer');

        // Lits libres groupes par service, pour le formulaire de transfert.
        $litsParService = [];
        if ($peutTransferer) {
            foreach (ServiceHospitalier::listerPourEtablissement((int) $hospitalisation['etablissement_id'], true) as $service) {
                $litsService = Lit::listerDisponiblesPourService((int) $service['id']);

                if ($litsService !== []) {
                    $litsParService[$service['nom']] = $litsService;
                }
            }
        }

        $this->view('hospitalisations/afficher', [
            'titre' => 'Hospitalisation de ' . $hospitalisation['patient_prenom'] . ' ' . $hospitalisation['patient_nom'],
            'hospitalisation' => $hospitalisation,
            'peutSortir' => $enCours && MatriceRbac::estAutorise($roleId, 'hospitalisations', 'sortir'),
            'peutTransferer' => $peutTransferer,
            // Le medecin (traitements.create) prescrit les traitements a faire pendant le sejour.
            'peutPrescrireTraitement' => $enCours && MatriceRbac::estAutorise($roleId, 'traitements', 'create'),
            'litsParService' => $litsParService,
        ]);
    }

    /** Bon de sortie d'hospitalisation au format PDF (telechargeable / imprimable). */
    public function bonSortiePdf(int $id): void
    {
        $hospitalisation = $this->trouverHospitalisationAutorisee($id);

        if ($hospitalisation === null) {
            return;
        }

        $etablissement = \App\Models\Etablissement::find((int) $hospitalisation['etablissement_id']);
        $pdf = \App\Services\BonSortiePdfService::construirePdf($hospitalisation, $etablissement['nom'] ?? 'CHU Novacare');
        AuditService::enregistrer('hospitalisations', 'bon_sortie_pdf', "Bon de sortie #{$id} telecharge (PDF)");
        header('Content-Type: application/pdf');
        header('Content-Disposition: attachment; filename="bon-de-sortie-' . $id . '.pdf"');
        header('Content-Length: ' . strlen($pdf));
        echo $pdf;
    }

    public function sortir(int $id): void
    {
        $this->requirePermission('hospitalisations', 'sortir');
        $this->verifierCsrf();

        $hospitalisation = $this->trouverHospitalisationAutorisee($id);

        if ($hospitalisation === null) {
            return;
        }

        try {
            HospitalisationService::sortir($id);
        } catch (TransitionInvalideException $exception) {
            AuditService::enregistrer('hospitalisations', 'transition_refusee', $exception->getMessage());
            $this->redirect("/hospitalisations/{$id}");
        }

        AuditService::enregistrer('hospitalisations', 'sortie', "Sortie de l'hospitalisation #{$id} (lit libere pour nettoyage)");
        $this->redirect("/hospitalisations/{$id}");
    }

    public function transferer(int $id): void
    {
        $this->requirePermission('hospitalisations', 'transferer');

        // Le transfert de lit est une action de soins reservee au personnel infirmier.
        if (!$this->estInfirmier()) {
            http_response_code(403);
            $this->view('errors/403');

            return;
        }

        $this->verifierCsrf();

        $hospitalisation = $this->trouverHospitalisationAutorisee($id);

        if ($hospitalisation === null) {
            return;
        }

        $erreurs = HospitalisationService::changerLit($id, (int) ($_POST['lit_id'] ?? 0), (int) $hospitalisation['etablissement_id']);

        if ($erreurs === []) {
            AuditService::enregistrer('hospitalisations', 'transfert_lit', "Hospitalisation #{$id} transferee vers le lit #{$_POST['lit_id']}");
        }

        $this->redirect("/hospitalisations/{$id}");
    }

    /**
     * Changement d'etat manuel d'un lit depuis la vue temps reel (nettoyage termine,
     * reservation, hors service...). occupe reste inaccessible (pilote par les admissions).
     */
    /** Change l'etat d'une CHAMBRE (active / nettoyage / hors service). */
    public function changerStatutChambre(int $id): void
    {
        $this->requirePermission('hospitalisations', 'lit_statut');
        $this->verifierCsrf();

        $chambre = Chambre::find($id);
        if ($chambre === null) {
            http_response_code(404);
            $this->view('errors/404');

            return;
        }
        $this->requireMemeEtablissement((int) $chambre['etablissement_id']);

        try {
            HospitalisationService::changerStatutChambre($id, (string) ($_POST['statut'] ?? ''), (int) $_SESSION['etablissement_id']);
            AuditService::enregistrer('hospitalisations', 'chambre_statut', "Chambre #{$id} passe a l'etat {$_POST['statut']}");
        } catch (TransitionInvalideException | InvalidArgumentException $exception) {
            AuditService::enregistrer('hospitalisations', 'transition_refusee', $exception->getMessage());
        }

        $this->redirect('/hospitalisations');
    }

    /** Raccourci : met une chambre en nettoyage. */
    public function nettoyerChambre(int $id): void
    {
        $this->requirePermission('hospitalisations', 'lit_statut');
        $this->verifierCsrf();

        Lit::nettoyerChambre($id, (int) $_SESSION['etablissement_id']);
        AuditService::enregistrer('hospitalisations', 'nettoyage_chambre', "Chambre #{$id} mise en nettoyage");
        $this->redirect('/hospitalisations');
    }

    /**
     * Endpoint du formulaire d'admission : lits libres d'un service (rechargement simple).
     */
    private function vueAdmission(array $patient, array $donnees, array $erreurs): void
    {
        $etablissementId = (int) $patient['etablissement_id'];
        $serviceChoisi = (int) ($donnees['service_id'] ?? 0);
        $services = ServiceHospitalier::listerPourEtablissement($etablissementId, true);

        if ($serviceChoisi === 0 && $services !== []) {
            $serviceChoisi = (int) $services[0]['id'];
        }

        $this->view('hospitalisations/formulaire', [
            'titre' => 'Admission - ' . $patient['prenom'] . ' ' . $patient['nom'],
            'patient' => $patient,
            'services' => $services,
            'serviceChoisi' => $serviceChoisi,
            'litsDisponibles' => $serviceChoisi > 0 ? Lit::listerDisponiblesPourService($serviceChoisi) : [],
            'medecins' => $this->professionnelsActifs($etablissementId),
            'donnees' => $donnees,
            'erreurs' => $erreurs,
        ]);
    }

    /**
     * Medecins actifs de l'etablissement (medecin responsable de l'admission).
     */
    private function professionnelsActifs(int $etablissementId): array
    {
        return \App\Models\Utilisateur::listerParEtablissementEtRoles($etablissementId, ['medecin', 'chirurgien']);
    }

    private function trouverHospitalisationAutorisee(int $id): ?array
    {
        $this->requirePermission('hospitalisations', 'view');

        try {
            $hospitalisation = HospitalisationService::trouver($id);
        } catch (InvalidArgumentException) {
            http_response_code(404);
            $this->view('errors/404');

            return null;
        }

        $this->requireMemeEtablissement((int) $hospitalisation['etablissement_id']);

        return $hospitalisation;
    }

    private function trouverPatientAutorise(int $patientId, string $action): ?array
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

        $this->requirePermission('hospitalisations', $action);

        return $patient;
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
