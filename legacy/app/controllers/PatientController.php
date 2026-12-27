<?php

declare(strict_types=1);

namespace App\Controllers;

use App\Models\Etablissement;
use App\Models\MatriceRbac;
use App\Models\Utilisateur;
use App\Services\AllergieService;
use App\Services\AntecedentService;
use App\Services\AssuranceService;
use App\Services\AuditService;
use App\Services\CardService;
use App\Services\CertificatDecesService;
use App\Services\ContactUrgenceService;
use App\Services\JournalAccesDossierService;
use App\Services\PatientService;
use App\Services\TransitionInvalideException;
use InvalidArgumentException;

final class PatientController extends Controller
{
    public function index(): void
    {
        $this->requirePermission('patients', 'view');

        $page = (int) ($_GET['page'] ?? 1);
        $search = $_GET['q'] ?? null;
        $sort = $_GET['tri'] ?? 'nom';
        $direction = $_GET['direction'] ?? 'asc';
        $filtres = [
            'statut' => $_GET['statut'] ?? null,
            'date_naissance' => $_GET['date_naissance'] ?? null,
        ];

        $etablissementScope = (($_SESSION['role'] ?? null) === 'super_administrateur') ? null : (int) $_SESSION['etablissement_id'];

        $resultat = PatientService::lister($page, $filtres, $search, $sort, $direction, $etablissementScope);

        $this->view('patients/index', array_merge($resultat, [
            'titre' => 'Gestion des patients',
            'filtres' => $filtres,
            'recherche' => $search,
            'tri' => $sort,
            'direction' => $direction,
        ]));
    }

    public function create(): void
    {
        $this->requirePermission('patients', 'create');

        $this->view('patients/formulaire', [
            'titre' => 'Nouveau patient',
            'patient' => null,
            'erreurs' => [],
            'doublons' => [],
        ]);
    }

    public function store(): void
    {
        $this->requirePermission('patients', 'create');
        $this->verifierCsrf();

        $erreurs = PatientService::valider($_POST);

        if ($erreurs !== []) {
            $this->view('patients/formulaire', [
                'titre' => 'Nouveau patient',
                'patient' => $_POST,
                'erreurs' => $erreurs,
                'doublons' => [],
            ]);

            return;
        }

        $forcerCreation = !empty($_POST['forcer_creation']);

        if (!$forcerCreation) {
            $doublons = PatientService::detecterDoublons($_POST);

            if ($doublons !== []) {
                $this->view('patients/formulaire', [
                    'titre' => 'Nouveau patient',
                    'patient' => $_POST,
                    'erreurs' => [],
                    'doublons' => $doublons,
                ]);

                return;
            }
        }

        $id = PatientService::creer((int) $_SESSION['etablissement_id'], $_POST);
        AuditService::enregistrer('patients', 'creation', "Creation du patient #{$id}");

        // 3.4.18 : "A la creation du DPU, le systeme genere automatiquement... une carte
        // patient numerique".
        CardService::creerPourPatient($id);

        $this->redirect("/patients/{$id}");
    }

