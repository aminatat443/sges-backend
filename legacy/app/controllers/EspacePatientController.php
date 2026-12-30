<?php

declare(strict_types=1);

namespace App\Controllers;

use App\Models\Consultation;
use App\Models\Etablissement;
use App\Models\Examen;
use App\Models\Notification;
use App\Models\NotificationPatient;
use App\Models\Patient;
use App\Models\PlanningOperatoire;
use App\Models\RendezVous;
use App\Models\TicketAdmission;
use App\Models\Utilisateur;
use App\Services\AllergieService;
use App\Services\AuditService;
use App\Services\CardService;
use App\Services\ErrorHandler;
use App\Services\PaiementService;
use App\Services\PortailMailService;
use App\Services\PortailRappelService;
use App\Services\PortailRdvService;
use App\Services\QuotaConsultationService;
use App\Services\RecuTicketPdfService;
use App\Services\ResultatExamenPdfService;
use RuntimeException;

/**
 * Espace personnel du patient (portail public CHU Novacare, 18/07/2026). Realm patient : accessible aux
 * seuls comptes patients (session patient_id), jamais au personnel. Le patient y consulte son
 * profil, ses rendez-vous, consultations, examens/resultats et operations. La prise de RDV en ligne
 * et l'achat de ticket avec paiement arrivent en phase suivante.
 */
final class EspacePatientController extends Controller
{
    public function index(): void
    {
        $patient = $this->patientCourant();
        $id = (int) $patient['id'];

        // Generation paresseuse des rappels (RDV / consultations / examens a venir) a l'ouverture de
        // l'espace : le patient voit ses rappels sans dependre d'une tache planifiee. Dedoublonne, donc
        // sans effet si les rappels existent deja. On protege l'affichage d'une eventuelle erreur d'envoi.
        try {
            PortailRappelService::genererPourPatient($id);
        } catch (\Throwable $e) {
            AuditService::enregistrer('portail', 'rappel_erreur', 'Echec generation rappels patient #' . $id . ' : ' . $e->getMessage());
        }

        $rendezVous = RendezVous::listerPourPatient($id);

        $this->rendre('accueil', $patient, [
            'rendezVous' => $rendezVous,
            'consultations' => Consultation::listerPourPatient($id),
            'examens' => Examen::listerPourPatient($id),
            'operations' => PlanningOperatoire::listerPourPatient($id),
            'ticketsParRdv' => $this->ticketsParRdv($id),
            'evenementsAujourdhui' => $this->evenementsAujourdhui($id, $rendezVous),
            'montrerVisite' => empty($patient['onboarding_vu']),
        ]);
    }

    /** Marque la visite guidee comme vue/ignoree (appel AJAX a la fin ou au « Ignorer »). */
    public function visiteGuideeVue(): void
    {
        $patient = $this->patientCourant();
        header('Content-Type: application/json; charset=utf-8');
        if (!csrf_verify($_POST['_csrf'] ?? null)) {
            http_response_code(403);
            echo json_encode(['ok' => false]);

            return;
        }
        Patient::marquerOnboardingVu((int) $patient['id']);
        echo json_encode(['ok' => true]);
    }

    /**
     * Rendez-vous et consultations (admissions) du patient prevus AUJOURD'HUI, tries par heure —
     * mis en avant en haut du dashboard.
     *
     * @param array<int, array<string, mixed>> $rendezVous liste deja chargee (evite une requete)
     * @return array<int, array{type:string, heure:string, titre:string, detail:string, lien:string}>
     */
    private function evenementsAujourdhui(int $patientId, array $rendezVous): array
    {
        $aujourdhui = date('Y-m-d');
        $evenements = [];

        foreach ($rendezVous as $r) {
            if (substr((string) $r['date_rdv'], 0, 10) !== $aujourdhui
                || !in_array($r['statut'], ['en_attente', 'confirme', 'reporte', 'arrive', 'en_consultation'], true)) {
                continue;
            }
            $evenements[] = [
                'type' => 'rdv',
                'heure' => substr((string) $r['heure_rdv'], 0, 5),
                'titre' => 'Rendez-vous',
                'detail' => trim((string) ($r['professionnel_nom'] ?? '')),
                'lien' => '/espace/rendez-vous',
            ];
        }

        foreach (TicketAdmission::listerPourPatient($patientId) as $t) {
            if (($t['statut'] ?? '') !== 'paye' || !empty($t['rendez_vous_id'])
                || substr((string) ($t['date_admission'] ?? ''), 0, 10) !== $aujourdhui) {
                continue;
            }
            $evenements[] = [
                'type' => 'consultation',
                'heure' => '08:00',
                'titre' => 'Consultation',
                'detail' => (string) ($t['service_libelle'] ?? 'Consultation'),
                'lien' => '/espace/tickets/' . (int) $t['id'] . '/recu',
            ];
        }

        usort($evenements, static fn (array $a, array $b): int => strcmp($a['heure'], $b['heure']));

        return $evenements;
    }

