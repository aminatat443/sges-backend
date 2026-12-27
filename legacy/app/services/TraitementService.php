<?php

declare(strict_types=1);

namespace App\Services;

use App\Models\ActeTraitement;
use App\Models\AdministrationTraitement;
use App\Models\Traitement;
use InvalidArgumentException;

/**
 * Traitements et soins infirmiers (chapitre 3.9-D, 14/07/2026, perimetre de base).
 * Statuts automatiques appliques paresseusement a la lecture ; chaque administration
 * est journalisee (table 90, strictement en ajout).
 */
final class TraitementService
{
    /**
     * @var array<string, array{string, string}> statut => [libelle, classe badge]
     */
    public const STATUTS = [
        'en_attente' => ['En attente', 'sges-badge-neutral'],
        'en_cours' => ['En cours', 'sges-badge-info'],
        'suspendu' => ['Suspendu', 'sges-badge-warning'],
        'a_renouveler' => ['A renouveler', 'sges-badge-warning'],
        'termine' => ['Termine', 'sges-badge-success'],
        'arrete' => ['Arrete', 'sges-badge-danger'],
        'expire' => ['Expire', 'sges-badge-neutral'],
    ];

    /**
     * @var array<string, string>
     */
    public const TYPES_ACTE = [
        'medicament' => 'Medicament',
        'perfusion' => 'Perfusion',
        'injection' => 'Injection',
        'soin_infirmier' => 'Soin infirmier',
        'surveillance' => 'Surveillance',
        'examen' => 'Examen programme',
        'recommandation' => 'Recommandation',
    ];

    public static function trouver(int $id): array
    {
        $traitement = Traitement::find($id);

        if ($traitement === null) {
            throw new InvalidArgumentException('Traitement introuvable.');
        }

        return $traitement;
    }

    /**
     * Progression du traitement en pourcentage (jours ecoules / duree prevue), pour la
     * barre de progression du tableau. Null si aucune date de fin prevue.
     */
    public static function progression(array $traitement): ?int
    {
        if ($traitement['date_fin_prevue'] === null) {
            return null;
        }

        if (in_array($traitement['statut'], ['termine', 'arrete', 'expire'], true)) {
            return 100;
        }

        $debut = strtotime($traitement['date_debut']);
        $fin = strtotime($traitement['date_fin_prevue']) + 86399; // fin de journee incluse
        $duree = max(1, $fin - $debut);

        return (int) min(100, max(0, round((time() - $debut) / $duree * 100)));
    }

    /**
     * @return array<string, string>
     */
    public static function valider(array $donnees): array
    {
        $erreurs = [];

        if (trim($donnees['libelle'] ?? '') === '') {
            $erreurs['libelle'] = 'Le libelle du traitement est obligatoire.';
        }

        if (trim($donnees['date_debut'] ?? '') === '') {
            $erreurs['date_debut'] = 'La date de debut est obligatoire.';
        }

        $finPrevue = trim($donnees['date_fin_prevue'] ?? '');

        if ($finPrevue !== '' && $finPrevue < ($donnees['date_debut'] ?? '')) {
            $erreurs['date_fin_prevue'] = 'La fin prevue ne peut pas preceder le debut.';
        }

        return $erreurs;
    }

    public static function creer(int $patientId, int $etablissementId, int $medecinId, array $donnees): int
    {
        $dateDebut = $donnees['date_debut'];

        return Traitement::create([
            'patient_id' => $patientId,
            'etablissement_id' => $etablissementId,
            'medecin_id' => $medecinId,
            'infirmier_referent_id' => (int) ($donnees['infirmier_referent_id'] ?? 0) > 0 ? (int) $donnees['infirmier_referent_id'] : null,
            'libelle' => trim($donnees['libelle']),
            'observations' => trim($donnees['observations'] ?? '') !== '' ? trim($donnees['observations']) : null,
            'date_debut' => $dateDebut,
            'date_fin_prevue' => trim($donnees['date_fin_prevue'] ?? '') !== '' ? $donnees['date_fin_prevue'] : null,
            // Demarrage automatique si la date de debut est deja atteinte.
            'statut' => $dateDebut <= date('Y-m-d') ? 'en_cours' : 'en_attente',
        ]);
    }

