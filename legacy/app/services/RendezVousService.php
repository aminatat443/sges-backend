<?php

declare(strict_types=1);

namespace App\Services;

use App\Models\HistoriqueRendezVous;
use App\Models\Indisponibilite;
use App\Models\RappelRendezVous;
use App\Models\RendezVous;
use App\Models\RessourcePlanifiable;
use InvalidArgumentException;

/**
 * Rendez-vous - creation, consultation, modification (3.5.1, 3.5.3, 3.5.4, 3.5.5), confirmation,
 * annulation et report (3.5.6, 3.5.7, 3.5.8, tache 3.3), parcours du jour J : check-in, salle
 * d'attente, appel du patient, check-out (3.5.13 a 3.5.16, tache 3.6). Perimetre "de base"
 * documente dans DATABASE_SCHEMA.md tables 5 et 37. Le report ne declenche jamais de
 * transition de statut (voir la note de la table 5) ; toutes les autres actions passent par
 * WorkflowEngine.
 */
final class RendezVousService
{
    private const PAR_PAGE = 20;

    /**
     * Types proposes au formulaire standard (3.2/3.7) - urgence est volontairement absent :
     * un rendez-vous d'urgence passe exclusivement par son flux dedie (3.5.18), qui
     * court-circuite les verifications de conflit avec justification obligatoire.
     */
    private const TYPES = ['consultation_generale', 'consultation_specialisee', 'teleconsultation', 'vaccination', 'controle', 'administratif', 'visite_domicile'];

    /**
     * 3.5.17 : frequences de recurrence supportees par le perimetre "de base".
     *
     * @var array<string, string>
     */
    public const FREQUENCES_SERIE = [
        'quotidienne' => 'Quotidienne',
        'hebdomadaire' => 'Hebdomadaire',
        'toutes_les_x_semaines' => 'Toutes les X semaines',
        'mensuelle' => 'Mensuelle',
    ];

    /**
     * 3.5.18 : niveaux de gravite percue d'une urgence.
     *
     * @var array<string, string>
     */
    public const GRAVITES_URGENCE = [
        'faible' => 'Faible',
        'moderee' => 'Moderee',
        'elevee' => 'Elevee',
        'critique' => 'Critique',
    ];

    /**
     * 3.5.17 : plafond dur d'occurrences par serie (une serie hebdomadaire d'un an).
     */
    public const MAX_OCCURRENCES_SERIE = 52;

    /**
     * @var array<string, string>
     */
    public const MOTIFS_ANNULATION = [
        'demande_patient' => 'Annulation a la demande du patient',
        'empechement_professionnel' => 'Empechement du professionnel',
        'indisponibilite_ressource' => 'Indisponibilite de ressource (salle, equipement)',
        'doublon' => 'Rendez-vous en doublon',
        'erreur_saisie' => 'Erreur de saisie',
        'administrative' => 'Annulation administrative',
        'deces_patient' => 'Deces du patient',
        'autre' => 'Autre',
    ];

    /**
     * 3.5.14 : niveaux de priorite de la salle d'attente.
     *
     * @var array<string, string>
     */
    public const PRIORITES_SALLE_ATTENTE = [
        'normale' => 'Normale',
        'urgente' => 'Urgente',
        'tres_urgente' => 'Tres urgente',
    ];

    /**
     * @var array<string, string>
     */
    public const MOTIFS_REPORT = [
        'indisponibilite_patient' => 'Indisponibilite du patient',
        'indisponibilite_professionnel' => 'Indisponibilite du professionnel',
        'indisponibilite_ressource' => 'Indisponibilite de ressource (salle, equipement)',
        'urgence_prioritaire' => 'Urgence prioritaire necessitant une reorganisation',
        'demande_administrative' => 'Demande administrative',
        'propose_systeme' => 'Report propose automatiquement par le systeme',
        'autre' => 'Autre',
    ];

    public static function lister(
        int $page,
        array $filtres,
        ?string $search,
        string $sort,
        string $direction,
        int $etablissementId,
        ?int $professionnelRessourceId = null
    ): array {
        $page = max(1, $page);
        $resultat = RendezVous::paginate($page, self::PAR_PAGE, $filtres, $search, $sort, $direction, $etablissementId, $professionnelRessourceId);

        return [
            'rendezVous' => $resultat['data'],
            'total' => $resultat['total'],
            'page' => $page,
            'parPage' => self::PAR_PAGE,
            'totalPages' => (int) max(1, ceil($resultat['total'] / self::PAR_PAGE)),
        ];
    }