    /**
     * Tickets payes indexes par rendez-vous (pour afficher "voir / telecharger le ticket" dans le
     * tableau des rendez-vous).
     *
     * @return array<int, array<string, mixed>>
     */
    private function ticketsParRdv(int $patientId): array
    {
        $map = [];
        foreach (TicketAdmission::listerPourPatient($patientId) as $ticket) {
            if (!empty($ticket['rendez_vous_id']) && $ticket['statut'] === 'paye') {
                $map[(int) $ticket['rendez_vous_id']] = $ticket;
            }
        }

        return $map;
    }

    public function profil(): void
    {
        $patient = $this->patientCourant();
        $id = (int) $patient['id'];
        $this->rendre('profil', $patient, array_merge($this->donneesOngletProfil($id), [
            'majOk' => ($_GET['maj'] ?? '') === 'ok',
            'erreurs' => [],
        ]));
    }

    /** Le patient met a jour son telephone et sa date de naissance. */
    public function profilMaj(): void
    {
        $patient = $this->patientCourant();
        if (!csrf_verify($_POST['_csrf'] ?? null)) {
            http_response_code(403);
            $this->view('errors/403');

            return;
        }

        $telephone = trim((string) ($_POST['telephone'] ?? ''));
        $dateNaissance = (string) ($_POST['date_naissance'] ?? '');
        $groupeSanguin = (string) ($_POST['groupe_sanguin'] ?? 'inconnu');
        $groupesValides = ['A+', 'A-', 'B+', 'B-', 'AB+', 'AB-', 'O+', 'O-', 'inconnu'];

        $erreurs = [];
        if (preg_match('/^\d{4}-\d{2}-\d{2}$/', $dateNaissance) !== 1 || $dateNaissance > date('Y-m-d')) {
            $erreurs['date_naissance'] = 'Date de naissance invalide.';
        }
        if (!in_array($groupeSanguin, $groupesValides, true)) {
            $groupeSanguin = 'inconnu';
        }

        if ($erreurs !== []) {
            $id = (int) $patient['id'];
            $this->rendre('profil', $patient, array_merge($this->donneesOngletProfil($id), [
                'majOk' => false,
                'erreurs' => $erreurs,
                'donnees' => $_POST,
            ]));

            return;
        }

        Patient::majContactPortail((int) $patient['id'], $telephone !== '' ? $telephone : null, $dateNaissance, $groupeSanguin);
        AuditService::enregistrer('portail', 'profil_maj', "Patient #{$patient['id']} a mis a jour son telephone / sa date de naissance / son groupe sanguin");
        $this->redirect('/espace/profil?maj=ok');
    }

    /** Centre de notifications du patient (rappels de RDV, consultations, examens). */
    public function notifications(): void
    {
        $patient = $this->patientCourant();
        $id = (int) $patient['id'];

        try {
            PortailRappelService::genererPourPatient($id);
        } catch (\Throwable $e) {
            AuditService::enregistrer('portail', 'rappel_erreur', 'Echec generation rappels patient #' . $id . ' : ' . $e->getMessage());
        }

        $this->view('espace/notifications', [
            'titre' => 'Mes notifications - CHU Novacare',
            'patient' => $patient,
            'onglet' => 'notifications',
            'notifications' => NotificationPatient::listerPourPatient($id),
            'notifNonLues' => NotificationPatient::compteurNonLues($id),
        ], 'layouts/patient');
    }

    /** Marque toutes les notifications du patient comme lues. */
    public function notificationsToutLire(): void
    {
        $patient = $this->patientCourant();
        if (!csrf_verify($_POST['_csrf'] ?? null)) {
            http_response_code(403);
            $this->view('errors/403');

            return;
        }

        NotificationPatient::marquerToutesLues((int) $patient['id']);
        $this->redirect('/espace/notifications');
    }

    /** Marque une notification comme lue puis redirige vers son lien (ou le centre de notifications). */
    public function notificationLire(int $id): void
    {
        $patient = $this->patientCourant();
        if (!csrf_verify($_POST['_csrf'] ?? null)) {
            http_response_code(403);
            $this->view('errors/403');

            return;
        }

        NotificationPatient::marquerLue($id, (int) $patient['id']);

        $lien = (string) ($_POST['lien'] ?? '/espace/notifications');
        // Securite : n'autoriser que les redirections internes a l'espace patient.
        if ($lien === '' || $lien[0] !== '/' || str_starts_with($lien, '//')) {
            $lien = '/espace/notifications';
        }
        $this->redirect($lien);
    }

    public function rendezVous(): void
    {
        $patient = $this->patientCourant();
        $id = (int) $patient['id'];
        $this->rendre('rendez-vous', $patient, [
            'rendezVous' => RendezVous::listerPourPatient($id),
            'ticketsParRdv' => $this->ticketsParRdv($id),
        ]);
    }

