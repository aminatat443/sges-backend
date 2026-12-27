<?php

declare(strict_types=1);

namespace App\Controllers;

use App\Models\DocumentMedical;
use App\Models\Hospitalisation;
use App\Models\Lit;
use App\Models\MatriceRbac;
use App\Models\PassageUrgence;
use App\Models\PreAlerteUrgence;
use App\Models\ServiceHospitalier;
use App\Models\Utilisateur;
use App\Services\AuditService;
use App\Services\HospitalisationService;
use App\Services\JournalAccesDossierService;
use App\Services\PatientService;
use App\Services\TransitionInvalideException;
use App\Services\UrgenceService;
use InvalidArgumentException;

/**
 * Urgences (chapitre 3.9-C, 14/07/2026, perimetre de base) : arrivee, triage, prise en
 * charge, sortie et transfert vers hospitalisation (le controleur orchestre
 * HospitalisationService puis UrgenceService, convention "un service n'en appelle
 * jamais un autre").
 */
final class UrgenceController extends Controller
{
    /**
     * Ecran 1 : tableau de bord des urgences (file active + historique du jour).
     */
    public function index(): void
    {
        $this->requirePermission('urgences', 'view');

        $etablissementId = (int) $_SESSION['etablissement_id'];
        $roleId = (int) ($_SESSION['role_id'] ?? 0);
        $file = UrgenceService::fileActive($etablissementId);

        $enAttenteTriage = count(array_filter($file, static fn (array $p): bool => $p['statut'] === 'en_attente_triage'));
        $enAttente = count(array_filter($file, static fn (array $p): bool => $p['statut'] === 'en_attente'));
        $enCours = count(array_filter($file, static fn (array $p): bool => $p['statut'] === 'en_cours'));
        $critiques = count(array_filter(
            $file,
            static fn (array $p): bool => $p['statut'] !== 'en_cours'
                && in_array($p['niveau_triage'], ['reanimation', 'tres_urgent'], true)
        ));
        $enFileAttente = array_filter($file, static fn (array $p): bool => $p['statut'] !== 'en_cours');
        $attenteMoyenne = $enFileAttente === []
            ? 0
            : (int) round(array_sum(array_column($enFileAttente, 'minutes_attente')) / count($enFileAttente));

        // "fileUrgences" et non "file" : cle reservee, ecrasee par extract(EXTR_SKIP)
        // dans View::renderFile (meme piege deja documente pour la salle d'attente).
        $this->view('urgences/index', [
            'titre' => 'Urgences',
            'fileUrgences' => $file,
            'capaciteUrgences' => UrgenceService::capacite($etablissementId),
            'closDuJour' => PassageUrgence::listerClosDuJour($etablissementId),
            'enAttenteTriage' => $enAttenteTriage,
            'enAttente' => $enAttente,
            'enCours' => $enCours,
            'critiques' => $critiques,
            'attenteMoyenne' => $attenteMoyenne,
            'niveaux' => UrgenceService::NIVEAUX_TRIAGE,
            'statuts' => UrgenceService::STATUTS,
            // Patients annonces « en route » par le SAMU : visibles par le personnel des urgences
            // (dont l'infirmier en chef) pour preparer l'accueil.
            'preAlertes' => PreAlerteUrgence::listerEnRoute($etablissementId),
            'peutEnregistrer' => MatriceRbac::estAutorise($roleId, 'urgences', 'enregistrer'),
            'peutTrier' => MatriceRbac::estAutorise($roleId, 'urgences', 'trier'),
            'peutPrendreEnCharge' => MatriceRbac::estAutorise($roleId, 'urgences', 'prendre_en_charge'),
        ]);
    }

