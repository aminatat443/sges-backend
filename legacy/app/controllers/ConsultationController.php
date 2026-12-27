<?php

declare(strict_types=1);

namespace App\Controllers;

use App\Models\Consultation;
use App\Models\MatriceRbac;
use App\Models\NotificationPatient;
use App\Models\Patient;
use App\Models\RendezVous;
use App\Models\Utilisateur;
use App\Models\VersionConsultation;
use App\Services\AllergieService;
use App\Services\CardService;
use App\Services\CreneauService;
use App\Services\Database;
use App\Services\AntecedentService;
use App\Services\AuditService;
use App\Services\ConsultationService;
use App\Services\PatientService;
use App\Services\RendezVousService;
use App\Services\TransitionInvalideException;
use InvalidArgumentException;

/**
 * Consultations (chapitre 3.6, tache 3.8). Perimetre "de base" : voir DATABASE_SCHEMA.md
 * tables 6 et 84. RBAC : creation/cloture/correction reservees aux roles soignants habilites,
 * l'infirmier ne saisit que constantes et observations (RCS-005), les administrateurs sont en
 * lecture seule pour audit (3.6.1).
 */
final class ConsultationController extends Controller
{
    public function index(): void
    {
        $this->requirePermission('consultations', 'view');

        $etablissementId = (int) $_SESSION['etablissement_id'];
        $page = (int) ($_GET['page'] ?? 1);
        $search = $_GET['q'] ?? null;
        $filtres = [
            'statut' => $_GET['statut'] ?? null,
            'date' => $_GET['date'] ?? null,
        ];

        // L'interne ne voit que les consultations que le medecin lui a affectees (#19b).
        $interneId = ($_SESSION['role'] ?? '') === 'interne' ? (int) $_SESSION['utilisateur_id'] : null;
        $resultat = ConsultationService::lister($page, $filtres, $search, $etablissementId, $this->scopeProfessionnelUtilisateur(), $interneId);

        $this->view('consultations/index', array_merge($resultat, [
            'titre' => 'Consultations',
            'cantonne' => $this->estPraticienCantonne(),
            'filtres' => $filtres,
            'recherche' => $search,
            'peutChangerStatut' => \App\Models\MatriceRbac::estAutorise((int) ($_SESSION['role_id'] ?? 0), 'consultations', 'update'),
            'statutErreur' => $_GET['erreur'] ?? null,
        ]));
    }

    /**
     * Suivi secretaire "Activite" : consultations ET rendez-vous du mois de l'etablissement,
     * fusionnes en un seul flux, avec selecteur de mois (12 derniers mois) et filtre par type.
     * Lecture seule.
     */
    public function activite(): void
    {
        $this->requirePermission('consultations', 'view');

        $etablissementId = (int) $_SESSION['etablissement_id'];
        $roleId = (int) ($_SESSION['role_id'] ?? 0);

        // Mois demande (YYYY-MM) ; par defaut le mois courant. On borne au format attendu.
        $moisDemande = (string) ($_GET['mois'] ?? '');
        $mois = preg_match('/^\d{4}-\d{2}$/', $moisDemande) === 1 ? $moisDemande : date('Y-m');

        // 12 derniers mois pour le selecteur (du plus recent au plus ancien).
        $optionsMois = [];
        for ($i = 0; $i < 12; $i++) {
            $cle = date('Y-m', strtotime("first day of -{$i} month"));
            $optionsMois[$cle] = self::libelleMois($cle);
        }

        $activites = [];
        foreach (Consultation::listerPourMois($etablissementId, $mois) as $c) {
            $activites[] = [
                'type' => 'consultation',
                'date' => (string) $c['date_consultation'],
                'heure' => substr((string) $c['heure_debut'], 0, 5),
                'patient_prenom' => $c['patient_prenom'],
                'patient_nom' => $c['patient_nom'],
                'numero_patient' => $c['numero_patient'] ?? null,
                'intervenant' => 'Dr ' . $c['professionnel_prenom'] . ' ' . $c['professionnel_nom'],
                'motif' => (string) ($c['motif'] ?? ''),
                'statut' => (string) $c['statut'],
                'url' => '/consultations/' . $c['id'],
            ];
        }
        if (MatriceRbac::estAutorise($roleId, 'rendez_vous', 'view')) {
            foreach (\App\Models\RendezVous::listerPourMois($etablissementId, $mois) as $r) {
                $activites[] = [
                    'type' => 'rdv',
                    'date' => (string) $r['date_rdv'],
                    'heure' => substr((string) $r['heure_rdv'], 0, 5),
                    'patient_prenom' => $r['patient_prenom'],
                    'patient_nom' => $r['patient_nom'],
                    'numero_patient' => $r['numero_patient'] ?? null,
                    'intervenant' => (string) $r['professionnel_nom'],
                    'motif' => (string) ($r['motif'] ?? ''),
                    'statut' => (string) $r['statut'],
                    'url' => '/rendez-vous/' . $r['id'],
                ];
            }
        }
        // Tri du plus recent au plus ancien (date puis heure).
        usort($activites, static function (array $a, array $b): int {
            return ($b['date'] . $b['heure']) <=> ($a['date'] . $a['heure']);
        });

        $this->view('consultations/activite', [
            'titre' => 'Activite',
            'mois' => $mois,
            'moisLisible' => self::libelleMois($mois),
            'optionsMois' => $optionsMois,
            'activites' => $activites,
            'nbConsultations' => count(array_filter($activites, static fn (array $a): bool => $a['type'] === 'consultation')),
            'nbRendezVous' => count(array_filter($activites, static fn (array $a): bool => $a['type'] === 'rdv')),
        ]);
    }