    public function consultations(): void
    {
        $patient = $this->patientCourant();
        $id = (int) $patient['id'];
        // Un ticket d'admission (medecine generale / sage-femme) est une consultation "a venir" : on
        // l'affiche dans cet onglet en plus des consultations reelles.
        $ticketsConsultation = array_values(array_filter(
            TicketAdmission::listerPourPatient($id),
            static fn (array $t): bool => empty($t['rendez_vous_id']) && !empty($t['date_admission']) && $t['statut'] === 'paye'
        ));
        $this->rendre('consultations', $patient, [
            'consultations' => Consultation::listerPourPatient($id),
            'ticketsConsultation' => $ticketsConsultation,
        ]);
    }

    public function examens(): void
    {
        $patient = $this->patientCourant();
        $this->rendre('examens', $patient, ['examens' => Examen::listerPourPatient((int) $patient['id'])]);
    }

    public function operations(): void
    {
        $patient = $this->patientCourant();
        $this->rendre('operations', $patient, ['operations' => PlanningOperatoire::listerPourPatient((int) $patient['id'])]);
    }

    /** Report d'un rendez-vous : choix d'un nouveau jour/créneau (même praticien). */
    public function reporterForm(int $id): void
    {
        $patient = $this->patientCourant();
        $rdv = $this->rdvDuPatient($id, (int) $patient['id']);
        if ($rdv === null || in_array($rdv['statut'], ['annule', 'termine'], true)) {
            $this->redirect('/espace/rendez-vous');
        }

        $this->vueReporter($patient, $rdv, []);
    }

    public function reporter(int $id): void
    {
        $patient = $this->patientCourant();
        if (!csrf_verify($_POST['_csrf'] ?? null)) {
            http_response_code(403);
            $this->view('errors/403');

            return;
        }
        $rdv = $this->rdvDuPatient($id, (int) $patient['id']);
        if ($rdv === null || in_array($rdv['statut'], ['annule', 'termine'], true)) {
            $this->redirect('/espace/rendez-vous');
        }

        $date = (string) ($_POST['date_rdv'] ?? '');
        $heure = (string) ($_POST['heure_rdv'] ?? '');
        $ressourceId = (int) $rdv['professionnel_ressource_id'];

        $erreurs = [];
        if (!in_array($heure, PortailRdvService::creneauxLibres($ressourceId, $date), true)) {
            $erreurs['heure_rdv'] = 'Ce créneau n\'est plus disponible. Choisissez-en un autre.';
        }
        if ($erreurs !== []) {
            $this->vueReporter($patient, $rdv, $erreurs);

            return;
        }

        RendezVous::reporter($id, $date, $heure);
        RendezVous::updateStatut($id, 'reporte');
        AuditService::enregistrer('portail', 'rdv_reporte', "RDV #{$id} reporté au {$date} {$heure} par le patient #{$patient['id']}");
        $this->notifierSecretariat($patient, ['date_rdv' => $date, 'heure_rdv' => $heure], $id);

        $this->redirect('/espace/rendez-vous?reporte=ok');
    }

    /**
     * @param array<string, mixed> $patient
     * @param array<string, mixed> $rdv
     * @param array<string, string> $erreurs
     */
    private function vueReporter(array $patient, array $rdv, array $erreurs): void
    {
        $this->view('espace/rdv-reporter', [
            'titre' => 'Reporter un rendez-vous - CHU Novacare',
            'patient' => $patient,
            'onglet' => 'rendez-vous',
            'rdv' => $rdv,
            'erreurs' => $erreurs,
        ], 'layouts/patient');
    }

    /** Telechargement du compte rendu d'un examen dont le resultat est disponible (patient proprietaire). */
    public function resultatExamen(int $id): void
    {
        $patient = $this->patientCourant();
        $examen = Examen::find($id);

        if ($examen === null || (int) $examen['patient_id'] !== (int) $patient['id'] || $examen['statut'] !== 'resultat_disponible') {
            $this->redirect('/espace/examens');
        }

        $etablissement = Etablissement::find((int) $examen['etablissement_id']);
        $pdf = ResultatExamenPdfService::construirePdf($examen, $etablissement['nom'] ?? 'CHU Novacare');
        AuditService::enregistrer('portail', 'resultat_examen_pdf', "Compte rendu examen #{$id} telecharge par le patient #{$patient['id']}");

        $inline = ($_GET['inline'] ?? '') === '1';
        header('Content-Type: application/pdf');
        header('Content-Disposition: ' . ($inline ? 'inline' : 'attachment') . '; filename="resultat-examen-' . $id . '.pdf"');
        header('Content-Length: ' . strlen($pdf));
        echo $pdf;
    }

    /** Formulaire de prise de rendez-vous en ligne (choix du praticien, de la date et du creneau libre). */
    public function nouveauRdv(): void
    {
        $patient = $this->patientCourant();

        $this->view('espace/rdv-nouveau', [
            'titre' => 'Prendre un rendez-vous - CHU Novacare',
            'patient' => $patient,
            'onglet' => 'rendez-vous',
            'professionnels' => PortailRdvService::professionnelsReservables(),
            'erreurs' => [],
            'donnees' => [],
        ], 'layouts/patient');
    }

