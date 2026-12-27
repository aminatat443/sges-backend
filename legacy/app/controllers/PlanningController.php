<?php

declare(strict_types=1);

namespace App\Controllers;

use App\Models\Consultation;
use App\Models\DisponibiliteRessource;
use App\Models\Examen;
use App\Models\MatriceRbac;
use App\Models\Notification;
use App\Models\Patient;
use App\Models\RendezVous;
use App\Models\RessourcePlanifiable;
use App\Models\Utilisateur;
use App\Services\AuditService;
use App\Services\Database;
use App\Services\RendezVousService;
use DateTimeImmutable;

/**
 * Planning hebdomadaire des praticiens (16/07/2026).
 *  - Medecin / chirurgien / sage-femme / urgentiste : cantonnes a leur propre agenda (#4, #29).
 *  - Secretaire / administration : selecteur de praticien + creneaux libres + recherche (#5).
 *
 * Ecran en lecture : la creation/modification de rendez-vous reste geree par RendezVousController.
 */
final class PlanningController extends Controller
{
    private const DUREE_CRENEAU_DEFAUT = 30;

    public function semaine(): void
    {
        $this->requirePermission('rendez_vous', 'view');

        $etablissementId = (int) $_SESSION['etablissement_id'];

        // Semaine de reference : lundi -> dimanche de la semaine contenant la date demandee.
        $reference = $this->dateReference($_GET['semaine'] ?? null);
        $lundi = $reference->modify('monday this week');
        $jours = [];
        for ($i = 0; $i < 7; $i++) {
            $jours[] = $lundi->modify('+' . $i . ' days');
        }

        // Choix de la ressource : praticien cantonne -> la sienne ; sinon selecteur.
        $cantonne = $this->estPraticienCantonne();
        $ressources = $cantonne ? [] : RessourcePlanifiable::listerProfessionnels($etablissementId);

        if ($cantonne) {
            $ressourceId = (int) $this->scopeProfessionnelRessource();
        } else {
            $ressourceId = (int) ($_GET['ressource'] ?? 0);
            if ($ressourceId === 0 && $ressources !== []) {
                $ressourceId = (int) $ressources[0]['id'];
            }
        }

        $ressource = $ressourceId > 0 ? RessourcePlanifiable::find($ressourceId) : null;
        $dureeCreneau = (int) ($ressource['duree_creneau_minutes'] ?? 0) ?: self::DUREE_CRENEAU_DEFAUT;

        // Rendez-vous de la semaine pour la ressource, regroupes par jour.
        $rdvParJour = [];
        if ($ressourceId > 0) {
            $debut = $lundi->format('Y-m-d 00:00:00');
            $fin = $lundi->modify('+7 days')->format('Y-m-d 00:00:00');
            foreach (RendezVous::listerActifsPourRessourceEtPeriode($ressourceId, $debut, $fin) as $rdv) {
                $rdvParJour[$rdv['date_rdv']][] = $rdv;
            }
        }

        // Creneaux libres deduits des disponibilites recurrentes/exceptions moins les rendez-vous.
        $dispos = $ressourceId > 0 ? DisponibiliteRessource::listerPourRessource($ressourceId) : [];
        $creneauxParJour = $this->calculerCreneauxLibres($jours, $dispos, $rdvParJour, $dureeCreneau);

        // Operations du chirurgien sur la semaine (si la ressource est rattachee a un chirurgien).
        $operationsParJour = [];
        $refUserId = (int) ($ressource['reference_id'] ?? 0);
        if ($ressourceId > 0 && ($ressource['professionnel_role'] ?? '') === 'chirurgien' && $refUserId > 0) {
            $debutOp = $lundi->format('Y-m-d 00:00:00');
            $finOp = $lundi->modify('+7 days')->format('Y-m-d 00:00:00');
            foreach (\App\Models\PlanningOperatoire::listerPourPeriode($etablissementId, $debutOp, $finOp) as $op) {
                if ((int) ($op['chirurgien_id'] ?? 0) === $refUserId) {
                    $operationsParJour[substr((string) $op['date_prevue'], 0, 10)][] = $op;
                }
            }
        }

        // Consultations et examens de la semaine se renseignent AUTOMATIQUEMENT dans l'agenda du
        // praticien : consultations dont il est le medecin ; examens routes vers son/ses service(s).
        $consultationsParJour = [];
        $examensParJour = [];
        if ($ressourceId > 0 && $refUserId > 0) {
            $debutSem = $lundi->format('Y-m-d 00:00:00');
            $finSem = $lundi->modify('+7 days')->format('Y-m-d 00:00:00');

            foreach (Consultation::listerPourProfessionnelEtPeriode($refUserId, $debutSem, $finSem) as $c) {
                $consultationsParJour[substr((string) $c['date_consultation'], 0, 10)][] = $c;
            }

            $stmtSvc = Database::getConnection()->prepare('SELECT service_id FROM utilisateur_services WHERE utilisateur_id = :u');
            $stmtSvc->execute(['u' => $refUserId]);
            $serviceIds = array_map('intval', $stmtSvc->fetchAll(\PDO::FETCH_COLUMN));
            foreach (Examen::listerPourServicesEtPeriode($etablissementId, $serviceIds, $debutSem, $finSem) as $ex) {
                $examensParJour[substr((string) $ex['date_planifiee'], 0, 10)][] = $ex;
            }
        }

        $this->view('planning/semaine', [
            'titre' => 'Planning de la semaine',
            'jours' => $jours,
            'lundi' => $lundi,
            'semainePrecedente' => $lundi->modify('-7 days')->format('Y-m-d'),
            'semaineSuivante' => $lundi->modify('+7 days')->format('Y-m-d'),
            'aujourdhui' => (new DateTimeImmutable('today'))->format('Y-m-d'),
            'cantonne' => $cantonne,
            'ressources' => $ressources,
            'ressourceId' => $ressourceId,
            'ressource' => $ressource,
            'rdvParJour' => $rdvParJour,
            'creneauxParJour' => $creneauxParJour,
            'operationsParJour' => $operationsParJour,
            'consultationsParJour' => $consultationsParJour,
            'examensParJour' => $examensParJour,
            // Le secretaire (et roles avec rendez_vous.create) peut "coller" un RDV/consultation sur un creneau libre.
            'peutReserver' => \App\Models\MatriceRbac::estAutorise((int) ($_SESSION['role_id'] ?? 0), 'rendez_vous', 'create'),
        ]);
    }