    /** Libelle "Juillet 2026" a partir d'un mois 'YYYY-MM' (mois en francais, sans dependance Intl). */
    private static function libelleMois(string $mois): string
    {
        $moisFr = [1 => 'Janvier', 'Fevrier', 'Mars', 'Avril', 'Mai', 'Juin', 'Juillet', 'Aout', 'Septembre', 'Octobre', 'Novembre', 'Decembre'];
        [$annee, $numero] = array_map('intval', explode('-', $mois));

        return ($moisFr[$numero] ?? $mois) . ' ' . $annee;
    }

    public function indexPourPatient(int $patientId): void
    {
        $patient = $this->trouverPatientAutorise($patientId, 'view');

        if ($patient === null) {
            return;
        }

        $this->view('consultations/patient', [
            'titre' => 'Consultations - ' . $patient['prenom'] . ' ' . $patient['nom'],
            'patient' => $patient,
            'consultations' => ConsultationService::listerPourPatient($patientId),
            'peutCreer' => MatriceRbac::estAutorise((int) ($_SESSION['role_id'] ?? 0), 'consultations', 'create'),
        ]);
    }

    /**
     * 3.6.3 : demarrage depuis un rendez-vous appele (?rdv={id}, motif/type preremplis) ou
     * en acces direct sans rendez-vous. Les alertes critiques sont affichees avant toute
     * saisie (regle obligatoire).
     */
    public function create(int $patientId): void
    {
        $patient = $this->trouverPatientAutorise($patientId, 'create');

        if ($patient === null) {
            return;
        }

        $donnees = [];
        $rdv = $this->rendezVousPourDemarrage($patientId, $redirige);

        if ($redirige) {
            return;
        }

        if ($rdv !== null) {
            $donnees = [
                'motif' => $rdv['motif'],
                'type_consultation' => ConsultationService::typeDepuisRendezVous($rdv['type_rendez_vous']),
            ];
        }

        $this->view('consultations/formulaire', [
            'titre' => 'Nouvelle consultation',
            'patient' => $patient,
            'consultation' => null,
            'donnees' => $donnees,
            'erreurs' => [],
            'types' => ConsultationService::TYPES,
            'certitudes' => ConsultationService::CERTITUDES,
            'alertes' => $this->alertesCritiques($patientId),
            'rdv' => $rdv,
            'actionUrl' => url('/patients/' . $patientId . '/consultations' . ($rdv !== null ? '?rdv=' . $rdv['id'] : '')),
        ]);
    }

    public function store(int $patientId): void
    {
        $patient = $this->trouverPatientAutorise($patientId, 'create');

        if ($patient === null) {
            return;
        }

        $this->verifierCsrf();

        $rdv = $this->rendezVousPourDemarrage($patientId, $redirige);

        if ($redirige) {
            return;
        }

        $erreurs = ConsultationService::valider($_POST);

        if ($erreurs !== []) {
            $this->view('consultations/formulaire', [
                'titre' => 'Nouvelle consultation',
                'patient' => $patient,
                'consultation' => null,
                'donnees' => $_POST,
                'erreurs' => $erreurs,
                'types' => ConsultationService::TYPES,
                'certitudes' => ConsultationService::CERTITUDES,
                'alertes' => $this->alertesCritiques($patientId),
                'rdv' => $rdv,
                'actionUrl' => url('/patients/' . $patientId . '/consultations' . ($rdv !== null ? '?rdv=' . $rdv['id'] : '')),
            ]);

            return;
        }

        // RCS-001 : le professionnel est toujours l'utilisateur courant, jamais soumis.
        $id = ConsultationService::creer(
            $patientId,
            (int) $_SESSION['utilisateur_id'],
            (int) $patient['etablissement_id'],
            $_POST,
            $rdv !== null ? (int) $rdv['id'] : null
        );

        AuditService::enregistrer('consultations', 'creation', "Demarrage de la consultation #{$id} pour le patient #{$patientId}" . ($rdv !== null ? " (rendez-vous #{$rdv['id']})" : ''));
        $this->redirect("/consultations/{$id}");
    }