    /** Creneaux libres (JSON) d'un praticien pour une date - alimente le formulaire cote client. */
    public function creneauxRdv(): void
    {
        $this->patientCourant();
        header('Content-Type: application/json; charset=utf-8');

        $ressourceId = (int) ($_GET['ressource_id'] ?? 0);
        $date = (string) ($_GET['date'] ?? '');
        echo json_encode(['creneaux' => PortailRdvService::creneauxLibres($ressourceId, $date)]);
    }

    /** Jours ayant un creneau libre (JSON) sur une plage - le calendrier ne rend cliquables que ceux-la. */
    public function joursRdv(): void
    {
        $this->patientCourant();
        header('Content-Type: application/json; charset=utf-8');

        $ressourceId = (int) ($_GET['ressource_id'] ?? 0);
        $debut = (string) ($_GET['debut'] ?? '');
        $fin = (string) ($_GET['fin'] ?? '');
        echo json_encode(['jours' => PortailRdvService::joursDisponibles($ressourceId, $debut, $fin)]);
    }

    public function reserverRdv(): void
    {
        $patient = $this->patientCourant();

        if (!csrf_verify($_POST['_csrf'] ?? null)) {
            http_response_code(403);
            $this->view('errors/403');

            return;
        }

        $erreurs = PortailRdvService::valider($_POST);
        $mode = (string) ($_POST['mode_paiement'] ?? '');
        if (!PaiementService::estMode($mode)) {
            $erreurs['mode_paiement'] = 'Choisissez un moyen de paiement (Wave ou Orange Money).';
        }

        if ($erreurs !== []) {
            $this->view('espace/rdv-nouveau', [
                'titre' => 'Prendre un rendez-vous - CHU Novacare',
                'patient' => $patient,
                'onglet' => 'rendez-vous',
                'professionnels' => PortailRdvService::professionnelsReservables(),
                'erreurs' => $erreurs,
                'donnees' => $_POST,
            ], 'layouts/patient');

            return;
        }

        $rdvId = PortailRdvService::reserver((int) $patient['id'], $_POST);
        AuditService::enregistrer('portail', 'rdv_en_ligne', "RDV #{$rdvId} pris en ligne par le patient #{$patient['id']}");
        $this->notifierSecretariat($patient, $_POST, $rdvId);

        $rdv = RendezVous::find($rdvId);
        if ($rdv !== null) {
            PortailMailService::confirmationRdv($patient, $rdv);
        }

        // Redirection vers le fournisseur de paiement (Wave / Orange Money) puis retour au reçu.
        $this->redirect(PaiementService::demarrer($mode, 'rdv', (string) $rdvId));
    }

    /** Paiement (simule) du ticket de consultation lie a un rendez-vous pris en ligne. */
    public function paiementRdv(int $id): void
    {
        $patient = $this->patientCourant();
        $rdv = $this->rdvDuPatient($id, (int) $patient['id']);

        if ($rdv === null) {
            $this->redirect('/espace/rendez-vous');
        }

        $ressource = PortailRdvService::trouverProfessionnelReservable((int) $rdv['professionnel_ressource_id']);

        $this->view('espace/rdv-paiement', [
            'titre' => 'Paiement du ticket - CHU Novacare',
            'patient' => $patient,
            'onglet' => 'rendez-vous',
            'rdv' => $rdv,
            'tarif' => $ressource !== null ? PortailRdvService::tarif($ressource) : PortailRdvService::TARIF_DEFAUT,
            'dejaPaye' => TicketAdmission::existePourRdv($id),
            'erreurs' => [],
        ], 'layouts/patient');
    }

    public function payerRdv(int $id): void
    {
        $patient = $this->patientCourant();

        if (!csrf_verify($_POST['_csrf'] ?? null)) {
            http_response_code(403);
            $this->view('errors/403');

            return;
        }

        $rdv = $this->rdvDuPatient($id, (int) $patient['id']);
        if ($rdv === null) {
            $this->redirect('/espace/rendez-vous');
        }
        if (TicketAdmission::existePourRdv($id)) {
            $this->redirect('/espace/rendez-vous?paye=deja');
        }

        $ressource = PortailRdvService::trouverProfessionnelReservable((int) $rdv['professionnel_ressource_id']);
        $tarif = $ressource !== null ? PortailRdvService::tarif($ressource) : PortailRdvService::TARIF_DEFAUT;
        $mode = (string) ($_POST['mode_paiement'] ?? '');

        $erreurs = [];
        if (!in_array($mode, ['wave', 'orange_money'], true)) {
            $erreurs['mode_paiement'] = 'Choisissez un moyen de paiement.';
        }

        if ($erreurs !== []) {
            $this->view('espace/rdv-paiement', [
                'titre' => 'Paiement du ticket - CHU Novacare',
                'patient' => $patient,
                'onglet' => 'rendez-vous',
                'rdv' => $rdv,
                'tarif' => $tarif,
                'dejaPaye' => false,
                'erreurs' => $erreurs,
            ], 'layouts/patient');

            return;
        }

        // Paiement sans saisie de numero : redirection vers l'ecran du fournisseur (Wave / Orange Money
        // simule), identique a l'admission directe. Le ticket est cree au retour du fournisseur
        // (providerRdvConfirmer), qui envoie aussi le recu par e-mail et notifie la caisse.
        $this->redirect('/espace/paiement/rdv/' . $id . '?mode=' . $mode);
    }