    /**
     * Flux JSON de l'etat des urgences (rafraichissement temps reel du dashboard) : indicateurs,
     * capacite et liste des patients a prendre en charge. Sert au polling cote client pour declencher
     * l'alerte sonore des qu'un nouveau patient arrive, sans recharger la page.
     */
    public function fluxJson(): void
    {
        $this->requirePermission('urgences', 'view');
        header('Content-Type: application/json; charset=utf-8');

        $etablissementId = (int) $_SESSION['etablissement_id'];
        $moiId = (int) ($_SESSION['utilisateur_id'] ?? 0);
        $file = UrgenceService::fileActive($etablissementId);

        $aTrier = $enAttente = $enCours = 0;
        $alertes = [];
        foreach ($file as $passage) {
            if ($passage['statut'] === 'en_attente_triage') {
                $aTrier++;
            } elseif ($passage['statut'] === 'en_attente') {
                $enAttente++;
            } elseif ($passage['statut'] === 'en_cours') {
                $enCours++;
            }
            // Alerte propre a l'utilisateur : patientes qui LUI sont affectees et pas encore prises en charge.
            if ((int) ($passage['medecin_id'] ?? 0) === $moiId && $passage['statut'] === 'en_attente') {
                $alertes[] = [
                    'id' => (int) $passage['id'],
                    'nom' => $passage['patient_prenom'] . ' ' . $passage['patient_nom'],
                ];
            }
        }

        echo json_encode([
            'aTrier' => $aTrier,
            'enAttente' => $enAttente,
            'enCours' => $enCours,
            'capacite' => UrgenceService::capacite($etablissementId),
            'alertes' => $alertes,
        ]);
    }

    /**
     * Ecran 2 : nouvelle arrivee - recherche du patient puis motif.
     */
    public function arrivee(): void
    {
        $this->requirePermission('urgences', 'enregistrer');

        $recherche = trim($_GET['q'] ?? '');
        $dateNaissance = trim((string) ($_GET['date_naissance'] ?? ''));
        $aRecherche = $recherche !== '' || $dateNaissance !== '';

        $this->view('urgences/arrivee', [
            'titre' => 'Nouvelle arrivee aux urgences',
            'recherche' => $recherche,
            'dateNaissance' => $dateNaissance,
            'patients' => $aRecherche
                ? PatientService::lister(1, ['statut' => 'actif', 'date_naissance' => $dateNaissance], $recherche, 'nom', 'asc', (int) $_SESSION['etablissement_id'])['patients']
                : [],
            'niveaux' => UrgenceService::NIVEAUX_TRIAGE,
            'medecinsDisponibles' => UrgenceService::medecinsDisponibles((int) $_SESSION['etablissement_id']),
            'erreurs' => [],
            'donnees' => [],
        ]);
    }

    public function enregistrer(): void
    {
        $this->requirePermission('urgences', 'enregistrer');
        $this->verifierCsrf();

        $patientId = (int) ($_POST['patient_id'] ?? 0);
        $patient = $this->trouverPatientAutorise($patientId);

        if ($patient === null) {
            return;
        }

        $etablissementId = (int) $patient['etablissement_id'];
        $niveau = (string) ($_POST['niveau_triage'] ?? '');
        $medecinId = (int) ($_POST['medecin_id'] ?? 0);

        // Pas de file d'attente illimitee : si toutes les places (box) des urgences sont occupees,
        // la prise de nouveaux patients est suspendue jusqu'a liberation d'une place.
        $capacite = UrgenceService::capacite($etablissementId);
        $erreurs = UrgenceService::validerArrivee($_POST, $patientId);
        if (!array_key_exists($niveau, UrgenceService::NIVEAUX_TRIAGE)) {
            $erreurs['niveau_triage'] = 'Le niveau de priorite est obligatoire.';
        }
        if ($medecinId > 0 && \App\Models\PassageUrgence::medecinAEnCours($medecinId, $etablissementId)) {
            $erreurs['medecin'] = 'Ce medecin est deja avec une patiente en cours. Choisissez un medecin disponible.';
        }
        if ($capacite['saturee']) {
            $erreurs['capacite'] = 'Urgences saturees : ' . $capacite['total'] . ' places toutes occupees. Admission suspendue tant qu\'une place ne se libere pas.';
        }

        if ($erreurs !== []) {
            $this->view('urgences/arrivee', [
                'titre' => 'Nouvelle arrivee aux urgences',
                'recherche' => trim($_POST['q'] ?? ''),
                'dateNaissance' => trim((string) ($_POST['date_naissance'] ?? '')),
                'patients' => [$patient],
                'niveaux' => UrgenceService::NIVEAUX_TRIAGE,
                'medecinsDisponibles' => UrgenceService::medecinsDisponibles($etablissementId),
                'erreurs' => $erreurs,
                'donnees' => $_POST,
            ]);

            return;
        }

        $id = UrgenceService::enregistrerArrivee($patientId, $etablissementId, $_POST);
        AuditService::enregistrer('urgences', 'arrivee', "Arrivee aux urgences #{$id} (patient #{$patientId})");
        JournalAccesDossierService::enregistrer($patientId, (int) $_SESSION['utilisateur_id'], 'modification', 'urgences');
        $this->notifierArrivee($etablissementId, trim(($patient['prenom'] ?? '') . ' ' . ($patient['nom'] ?? '')), $medecinId > 0 ? $medecinId : null);

        $this->redirect("/urgences/{$id}");
    }