    public function show(int $id): void
    {
        $this->requirePermission('patients', 'view');

        $patient = $this->trouverOu404($id);

        if ($patient === null) {
            return;
        }

        $this->requireMemeEtablissement((int) $patient['etablissement_id']);

        if (!$this->accesDossierConfidentielAutorise($patient)) {
            return;
        }

        // 3.4.6 : "Chaque ouverture de la fiche est enregistree" - donnee P2/P3, tracabilite
        // obligatoire de toute consultation, pas seulement des modifications.
        AuditService::enregistrer('patients', 'consultation', "Consultation du dossier patient #{$id}");
        JournalAccesDossierService::enregistrer($id, (int) $_SESSION['utilisateur_id'], 'consultation', 'patients');

        $roleId = (int) ($_SESSION['role_id'] ?? 0);
        $peutVoirAllergies = MatriceRbac::estAutorise($roleId, 'allergies', 'view');
        $peutVoirAntecedents = MatriceRbac::estAutorise($roleId, 'antecedents', 'view');
        $peutVoirVaccinations = MatriceRbac::estAutorise($roleId, 'vaccinations', 'view');
        $peutVoirDocuments = MatriceRbac::estAutorise($roleId, 'documents', 'view');
        $peutVoirContacts = MatriceRbac::estAutorise($roleId, 'contacts_urgence', 'view');
        $peutVoirAssurances = MatriceRbac::estAutorise($roleId, 'assurances', 'view');
        $peutVoirTransferts = MatriceRbac::estAutorise($roleId, 'transferts', 'view');
        $peutVoirRendezVous = MatriceRbac::estAutorise($roleId, 'rendez_vous', 'view');
        $peutVoirListeAttente = MatriceRbac::estAutorise($roleId, 'liste_attente', 'view');
        $peutVoirConsultations = MatriceRbac::estAutorise($roleId, 'consultations', 'view');
        $peutVoirTraitements = MatriceRbac::estAutorise($roleId, 'traitements', 'view');
        $peutFusionner = MatriceRbac::estAutorise($roleId, 'fusions', 'view');
        $peutRestaurer = MatriceRbac::estAutorise($roleId, 'patients', 'restaurer');
        $peutAnonymiser = MatriceRbac::estAutorise($roleId, 'patients', 'anonymiser');
        $peutDeclarerDeces = MatriceRbac::estAutorise($roleId, 'patients', 'declarer_deces');
        $peutVoirJournalAcces = MatriceRbac::estAutorise($roleId, 'journal_acces_dossier', 'view');
        $peutVoirCarte = MatriceRbac::estAutorise($roleId, 'cartes_patients', 'view');
        $peutModifier = MatriceRbac::estAutorise($roleId, 'patients', 'update');
        $cartePrincipale = CardService::trouverPrincipale($id);
        $contactsUrgence = ContactUrgenceService::listerPourPatient($id);

        $hospitalisationEnCours = \App\Models\Hospitalisation::trouverEnCoursPourPatient($id);

        // 3.4.1 : mini-tableau de bord des allergies critiques, visible des l'ouverture du dossier
        $allergiesCritiques = $peutVoirAllergies
            ? array_filter(
                AllergieService::listerPourPatient($id),
                static fn (array $allergie): bool => $allergie['statut'] === 'actif'
                    && in_array($allergie['niveau_gravite'], ['elevee', 'critique'], true)
            )
            : [];

        // #13 : fusion de la "zone d'alerte" de la Vue 360 dans la fiche standard. Antecedents
        // marquants (pathologies chroniques ou tout antecedent grave / surveille) + liste complete
        // affichee dans le dossier (une seule lecture reutilisee).
        $tousAntecedents = $peutVoirAntecedents ? AntecedentService::listerPourPatient($id) : [];
        $antecedentsMarquants = array_values(array_filter(
            $tousAntecedents,
            static fn (array $antecedent): bool => !in_array($antecedent['statut'], ['archive', 'resolu'], true)
                && ($antecedent['categorie'] === 'maladie_chronique'
                    || in_array($antecedent['gravite'], ['importante', 'critique'], true)
                    || in_array($antecedent['statut'], ['critique', 'sous_surveillance'], true))
        ));
        $antecedents = array_values(array_filter(
            $tousAntecedents,
            static fn (array $antecedent): bool => $antecedent['statut'] !== 'archive'
        ));

        // Traitements EN COURS du patient : affiches dans le dossier juste apres la carte patient.
        $traitementsEnCours = $peutVoirTraitements
            ? array_values(array_filter(
                \App\Models\Traitement::listerPourPatient($id),
                static fn (array $traitement): bool => in_array($traitement['statut'], ['en_cours', 'a_renouveler'], true)
            ))
            : [];

        // Assurances : un patient est "assure" s'il possede au moins une couverture active.
        $assurances = $peutVoirAssurances ? AssuranceService::listerPourPatient($id) : [];
        $assuranceActive = null;
        foreach ($assurances as $assurance) {
            if (($assurance['statut'] ?? '') === 'active') {
                $assuranceActive = $assurance;
                break;
            }
        }

        $this->view('patients/consulter', [
            'titre' => $patient['prenom'] . ' ' . $patient['nom'],
            'patient' => $patient,
            'peutVoirAllergies' => $peutVoirAllergies,
            'peutVoirAntecedents' => $peutVoirAntecedents,
            'peutVoirVaccinations' => $peutVoirVaccinations,
            'peutVoirDocuments' => $peutVoirDocuments,
            'peutVoirContacts' => $peutVoirContacts,
            'peutVoirAssurances' => $peutVoirAssurances,
            'peutVoirTransferts' => $peutVoirTransferts,
            'peutVoirRendezVous' => $peutVoirRendezVous,
            'peutVoirListeAttente' => $peutVoirListeAttente,
            'peutVoirConsultations' => $peutVoirConsultations,
            'peutVoirTraitements' => $peutVoirTraitements,
            'traitementsEnCours' => $traitementsEnCours,
            'peutFusionner' => $peutFusionner,
            'peutRestaurer' => $peutRestaurer,
            'peutAnonymiser' => $peutAnonymiser,
            'peutDeclarerDeces' => $peutDeclarerDeces,
            'peutVoirJournalAcces' => $peutVoirJournalAcces,
            'peutVoirCarte' => $peutVoirCarte,
            'peutModifier' => $peutModifier,
            'cartePrincipale' => $cartePrincipale,
            'contactsUrgence' => $contactsUrgence,
            'allergiesCritiques' => $allergiesCritiques,
            'antecedentsMarquants' => $antecedentsMarquants,
            'antecedents' => $antecedents,
            'patientAssure' => $assuranceActive !== null,
            'assuranceActive' => $assuranceActive,
            // Confidentialite (13/07/2026) : activation par un medecin/chirurgien (il devient
            // referent), desactivation par le referent ou un administrateur autorise.
            'peutActiverConfidentialite' => !$patient['confidentiel']
                && MatriceRbac::estAutorise($roleId, 'patients', 'confidentialite')
                && in_array($_SESSION['role'] ?? '', ['medecin', 'chirurgien'], true)
                && $patient['statut'] === 'actif',
            'peutDesactiverConfidentialite' => (bool) $patient['confidentiel']
                && MatriceRbac::estAutorise($roleId, 'patients', 'confidentialite')
                && (in_array($_SESSION['role'] ?? '', ['super_administrateur', 'administrateur_etablissement'], true)
                    || (int) $_SESSION['utilisateur_id'] === (int) ($patient['medecin_referent_id'] ?? 0)),
            'medecinReferent' => !empty($patient['medecin_referent_id'])
                ? Utilisateur::findById((int) $patient['medecin_referent_id'])
                : null,
            // Hospitalisations (chapitre 3.9-B) : admission possible pour un patient actif
            // non deja hospitalise, par les roles habilites.
            'peutAdmettre' => $patient['statut'] === 'actif'
                && MatriceRbac::estAutorise($roleId, 'hospitalisations', 'admettre')
                && $hospitalisationEnCours === null,
            'hospitalisationEnCours' => MatriceRbac::estAutorise($roleId, 'hospitalisations', 'view')
                ? $hospitalisationEnCours
                : null,
        ]);
    }