    /** Écran fournisseur (Wave / Orange Money), simulé : imite l'app de paiement mobile. */
    public function providerRdv(int $id): void
    {
        $patient = $this->patientCourant();
        $rdv = $this->rdvDuPatient($id, (int) $patient['id']);
        if ($rdv === null) {
            $this->redirect('/espace/rendez-vous');
        }
        if (TicketAdmission::existePourRdv($id)) {
            $this->redirect('/espace/rendez-vous?paye=deja');
        }

        $mode = (string) ($_GET['mode'] ?? 'wave');
        if (!PaiementService::estMode($mode)) {
            $mode = 'wave';
        }
        $ressource = PortailRdvService::trouverProfessionnelReservable((int) $rdv['professionnel_ressource_id']);
        $montant = $ressource !== null ? PortailRdvService::tarif($ressource) : PortailRdvService::TARIF_DEFAUT;

        $this->view('espace/paiement-provider', [
            'titre' => PaiementService::libelle($mode) . ' — Paiement',
            'mode' => $mode,
            'montant' => $montant,
            'marchand' => 'CHU Novacare',
            'motif' => 'Ticket de consultation',
            'detail' => trim((string) ($rdv['professionnel_nom'] ?? '')) . ' — ' . date('d/m/Y', strtotime((string) $rdv['date_rdv'])) . ' à ' . substr((string) $rdv['heure_rdv'], 0, 5),
            'actionUrl' => url('/espace/paiement/rdv/' . $id),
            'annulUrl' => url('/espace/rendez-vous?paye=annule'),
        ], null);
    }

    /** Retour du fournisseur (paiement validé) : crée le ticket payé puis redirige vers le reçu. */
    public function providerRdvConfirmer(int $id): void
    {
        $patient = $this->patientCourant();
        if (!csrf_verify($_POST['_csrf'] ?? null)) {
            http_response_code(403);
            $this->view('errors/403');

            return;
        }
        $rdv = $this->rdvDuPatient($id, (int) $patient['id']);
        if ($rdv === null) {
            $this->redirect('/espace/rendez-vous');
        }
        if (TicketAdmission::existePourRdv($id)) {
            $this->redirect('/espace/rendez-vous?paye=deja');
        }

        $mode = (string) ($_POST['mode'] ?? 'wave');
        if (!PaiementService::estMode($mode)) {
            $mode = 'wave';
        }
        $ressource = PortailRdvService::trouverProfessionnelReservable((int) $rdv['professionnel_ressource_id']);
        $montant = $ressource !== null ? PortailRdvService::tarif($ressource) : PortailRdvService::TARIF_DEFAUT;
        $tx = PaiementService::referenceTransaction($mode);

        $ticketId = TicketAdmission::create([
            'etablissement_id' => PortailRdvService::ETABLISSEMENT_PORTAIL,
            'patient_id' => (int) $patient['id'],
            'rendez_vous_id' => $id,
            'consultation_id' => null,
            'date_admission' => null,
            'service_libelle' => 'Consultation',
            'numero_ticket' => TicketAdmission::genererNumero(PortailRdvService::ETABLISSEMENT_PORTAIL),
            'montant' => $montant,
            'mode_paiement' => $mode,
            'numero_transaction' => $tx,
            'statut' => 'paye',
            'encaisse_par' => null,
        ]);
        AuditService::enregistrer('portail', 'paiement_ticket', "Ticket #{$ticketId} paye ({$mode}) pour le RDV #{$id}");
        PortailMailService::recuPaiement($patient, $rdv, $montant, $mode, $tx);
        $this->notifierPaiement($patient, $montant, $mode);

        $this->redirect("/espace/tickets/{$ticketId}/recu?paye=ok");
    }

    /** Notifie le secrétariat/caisse d'un paiement en ligne. */
    private function notifierPaiement(array $patient, float $montant, string $mode): void
    {
        // Le PAIEMENT ne concerne que la caisse (le secretariat, lui, est notifie de la programmation
        // de la consultation / du rendez-vous, pas de l'aspect financier).
        $nom = trim(($patient['prenom'] ?? '') . ' ' . ($patient['nom'] ?? ''));
        foreach (Utilisateur::listerParEtablissementEtRoles(PortailRdvService::ETABLISSEMENT_PORTAIL, ['caissier']) as $agent) {
            Notification::creer(
                (int) $agent['id'],
                'Paiement en ligne reçu',
                'Le patient ' . $nom . ' a payé ' . number_format($montant, 0, ',', ' ') . ' FCFA (' . PaiementService::libelle($mode) . ').',
                'paiement',
                url('/caisse/finances')
            );
        }
    }