    /**
     * Notifie l'admission : si la patiente est directement affectee a un medecin, seul ce medecin est
     * alerte (prise en charge) ; sinon tous les urgentistes sont prevenus (a affecter).
     */
    private function notifierArrivee(int $etablissementId, string $nomPatient, ?int $medecinId): void
    {
        if ($medecinId !== null) {
            \App\Models\Notification::creer(
                $medecinId,
                'Patiente affectee en urgence',
                'La patiente ' . $nomPatient . ' vous est affectee aux urgences. Merci de la prendre en charge immediatement.',
                'urgence'
            );

            return;
        }

        foreach (Utilisateur::listerParEtablissementEtRoles($etablissementId, ['urgentiste', 'infirmier_urgentiste']) as $urgentiste) {
            \App\Models\Notification::creer(
                (int) $urgentiste['id'],
                'Patient admis en urgence',
                'Nouveau patient aux urgences : ' . $nomPatient . '. A affecter a un medecin.',
                'urgence'
            );
        }
    }

    /**
     * Arrivee d'un patient a l'identite inconnue (urgence vitale) : uniquement motif + niveau de
     * priorite. Un dossier provisoire est cree, l'identite sera renseignee ensuite.
     */
    public function enregistrerInconnu(): void
    {
        $this->requirePermission('urgences', 'enregistrer');
        $this->verifierCsrf();

        $etablissementId = (int) $_SESSION['etablissement_id'];
        $motif = trim((string) ($_POST['motif'] ?? ''));
        $niveau = (string) ($_POST['niveau_triage'] ?? '');
        $medecinId = (int) ($_POST['medecin_id'] ?? 0);

        $erreurs = [];
        if ($motif === '') {
            $erreurs['motif'] = "Le motif d'arrivee est obligatoire.";
        }
        if (!array_key_exists($niveau, UrgenceService::NIVEAUX_TRIAGE)) {
            $erreurs['niveau_triage'] = 'Le niveau de priorite est obligatoire.';
        }
        if ($medecinId > 0 && \App\Models\PassageUrgence::medecinAEnCours($medecinId, $etablissementId)) {
            $erreurs['medecin'] = 'Ce medecin est deja avec une patiente en cours. Choisissez un medecin disponible.';
        }
        $capacite = UrgenceService::capacite($etablissementId);
        if ($capacite['saturee']) {
            $erreurs['capacite'] = 'Urgences saturees : ' . $capacite['total'] . ' places toutes occupees. Admission suspendue.';
        }

        if ($erreurs !== []) {
            $this->view('urgences/arrivee', [
                'titre' => 'Nouvelle arrivee aux urgences',
                'recherche' => '',
                'dateNaissance' => '',
                'patients' => [],
                'niveaux' => UrgenceService::NIVEAUX_TRIAGE,
                'medecinsDisponibles' => UrgenceService::medecinsDisponibles($etablissementId),
                'erreurs' => $erreurs,
                'donnees' => $_POST,
            ]);

            return;
        }

        $id = UrgenceService::enregistrerArriveeInconnu($etablissementId, $motif, $niveau, $medecinId > 0 ? $medecinId : null);
        AuditService::enregistrer('urgences', 'arrivee', "Arrivee aux urgences #{$id} (patient a identite inconnue)");
        $this->notifierArrivee($etablissementId, 'Patient inconnu (' . UrgenceService::NIVEAUX_TRIAGE[$niveau][0] . ')', $medecinId > 0 ? $medecinId : null);

        $this->redirect("/urgences/{$id}");
    }