    public static function listerPourPatient(int $patientId): array
    {
        return RendezVous::listerPourPatient($patientId);
    }

    /**
     * Dashboard : indicateurs et listes du jour.
     */
    public static function compterPourDate(int $etablissementId, string $date, ?int $professionnelRessourceId = null): int
    {
        return RendezVous::compterPourDate($etablissementId, $date, $professionnelRessourceId);
    }

    /**
     * @return array<string, int> date => nombre
     */
    public static function compterParJour(int $etablissementId, string $debut, string $fin, ?int $professionnelRessourceId = null): array
    {
        return RendezVous::compterParJour($etablissementId, $debut, $fin, $professionnelRessourceId);
    }

    public static function listerPourDate(int $etablissementId, string $date, int $limite = 8, ?int $professionnelRessourceId = null): array
    {
        return RendezVous::listerPourDate($etablissementId, $date, $limite, $professionnelRessourceId);
    }

    /**
     * Creneaux a venir d'une ressource professionnel pour l'export ICS (3.5.20) - seuls les
     * champs de creneau sont retournes, jamais l'identite du patient ni le motif.
     */
    public static function listerAVenirPourRessource(int $ressourceId): array
    {
        return RendezVous::listerAVenirPourRessource($ressourceId);
    }

    public static function trouver(int $id): array
    {
        $rdv = RendezVous::find($id);

        if ($rdv === null) {
            throw new InvalidArgumentException('Rendez-vous introuvable.');
        }

        return $rdv;
    }

    /**
     * @return array<string, string>
     */
    public static function valider(array $donnees, int $etablissementId, ?int $excluId = null): array
    {
        [$erreurs, $professionnel, $salleId, $duree] = self::validerChamps($donnees, $etablissementId);

        if ($erreurs !== [] || $professionnel === null) {
            return $erreurs;
        }

        // Normalisation obligatoire : un input HTML time soumet "H:i" (sans secondes) alors
        // que les colonnes TIME de MySQL renvoient "H:i:s" - une comparaison directe de chaines
        // entre les deux formats est incorrecte ("09:00" < "09:00:00" lexicographiquement).
        $heureDebut = self::ajouterMinutes($donnees['heure_rdv'], 0);
        $heureFin = self::ajouterMinutes($donnees['heure_rdv'], $duree);

        return self::validerCreneau((int) $professionnel['id'], $salleId, $donnees['date_rdv'], $heureDebut, $heureFin, $excluId);
    }

