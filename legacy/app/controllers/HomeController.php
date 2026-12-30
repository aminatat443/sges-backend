<?php

declare(strict_types=1);

namespace App\Controllers;

use App\Models\Consultation;
use App\Models\JournalActivite;
use App\Models\Lit;
use App\Models\MatriceRbac;
use App\Models\PlanningOperatoire;
use App\Models\Utilisateur;
use App\Services\ConsultationService;
use App\Services\PatientService;
use App\Services\RendezVousService;

/**
 * Dashboard (docs/DESIGN_CHARTER.md) : indicateurs du jour de
 * l'etablissement, patients du jour et volume des rendez-vous sur 7 jours. Chaque bloc n'est
 * calcule et affiche que si le role a la permission view du module correspondant - le
 * Dashboard n'expose jamais une donnee qu'un ecran dedie refuserait.
 */
final class HomeController extends Controller
{
    public function index(): void
    {
        // Le parametre portal force l'accueil public meme lorsqu'un membre du personnel est connecte.
        // Sans ce parametre, le visiteur et le patient voient l'accueil; le personnel son dashboard.
        if (($_GET['portal'] ?? '') === '1' || empty($_SESSION['utilisateur_id'])) {
            (new AccueilController())->index();

            return;
        }

        $this->afficherDashboardPersonnel();
    }

    public function dashboard(): void
    {
        $this->requireAuth();
        $this->afficherDashboardPersonnel();
    }

    private function afficherDashboardPersonnel(): void
    {
        // Le personnel SAMU va directement a sa vue temps reel des urgences (pas de dashboard clinique).
        if (($_SESSION['role'] ?? '') === 'samu') {
            $this->redirect('/samu');
        }

        // Le caissier n'a pas de dashboard clinique : son ecran d'accueil EST l'interface d'encaissement
        // des tickets (guichet). Le lien « Tickets » est donc retire de sa barre laterale.
        if (($_SESSION['role'] ?? '') === 'caissier') {
            $this->redirect('/tickets');
        }

        $this->view('home/index', $this->donneesDashboard());
    }

    /**
     * Deuxieme dashboard (synthese) : accueille les indicateurs et cartes deplaces hors du dashboard
     * principal du chirurgien (dont l'accueil ne montre que la banniere + le planning operatoire).
     */
    public function synthese(): void
    {
        $this->requireAuth();
        $this->view('home/index', array_merge($this->donneesDashboard(), [
            'vueSynthese' => true,
            'titre' => 'Activite',
        ]));
    }