    /**
     * Ecran 3 : fiche du passage.
     */
    public function show(int $id): void
    {
        $passage = $this->trouverPassageAutorise($id);

        if ($passage === null) {
            return;
        }

        $roleId = (int) ($_SESSION['role_id'] ?? 0);
        $actif = !in_array($passage['statut'], ['sorti', 'hospitalise'], true);
        $etablissementId = (int) $passage['etablissement_id'];
        $peutCloturer = MatriceRbac::estAutorise($roleId, 'urgences', 'cloturer');

        // Transfert vers hospitalisation : reserve a l'infirmier urgentiste (le medecin ne le voit pas).
        $peutHospitaliser = $passage['statut'] === 'en_cours' && MatriceRbac::estAutorise($roleId, 'urgences', 'hospitaliser');

        // Hospitalisation liee (si le passage a debouche sur une admission), pour la section Documents.
        $hospitalisationLiee = $passage['hospitalisation_id'] !== null ? Hospitalisation::find((int) $passage['hospitalisation_id']) : null;

        // Lits d'hospitalisation groupes par service (formulaire "Hospitaliser").
        $litsParService = [];
        if ($actif && $peutHospitaliser) {
            foreach (ServiceHospitalier::listerPourEtablissement($etablissementId, true) as $service) {
                $litsService = Lit::listerDisponiblesPourService((int) $service['id']);

                if ($litsService !== []) {
                    $litsParService[$service['nom']] = $litsService;
                }
            }
        }

        $this->view('urgences/afficher', [
            'titre' => 'Passage aux urgences - ' . $passage['patient_prenom'] . ' ' . $passage['patient_nom'],
            'passage' => $passage,
            'niveaux' => UrgenceService::NIVEAUX_TRIAGE,
            'statuts' => UrgenceService::STATUTS,
            'peutTrier' => $passage['statut'] === 'en_attente_triage' && MatriceRbac::estAutorise($roleId, 'urgences', 'trier'),
            'peutPrendreEnCharge' => $actif && $passage['statut'] !== 'en_cours' && MatriceRbac::estAutorise($roleId, 'urgences', 'prendre_en_charge'),
            'peutSortir' => $actif && $peutCloturer,
            'peutHospitaliser' => $peutHospitaliser,
            // Le medecin DEMANDE le transfert (bouton) ; l'infirmier urgentiste, notifie, le realise.
            'peutDemanderHospitalisation' => $passage['statut'] === 'en_cours' && MatriceRbac::estAutorise($roleId, 'urgences', 'demander_hospitalisation'),
            'hospitalisationDemandee' => !empty($passage['hospitalisation_demandee_at']),
            // Bon de sortie imprimable une fois la sortie prononcee (retour a domicile).
            'peutBonSortie' => $passage['statut'] === 'sorti',
            'hospitalisationLiee' => $hospitalisationLiee,
            'documents' => DocumentMedical::listerPourPatientParModules((int) $passage['patient_id'], ['urgences', 'hospitalisations']),
            'peutAttribuerLit' => $actif && MatriceRbac::estAutorise($roleId, 'urgences', 'trier'),
            'peutSoigner' => $actif && MatriceRbac::estAutorise($roleId, 'urgences', 'soigner'),
            // Une fois la patiente hospitalisee, le medecin (traitements.create) prescrit les traitements a faire.
            'peutPrescrireTraitement' => MatriceRbac::estAutorise($roleId, 'traitements', 'create'),
            // L'infirmier urgentiste peut affecter la patiente (triee, en attente) a un medecin disponible.
            'peutAffecter' => $passage['statut'] === 'en_attente' && MatriceRbac::estAutorise($roleId, 'urgences', 'trier'),
            'medecinsDisponibles' => UrgenceService::medecinsDisponibles($etablissementId),
            'affectationResultat' => $_GET['affectation'] ?? null,
            'litsUrgence' => $actif ? Lit::listerUrgencesDisponibles($etablissementId) : [],
            'litsParService' => $litsParService,
            'medecins' => Utilisateur::listerParEtablissementEtRoles($etablissementId, ['medecin', 'chirurgien', 'urgentiste']),
        ]);
    }