    /**
     * Validation des champs seuls, sans verification de creneau - partagee entre la creation
     * standard (3.2) et la serie recurrente (3.5.17), dont chaque occurrence verifie son
     * creneau individuellement sans que le premier conflit ne bloque la validation globale.
     *
     * @return array{0: array<string, string>, 1: ?array, 2: ?int, 3: int}
     */
    private static function validerChamps(array $donnees, int $etablissementId): array
    {
        $erreurs = [];

        $professionnel = null;
        $professionnelId = (int) ($donnees['professionnel_ressource_id'] ?? 0);

        if ($professionnelId <= 0) {
            $erreurs['professionnel_ressource_id'] = 'Le professionnel est obligatoire.';
        } else {
            $professionnel = RessourcePlanifiable::find($professionnelId);

            if (
                $professionnel === null
                || $professionnel['type'] !== 'professionnel'
                || $professionnel['statut'] !== 'actif'
                || (int) $professionnel['etablissement_id'] !== $etablissementId
            ) {
                $erreurs['professionnel_ressource_id'] = 'Professionnel invalide.';
                $professionnel = null;
            }
        }

        $type = $donnees['type_rendez_vous'] ?? '';

        // 3.5.19 : une visite a domicile se deroule hors de l'etablissement - la salle
        // eventuellement soumise est ignoree plutot que reservee inutilement.
        $salle = null;
        $salleId = $type !== 'visite_domicile' && trim((string) ($donnees['salle_ressource_id'] ?? '')) !== ''
            ? (int) $donnees['salle_ressource_id']
            : null;

        if ($salleId !== null) {
            $salle = RessourcePlanifiable::find($salleId);

            if (
                $salle === null
                || $salle['type'] !== 'salle'
                || $salle['statut'] !== 'actif'
                || (int) $salle['etablissement_id'] !== $etablissementId
            ) {
                $erreurs['salle_ressource_id'] = 'Salle invalide.';
                $salle = null;
                $salleId = null;
            }
        }

        if (!in_array($type, self::TYPES, true)) {
            $erreurs['type_rendez_vous'] = 'Le type de rendez-vous est obligatoire.';
        }

        // 3.5.19, regle obligatoire : "chaque visite a domicile enregistre une adresse validee
        // avant confirmation" - reduite a une validation de presence (aucun geocodage).
        if ($type === 'visite_domicile' && trim($donnees['adresse_visite'] ?? '') === '') {
            $erreurs['adresse_visite'] = "L'adresse de la visite est obligatoire (regle obligatoire, 3.5.19).";
        }

        if (trim($donnees['date_rdv'] ?? '') === '') {
            $erreurs['date_rdv'] = 'La date est obligatoire.';
        }

        if (trim($donnees['heure_rdv'] ?? '') === '') {
            $erreurs['heure_rdv'] = "L'heure est obligatoire.";
        }

        $duree = (int) ($donnees['duree_minutes'] ?? 0);
        if ($duree <= 0) {
            $duree = $professionnel !== null && $professionnel['duree_creneau_minutes'] !== null
                ? (int) $professionnel['duree_creneau_minutes']
                : 30;
        } elseif ($duree < 5 || $duree > 480) {
            $erreurs['duree_minutes'] = 'Duree invalide (5 a 480 minutes).';
        }

        if (trim($donnees['motif'] ?? '') === '') {
            $erreurs['motif'] = 'Le motif est obligatoire.';
        }

        return [$erreurs, $professionnel, $salleId, $duree];
    }

    /**
     * @return array<string, string>
     */
    private static function validerCreneau(int $professionnelId, ?int $salleId, string $date, string $heureDebut, string $heureFin, ?int $excluId): array
    {
        if (!self::dansDisponibilite($professionnelId, $date, $heureDebut, $heureFin)) {
            return ['heure_rdv' => 'Ce creneau ne correspond a aucune disponibilite enregistree pour ce professionnel.'];
        }

        // 3.5.21, regle obligatoire : "une indisponibilite declaree bloque immediatement les
        // nouvelles reservations sur la periode concernee" - seul le flux rendez-vous
        // d'urgence (3.5.18) court-circuite cette verification, comme toutes les autres.
        if (self::indisponible($professionnelId, $date, $heureDebut, $heureFin)) {
            return ['heure_rdv' => 'Ce professionnel est declare indisponible sur cette periode (conge, absence... - regle obligatoire, 3.5.21).'];
        }

        if (self::chevauche($professionnelId, $date, $heureDebut, $heureFin, $excluId)) {
            return ['heure_rdv' => 'Ce professionnel a deja un rendez-vous sur ce creneau (regle obligatoire, 3.5.1 : "aucun conflit de planning n\'est autorise").'];
        }

        if ($salleId !== null && self::indisponible($salleId, $date, $heureDebut, $heureFin)) {
            return ['salle_ressource_id' => 'Cette salle est declaree indisponible sur cette periode (regle obligatoire, 3.5.21).'];
        }

        if ($salleId !== null && self::chevauche($salleId, $date, $heureDebut, $heureFin, $excluId)) {
            return ['salle_ressource_id' => 'Cette salle est deja reservee sur ce creneau.'];
        }

        return [];
    }

    private static function indisponible(int $ressourceId, string $date, string $heureDebut, string $heureFin): bool
    {
        return Indisponibilite::listerActivesPourPeriode($ressourceId, "{$date} {$heureDebut}", "{$date} {$heureFin}") !== [];
    }

    public static function creer(int $patientId, int $etablissementId, array $donnees): int
    {
        return RendezVous::create(self::formater($donnees) + [
            'patient_id' => $patientId,
            'etablissement_id' => $etablissementId,
            'statut' => 'en_attente',
        ]);
    }