    /** Notifie le secretariat qu'une CONSULTATION (admission sans RDV) a ete programmee en ligne. */
    private function notifierSecretariatConsultation(array $patient, string $service, string $jour): void
    {
        $nom = trim(($patient['prenom'] ?? '') . ' ' . ($patient['nom'] ?? ''));
        foreach (Utilisateur::listerParEtablissementEtRoles(PortailRdvService::ETABLISSEMENT_PORTAIL, ['secretaire', 'agent_accueil']) as $agent) {
            Notification::creer(
                (int) $agent['id'],
                'Nouvelle consultation programmée en ligne',
                'Le patient ' . $nom . ' a programmé une consultation (' . $service . ') en ligne pour le '
                    . date('d/m/Y', strtotime($jour)) . '.',
                'rendez_vous',
                url('/consultations')
            );
        }
    }

    // ---------------------------------------------------------------- Ticket d'admission directe

    /** Formulaire du ticket d'admission (medecine generale / sage-femme : sans rendez-vous, au jour). */
    public function admissionForm(string $slug): void
    {
        $patient = $this->patientCourant();
        $service = $this->serviceTicket($slug);
        if ($service === null) {
            $this->redirect('/espace');
        }
        $this->vueAdmission($patient, $service, [], []);
    }

    /** Paiement (simule) du ticket d'admission puis redirection vers le recu a presenter au vigile. */
    public function admissionPayer(string $slug): void
    {
        $patient = $this->patientCourant();
        if (!csrf_verify($_POST['_csrf'] ?? null)) {
            http_response_code(403);
            $this->view('errors/403');

            return;
        }
        $service = $this->serviceTicket($slug);
        if ($service === null) {
            $this->redirect('/espace');
        }

        $jour = (string) ($_POST['date_admission'] ?? '');
        $mode = (string) ($_POST['mode_paiement'] ?? '');

        $erreurs = [];
        if (!in_array($jour, array_column($this->joursOuverts(), 'valeur'), true)) {
            $erreurs['date_admission'] = 'Choisissez un jour d\'ouverture.';
        }
        if (!PaiementService::estMode($mode)) {
            $erreurs['mode_paiement'] = 'Choisissez un moyen de paiement (Wave ou Orange Money).';
        }
        if ($erreurs === [] && QuotaConsultationService::complet(PortailRdvService::ETABLISSEMENT_PORTAIL, $slug, $jour)) {
            $erreurs['date_admission'] = 'Les consultations en ligne pour ce jour sont completes. Choisissez un autre jour ou presentez-vous au guichet.';
        }

        if ($erreurs !== []) {
            $this->vueAdmission($patient, $service, $erreurs, $_POST);

            return;
        }

        // Redirection vers le fournisseur (Wave / Orange Money) puis retour au recu.
        $this->redirect('/espace/paiement/admission/' . rawurlencode($slug) . '?jour=' . $jour . '&mode=' . $mode);
    }

    /** Ecran fournisseur pour un ticket d'admission (Wave / Orange Money). */
    public function providerAdmission(string $slug): void
    {
        $patient = $this->patientCourant();
        $service = $this->serviceTicket($slug);
        if ($service === null) {
            $this->redirect('/espace');
        }
        $jour = (string) ($_GET['jour'] ?? '');
        $mode = (string) ($_GET['mode'] ?? 'wave');
        if (!PaiementService::estMode($mode)) {
            $mode = 'wave';
        }
        if (!in_array($jour, array_column($this->joursOuverts(), 'valeur'), true)) {
            $this->redirect('/espace/admission/' . $slug);
        }

        $this->view('espace/paiement-provider', [
            'titre' => PaiementService::libelle($mode) . ' — Paiement',
            'mode' => $mode,
            'montant' => PortailRdvService::TARIF_DEFAUT,
            'marchand' => 'CHU Novacare',
            'motif' => 'Ticket de consultation',
            'detail' => (string) $service['titre'] . ' — ' . date('d/m/Y', strtotime($jour)),
            'actionUrl' => url('/espace/paiement/admission/' . rawurlencode($slug)),
            'annulUrl' => url('/espace/admission/' . rawurlencode($slug)),
            'champs' => ['jour' => $jour],
        ], null);
    }