    public function trierForm(int $id): void
    {
        $this->requirePermission('urgences', 'trier');

        $passage = $this->trouverPassageAutorise($id);

        if ($passage === null) {
            return;
        }

        if ($passage['statut'] !== 'en_attente_triage') {
            $this->redirect("/urgences/{$id}");
        }

        $this->vueTriage($passage, [], []);
    }

    public function trier(int $id): void
    {
        $this->requirePermission('urgences', 'trier');
        $this->verifierCsrf();

        $passage = $this->trouverPassageAutorise($id);

        if ($passage === null) {
            return;
        }

        try {
            $erreurs = UrgenceService::trier($id, $_POST, (int) $_SESSION['utilisateur_id'], (int) $passage['etablissement_id']);
        } catch (TransitionInvalideException $exception) {
            AuditService::enregistrer('urgences', 'transition_refusee', $exception->getMessage());
            $this->redirect("/urgences/{$id}");
        }

        if ($erreurs !== []) {
            $this->vueTriage($passage, $_POST, $erreurs);

            return;
        }

        AuditService::enregistrer('urgences', 'triage', "Passage #{$id} trie au niveau {$_POST['niveau_triage']}");
        $this->redirect("/urgences/{$id}");
    }

    public function prendreEnCharge(int $id): void
    {
        $this->requirePermission('urgences', 'prendre_en_charge');
        $this->verifierCsrf();

        $passage = $this->trouverPassageAutorise($id);

        if ($passage === null) {
            return;
        }

        try {
            UrgenceService::prendreEnCharge($id, (int) $_SESSION['utilisateur_id']);
        } catch (TransitionInvalideException $exception) {
            AuditService::enregistrer('urgences', 'transition_refusee', $exception->getMessage());
            $this->redirect("/urgences/{$id}");
        }

        AuditService::enregistrer('urgences', 'prise_en_charge', "Passage #{$id} pris en charge");
        $this->redirect("/urgences/{$id}");
    }

    /**
     * Le medecin urgentiste demande le transfert du patient en hospitalisation. Cela notifie l'infirmier
     * urgentiste en chef, seul habilite a realiser le transfert (choix du lit disponible).
     */
    public function demanderHospitalisation(int $id): void
    {
        $this->requirePermission('urgences', 'demander_hospitalisation');
        $this->verifierCsrf();

        $passage = $this->trouverPassageAutorise($id);

        if ($passage === null) {
            return;
        }

        if ($passage['statut'] !== 'en_cours') {
            $this->redirect("/urgences/{$id}");
        }

        PassageUrgence::demanderHospitalisation($id);

        $nomPatient = trim(($passage['patient_prenom'] ?? '') . ' ' . ($passage['patient_nom'] ?? ''));
        $medecin = trim(($passage['medecin_prenom'] ?? '') . ' ' . ($passage['medecin_nom'] ?? ''));
        foreach (Utilisateur::listerParEtablissementEtRoles((int) $passage['etablissement_id'], ['infirmier_urgentiste']) as $infirmier) {
            \App\Models\Notification::creer(
                (int) $infirmier['id'],
                'Transfert en hospitalisation demande',
                'Le medecin ' . ($medecin !== '' ? 'Dr ' . $medecin : 'urgentiste') . ' demande le transfert de ' . $nomPatient
                    . ' en hospitalisation. Choisissez un lit disponible pour realiser le transfert.',
                'urgence'
            );
        }
        AuditService::enregistrer('urgences', 'demande_hospitalisation', "Passage #{$id} : transfert en hospitalisation demande");
        $this->redirect("/urgences/{$id}?demande=hospitalisation");
    }