    /**
     * @return array<string, mixed>
     */
    private function donneesDashboard(): array
    {
        $roleId = (int) ($_SESSION['role_id'] ?? 0);
        $etablissementId = (int) ($_SESSION['etablissement_id'] ?? 0);
        $aujourdHui = date('Y-m-d');

        $peutVoirPatients = MatriceRbac::estAutorise($roleId, 'patients', 'view');
        $peutVoirRendezVous = MatriceRbac::estAutorise($roleId, 'rendez_vous', 'view');
        $peutVoirConsultations = MatriceRbac::estAutorise($roleId, 'consultations', 'view');

        // Cantonnement praticien : les indicateurs du jour, la courbe et les patients du jour
        // ne comptent que les rendez-vous/consultations du praticien connecte (CLAUDE.md §11).
        $scopeRessource = $this->scopeProfessionnelRessource();
        $scopeUtilisateur = $this->scopeProfessionnelUtilisateur();

        // Volume des rendez-vous des 7 derniers jours (aujourd'hui inclus), zeros compris.
        $volumeParJour = [];
        if ($peutVoirRendezVous) {
            $debut = date('Y-m-d', strtotime('-6 days'));
            $volumes = RendezVousService::compterParJour($etablissementId, $debut, $aujourdHui, $scopeRessource);

            for ($i = 6; $i >= 0; $i--) {
                $date = date('Y-m-d', strtotime("-{$i} days"));
                $volumeParJour[$date] = $volumes[$date] ?? 0;
            }
        }

        // Salutation adaptee au role : les praticiens sont salues par leur titre
        // ("Bonjour Dr Diop"), les autres par leur prenom ("Bonjour Aissatou").
        $nomComplet = trim($_SESSION['nom_complet'] ?? '');
        $morceauxNom = $nomComplet === '' ? [] : explode(' ', $nomComplet);
        $rolesDocteur = ['medecin', 'chirurgien', 'pharmacien', 'urgentiste'];
        $salutation = in_array($_SESSION['role'] ?? '', $rolesDocteur, true)
            ? trim('Dr ' . ($morceauxNom === [] ? '' : end($morceauxNom)))
            : ($morceauxNom[0] ?? '');

        return [
            'titre' => 'Dashboard',
            'vueSynthese' => false,
            'prenomUtilisateur' => $salutation,
            'cantonne' => $this->estPraticienCantonne(),
            'dateDuJour' => $aujourdHui,
            'peutVoirPatients' => $peutVoirPatients,
            'peutVoirRendezVous' => $peutVoirRendezVous,
            'peutVoirConsultations' => $peutVoirConsultations,
            'nbPatientsActifs' => $peutVoirPatients ? PatientService::compterActifs($etablissementId) : null,
            'nbRendezVousJour' => $peutVoirRendezVous ? RendezVousService::compterPourDate($etablissementId, $aujourdHui, $scopeRessource) : null,
            'nbSalleAttente' => $peutVoirRendezVous ? count(RendezVousService::listerSalleAttente($etablissementId, $scopeRessource)) : null,
            'nbConsultationsDuJour' => $peutVoirConsultations ? ConsultationService::compterPourDate($etablissementId, $aujourdHui, $scopeUtilisateur) : null,
            // Dashboard secretaire : il organise les consultations/RDV des medecins -> consultations du jour.
            'consultationsDuJour' => in_array($_SESSION['role'] ?? '', ['secretaire', 'agent_accueil'], true) && $peutVoirConsultations
                ? Consultation::listerPourDate($etablissementId, $aujourdHui, 50)
                : null,
            'rendezVousDuJour' => $peutVoirRendezVous ? RendezVousService::listerPourDate($etablissementId, $aujourdHui, 8, $scopeRessource) : [],
            'volumeParJour' => $volumeParJour,
            // Fil "Mon activite recente" : les propres actions de l'utilisateur uniquement.
            'monActivite' => JournalActivite::listerRecentsPourUtilisateur((int) $_SESSION['utilisateur_id'], 8),
            // Dashboard des urgentistes (3.9-C) : le cockpit complet des urgences (indicateurs + file
            // triee + recherche/filtre) est migre depuis la page /urgences vers le dashboard (17/07/2026).
            ...$this->donneesUrgences($etablissementId, $roleId),
            // Dashboard infirmier (3.9-D) : les soins du jour en premier pour les roles
            // soignants d'execution. Chaque infirmier ne voit que les soins qui lui sont
            // affectes ; l'infirmier chef (permission affecter) les voit tous.
            // L'infirmier urgentiste voit les urgences (fileUrgences) et non les soins du jour (16/07/2026).
            'soinsDuJour' => in_array($_SESSION['role'] ?? '', ['infirmier', 'infirmier_chef', 'sage_femme'], true)
                && MatriceRbac::estAutorise($roleId, 'traitements', 'view')
                ? \App\Services\TraitementService::soinsDuJour(
                    $etablissementId,
                    MatriceRbac::estAutorise($roleId, 'traitements', 'affecter') ? null : (int) $_SESSION['utilisateur_id']
                )
                : null,
            // Dashboard infirmier urgentiste (#33/#34) : en plus de la file des urgences (triee par
            // priorite), les lits de son/ses service(s) d'urgence, pour organiser et suivre l'occupation.
            'litsUrgences' => ($_SESSION['role'] ?? '') === 'infirmier_urgentiste'
                && MatriceRbac::estAutorise($roleId, 'hospitalisations', 'view')
                ? $this->litsDuService($etablissementId, (int) $_SESSION['utilisateur_id'])
                : null,
            // Dashboard bloc operatoire (#27, C2) : le planning operatoire affiche TOUTES les
            // interventions a venir des chirurgiens de l'etablissement (non filtre par praticien),
            // sous forme de tableau (glisser-deposer pour reordonner, corbeille pour supprimer).
            'operationsPlanning' => MatriceRbac::estAutorise($roleId, 'bloc_operatoire', 'view')
                ? PlanningOperatoire::listerAVenir($etablissementId, 50)
                : null,
            'peutGererBloc' => MatriceRbac::estAutorise($roleId, 'bloc_operatoire', 'update'),
            // Banniere "Bonjour ..." : pour un chirurgien, son operation courante avec sa phase
            // (en cours / effectuee dans les 30 min / a venir) - remplace le compteur de rendez-vous.
            'operationCourante' => ($_SESSION['role'] ?? '') === 'chirurgien'
                ? PlanningOperatoire::operationCouranteChirurgien((int) $_SESSION['utilisateur_id'], $etablissementId)
                : null,
            // Les examens ne sont plus planifies par le secretariat : ils sont auto-routes vers leur
            // service avec un creneau automatique des la prescription. Plus d'apercu "a planifier".
            'examensPlanning' => null,
        ];
    }