    /**
     * Flux "nouvelle consultation" du secretariat (#21) : creer une consultation pour un patient
     * existant OU pour un nouveau patient sans dossier complet (le medecin assigne completera).
     */
    public function creerLibre(): void
    {
        $this->requirePermission('consultations', 'create');
        $this->vueCreerLibre([], []);
    }

    public function storeLibre(): void
    {
        $this->requirePermission('consultations', 'create');
        if (!csrf_verify($_POST['_csrf'] ?? null)) {
            http_response_code(403);
            $this->view('errors/403');

            return;
        }

        $etablissementId = (int) $_SESSION['etablissement_id'];
        $donnees = $_POST;
        $erreurs = $this->validerConsultationLibre($donnees, $etablissementId);

        if ($erreurs !== []) {
            $this->vueCreerLibre($donnees, $erreurs);

            return;
        }

        // Le mode "nouvelle patiente" (creation de dossier) est reserve aux roles avec patients.create
        // (pas le secretaire) : sinon on retombe sur une patiente existante.
        $peutCreerPatient = MatriceRbac::estAutorise((int) ($_SESSION['role_id'] ?? 0), 'patients', 'create');
        if (($donnees['mode_patient'] ?? 'existant') === 'nouveau' && $peutCreerPatient) {
            $patientId = Patient::create([
                'etablissement_id' => $etablissementId,
                'nom' => trim((string) $donnees['nom']),
                'prenom' => trim((string) $donnees['prenom']),
                'date_naissance' => $donnees['date_naissance'],
                'sexe' => $donnees['sexe'],
                'adresse' => null,
                'telephone' => trim((string) ($donnees['telephone'] ?? '')) ?: null,
                'email' => null,
                'groupe_sanguin' => 'inconnu',
                'statut' => 'actif',
            ]);
            // Carte patient auto-generee (tout patient a une carte, #14).
            try { CardService::creerPourPatient($patientId); } catch (\Throwable) { /* non bloquant */ }
        } else {
            $patientId = (int) ($donnees['patient_id'] ?? 0);
        }

        $consultationId = Consultation::creerBrouillon($patientId, (int) $donnees['medecin_id'], $etablissementId, trim((string) $donnees['motif']));

        // Envoi direct au caissier (guichetier comptable) : resume de la consultation pour encaisser
        // le ticket. Le paiement se fait au guichet (Wave / Orange Money par QR affiche a l'accueil,
        // hors systeme, ou en especes) - le caissier n'accede pas au dossier medical.
        $patient = Patient::find($patientId);
        $nomPatient = $patient !== null ? trim(($patient['prenom'] ?? '') . ' ' . ($patient['nom'] ?? '')) : 'un patient';
        $typeConsult = trim((string) $donnees['motif']);
        $resumeCaissier = 'Resume : ' . ($typeConsult !== '' ? $typeConsult : 'consultation') . ' pour ' . $nomPatient . '.'
            . ' Merci d\'encaisser le ticket au guichet (Wave / Orange Money affiche a l\'accueil, ou especes).';
        foreach (Utilisateur::listerParEtablissementEtRoles($etablissementId, ['caissier']) as $caissier) {
            \App\Models\Notification::creer(
                (int) $caissier['id'],
                'Ticket de consultation a encaisser',
                $resumeCaissier,
                'ticket'
            );
        }
        // Le medecin assigne est notifie de la consultation a ouvrir. Si le patient n'a pas encore
        // de dossier medical etabli, il est explicitement invite a le creer/completer (le secretaire
        // ne cree pas de dossier medical).
        $dossierIncomplet = $patient !== null && (int) ($patient['dossier_medical_complet'] ?? 0) === 0;
        \App\Models\Notification::creer(
            (int) $donnees['medecin_id'],
            $dossierIncomplet ? 'Consultation a ouvrir - dossier medical a creer' : 'Nouvelle consultation a ouvrir',
            'Consultation pour ' . $nomPatient . ' ouverte par le secretariat.'
                . ($dossierIncomplet ? ' Ce patient n\'a pas encore de dossier medical : merci de le creer/completer lors de la consultation.' : ''),
            'consultation'
        );

        AuditService::enregistrer('consultations', 'creation', "Consultation #{$consultationId} creee par le secretariat (patient #{$patientId}), caissier et medecin notifies");
        $this->redirect('/consultations/' . $consultationId);
    }