    /** Bon de sortie des urgences au format PDF (telechargeable / imprimable) pour signature du patient. */
    public function bonSortie(int $id): void
    {
        $passage = $this->trouverPassageAutorise($id);

        if ($passage === null) {
            return;
        }

        if ($passage['statut'] !== 'sorti') {
            $this->redirect("/urgences/{$id}");
        }

        $etablissement = \App\Models\Etablissement::find((int) $passage['etablissement_id']);
        $pdf = \App\Services\BonSortieUrgencePdfService::construirePdf($passage, $etablissement['nom'] ?? 'CHU Novacare');
        AuditService::enregistrer('urgences', 'bon_sortie_pdf', "Bon de sortie urgences #{$id} genere (PDF)");

        $inline = ($_GET['inline'] ?? '') === '1';
        header('Content-Type: application/pdf');
        header('Content-Disposition: ' . ($inline ? 'inline' : 'attachment') . '; filename="bon-de-sortie-urgence-' . $id . '.pdf"');
        header('Content-Length: ' . strlen($pdf));
        echo $pdf;
    }

    public function attribuerLit(int $id): void
    {
        $this->requirePermission('urgences', 'trier');
        $this->verifierCsrf();

        $passage = $this->trouverPassageAutorise($id);

        if ($passage === null) {
            return;
        }

        $erreurs = UrgenceService::attribuerLit($id, (int) ($_POST['lit_id'] ?? 0), (int) $passage['etablissement_id']);

        if ($erreurs === []) {
            AuditService::enregistrer('urgences', 'attribution_lit', "Passage #{$id} : lit #{$_POST['lit_id']} attribue");
        }

        $this->redirect("/urgences/{$id}");
    }

    /**
     * L'infirmier urgentiste affecte la patiente a un medecin : cela declenche l'alerte (sonore) sur
     * le dashboard du medecin, qui ne s'arrete qu'a la prise en charge. Refuse si le medecin est deja
     * avec une patiente en cours (une seule a la fois).
     */
    public function affecter(int $id): void
    {
        $this->requirePermission('urgences', 'trier');
        $this->verifierCsrf();

        $passage = $this->trouverPassageAutorise($id);
        if ($passage === null) {
            return;
        }

        $medecinId = (int) ($_POST['medecin_id'] ?? 0);
        $erreurs = UrgenceService::affecter($id, $medecinId, (int) $passage['etablissement_id']);

        if ($erreurs !== []) {
            $this->redirect("/urgences/{$id}?affectation=echec");

            return;
        }

        $nomPatient = trim(($passage['patient_prenom'] ?? '') . ' ' . ($passage['patient_nom'] ?? ''));
        \App\Models\Notification::creer(
            $medecinId,
            'Patiente affectee en urgence',
            'La patiente ' . $nomPatient . ' vous est affectee aux urgences. Merci de la prendre en charge immediatement.',
            'urgence'
        );
        AuditService::enregistrer('urgences', 'affectation', "Passage #{$id} affecte au medecin #{$medecinId}");
        $this->redirect("/urgences/{$id}?affectation=ok");
    }

    /**
     * Soins d'urgence : l'infirmier urgentiste note les soins et actes prescrits par le medecin et
     * realises pendant le passage aux urgences (dossier de soins de l'urgence).
     */
    public function enregistrerSoins(int $id): void
    {
        $this->requirePermission('urgences', 'soigner');
        $this->verifierCsrf();

        $passage = $this->trouverPassageAutorise($id);

        if ($passage === null) {
            return;
        }

        $texte = trim((string) ($_POST['soins_urgence'] ?? ''));
        \App\Models\PassageUrgence::enregistrerSoins($id, $texte !== '' ? $texte : null);
        AuditService::enregistrer('urgences', 'soins', "Passage #{$id} : soins d'urgence enregistres");
        $this->redirect("/urgences/{$id}");
    }