    /**
     * Verrouillage du dossier medical (confidentialite avancee, 13/07/2026) : le medecin
     * qui active devient le referent ; seuls lui et les administrateurs autorises pourront
     * ensuite consulter ou modifier le dossier. Action soumise a confirmation (CLAUDE.md §21).
     */
    public function activerConfidentialite(int $id): void
    {
        $this->requirePermission('patients', 'confidentialite');
        $this->verifierCsrf();

        $patient = $this->trouverOu404($id);

        if ($patient === null) {
            return;
        }

        $this->requireMemeEtablissement((int) $patient['etablissement_id']);

        // Seul un praticien peut devenir referent (un administrateur deverrouille, il ne verrouille pas).
        if (!in_array($_SESSION['role'] ?? '', ['medecin', 'chirurgien'], true) || !empty($patient['confidentiel'])) {
            $this->redirect("/patients/{$id}");
        }

        PatientService::definirConfidentialite($id, true, (int) $_SESSION['utilisateur_id']);
        AuditService::enregistrer('patients', 'confidentialite_activee', "Dossier patient #{$id} marque confidentiel (referent : utilisateur #{$_SESSION['utilisateur_id']})");
        JournalAccesDossierService::enregistrer($id, (int) $_SESSION['utilisateur_id'], 'modification', 'patients');
        $this->redirect("/patients/{$id}");
    }

    public function desactiverConfidentialite(int $id): void
    {
        $this->requirePermission('patients', 'confidentialite');
        $this->verifierCsrf();

        $patient = $this->trouverOu404($id);

        if ($patient === null) {
            return;
        }

        $this->requireMemeEtablissement((int) $patient['etablissement_id']);

        $estAdministrateur = in_array($_SESSION['role'] ?? '', ['super_administrateur', 'administrateur_etablissement'], true);

        if (!$estAdministrateur && (int) $_SESSION['utilisateur_id'] !== (int) ($patient['medecin_referent_id'] ?? 0)) {
            AuditService::enregistrer('patients', 'acces_confidentiel_refuse', "Tentative de deverrouillage du dossier confidentiel #{$id} par un utilisateur non referent");
            http_response_code(403);
            $this->view('errors/403');

            return;
        }

        PatientService::definirConfidentialite($id, false, null);
        AuditService::enregistrer('patients', 'confidentialite_desactivee', "Dossier patient #{$id} deverrouille");
        JournalAccesDossierService::enregistrer($id, (int) $_SESSION['utilisateur_id'], 'modification', 'patients');
        $this->redirect("/patients/{$id}");
    }