    /**
     * Affectation d'un interne a une consultation par le medecin (#19b).
     */
    public function assignerInterne(int $id): void
    {
        $this->requirePermission('consultations', 'update');
        if (!csrf_verify($_POST['_csrf'] ?? null)) {
            http_response_code(403);
            $this->view('errors/403');

            return;
        }

        $consultation = $this->trouverConsultationAutorisee($id, 'update');
        if ($consultation === null) {
            return;
        }

        $interneId = (int) ($_POST['interne_id'] ?? 0);
        $valide = $interneId === 0;
        if (!$valide) {
            foreach (Utilisateur::listerParEtablissementEtRoles((int) $consultation['etablissement_id'], ['interne']) as $interne) {
                if ((int) $interne['id'] === $interneId) { $valide = true; break; }
            }
        }

        if ($valide) {
            Consultation::assignerInterne($id, $interneId > 0 ? $interneId : null);
            if ($interneId > 0) {
                \App\Models\Notification::creer($interneId, 'Consultation affectee', 'Une consultation vous a ete affectee par le medecin.', 'consultation');
            }
            AuditService::enregistrer('consultations', 'affectation_interne', "Consultation #{$id} : interne #{$interneId}");
        }

        $this->redirect('/consultations/' . $id);
    }

    /**
     * @param array<string, mixed> $donnees
     * @param array<string, string> $erreurs
     */
    private function vueCreerLibre(array $donnees, array $erreurs): void
    {
        $etablissementId = (int) $_SESSION['etablissement_id'];
        $this->view('consultations/nouvelle', [
            'titre' => 'Nouvelle consultation',
            'medecins' => Utilisateur::listerParEtablissementEtRoles($etablissementId, ['medecin', 'medecin_specialiste', 'chirurgien', 'sage_femme']),
            'patients' => $this->listerPatientsEtablissement($etablissementId),
            'services' => $this->listerServicesEtablissement($etablissementId),
            'donnees' => $donnees,
            'erreurs' => $erreurs,
        ]);
    }

    /**
     * Noms des services actifs de l'etablissement (selecteur "Type de consultation").
     *
     * @return array<int, string>
     */
    private function listerServicesEtablissement(int $etablissementId): array
    {
        $stmt = Database::getConnection()->prepare(
            'SELECT nom FROM services WHERE etablissement_id = :e AND deleted_at IS NULL ORDER BY nom'
        );
        $stmt->execute(['e' => $etablissementId]);

        return array_map(static fn (array $r): string => (string) $r['nom'], $stmt->fetchAll(\PDO::FETCH_ASSOC));
    }

    /**
     * @param array<string, mixed> $donnees
     * @return array<string, string>
     */
    private function validerConsultationLibre(array $donnees, int $etablissementId): array
    {
        $erreurs = [];
        $mode = $donnees['mode_patient'] ?? 'existant';

        if ($mode === 'nouveau') {
            if (trim((string) ($donnees['nom'] ?? '')) === '') { $erreurs['nom'] = 'Nom obligatoire.'; }
            if (trim((string) ($donnees['prenom'] ?? '')) === '') { $erreurs['prenom'] = 'Prenom obligatoire.'; }
            if (($donnees['date_naissance'] ?? '') === '') { $erreurs['date_naissance'] = 'Date de naissance obligatoire.'; }
            if (!in_array($donnees['sexe'] ?? '', ['M', 'F'], true)) { $erreurs['sexe'] = 'Sexe obligatoire.'; }
        } elseif ((int) ($donnees['patient_id'] ?? 0) <= 0 || !$this->patientDansEtablissement((int) $donnees['patient_id'], $etablissementId)) {
            $erreurs['patient_id'] = 'Patiente obligatoire.';
        }

        if ((int) ($donnees['medecin_id'] ?? 0) <= 0) { $erreurs['medecin_id'] = 'Medecin obligatoire.'; }
        if (trim((string) ($donnees['motif'] ?? '')) === '') { $erreurs['motif'] = 'Type de consultation obligatoire.'; }

        return $erreurs;
    }

    private function patientDansEtablissement(int $patientId, int $etablissementId): bool
    {
        $stmt = Database::getConnection()->prepare('SELECT 1 FROM patients WHERE id = :p AND etablissement_id = :e AND deleted_at IS NULL');
        $stmt->execute(['p' => $patientId, 'e' => $etablissementId]);

        return $stmt->fetchColumn() !== false;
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
        $consultation = $this->trouverConsultationAutorisee($id);

        if ($consultation === null) {
            return;
        }

        $this->vueAfficher($consultation);
    }