    /**
     * 3.5.17 : validation d'une serie recurrente - champs du rendez-vous modele + parametres
     * de recurrence, sans verification de creneau (chaque occurrence est verifiee
     * individuellement a la creation, un conflit ne bloquant jamais les autres).
     *
     * @return array<string, string>
     */
    public static function validerSerie(array $donnees, int $etablissementId): array
    {
        [$erreurs] = self::validerChamps($donnees, $etablissementId);

        if (!array_key_exists($donnees['frequence'] ?? '', self::FREQUENCES_SERIE)) {
            $erreurs['frequence'] = 'La frequence est obligatoire.';
        }

        if (($donnees['frequence'] ?? '') === 'toutes_les_x_semaines') {
            $intervalle = (int) ($donnees['intervalle_semaines'] ?? 0);
            if ($intervalle < 2 || $intervalle > 12) {
                $erreurs['intervalle_semaines'] = "L'intervalle est obligatoire (2 a 12 semaines).";
            }
        }

        $finSerie = $donnees['fin_serie'] ?? '';

        if ($finSerie === 'occurrences') {
            $nombre = (int) ($donnees['nombre_occurrences'] ?? 0);
            if ($nombre < 2 || $nombre > self::MAX_OCCURRENCES_SERIE) {
                $erreurs['nombre_occurrences'] = 'Le nombre d\'occurrences doit etre compris entre 2 et ' . self::MAX_OCCURRENCES_SERIE . '.';
            }
        } elseif ($finSerie === 'date') {
            $dateFin = trim($donnees['date_fin_serie'] ?? '');
            if ($dateFin === '') {
                $erreurs['date_fin_serie'] = 'La date de fin de serie est obligatoire.';
            } elseif (trim($donnees['date_rdv'] ?? '') !== '' && $dateFin <= $donnees['date_rdv']) {
                $erreurs['date_fin_serie'] = 'La date de fin doit etre posterieure a la premiere occurrence.';
            }
        } else {
            $erreurs['fin_serie'] = 'Choisir une fin de serie (nombre d\'occurrences ou date de fin).';
        }

        return $erreurs;
    }

    /**
     * @return string[] dates "Y-m-d" des occurrences, premiere incluse, plafonnees a
     *                  MAX_OCCURRENCES_SERIE
     */
    public static function genererDatesSerie(array $donnees): array
    {
        $pas = [
            'quotidienne' => '+1 day',
            'hebdomadaire' => '+7 days',
            'toutes_les_x_semaines' => '+' . ((int) ($donnees['intervalle_semaines'] ?? 2) * 7) . ' days',
            'mensuelle' => '+1 month',
        ][$donnees['frequence']];

        $limiteNombre = $donnees['fin_serie'] === 'occurrences'
            ? min((int) $donnees['nombre_occurrences'], self::MAX_OCCURRENCES_SERIE)
            : self::MAX_OCCURRENCES_SERIE;
        $limiteDate = $donnees['fin_serie'] === 'date' ? $donnees['date_fin_serie'] : null;

        $dates = [];
        $curseur = new \DateTime($donnees['date_rdv']);

        while (count($dates) < $limiteNombre) {
            $date = $curseur->format('Y-m-d');

            if ($limiteDate !== null && $date > $limiteDate) {
                break;
            }

            $dates[] = $date;
            $curseur->modify($pas);
        }

        return $dates;
    }

    /**
     * 3.5.17 : creation de la serie - chaque occurrence est un rendez-vous ordinaire a
     * identifiant propre, rattache par serie_id a la premiere occurrence creee (regle
     * obligatoire). Une occurrence en conflit est signalee et ignoree sans bloquer les autres
     * (regle obligatoire).
     *
     * @return array{serie_id: ?int, creees: array, conflits: array}
     */
    public static function creerSerie(int $patientId, int $etablissementId, array $donnees): array
    {
        $base = self::formater($donnees);
        $professionnelId = (int) $base['professionnel_ressource_id'];
        $heureDebut = self::ajouterMinutes($donnees['heure_rdv'], 0);
        $heureFin = self::ajouterMinutes($donnees['heure_rdv'], (int) $base['duree_minutes']);

        $serieId = null;
        $creees = [];
        $conflits = [];

        foreach (self::genererDatesSerie($donnees) as $date) {
            $conflit = self::validerCreneau($professionnelId, $base['salle_ressource_id'], $date, $heureDebut, $heureFin, null);

            if ($conflit !== []) {
                $conflits[] = ['date' => $date, 'raison' => (string) reset($conflit)];

                continue;
            }

            $id = RendezVous::create(array_merge($base, [
                'date_rdv' => $date,
                'patient_id' => $patientId,
                'etablissement_id' => $etablissementId,
                'statut' => 'en_attente',
                'serie_id' => $serieId,
            ]));

            if ($serieId === null) {
                // L'identifiant de la premiere occurrence sert d'identifiant de serie ; il
                // n'est connu qu'apres insertion, d'ou le rattachement a soi-meme apres coup.
                $serieId = $id;
                RendezVous::updateSerie($id, $id);
            }

            $creees[] = ['id' => $id, 'date' => $date];
        }

        return ['serie_id' => $serieId, 'creees' => $creees, 'conflits' => $conflits];
    }