    public function edit(int $id): void
    {
        $this->requirePermission('patients', 'update');

        $patient = $this->trouverOu404($id);

        if ($patient === null) {
            return;
        }

        $this->requireMemeEtablissement((int) $patient['etablissement_id']);

        if (!$this->accesDossierConfidentielAutorise($patient)) {
            return;
        }

        if ($this->bloquerSiNonActif($patient)) {
            return;
        }

        $this->view('patients/formulaire', [
            'titre' => 'Modifier ' . $patient['prenom'] . ' ' . $patient['nom'],
            'patient' => $patient,
            'erreurs' => [],
            'doublons' => [],
        ]);
    }

    public function update(int $id): void
    {
        $this->requirePermission('patients', 'update');
        $this->verifierCsrf();

        $patient = $this->trouverOu404($id);

        if ($patient === null) {
            return;
        }

        $this->requireMemeEtablissement((int) $patient['etablissement_id']);

        if (!$this->accesDossierConfidentielAutorise($patient)) {
            return;
        }

        if ($this->bloquerSiNonActif($patient)) {
            return;
        }

        $erreurs = PatientService::valider($_POST);

        if ($erreurs !== []) {
            $this->view('patients/formulaire', [
                'titre' => "Modifier le patient",
                'patient' => $_POST + ['id' => $id],
                'erreurs' => $erreurs,
                'doublons' => [],
            ]);

            return;
        }

        PatientService::modifier($id, $_POST);
        AuditService::enregistrer('patients', 'modification', "Modification du patient #{$id}");
        JournalAccesDossierService::enregistrer($id, (int) $_SESSION['utilisateur_id'], 'modification', 'patients');
        $this->redirect("/patients/{$id}");
    }

    public function archiver(int $id): void
    {
        $this->requirePermission('patients', 'desactiver');
        $this->verifierCsrf();

        $patient = $this->trouverOu404($id);

        if ($patient === null) {
            return;
        }

        $this->requireMemeEtablissement((int) $patient['etablissement_id']);

        if (!$this->accesDossierConfidentielAutorise($patient)) {
            return;
        }

        try {
            PatientService::archiver($id);
        } catch (TransitionInvalideException $exception) {
            AuditService::enregistrer('patients', 'transition_refusee', $exception->getMessage());
            $this->redirect("/patients/{$id}");

            return;
        }

        AuditService::enregistrer('patients', 'archivage', "Archivage du patient #{$id}");
        $this->redirect("/patients/{$id}");
    }

    public function restaurer(int $id): void
    {
        $this->requirePermission('patients', 'restaurer');
        $this->verifierCsrf();

        $patient = $this->trouverOu404($id);

        if ($patient === null) {
            return;
        }

        $this->requireMemeEtablissement((int) $patient['etablissement_id']);

        if (!$this->accesDossierConfidentielAutorise($patient)) {
            return;
        }

        try {
            PatientService::restaurer($id);
        } catch (TransitionInvalideException $exception) {
            AuditService::enregistrer('patients', 'transition_refusee', $exception->getMessage());
            $this->redirect("/patients/{$id}");

            return;
        }

        AuditService::enregistrer('patients', 'restauration', "Restauration du patient #{$id}");
        $this->redirect("/patients/{$id}");
    }

    public function declarerDecesForm(int $id): void
    {
        $this->requirePermission('patients', 'declarer_deces');

        $patient = $this->trouverOu404($id);

        if ($patient === null) {
            return;
        }

        $this->requireMemeEtablissement((int) $patient['etablissement_id']);

        if (!$this->accesDossierConfidentielAutorise($patient)) {
            return;
        }

        $this->view('patients/declarer-deces', [
            'titre' => 'Declarer le deces - ' . $patient['prenom'] . ' ' . $patient['nom'],
            'patient' => $patient,
            'erreurs' => [],
        ]);
    }