    public function edit(int $id): void
    {
        $consultation = $this->trouverConsultationAutorisee($id, 'update');

        if ($consultation === null) {
            return;
        }

        if (!ConsultationService::modifiable($consultation)) {
            $this->redirect("/consultations/{$id}");

            return;
        }

        $this->view('consultations/formulaire', [
            'titre' => 'Consultation #' . $id . ' (brouillon)',
            'patient' => $this->patientDeLaConsultation($consultation),
            'consultation' => $consultation,
            'donnees' => $consultation,
            'erreurs' => [],
            'types' => ConsultationService::TYPES,
            'certitudes' => ConsultationService::CERTITUDES,
            'alertes' => $this->alertesCritiques((int) $consultation['patient_id']),
            'rdv' => null,
            'actionUrl' => url('/consultations/' . $id),
        ]);
    }

    public function update(int $id): void
    {
        $consultation = $this->trouverConsultationAutorisee($id, 'update');

        if ($consultation === null) {
            return;
        }

        $this->verifierCsrf();

        if (!ConsultationService::modifiable($consultation)) {
            $this->redirect("/consultations/{$id}");

            return;
        }

        $erreurs = ConsultationService::valider($_POST);

        if ($erreurs !== []) {
            $this->view('consultations/formulaire', [
                'titre' => 'Consultation #' . $id . ' (brouillon)',
                'patient' => $this->patientDeLaConsultation($consultation),
                'consultation' => $consultation,
                'donnees' => $_POST,
                'erreurs' => $erreurs,
                'types' => ConsultationService::TYPES,
                'certitudes' => ConsultationService::CERTITUDES,
                'alertes' => $this->alertesCritiques((int) $consultation['patient_id']),
                'rdv' => null,
                'actionUrl' => url('/consultations/' . $id),
            ]);

            return;
        }

        ConsultationService::modifier($id, $_POST);
        AuditService::enregistrer('consultations', 'modification', "Enregistrement du brouillon de la consultation #{$id}");
        $this->redirect("/consultations/{$id}");
    }

    /**
     * RCS-005 : formulaire restreint aux constantes et observations, accessible a
     * l'infirmier - jamais le diagnostic ni le traitement.
     */
    public function constantesForm(int $id): void
    {
        $consultation = $this->trouverConsultationAutorisee($id, 'constantes');

        if ($consultation === null) {
            return;
        }

        if (!ConsultationService::modifiable($consultation)) {
            $this->redirect("/consultations/{$id}");

            return;
        }

        $this->view('consultations/constantes', [
            'titre' => 'Constantes - Consultation #' . $id,
            'consultation' => $consultation,
            'donnees' => $consultation,
            'erreurs' => [],
            'alertes' => $this->alertesCritiques((int) $consultation['patient_id']),
        ]);
    }

    public function constantesStore(int $id): void
    {
        $consultation = $this->trouverConsultationAutorisee($id, 'constantes');

        if ($consultation === null) {
            return;
        }

        $this->verifierCsrf();

        if (!ConsultationService::modifiable($consultation)) {
            $this->redirect("/consultations/{$id}");

            return;
        }

        $erreurs = ConsultationService::validerConstantes($_POST);

        if ($erreurs !== []) {
            $this->view('consultations/constantes', [
                'titre' => 'Constantes - Consultation #' . $id,
                'consultation' => $consultation,
                'donnees' => $_POST,
                'erreurs' => $erreurs,
                'alertes' => $this->alertesCritiques((int) $consultation['patient_id']),
            ]);

            return;
        }

        ConsultationService::enregistrerConstantes($id, $_POST);
        AuditService::enregistrer('consultations', 'constantes', "Saisie des constantes de la consultation #{$id}");
        $this->redirect("/consultations/{$id}");
    }