    /**
     * 3.5.18 : validation d'un rendez-vous d'urgence - informations minimales uniquement
     * (professionnel, motif, gravite percue) plus la justification obligatoire de l'insertion
     * prioritaire. Aucune verification de creneau : "la creation d'un rendez-vous d'urgence ne
     * peut jamais etre bloquee par un conflit de planning" (regle obligatoire).
     *
     * @return array<string, string>
     */
    public static function validerUrgence(array $donnees, int $etablissementId): array
    {
        $erreurs = [];

        $professionnelId = (int) ($donnees['professionnel_ressource_id'] ?? 0);
        $professionnel = $professionnelId > 0 ? RessourcePlanifiable::find($professionnelId) : null;

        if (
            $professionnel === null
            || $professionnel['type'] !== 'professionnel'
            || $professionnel['statut'] !== 'actif'
            || (int) $professionnel['etablissement_id'] !== $etablissementId
        ) {
            $erreurs['professionnel_ressource_id'] = 'Le professionnel sollicite est obligatoire.';
        }

        if (!array_key_exists($donnees['gravite'] ?? '', self::GRAVITES_URGENCE)) {
            $erreurs['gravite'] = 'Le niveau de gravite percu est obligatoire.';
        }

        if (trim($donnees['motif'] ?? '') === '') {
            $erreurs['motif'] = "Le motif de l'urgence est obligatoire.";
        }

        if (trim($donnees['justification'] ?? '') === '') {
            $erreurs['justification'] = "La justification medicale de l'insertion prioritaire est obligatoire (regle obligatoire, 3.5.18).";
        }

        return $erreurs;
    }

    /**
     * 3.5.18 : creation immediate - date/heure de l'instant courant, statut directement
     * confirme (une urgence n'attend pas de confirmation), aucun controle de conflit.
     */
    public static function creerUrgence(int $patientId, int $etablissementId, array $donnees): int
    {
        $professionnel = RessourcePlanifiable::find((int) $donnees['professionnel_ressource_id']);
        $maintenant = new \DateTime();

        return RendezVous::create([
            'patient_id' => $patientId,
            'professionnel_ressource_id' => (int) $donnees['professionnel_ressource_id'],
            'salle_ressource_id' => null,
            'etablissement_id' => $etablissementId,
            'type_rendez_vous' => 'urgence',
            'date_rdv' => $maintenant->format('Y-m-d'),
            'heure_rdv' => $maintenant->format('H:i:s'),
            'duree_minutes' => $professionnel['duree_creneau_minutes'] !== null ? (int) $professionnel['duree_creneau_minutes'] : 30,
            'motif' => trim($donnees['motif']),
            'observations' => 'Gravite percue : ' . self::GRAVITES_URGENCE[$donnees['gravite']],
            'statut' => 'confirme',
        ]);
    }

    /**
     * 3.5.18 : rendez-vous actifs chevauchant un rendez-vous donne - "les rendez-vous decales
     * de ce fait sont automatiquement signales pour reprogrammation ou report" (perimetre "de
     * base" : signales a l'ecran pour report manuel, 3.3).
     */
    public static function conflitsAvecRdv(array $rdv): array
    {
        $debut = $rdv['date_rdv'] . ' ' . self::ajouterMinutes($rdv['heure_rdv'], 0);
        $fin = $rdv['date_rdv'] . ' ' . self::ajouterMinutes($rdv['heure_rdv'], (int) $rdv['duree_minutes']);

        return RendezVous::listerActifsPourRessourceEtPeriode(
            (int) $rdv['professionnel_ressource_id'],
            $debut,
            $fin,
            (int) $rdv['id']
        );
    }