    public function sortir(int $id): void
    {
        $this->requirePermission('urgences', 'cloturer');
        $this->verifierCsrf();

        $passage = $this->trouverPassageAutorise($id);

        if ($passage === null) {
            return;
        }

        try {
            UrgenceService::sortir($id);
        } catch (TransitionInvalideException $exception) {
            AuditService::enregistrer('urgences', 'transition_refusee', $exception->getMessage());
            $this->redirect("/urgences/{$id}");
        }

        // La sortie est prononcee par le medecin : l'infirmier urgentiste en chef est notifie pour
        // imprimer le bon de sortie et le faire signer au patient.
        $nomPatient = trim(($passage['patient_prenom'] ?? '') . ' ' . ($passage['patient_nom'] ?? ''));
        foreach (Utilisateur::listerParEtablissementEtRoles((int) $passage['etablissement_id'], ['infirmier_urgentiste']) as $infirmier) {
            \App\Models\Notification::creer(
                (int) $infirmier['id'],
                'Sortie prononcee - bon de sortie a imprimer',
                'La sortie de ' . $nomPatient . ' a ete prononcee. Imprimez le bon de sortie et faites-le signer au patient.',
                'urgence'
            );
        }
        AuditService::enregistrer('urgences', 'sortie', "Sortie du passage aux urgences #{$id}");
        $this->redirect("/urgences/{$id}");
    }

    /**
     * Transfert vers hospitalisation : admission reelle (3.9-B) puis cloture du passage.
     */
    public function hospitaliser(int $id): void
    {
        $this->requirePermission('urgences', 'hospitaliser');
        $this->verifierCsrf();

        $passage = $this->trouverPassageAutorise($id);

        if ($passage === null) {
            return;
        }

        if ($passage['statut'] !== 'en_cours') {
            $this->redirect("/urgences/{$id}");
        }

        $patientId = (int) $passage['patient_id'];
        $etablissementId = (int) $passage['etablissement_id'];
        $donnees = $_POST + ['motif' => 'Admission depuis les urgences : ' . $passage['motif']];
        $erreurs = HospitalisationService::validerAdmission($donnees, $patientId, $etablissementId);

        if ($erreurs !== []) {
            AuditService::enregistrer('urgences', 'hospitalisation_refusee', "Passage #{$id} : " . implode(' ', $erreurs));
            $this->redirect("/urgences/{$id}");
        }

        $medecinId = (int) ($passage['medecin_id'] ?? 0) > 0 ? (int) $passage['medecin_id'] : (int) $_SESSION['utilisateur_id'];
        $hospitalisationId = HospitalisationService::admettre($patientId, $etablissementId, $medecinId, $donnees);

        try {
            UrgenceService::marquerHospitalise($id, $hospitalisationId);
        } catch (TransitionInvalideException $exception) {
            AuditService::enregistrer('urgences', 'transition_refusee', $exception->getMessage());
            $this->redirect("/hospitalisations/{$hospitalisationId}");
        }

        AuditService::enregistrer('urgences', 'hospitalisation', "Passage #{$id} hospitalise (hospitalisation #{$hospitalisationId})");
        $this->redirect("/hospitalisations/{$hospitalisationId}");
    }

    private function vueTriage(array $passage, array $donnees, array $erreurs): void
    {
        $this->view('urgences/trier', [
            'titre' => 'Triage - ' . $passage['patient_prenom'] . ' ' . $passage['patient_nom'],
            'passage' => $passage,
            'niveaux' => UrgenceService::NIVEAUX_TRIAGE,
            'litsUrgence' => Lit::listerUrgencesDisponibles((int) $passage['etablissement_id']),
            'donnees' => $donnees,
            'erreurs' => $erreurs,
        ]);
    }

    private function trouverPassageAutorise(int $id): ?array
    {
        $this->requirePermission('urgences', 'view');

        try {
            $passage = UrgenceService::trouver($id);
        } catch (InvalidArgumentException) {
            http_response_code(404);
            $this->view('errors/404');

            return null;
        }

        $this->requireMemeEtablissement((int) $passage['etablissement_id']);

        return $passage;
    }

    private function trouverPatientAutorise(int $patientId): ?array
    {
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