    /**
     * "Coller" un rendez-vous ou une consultation sur un creneau libre depuis l'agenda : formulaire
     * pre-rempli (professionnel + date + heure du creneau), il ne reste qu'a choisir le patient et le
     * type (rendez-vous ou consultation) et le motif.
     */
    public function reserverForm(): void
    {
        $this->requirePermission('rendez_vous', 'create');

        $ressource = $this->ressourceReservable((int) ($_GET['ressource'] ?? 0));
        if ($ressource === null) {
            return;
        }

        $this->vueReserver($ressource, [
            'date_rdv' => (string) ($_GET['date'] ?? ''),
            'heure_rdv' => (string) ($_GET['heure'] ?? ''),
        ], []);
    }

    public function reserver(): void
    {
        $this->requirePermission('rendez_vous', 'create');
        $this->verifierCsrf();

        $etablissementId = (int) $_SESSION['etablissement_id'];
        $ressource = $this->ressourceReservable((int) ($_POST['ressource_id'] ?? 0));
        if ($ressource === null) {
            return;
        }

        $type = ($_POST['type_reservation'] ?? 'rdv') === 'consultation' ? 'consultation' : 'rdv';
        $patientId = (int) ($_POST['patient_id'] ?? 0);
        $motif = trim((string) ($_POST['motif'] ?? ''));
        $date = (string) ($_POST['date_rdv'] ?? '');
        $heure = (string) ($_POST['heure_rdv'] ?? '');

        $erreurs = [];
        if ($patientId <= 0 || !$this->patientDansEtablissement($patientId, $etablissementId)) {
            $erreurs['patient_id'] = 'Patient obligatoire.';
        }
        if ($motif === '') {
            $erreurs['motif'] = 'Motif / type de consultation obligatoire.';
        }

        if ($type === 'rdv') {
            $donnees = [
                'professionnel_ressource_id' => (string) $ressource['id'],
                'salle_ressource_id' => '',
                'type_rendez_vous' => 'consultation_generale',
                'date_rdv' => $date,
                'heure_rdv' => $heure,
                'duree_minutes' => (string) ((int) ($ressource['duree_creneau_minutes'] ?? 0) ?: self::DUREE_CRENEAU_DEFAUT),
                'motif' => $motif,
            ];
            $erreurs = array_merge(RendezVousService::valider($donnees, $etablissementId), $erreurs);

            if ($erreurs !== []) {
                $this->vueReserver($ressource, ['date_rdv' => $date, 'heure_rdv' => $heure, 'patient_id' => $patientId, 'motif' => $motif, 'type_reservation' => 'rdv'], $erreurs);

                return;
            }

            $rdvId = RendezVousService::creer($patientId, $etablissementId, $donnees);
            AuditService::enregistrer('rendez_vous', 'creation', "Rendez-vous #{$rdvId} pose sur un creneau libre (agenda)");
            $this->redirect('/rendez-vous/' . $rdvId);

            return;
        }

        // Consultation : ouverte au nom du professionnel de la ressource ; caissier et professionnel notifies.
        if ($erreurs !== []) {
            $this->vueReserver($ressource, ['date_rdv' => $date, 'heure_rdv' => $heure, 'patient_id' => $patientId, 'motif' => $motif, 'type_reservation' => 'consultation'], $erreurs);

            return;
        }

        $professionnelId = (int) ($ressource['reference_id'] ?? 0);
        $consultationId = Consultation::creerBrouillon($patientId, $professionnelId, $etablissementId, $motif);

        $patient = Patient::find($patientId);
        $nomPatient = $patient !== null ? trim(($patient['prenom'] ?? '') . ' ' . ($patient['nom'] ?? '')) : 'un patient';
        $resumeCaissier = 'Resume : ' . ($motif !== '' ? $motif : 'consultation') . ' pour ' . $nomPatient . '.'
            . ' Merci d\'encaisser le ticket au guichet (Wave / Orange Money affiche a l\'accueil, ou especes).';
        foreach (Utilisateur::listerParEtablissementEtRoles($etablissementId, ['caissier']) as $caissier) {
            Notification::creer((int) $caissier['id'], 'Ticket de consultation a encaisser', $resumeCaissier, 'ticket');
        }
        if ($professionnelId > 0) {
            $dossierIncomplet = $patient !== null && (int) ($patient['dossier_medical_complet'] ?? 0) === 0;
            Notification::creer(
                $professionnelId,
                $dossierIncomplet ? 'Consultation a ouvrir - dossier medical a creer' : 'Nouvelle consultation a ouvrir',
                'Consultation pour ' . $nomPatient . ' ouverte depuis l\'agenda.'
                    . ($dossierIncomplet ? ' Ce patient n\'a pas encore de dossier medical : merci de le creer/completer lors de la consultation.' : ''),
                'consultation'
            );
        }
        AuditService::enregistrer('consultations', 'creation', "Consultation #{$consultationId} ouverte depuis l'agenda (patient #{$patientId})");
        $this->redirect('/consultations/' . $consultationId);
    }