    /**
     * 3.5.5 : "Un rendez-vous peut etre modifie uniquement si... il n'est pas termine, cloture
     * ou archive" - dans le perimetre "de base" de cette tache, seul en_attente est
     * atteignable, donc la seule verification necessaire ici.
     */
    public static function modifiable(array $rdv): bool
    {
        return $rdv['statut'] === 'en_attente';
    }

    public static function modifier(int $id, array $donnees): void
    {
        RendezVous::update($id, self::formater($donnees));
    }

    /**
     * 3.5.8 : action manuelle (perimetre "de base", voir DATABASE_SCHEMA.md table 5) -
     * seul en_attente peut etre confirme.
     */
    public static function confirmable(array $rdv): bool
    {
        return $rdv['statut'] === 'en_attente';
    }

    /**
     * 3.5.6 : "annulation d'un rendez-vous deja realise strictement interdite" - termine
     * (et l'improbable annule/reporte) sont exclus.
     */
    public static function annulable(array $rdv): bool
    {
        return in_array($rdv['statut'], ['en_attente', 'confirme'], true);
    }

    /**
     * 3.5.7 : "un rendez-vous ne peut etre reporte qu'avant sa realisation effective" - meme
     * condition que l'annulation.
     */
    public static function reportable(array $rdv): bool
    {
        return in_array($rdv['statut'], ['en_attente', 'confirme'], true);
    }

    /**
     * @throws TransitionInvalideException
     */
    public static function confirmer(int $id, int $utilisateurId): void
    {
        $rdv = self::trouver($id);
        WorkflowEngine::verifierTransition('rendez_vous', $rdv['statut'], 'confirme');
        RendezVous::updateStatut($id, 'confirme');

        HistoriqueRendezVous::enregistrer([
            'rendez_vous_id' => $id,
            'type_evenement' => 'confirmation',
            'ancien_statut' => $rdv['statut'],
            'nouveau_statut' => 'confirme',
            'ancienne_date_rdv' => null,
            'ancienne_heure_rdv' => null,
            'motif_categorie' => null,
            'commentaire' => null,
            'utilisateur_id' => $utilisateurId,
        ]);
    }

    /**
     * @return array<string, string>
     */
    public static function validerMotif(array $donnees, array $motifsValides): array
    {
        $erreurs = [];
        $motif = $donnees['motif_categorie'] ?? '';

        if (!array_key_exists($motif, $motifsValides)) {
            $erreurs['motif_categorie'] = 'Le motif est obligatoire.';
        } elseif ($motif === 'autre' && trim($donnees['commentaire'] ?? '') === '') {
            $erreurs['commentaire'] = 'Un commentaire est obligatoire pour le motif "Autre".';
        }

        return $erreurs;
    }

    /**
     * @throws TransitionInvalideException
     */
    public static function annuler(int $id, array $donnees, int $utilisateurId): void
    {
        $rdv = self::trouver($id);
        WorkflowEngine::verifierTransition('rendez_vous', $rdv['statut'], 'annule');
        RendezVous::updateStatut($id, 'annule');

        HistoriqueRendezVous::enregistrer([
            'rendez_vous_id' => $id,
            'type_evenement' => 'annulation',
            'ancien_statut' => $rdv['statut'],
            'nouveau_statut' => 'annule',
            'ancienne_date_rdv' => null,
            'ancienne_heure_rdv' => null,
            'motif_categorie' => $donnees['motif_categorie'],
            'commentaire' => trim($donnees['commentaire'] ?? '') !== '' ? trim($donnees['commentaire']) : null,
            'utilisateur_id' => $utilisateurId,
        ]);
    }

    /**
     * @return array<string, string>
     */
    public static function validerReport(array $rdv, array $donnees): array
    {
        $erreurs = self::validerMotif($donnees, self::MOTIFS_REPORT);

        if (trim($donnees['date_rdv'] ?? '') === '') {
            $erreurs['date_rdv'] = 'La date est obligatoire.';
        }

        if (trim($donnees['heure_rdv'] ?? '') === '') {
            $erreurs['heure_rdv'] = "L'heure est obligatoire.";
        }

        if (isset($erreurs['date_rdv']) || isset($erreurs['heure_rdv'])) {
            return $erreurs;
        }

        $professionnelId = (int) $rdv['professionnel_ressource_id'];
        $salleId = $rdv['salle_ressource_id'] !== null ? (int) $rdv['salle_ressource_id'] : null;
        $duree = (int) $rdv['duree_minutes'];

        $heureDebut = self::ajouterMinutes($donnees['heure_rdv'], 0);
        $heureFin = self::ajouterMinutes($donnees['heure_rdv'], $duree);

        $conflit = self::validerCreneau($professionnelId, $salleId, $donnees['date_rdv'], $heureDebut, $heureFin, (int) $rdv['id']);

        if (isset($conflit['salle_ressource_id'])) {
            $conflit = ['heure_rdv' => $conflit['salle_ressource_id']];
        }

        return $erreurs + $conflit;
    }