    /**
     * 3.6.13 : cloture - diagnostic principal obligatoire (RCS-002), horodatage de fin, et
     * check-out automatique du rendez-vous lie encore en_consultation (3.5.16).
     */
    public function cloturer(int $id): void
    {
        $consultation = $this->trouverConsultationAutorisee($id, 'cloturer');

        if ($consultation === null) {
            return;
        }

        $this->verifierCsrf();

        if (!ConsultationService::cloturable($consultation)) {
            $this->redirect("/consultations/{$id}");

            return;
        }

        $erreurs = ConsultationService::validerCloture($consultation);

        if ($erreurs !== []) {
            $this->vueAfficher($consultation, ['erreurCloture' => $erreurs['diagnostic_principal']]);

            return;
        }

        try {
            ConsultationService::cloturer($id);
        } catch (TransitionInvalideException $exception) {
            AuditService::enregistrer('consultations', 'transition_refusee', $exception->getMessage());
            $this->redirect("/consultations/{$id}");

            return;
        }

        AuditService::enregistrer('consultations', 'cloture', "Cloture de la consultation #{$id}");

        // Dossier medical intelligent : la cloture avec diagnostic alimente automatiquement
        // les antecedents du patient (categorie 'diagnostic', consultation d'origine tracee).
        AntecedentService::creerDepuisConsultation($consultation);

        // Le dossier medical du patient est desormais etabli (documente par cette consultation).
        Patient::marquerDossierComplet((int) $consultation['patient_id']);

        if ($consultation['rendez_vous_id'] !== null) {
            $rdv = RendezVousService::trouver((int) $consultation['rendez_vous_id']);

            if ($rdv['statut'] === 'en_consultation') {
                try {
                    RendezVousService::cloturer((int) $rdv['id']);
                    AuditService::enregistrer('rendez_vous', 'checkout', "Check-out automatique du rendez-vous #{$rdv['id']} a la cloture de la consultation #{$id}");
                } catch (TransitionInvalideException $exception) {
                    AuditService::enregistrer('rendez_vous', 'transition_refusee', $exception->getMessage());
                }
            }
        }

        $this->redirect("/consultations/{$id}");
    }

    /**
     * Programme un RENDEZ-VOUS DE SUIVI (controle) a l'issue d'une consultation : meme patient, meme
     * medecin, dans N jours (defaut 7), sur un creneau libre. Ce RDV est GRATUIT (suite d'une
     * consultation deja payee) : il n'est jamais propose au paiement. Il apparait dans l'agenda du
     * medecin et dans l'espace de la patiente, qui est notifiee.
     */
    public function programmerSuivi(int $id): void
    {
        $consultation = $this->trouverConsultationAutorisee($id, 'update');
        if ($consultation === null) {
            return;
        }
        if (!csrf_verify($_POST['_csrf'] ?? null)) {
            http_response_code(403);
            $this->view('errors/403');

            return;
        }

        $etab = (int) $consultation['etablissement_id'];
        $professionnelId = (int) $consultation['professionnel_id'];

        $stmt = Database::getConnection()->prepare(
            "SELECT id, duree_creneau_minutes FROM ressources_planifiables
             WHERE reference_id = :ref AND type = 'professionnel' AND etablissement_id = :e AND deleted_at IS NULL
             LIMIT 1"
        );
        $stmt->execute(['ref' => $professionnelId, 'e' => $etab]);
        $ressource = $stmt->fetch();
        if ($ressource === false) {
            $this->redirect('/consultations/' . $id . '?suivi=erreur');
        }
        $ressourceId = (int) $ressource['id'];
        $duree = (int) ($ressource['duree_creneau_minutes'] ?? 0) ?: 30;

        $jours = (int) ($_POST['jours'] ?? 7);
        if ($jours < 1 || $jours > 90) {
            $jours = 7;
        }
        $date = date('Y-m-d', strtotime("+{$jours} days"));
        while ((int) date('N', strtotime($date)) >= 6) {
            $date = date('Y-m-d', strtotime($date . ' +1 day')); // decale le week-end
        }

        $creneaux = CreneauService::libresPourDate($ressourceId, $date, $duree, null);
        $heure = $creneaux[0] ?? '09:00';

        $rdvId = RendezVous::create([
            'patient_id' => (int) $consultation['patient_id'],
            'professionnel_ressource_id' => $ressourceId,
            'salle_ressource_id' => null,
            'etablissement_id' => $etab,
            'type_rendez_vous' => 'controle',
            'date_rdv' => $date,
            'heure_rdv' => $heure,
            'duree_minutes' => $duree,
            'motif' => 'Rendez-vous de suivi (suite consultation)',
            'observations' => null,
            'statut' => 'confirme',
            'gratuit' => 1,
        ]);
        AuditService::enregistrer('rendez_vous', 'suivi', "RDV de suivi #{$rdvId} programme (gratuit) suite consultation #{$id}");

        // Notification de la patiente (visible dans son espace si elle a un compte portail).
        NotificationPatient::creer([
            'patient_id' => (int) $consultation['patient_id'],
            'type' => 'rappel_rdv',
            'titre' => 'Rendez-vous de suivi programme',
            'message' => 'Votre medecin a programme un rendez-vous de suivi le ' . date('d/m/Y', strtotime($date))
                . ' a ' . substr($heure, 0, 5) . ' (gratuit, suite a votre consultation).',
            'lien' => '/espace/rendez-vous',
            'reference_type' => 'rdv',
            'reference_id' => $rdvId,
        ]);

        $this->redirect('/consultations/' . $id . '?suivi=' . $date);
    }