    private function verifierCsrf(): void
    {
        if (!csrf_verify($_POST['_csrf'] ?? null)) {
            http_response_code(403);
            $this->view('errors/403');
            exit;
        }
    }

    /** Ressource professionnel reservable de l'etablissement, ou null (404 deja rendu). */
    private function ressourceReservable(int $ressourceId): ?array
    {
        $ressource = $ressourceId > 0 ? RessourcePlanifiable::find($ressourceId) : null;
        if (
            $ressource === null
            || $ressource['type'] !== 'professionnel'
            || (int) $ressource['etablissement_id'] !== (int) $_SESSION['etablissement_id']
        ) {
            http_response_code(404);
            $this->view('errors/404');

            return null;
        }

        return $ressource;
    }

    /**
     * @param array<string, mixed> $donnees
     * @param array<string, string> $erreurs
     */
    private function vueReserver(array $ressource, array $donnees, array $erreurs): void
    {
        $etablissementId = (int) $_SESSION['etablissement_id'];
        $stmt = \App\Services\Database::getConnection()->prepare(
            "SELECT id, numero_patient, nom, prenom, date_naissance FROM patients WHERE etablissement_id = :e AND statut = 'actif' AND deleted_at IS NULL ORDER BY nom, prenom LIMIT 500"
        );
        $stmt->execute(['e' => $etablissementId]);
        $patients = $stmt->fetchAll(\PDO::FETCH_ASSOC);

        $stmtS = \App\Services\Database::getConnection()->prepare(
            'SELECT nom FROM services WHERE etablissement_id = :e AND deleted_at IS NULL ORDER BY nom'
        );
        $stmtS->execute(['e' => $etablissementId]);
        $services = array_map(static fn (array $r): string => (string) $r['nom'], $stmtS->fetchAll(\PDO::FETCH_ASSOC));

        $this->view('planning/reserver', [
            'titre' => 'Placer un rendez-vous',
            'ressource' => $ressource,
            'patients' => $patients,
            'services' => $services,
            'donnees' => $donnees,
            'erreurs' => $erreurs,
        ]);
    }