    /**
     * 3.5.10 : perimetre "de base" - un rappel manuel n'a de sens que pour un rendez-vous a
     * venir non annule, et necessite un email connu (seul canal implemente, voir
     * DATABASE_SCHEMA.md table 36).
     */
    public static function rappelable(array $rdv): bool
    {
        return in_array($rdv['statut'], ['en_attente', 'confirme'], true) && !empty($rdv['patient_email']);
    }

    public static function envoyerRappel(int $id): bool
    {
        $rdv = self::trouver($id);

        $sujet = 'Rappel de rendez-vous';
        $corps = sprintf(
            "Bonjour %s %s,\n\nCeci est un rappel pour votre rendez-vous du %s a %s avec %s.\n\nMerci de vous presenter a l'heure.",
            $rdv['patient_prenom'],
            $rdv['patient_nom'],
            $rdv['date_rdv'],
            substr($rdv['heure_rdv'], 0, 5),
            $rdv['professionnel_nom']
        );

        $reussite = MailService::envoyer($rdv['patient_email'], $sujet, $corps);
        RappelRendezVous::enregistrer($id, 'email', $reussite ? 'envoye' : 'echoue');

        return $reussite;
    }

    /**
     * 3.5.13, regle obligatoire : "un check-in ne peut etre effectue que pour un rendez-vous
     * du jour, confirme ou en attente".
     */
    public static function checkinable(array $rdv): bool
    {
        return in_array($rdv['statut'], ['en_attente', 'confirme'], true)
            && $rdv['date_rdv'] === date('Y-m-d');
    }

    /**
     * @throws TransitionInvalideException
     */
    public static function checkin(int $id): void
    {
        $rdv = self::trouver($id);
        WorkflowEngine::verifierTransition('rendez_vous', $rdv['statut'], 'arrive');
        RendezVous::checkin($id);
    }

    /**
     * 3.5.15, regle obligatoire : "un patient ne peut etre appele que s'il a prealablement
     * effectue son check-in".
     */
    public static function appelable(array $rdv): bool
    {
        return $rdv['statut'] === 'arrive';
    }

    /**
     * @throws TransitionInvalideException
     */
    public static function appeler(int $id): void
    {
        $rdv = self::trouver($id);
        WorkflowEngine::verifierTransition('rendez_vous', $rdv['statut'], 'en_consultation');
        RendezVous::appeler($id);
    }

    /**
     * 3.5.16 : le module Consultations n'existant pas encore, en_consultation (qui implique
     * que l'appel a bien eu lieu) est la seule garantie disponible pour la regle "un
     * rendez-vous ne peut etre clos sans qu'une consultation ait ete reellement enregistree"
     * (voir DATABASE_SCHEMA.md table 5).
     */
    public static function cloturable(array $rdv): bool
    {
        return $rdv['statut'] === 'en_consultation';
    }

    /**
     * @throws TransitionInvalideException
     */
    public static function cloturer(int $id): void
    {
        $rdv = self::trouver($id);
        WorkflowEngine::verifierTransition('rendez_vous', $rdv['statut'], 'termine');
        RendezVous::cloturer($id);
    }

    /**
     * 3.5.14 : file de la salle d'attente, temps d'attente ecoule calcule pour chaque entree.
     */
    public static function listerSalleAttente(int $etablissementId, ?int $professionnelRessourceId = null): array
    {
        $maintenant = new \DateTime();

        return array_map(static function (array $rdv) use ($maintenant): array {
            $rdv['minutes_attente'] = $rdv['heure_arrivee'] !== null
                ? max(0, (int) floor(($maintenant->getTimestamp() - (new \DateTime($rdv['heure_arrivee']))->getTimestamp()) / 60))
                : 0;

            return $rdv;
        }, RendezVous::listerSalleAttente($etablissementId, $professionnelRessourceId));
    }