    /**
     * Changement de statut depuis le tableau (menu deroulant) : cloture (avec les memes regles et
     * effets de bord que cloturer) ou reouverture d'une consultation cloturee. Permission update.
     */
    public function changerStatut(int $id): void
    {
        $consultation = $this->trouverConsultationAutorisee($id, 'update');
        if ($consultation === null) {
            return;
        }
        $this->verifierCsrf();

        $cible = in_array($_POST['statut'] ?? '', ['en_cours', 'cloturee'], true) ? (string) $_POST['statut'] : null;
        if ($cible === null || $cible === $consultation['statut']) {
            $this->redirect('/consultations');

            return;
        }

        if ($cible === 'cloturee') {
            if (!ConsultationService::cloturable($consultation) || ConsultationService::validerCloture($consultation) !== []) {
                // La cloture exige un diagnostic : on renvoie vers le detail pour completer.
                $this->redirect('/consultations?erreur=cloture_incomplete');

                return;
            }
            try {
                ConsultationService::cloturer($id);
                AntecedentService::creerDepuisConsultation($consultation);
            } catch (TransitionInvalideException $exception) {
                AuditService::enregistrer('consultations', 'transition_refusee', $exception->getMessage());
                $this->redirect('/consultations?erreur=cloture_incomplete');

                return;
            }
            AuditService::enregistrer('consultations', 'cloture', "Cloture de la consultation #{$id} (menu statut)");
        } else {
            Consultation::rouvrir($id);
            AuditService::enregistrer('consultations', 'reouverture', "Reouverture de la consultation #{$id} (menu statut)");
        }

        $this->redirect('/consultations?ok=statut');
    }

    /**
     * RCS-003 / 3.6.15 : correction post-cloture, motif obligatoire, version historisee.
     */
    public function corrigerForm(int $id): void
    {
        $consultation = $this->trouverConsultationAutorisee($id, 'corriger');

        if ($consultation === null) {
            return;
        }

        if (!ConsultationService::corrigible($consultation)) {
            $this->redirect("/consultations/{$id}");

            return;
        }

        $this->view('consultations/formulaire', [
            'titre' => 'Correction de la consultation #' . $id . ' (cloturee)',
            'patient' => $this->patientDeLaConsultation($consultation),
            'consultation' => $consultation,
            'donnees' => $consultation,
            'erreurs' => [],
            'types' => ConsultationService::TYPES,
            'certitudes' => ConsultationService::CERTITUDES,
            'alertes' => $this->alertesCritiques((int) $consultation['patient_id']),
            'rdv' => null,
            'actionUrl' => url('/consultations/' . $id . '/corriger'),
            'correction' => true,
        ]);
    }

    public function corriger(int $id): void
    {
        $consultation = $this->trouverConsultationAutorisee($id, 'corriger');

        if ($consultation === null) {
            return;
        }

        $this->verifierCsrf();

        if (!ConsultationService::corrigible($consultation)) {
            $this->redirect("/consultations/{$id}");

            return;
        }

        $erreurs = ConsultationService::valider($_POST);

        if (trim($_POST['motif_correction'] ?? '') === '') {
            $erreurs['motif_correction'] = 'Le motif de la correction est obligatoire (RCS-003).';
        }

        // RCS-002 reste valable apres cloture : la correction ne peut pas retirer le diagnostic.
        if (trim($_POST['diagnostic_principal'] ?? '') === '') {
            $erreurs['diagnostic_principal'] = 'Le diagnostic principal reste obligatoire sur une consultation cloturee (RCS-002).';
        }

        if ($erreurs !== []) {
            $this->view('consultations/formulaire', [
                'titre' => 'Correction de la consultation #' . $id . ' (cloturee)',
                'patient' => $this->patientDeLaConsultation($consultation),
                'consultation' => $consultation,
                'donnees' => $_POST,
                'erreurs' => $erreurs,
                'types' => ConsultationService::TYPES,
                'certitudes' => ConsultationService::CERTITUDES,
                'alertes' => $this->alertesCritiques((int) $consultation['patient_id']),
                'rdv' => null,
                'actionUrl' => url('/consultations/' . $id . '/corriger'),
                'correction' => true,
            ]);

            return;
        }

        ConsultationService::corriger($id, $_POST, trim($_POST['motif_correction']), (int) $_SESSION['utilisateur_id']);
        AuditService::enregistrer('consultations', 'correction', "Correction post-cloture de la consultation #{$id} (motif : " . trim($_POST['motif_correction']) . ')');
        $this->redirect("/consultations/{$id}");
    }