    private function patientDansEtablissement(int $patientId, int $etablissementId): bool
    {
        $stmt = \App\Services\Database::getConnection()->prepare('SELECT 1 FROM patients WHERE id = :p AND etablissement_id = :e AND deleted_at IS NULL');
        $stmt->execute(['p' => $patientId, 'e' => $etablissementId]);

        return $stmt->fetchColumn() !== false;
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
     * Pour chaque jour a venir de la semaine, genere les creneaux libres a partir des fenetres
     * de disponibilite (recurrentes par jour de semaine + exceptions datees), en soustrayant les
     * rendez-vous existants.
     *
     * @param array<int, DateTimeImmutable>            $jours
     * @param array<int, array<string, mixed>>         $dispos
     * @param array<string, array<int, array<string, mixed>>> $rdvParJour
     * @return array<string, array<int, string>> date => liste d'heures libres (H:i)
     */
    private function calculerCreneauxLibres(array $jours, array $dispos, array $rdvParJour, int $dureeCreneau): array
    {
        $aujourdhui = (new DateTimeImmutable('today'))->format('Y-m-d');
        $resultat = [];

        foreach ($jours as $jour) {
            $dateStr = $jour->format('Y-m-d');
            $resultat[$dateStr] = [];

            // Les creneaux passes ne sont pas proposables.
            if ($dateStr < $aujourdhui) {
                continue;
            }

            $jourSemaine = (int) $jour->format('N'); // 1 (lundi) -> 7 (dimanche)
            $occupes = $this->plagesOccupees($rdvParJour[$dateStr] ?? []);

            foreach ($dispos as $dispo) {
                $correspond = ($dispo['type'] === 'recurrente' && (int) $dispo['jour_semaine'] === $jourSemaine)
                    || ($dispo['type'] === 'exception' && $dispo['date'] === $dateStr);
                if (!$correspond) {
                    continue;
                }

                $debut = $this->versMinutes((string) $dispo['heure_debut']);
                $fin = $this->versMinutes((string) $dispo['heure_fin']);
                for ($t = $debut; $t + $dureeCreneau <= $fin; $t += $dureeCreneau) {
                    if (!$this->chevauche($t, $t + $dureeCreneau, $occupes)) {
                        $resultat[$dateStr][] = sprintf('%02d:%02d', intdiv($t, 60), $t % 60);
                    }
                }
            }

            sort($resultat[$dateStr]);
            $resultat[$dateStr] = array_values(array_unique($resultat[$dateStr]));
        }

        return $resultat;
    }

    /**
     * @param array<int, array<string, mixed>> $rdvs
     * @return array<int, array{0:int,1:int}> plages [debut, fin] en minutes
     */
    private function plagesOccupees(array $rdvs): array
    {
        $plages = [];
        foreach ($rdvs as $rdv) {
            $debut = $this->versMinutes((string) $rdv['heure_rdv']);
            $plages[] = [$debut, $debut + (int) $rdv['duree_minutes']];
        }

        return $plages;
    }

    /** @param array<int, array{0:int,1:int}> $plages */
    private function chevauche(int $debut, int $fin, array $plages): bool
    {
        foreach ($plages as [$pDebut, $pFin]) {
            if ($debut < $pFin && $fin > $pDebut) {
                return true;
            }
        }

        return false;
    }

    private function versMinutes(string $heure): int
    {
        [$h, $m] = array_pad(explode(':', $heure), 2, '0');

        return ((int) $h) * 60 + (int) $m;
    }
}