    /**
     * @return array<string, string>
     */
    public static function validerActe(array $donnees): array
    {
        $erreurs = [];

        if (!array_key_exists($donnees['type'] ?? '', self::TYPES_ACTE)) {
            $erreurs['type'] = "Le type d'acte est obligatoire.";
        }

        if (trim($donnees['libelle'] ?? '') === '') {
            $erreurs['libelle'] = "Le libelle de l'acte est obligatoire.";
        }

        $frequence = trim($donnees['frequence_par_jour'] ?? '');

        if ($frequence !== '' && ((int) $frequence < 1 || (int) $frequence > 24)) {
            $erreurs['frequence_par_jour'] = 'La frequence doit etre comprise entre 1 et 24 par jour.';
        }

        $duree = trim($donnees['duree_minutes'] ?? '');

        if ($duree !== '' && ((int) $duree < 5 || (int) $duree > 720)) {
            $erreurs['duree_minutes'] = "Le temps d'administration doit etre compris entre 5 et 720 minutes.";
        }

        return $erreurs;
    }

    public static function ajouterActe(int $traitementId, array $donnees): int
    {
        $heureDebut = trim($donnees['heure_debut'] ?? '');

        return ActeTraitement::create([
            'traitement_id' => $traitementId,
            'type' => $donnees['type'],
            'libelle' => trim($donnees['libelle']),
            'details' => trim($donnees['details'] ?? '') !== '' ? trim($donnees['details']) : null,
            'frequence_par_jour' => trim($donnees['frequence_par_jour'] ?? '') !== '' ? (int) $donnees['frequence_par_jour'] : null,
            'heure_debut' => $heureDebut !== '' ? $heureDebut : null,
            'duree_minutes' => trim($donnees['duree_minutes'] ?? '') !== '' ? (int) $donnees['duree_minutes'] : null,
            'duree_jours' => trim($donnees['duree_jours'] ?? '') !== '' ? (int) $donnees['duree_jours'] : null,
        ]);
    }

    /**
     * Affectation d'un traitement (et de ses soins) a un infirmier, par l'infirmier chef.
     */
    public static function affecter(int $traitementId, ?int $infirmierId): void
    {
        Traitement::affecter($traitementId, $infirmierId);
    }

    /**
     * Enregistre une administration (infirmier) : l'acte doit appartenir au traitement,
     * le traitement doit etre en cours.
     *
     * @return array<string, string>
     */
    public static function administrer(int $traitementId, array $donnees, int $auteurId): array
    {
        $traitement = self::trouver($traitementId);

        if ($traitement['statut'] !== 'en_cours') {
            return ['acte_id' => 'Ce traitement n\'est pas en cours : aucune administration possible.'];
        }

        $acte = ActeTraitement::find((int) ($donnees['acte_id'] ?? 0));

        if ($acte === null || (int) $acte['traitement_id'] !== $traitementId || $acte['statut'] !== 'actif') {
            return ['acte_id' => 'Choisir un acte actif de ce traitement.'];
        }

        $statut = ($donnees['statut'] ?? 'administre') === 'probleme' ? 'probleme' : 'administre';
        // Le champ observation peut venir du formulaire complet (observations) ou de la
        // modale generique de confirmation (motif) utilisee dans le tableau des soins.
        $observations = trim($donnees['observations'] ?? $donnees['motif'] ?? '');

        if ($statut === 'probleme' && $observations === '') {
            return ['observations' => 'Decrire le probleme rencontre (obligatoire).'];
        }

        AdministrationTraitement::create([
            'traitement_id' => $traitementId,
            'acte_id' => (int) $acte['id'],
            'administre_par' => $auteurId,
            'statut' => $statut,
            'observations' => $observations !== '' ? $observations : null,
        ]);

        return [];
    }