    /** Retour du fournisseur : cree le ticket d'admission paye puis redirige vers le recu. */
    public function providerAdmissionConfirmer(string $slug): void
    {
        $patient = $this->patientCourant();
        if (!csrf_verify($_POST['_csrf'] ?? null)) {
            http_response_code(403);
            $this->view('errors/403');

            return;
        }
        $service = $this->serviceTicket($slug);
        if ($service === null) {
            $this->redirect('/espace');
        }
        $jour = (string) ($_POST['jour'] ?? '');
        $mode = (string) ($_POST['mode'] ?? 'wave');
        if (!PaiementService::estMode($mode)) {
            $mode = 'wave';
        }
        if (!in_array($jour, array_column($this->joursOuverts(), 'valeur'), true)) {
            $this->redirect('/espace/admission/' . $slug);
        }

        // Controle du quota EN LIGNE : si le service est complet pour ce jour, on ne cree pas le ticket.
        if (QuotaConsultationService::complet(PortailRdvService::ETABLISSEMENT_PORTAIL, $slug, $jour)) {
            $this->redirect('/espace/admission/' . $slug . '?complet=' . rawurlencode($jour));
        }

        $tarif = PortailRdvService::TARIF_DEFAUT;
        $tx = PaiementService::referenceTransaction($mode);
        $ticketId = TicketAdmission::create([
            'etablissement_id' => PortailRdvService::ETABLISSEMENT_PORTAIL,
            'patient_id' => (int) $patient['id'],
            'rendez_vous_id' => null,
            'consultation_id' => null,
            'date_admission' => $jour,
            'service_libelle' => $service['titre'],
            'numero_ticket' => TicketAdmission::genererNumero(PortailRdvService::ETABLISSEMENT_PORTAIL),
            'montant' => $tarif,
            'mode_paiement' => $mode,
            'numero_transaction' => $tx,
            'statut' => 'paye',
            'canal' => 'en_ligne',
            'encaisse_par' => null,
        ]);
        AuditService::enregistrer('portail', 'ticket_admission', "Ticket d'admission #{$ticketId} ({$service['titre']}) paye pour le {$jour}");
        PortailMailService::recuAdmission($patient, (string) $service['titre'], $jour, $tarif, $mode, $tx);
        $this->notifierPaiement($patient, $tarif, $mode);
        $this->notifierSecretariatConsultation($patient, (string) $service['titre'], $jour);

        $this->redirect("/espace/tickets/{$ticketId}/recu?paye=ok");
    }

    /** Recu du ticket a presenter au vigile pour acceder directement au medecin. */
    public function recu(int $id): void
    {
        $patient = $this->patientCourant();
        $ticket = TicketAdmission::trouverPourPatient($id, (int) $patient['id']);
        if ($ticket === null) {
            $this->redirect('/espace');
        }

        $this->view('espace/recu', [
            'titre' => 'Reçu de ticket - CHU Novacare',
            'patient' => $patient,
            'onglet' => 'rendez-vous',
            'ticket' => $ticket,
            'urlVerification' => $this->urlVerification($ticket),
        ], 'layouts/patient');
    }