    private function vueAfficher(array $consultation, array $surcharges = []): void
    {
        $roleId = (int) ($_SESSION['role_id'] ?? 0);
        $enCours = ConsultationService::modifiable($consultation);

        $this->view('consultations/afficher', $surcharges + [
            'titre' => 'Consultation #' . $consultation['id'],
            'consultation' => $consultation,
            'types' => ConsultationService::TYPES,
            'certitudes' => ConsultationService::CERTITUDES,
            'alertes' => $this->alertesCritiques((int) $consultation['patient_id']),
            'modifiable' => $enCours && MatriceRbac::estAutorise($roleId, 'consultations', 'update'),
            'constantesSaisissables' => $enCours && MatriceRbac::estAutorise($roleId, 'consultations', 'constantes'),
            'cloturable' => $enCours && MatriceRbac::estAutorise($roleId, 'consultations', 'cloturer'),
            'corrigible' => ConsultationService::corrigible($consultation) && MatriceRbac::estAutorise($roleId, 'consultations', 'corriger'),
            // 3.7.3 (tache 3.9) : declencheur de prescription depuis la consultation.
            'peutPrescrire' => MatriceRbac::estAutorise($roleId, 'traitements', 'create'),
            'versions' => VersionConsultation::listerPourConsultation((int) $consultation['id']),
            'erreurCloture' => null,
            // #19b : le medecin peut affecter un interne (qui ne verra que ses consultations affectees).
            'internes' => Utilisateur::listerParEtablissementEtRoles((int) $_SESSION['etablissement_id'], ['interne']),
            'peutAffecterInterne' => $enCours && MatriceRbac::estAutorise($roleId, 'consultations', 'update'),
        ]);
    }

    /**
     * 3.6.3, regle obligatoire : les alertes critiques (allergies actives de gravite
     * elevee/critique, antecedents critiques) sont affichees avant toute saisie. Affichees
     * sans condition de permission allergie/antecedent : regle de securite du patient,
     * prioritaire pour quiconque documente l'acte medical.
     */
    private function alertesCritiques(int $patientId): array
    {
        $alertes = [];

        foreach (AllergieService::listerPourPatient($patientId) as $allergie) {
            if ($allergie['statut'] === 'actif' && in_array($allergie['niveau_gravite'], ['elevee', 'critique'], true)) {
                $alertes[] = 'Allergie : ' . $allergie['nom_allergene'] . ' (' . $allergie['niveau_gravite'] . ')';
            }
        }

        foreach (AntecedentService::listerPourPatient($patientId) as $antecedent) {
            if ($antecedent['statut'] === 'critique') {
                $alertes[] = 'Antecedent critique : ' . $antecedent['libelle'];
            }
        }

        return $alertes;
    }

    /**
     * Rendez-vous optionnel de demarrage (?rdv=) : doit appartenir au patient, etre
     * en_consultation (appel deja effectue, 3.6.3) et ne pas avoir deja sa consultation.
     * $redirige vaut true si une redirection a deja ete emise.
     */
    private function rendezVousPourDemarrage(int $patientId, ?bool &$redirige): ?array
    {
        $redirige = false;
        $rdvId = (int) ($_GET['rdv'] ?? 0);

        if ($rdvId <= 0) {
            return null;
        }

        try {
            $rdv = RendezVousService::trouver($rdvId);
        } catch (InvalidArgumentException) {
            return null;
        }

        if ((int) $rdv['patient_id'] !== $patientId || $rdv['statut'] !== 'en_consultation') {
            return null;
        }

        $existante = ConsultationService::trouverPourRendezVous($rdvId);

        if ($existante !== null) {
            $redirige = true;
            $this->redirect('/consultations/' . $existante['id']);

            return null;
        }

        return $rdv;
    }

    private function patientDeLaConsultation(array $consultation): array
    {
        return [
            'id' => $consultation['patient_id'],
            'nom' => $consultation['patient_nom'],
            'prenom' => $consultation['patient_prenom'],
        ];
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
        $this->requirePermission('consultations', $action);

        return $patient;
    }

    private function trouverConsultationAutorisee(int $id, string $action = 'view'): ?array
    {
        $this->requirePermission('consultations', $action);

        try {
            $consultation = ConsultationService::trouver($id);
        } catch (InvalidArgumentException) {
            http_response_code(404);
            $this->view('errors/404');

            return null;
        }

        $this->requireMemeEtablissement((int) $consultation['etablissement_id']);

        return $consultation;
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