    public function declarerDeces(int $id): void
    {
        $this->requirePermission('patients', 'declarer_deces');
        $this->verifierCsrf();

        $patient = $this->trouverOu404($id);

        if ($patient === null) {
            return;
        }

        $this->requireMemeEtablissement((int) $patient['etablissement_id']);

        if (!$this->accesDossierConfidentielAutorise($patient)) {
            return;
        }

        $dateDeces = trim($_POST['date_deces'] ?? '');

        if ($dateDeces === '' || $dateDeces > date('Y-m-d')) {
            $this->view('patients/declarer-deces', [
                'titre' => 'Declarer le deces - ' . $patient['prenom'] . ' ' . $patient['nom'],
                'patient' => $patient,
                'erreurs' => ['date_deces' => 'Date de deces invalide.'],
            ]);

            return;
        }

        try {
            PatientService::declarerDeces($id, $dateDeces);
        } catch (TransitionInvalideException $exception) {
            AuditService::enregistrer('patients', 'transition_refusee', $exception->getMessage());
            $this->redirect("/patients/{$id}");

            return;
        }

        AuditService::enregistrer('patients', 'deces', "Deces declare pour le patient #{$id}");

        // Generation automatique du certificat de deces (#15) et depot dans les Documents.
        // Un echec de generation ne doit pas bloquer la declaration deja enregistree.
        try {
            $this->genererCertificatDeces(array_merge($patient, ['date_deces' => $dateDeces]));
        } catch (\Throwable $exception) {
            AuditService::enregistrer('documents', 'certificat_deces_echec', "Certificat de deces non genere pour #{$id} : " . $exception->getMessage());
        }

        $this->redirect("/patients/{$id}");
    }

    /**
     * Telecharge le certificat de deces (PDF) du patient, en le generant/deposant dans les
     * Documents si necessaire (#15).
     */
    public function certificatDeces(int $id): void
    {
        $this->requirePermission('patients', 'declarer_deces');

        $patient = $this->trouverOu404($id);
        if ($patient === null) {
            return;
        }

        $this->requireMemeEtablissement((int) $patient['etablissement_id']);
        if (!$this->accesDossierConfidentielAutorise($patient)) {
            return;
        }

        if (($patient['statut'] ?? '') !== 'decede') {
            $this->redirect("/patients/{$id}");

            return;
        }

        $this->genererCertificatDeces($patient);

        [$etablissementNom, $declarantNom] = $this->contexteCertificat($patient);
        $pdf = CertificatDecesService::construirePdf($patient, $etablissementNom, $declarantNom);

        header('Content-Type: application/pdf');
        header('Content-Disposition: attachment; filename="certificat-deces-' . $id . '.pdf"');
        header('Content-Length: ' . strlen($pdf));
        echo $pdf;
    }

    /**
     * @param array<string, mixed> $patient
     */
    private function genererCertificatDeces(array $patient): int
    {
        [$etablissementNom, $declarantNom] = $this->contexteCertificat($patient);

        return CertificatDecesService::enregistrerDansDocuments(
            $patient,
            $etablissementNom,
            $declarantNom,
            (int) $_SESSION['utilisateur_id']
        );
    }

    /**
     * @param array<string, mixed> $patient
     * @return array{0: string, 1: string} nom etablissement, nom declarant
     */
    private function contexteCertificat(array $patient): array
    {
        $etablissement = Etablissement::find((int) $patient['etablissement_id']);
        $etablissementNom = $etablissement['nom'] ?? 'CHU Novacare';

        $declarant = Utilisateur::findById((int) $_SESSION['utilisateur_id']);
        $declarantNom = $declarant !== null
            ? trim(($declarant['prenom'] ?? '') . ' ' . ($declarant['nom'] ?? ''))
            : 'Professionnel de sante';

        return [$etablissementNom, $declarantNom];
    }

    public function anonymiser(int $id): void
    {
        $this->requirePermission('patients', 'anonymiser');
        $this->verifierCsrf();

        $patient = $this->trouverOu404($id);

        if ($patient === null) {
            return;
        }

        $this->requireMemeEtablissement((int) $patient['etablissement_id']);

        if (!$this->accesDossierConfidentielAutorise($patient)) {
            return;
        }

        try {
            PatientService::anonymiser($id);
        } catch (TransitionInvalideException $exception) {
            AuditService::enregistrer('patients', 'transition_refusee', $exception->getMessage());
            $this->redirect("/patients/{$id}");

            return;
        }

        AuditService::enregistrer('patients', 'anonymisation', "Anonymisation du patient #{$id}");
        $this->redirect("/patients/{$id}");
    }

    /**
     * 3.4.16 : "Les modifications sont interdites" hors de l'etat actif (archive, decede,
     * anonymise). La consultation reste possible, seule l'ecriture est bloquee.
     */
    private function bloquerSiNonActif(array $patient): bool
    {
        if ($patient['statut'] === 'actif') {
            return false;
        }

        AuditService::enregistrer(
            'patients',
            'modification_refusee',
            "Modification refusee : le patient #{$patient['id']} est au statut {$patient['statut']}."
        );
        $this->redirect("/patients/{$patient['id']}");

        return true;
    }

    private function trouverOu404(int $id): ?array
    {
        try {
            return PatientService::trouver($id);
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