    /**
     * URL publique absolue de verification du recu (encodee dans le QR code).
     * Vide si le ticket n'a pas de code de verification.
     *
     * @param array<string, mixed> $ticket
     */
    private function urlVerification(array $ticket): string
    {
        $code = (string) ($ticket['code_verification'] ?? '');
        if ($code === '') {
            return '';
        }
        $secure = (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off')
            || (int) ($_SERVER['SERVER_PORT'] ?? 80) === 443;
        $host = (string) ($_SERVER['HTTP_HOST'] ?? 'localhost');

        return ($secure ? 'https' : 'http') . '://' . $host
            . url('/ticket/verifier?t=' . rawurlencode((string) $ticket['numero_ticket']) . '&c=' . rawurlencode($code));
    }

    /** Telechargement du recu du ticket au format PDF. */
    public function recuPdf(int $id): void
    {
        $patient = $this->patientCourant();
        $ticket = TicketAdmission::trouverPourPatient($id, (int) $patient['id']);
        if ($ticket === null) {
            $this->redirect('/espace');
        }

        $etablissement = Etablissement::find((int) $ticket['etablissement_id']);
        $pdf = RecuTicketPdfService::construirePdf($ticket, $etablissement['nom'] ?? 'CHU Novacare', $this->urlVerification($ticket));
        AuditService::enregistrer('portail', 'recu_pdf', "Recu ticket #{$id} telecharge (PDF)");
        header('Content-Type: application/pdf');
        header('Content-Disposition: attachment; filename="recu-ticket-' . $id . '.pdf"');
        header('Content-Length: ' . strlen($pdf));
        echo $pdf;
    }

    /** @return array<string, mixed>|null le service de type "ticket" correspondant au slug */
    private function serviceTicket(string $slug): ?array
    {
        foreach (AccueilController::services() as $s) {
            if ($s['slug'] === $slug && ($s['type'] ?? '') === 'ticket') {
                return $s;
            }
        }

        return null;
    }

    /**
     * Jours d'ouverture selectionnables (Lundi a Vendredi, 10 prochains). Le week-end (etablissement
     * ferme) n'est pas propose : seuls les jours ouvres sont cliquables.
     *
     * @return array<int, array{valeur:string, libelle:string}>
     */
    private function joursOuverts(): array
    {
        $moisFr = [1 => 'Janvier', 'Février', 'Mars', 'Avril', 'Mai', 'Juin', 'Juillet', 'Août', 'Septembre', 'Octobre', 'Novembre', 'Décembre'];
        $jours = [];
        $base = strtotime('today');
        for ($i = 0; count($jours) < 10 && $i < 21; $i++) {
            $t = strtotime("+{$i} days", $base);
            $dow = (int) date('N', $t);
            if ($dow >= 1 && $dow <= 5) {
                // Affichage « 22 Juillet 2026 » (jour + mois en toutes lettres + annee).
                $jours[] = ['valeur' => date('Y-m-d', $t), 'libelle' => (int) date('j', $t) . ' ' . $moisFr[(int) date('n', $t)] . ' ' . date('Y', $t)];
            }
        }

        return $jours;
    }

    /**
     * @param array<string, mixed> $patient
     * @param array<string, mixed> $service
     * @param array<string, string> $erreurs
     * @param array<string, mixed> $donnees
     */
    private function vueAdmission(array $patient, array $service, array $erreurs, array $donnees): void
    {
        $jours = $this->joursOuverts();
        $quota = QuotaConsultationService::pour(PortailRdvService::ETABLISSEMENT_PORTAIL, (string) $service['slug']);

        $this->view('espace/admission', [
            'titre' => 'Ticket d\'admission - CHU Novacare',
            'patient' => $patient,
            'onglet' => 'rendez-vous',
            'service' => $service,
            'jours' => $jours,
            'tarif' => PortailRdvService::TARIF_DEFAUT,
            'erreurs' => $erreurs,
            'donnees' => $donnees,
            'quota' => $quota,
            'placesParJour' => QuotaConsultationService::placesParJour(
                PortailRdvService::ETABLISSEMENT_PORTAIL,
                (string) $service['slug'],
                array_column($jours, 'valeur')
            ),
            'jourComplet' => (string) ($_GET['complet'] ?? ''),
        ], 'layouts/patient');
    }

    /**
     * Notifie le secretariat de l'etablissement d'un nouveau rendez-vous pris en ligne. La notification
     * declenche un signal sonore sur le dashboard du personnel (polling du compteur de notifications).
     *
     * @param array<string, mixed> $patient
     * @param array<string, mixed> $donnees
     */
    private function notifierSecretariat(array $patient, array $donnees, ?int $rdvId = null): void
    {
        $nom = trim(($patient['prenom'] ?? '') . ' ' . ($patient['nom'] ?? ''));
        $date = date('d/m/Y', strtotime((string) $donnees['date_rdv']));
        $heure = !empty($donnees['heure_rdv']) ? substr((string) $donnees['heure_rdv'], 0, 5) : '';
        $quand = $heure !== '' ? $date . ' à ' . $heure : $date;
        // Le clic mene directement au rendez-vous concerne.
        $lien = $rdvId !== null ? url('/rendez-vous/' . $rdvId) : url('/rendez-vous');

        foreach (Utilisateur::listerParEtablissementEtRoles(PortailRdvService::ETABLISSEMENT_PORTAIL, ['secretaire', 'agent_accueil']) as $secretaire) {
            Notification::creer(
                (int) $secretaire['id'],
                'Nouveau RV programmé en ligne',
                'Le patient ' . $nom . ' a programmé un rendez-vous en ligne le ' . $quand . '.',
                'rendez_vous',
                $lien
            );
        }
    }

    /**
     * Rendez-vous appartenant au patient courant, ou null.
     *
     * @return array<string, mixed>|null
     */
    private function rdvDuPatient(int $id, int $patientId): ?array
    {
        $rdv = RendezVous::find($id);

        if ($rdv === null || (int) $rdv['patient_id'] !== $patientId) {
            return null;
        }

        return $rdv;
    }

    /**
     * @return array<string, mixed>
     */
    private function patientCourant(): array
    {
        if (empty($_SESSION['patient_id'])) {
            $this->redirect('/connexion');
        }

        $patient = Patient::find((int) $_SESSION['patient_id']);

        // Compte supprime/desactive entre-temps : on ferme la session (deconnexion).
        if ($patient === null || (int) ($patient['compte_actif'] ?? 1) !== 1) {
            $_SESSION = [];
            session_destroy();
            $this->redirect('/connexion');
        }

        return $patient;
    }

    /**
     * @return array<string, mixed>
     */
    private function donneesOngletProfil(int $patientId): array
    {
        $cartePrincipale = CardService::trouverPrincipale($patientId);

        try {
            $allergies = AllergieService::listerPourPatient($patientId);
            $erreurDonneesMedicales = false;
        } catch (RuntimeException $exception) {
            ErrorHandler::logHandledException($exception);
            $allergies = [];
            $erreurDonneesMedicales = true;
        }

        return [
            'cartePrincipale' => $cartePrincipale,
            'allergies' => $allergies,
            'erreurDonneesMedicales' => $erreurDonneesMedicales,
        ];
    }

    /**
     * @param array<string, mixed> $patient
     * @param array<string, mixed> $donnees
     */
    private function rendre(string $onglet, array $patient, array $donnees): void
    {
        $this->view('espace/index', array_merge($donnees, [
            'titre' => 'Mon espace - CHU Novacare',
            'patient' => $patient,
            'onglet' => $onglet,
            'notifNonLues' => NotificationPatient::compteurNonLues((int) $patient['id']),
        ]), 'layouts/patient');
    }
}