    /**
     * Changement de statut manuel (suspendre, reprendre, terminer, arreter).
     *
     * @throws TransitionInvalideException
     */
    public static function changerStatut(int $id, string $statutCible, ?string $motifArret = null): void
    {
        $traitement = self::trouver($id);
        WorkflowEngine::verifierTransition('traitement', $traitement['statut'], $statutCible);

        if ($statutCible === 'arrete' && trim((string) $motifArret) === '') {
            throw new TransitionInvalideException("L'arret d'un traitement exige un motif.");
        }

        Traitement::updateStatut($id, $statutCible, $statutCible === 'arrete' ? trim((string) $motifArret) : null);
    }

    /**
     * Renouvellement : nouvelle date de fin prevue, retour en cours.
     *
     * @return array<string, string>
     * @throws TransitionInvalideException
     */
    public static function renouveler(int $id, string $nouvelleFinPrevue): array
    {
        $traitement = self::trouver($id);
        WorkflowEngine::verifierTransition('traitement', $traitement['statut'], 'en_cours');

        if ($nouvelleFinPrevue === '' || $nouvelleFinPrevue <= date('Y-m-d')) {
            return ['date_fin_prevue' => 'La nouvelle date de fin doit etre posterieure a aujourd\'hui.'];
        }

        Traitement::renouveler($id, $nouvelleFinPrevue);

        return [];
    }

    /** Intervalle par defaut entre deux doses quand aucun temps d'administration n'est saisi. */
    private const INTERVALLE_DEFAUT_MINUTES = 240;

    /**
     * Etat d'un soin planifie (a_faire / en_retard / termine) et heure prevue de la
     * prochaine dose. "En retard" des que le delai de commencement de la dose due est
     * depasse : chaque dose est attendue a heure_debut + k * temps d'administration.
     *
     * @return array{etat: string, heure_prochaine: ?string}
     */
    public static function etatSoin(?string $heureDebut, ?int $dureeMinutes, int $attendus, int $faits): array
    {
        if ($attendus > 0 && $faits >= $attendus) {
            return ['etat' => 'termine', 'heure_prochaine' => null];
        }

        $maintenantMinutes = (int) date('G') * 60 + (int) date('i');

        if ($heureDebut !== null && $heureDebut !== '') {
            $debut = (int) substr($heureDebut, 0, 2) * 60 + (int) substr($heureDebut, 3, 2);
            $intervalle = ($dureeMinutes ?? 0) > 0 ? $dureeMinutes : self::INTERVALLE_DEFAUT_MINUTES;
            $prochaineMinutes = $debut + $faits * $intervalle;

            return [
                'etat' => $maintenantMinutes > $prochaineMinutes ? 'en_retard' : 'a_faire',
                'heure_prochaine' => sprintf('%02d:%02d', intdiv($prochaineMinutes % 1440, 60), $prochaineMinutes % 60),
            ];
        }

        // Sans plan horaire : heuristique (journee aux deux tiers, retard si en dessous).
        $enRetard = $maintenantMinutes / 1440 > 0.66 && $faits < (int) ceil($attendus * 0.66);

        return ['etat' => $enRetard ? 'en_retard' : 'a_faire', 'heure_prochaine' => null];
    }

    /**
     * Soins du jour. Si $infirmierId est fourni, ne retourne que les soins des traitements
     * affectes a cet infirmier (chaque infirmier ne voit que ses soins) ; null = tous
     * (infirmier chef). Chaque soin recoit un etat calcule (a_faire / en_retard / termine)
     * et l'heure prevue de la prochaine dose.
     */
    public static function soinsDuJour(int $etablissementId, ?int $infirmierId = null): array
    {
        Traitement::actualiserStatutsAutomatiques($etablissementId);

        return array_map(static function (array $soin): array {
            return $soin + self::etatSoin(
                $soin['heure_debut'] ?? null,
                (int) ($soin['duree_minutes'] ?? 0),
                (int) $soin['frequence_par_jour'],
                (int) $soin['faits_du_jour']
            );
        }, AdministrationTraitement::soinsDuJour($etablissementId, $infirmierId));
    }
}