    /**
     * 3.5.14, regle obligatoire : "un patient urgent peut toujours etre priorise, avec
     * justification obligatoire enregistree".
     *
     * @return array<string, string>
     */
    public static function validerPriorite(array $donnees): array
    {
        $erreurs = [];

        if (!array_key_exists($donnees['priorite_salle_attente'] ?? '', self::PRIORITES_SALLE_ATTENTE)) {
            $erreurs['priorite_salle_attente'] = 'La priorite est obligatoire.';
        }

        if (trim($donnees['justification'] ?? '') === '') {
            $erreurs['justification'] = 'Une justification est obligatoire pour toute reorganisation manuelle de la file.';
        }

        return $erreurs;
    }

    public static function reorganiserPriorite(int $id, string $priorite): void
    {
        RendezVous::updatePriorite($id, $priorite);
    }

    public static function reporter(int $id, array $donnees, int $utilisateurId): void
    {
        $rdv = self::trouver($id);

        HistoriqueRendezVous::enregistrer([
            'rendez_vous_id' => $id,
            'type_evenement' => 'report',
            'ancien_statut' => null,
            'nouveau_statut' => null,
            'ancienne_date_rdv' => $rdv['date_rdv'],
            'ancienne_heure_rdv' => $rdv['heure_rdv'],
            'motif_categorie' => $donnees['motif_categorie'],
            'commentaire' => trim($donnees['commentaire'] ?? '') !== '' ? trim($donnees['commentaire']) : null,
            'utilisateur_id' => $utilisateurId,
        ]);

        RendezVous::reporter($id, $donnees['date_rdv'], $donnees['heure_rdv']);
    }

    private static function formater(array $donnees): array
    {
        $duree = (int) ($donnees['duree_minutes'] ?? 0);
        $visiteDomicile = ($donnees['type_rendez_vous'] ?? '') === 'visite_domicile';

        return [
            'professionnel_ressource_id' => (int) $donnees['professionnel_ressource_id'],
            'salle_ressource_id' => !$visiteDomicile && trim((string) ($donnees['salle_ressource_id'] ?? '')) !== '' ? (int) $donnees['salle_ressource_id'] : null,
            'type_rendez_vous' => $donnees['type_rendez_vous'],
            'date_rdv' => $donnees['date_rdv'],
            'heure_rdv' => $donnees['heure_rdv'],
            'duree_minutes' => $duree > 0 ? $duree : 30,
            'motif' => trim($donnees['motif']),
            'observations' => trim($donnees['observations'] ?? '') !== '' ? trim($donnees['observations']) : null,
            'adresse_visite' => $visiteDomicile ? trim($donnees['adresse_visite']) : null,
            'instructions_acces' => $visiteDomicile && trim($donnees['instructions_acces'] ?? '') !== '' ? trim($donnees['instructions_acces']) : null,
        ];
    }

    private static function chevauche(int $ressourceId, string $date, string $heureDebut, string $heureFin, ?int $excluId): bool
    {
        foreach (RendezVous::listerPourRessourceEtDate($ressourceId, $date, $excluId) as $existant) {
            $existantFin = self::ajouterMinutes($existant['heure_rdv'], (int) $existant['duree_minutes']);

            if ($heureDebut < $existantFin && $heureFin > $existant['heure_rdv']) {
                return true;
            }
        }

        return false;
    }

    private static function dansDisponibilite(int $ressourceId, string $date, string $heureDebut, string $heureFin): bool
    {
        $jourSemaine = (int) (new \DateTime($date))->format('N');

        foreach (DisponibiliteService::listerPourRessource($ressourceId) as $disponibilite) {
            $memeJour = $disponibilite['type'] === 'recurrente'
                ? (int) $disponibilite['jour_semaine'] === $jourSemaine
                : $disponibilite['date'] === $date;

            if ($memeJour && $heureDebut >= $disponibilite['heure_debut'] && $heureFin <= $disponibilite['heure_fin']) {
                return true;
            }
        }

        return false;
    }

    private static function ajouterMinutes(string $heure, int $minutes): string
    {
        return (new \DateTime($heure))->modify("+{$minutes} minutes")->format('H:i:s');
    }
}