    /**
     * Cockpit des urgences pour le dashboard du medecin/infirmier urgentiste : file active,
     * indicateurs (a trier, en attente, en cours, critiques, attente moyenne), passages clos du
     * jour et permissions d'action. fileUrgences reste null pour les autres roles.
     *
     * @return array<string, mixed>
     */
    private function donneesUrgences(int $etablissementId, int $roleId): array
    {
        $estUrgentiste = in_array($_SESSION['role'] ?? '', ['urgentiste', 'infirmier_urgentiste'], true);
        if (!$estUrgentiste || !MatriceRbac::estAutorise($roleId, 'urgences', 'view')) {
            return ['fileUrgences' => null];
        }

        $file = \App\Services\UrgenceService::fileActive($etablissementId);
        $enFileAttente = array_filter($file, static fn (array $p): bool => $p['statut'] !== 'en_cours');

        return [
            'fileUrgences' => $file,
            'capaciteUrgences' => \App\Services\UrgenceService::capacite($etablissementId),
            'closDuJour' => \App\Models\PassageUrgence::listerClosDuJour($etablissementId),
            'enAttenteTriage' => count(array_filter($file, static fn (array $p): bool => $p['statut'] === 'en_attente_triage')),
            'enAttente' => count(array_filter($file, static fn (array $p): bool => $p['statut'] === 'en_attente')),
            'enCours' => count(array_filter($file, static fn (array $p): bool => $p['statut'] === 'en_cours')),
            'critiques' => count(array_filter($file, static fn (array $p): bool => $p['statut'] !== 'en_cours' && in_array($p['niveau_triage'], ['reanimation', 'tres_urgent'], true))),
            'attenteMoyenne' => $enFileAttente === [] ? 0 : (int) round(array_sum(array_column($enFileAttente, 'minutes_attente')) / count($enFileAttente)),
            'niveaux' => \App\Services\UrgenceService::NIVEAUX_TRIAGE,
            'statuts' => \App\Services\UrgenceService::STATUTS,
            'peutEnregistrer' => MatriceRbac::estAutorise($roleId, 'urgences', 'enregistrer'),
            'peutTrier' => MatriceRbac::estAutorise($roleId, 'urgences', 'trier'),
            'peutPrendreEnCharge' => MatriceRbac::estAutorise($roleId, 'urgences', 'prendre_en_charge'),
        ];
    }

    /**
     * Lits des services rattaches a l'utilisateur (dashboard urgentiste). Retourne null si
     * l'utilisateur n'est rattache a aucun service (on evite alors d'exposer tous les lits).
     *
     * @return array<int, array<string, mixed>>|null
     */
    private function litsDuService(int $etablissementId, int $utilisateurId): ?array
    {
        $serviceIds = Utilisateur::servicesIds($utilisateurId);
        if ($serviceIds === []) {
            return null;
        }

        return Lit::listerPourEtablissement($etablissementId, ['service_ids' => $serviceIds]);
    }
}
