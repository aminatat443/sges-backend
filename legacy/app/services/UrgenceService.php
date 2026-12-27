<?php

declare(strict_types=1);

namespace App\Services;

use App\Models\Lit;
use App\Models\PassageUrgence;
use InvalidArgumentException;

/**
 * Urgences (chapitre 3.9-C, 14/07/2026, perimetre de base). Le lit attribue est un lit
 * de salle d'urgence : occupe a l'attribution, libere en nettoyage a la cloture - meme
 * discipline transactionnelle que les hospitalisations (3.9-B).
 */
final class UrgenceService
{
    /**
     * @var array<string, array{string, string}> niveau => [libelle, classe badge]
     */
    public const NIVEAUX_TRIAGE = [
        'reanimation' => ['Niveau 1 - Reanimation', 'sges-triage-1'],
        'tres_urgent' => ['Niveau 2 - Tres urgent', 'sges-triage-2'],
        'urgent' => ['Niveau 3 - Urgent', 'sges-triage-3'],
        'moins_urgent' => ['Niveau 4 - Moins urgent', 'sges-triage-4'],
        'non_urgent' => ['Niveau 5 - Non urgent', 'sges-triage-5'],
    ];

    /**
     * @var array<string, array{string, string}> statut => [libelle, classe badge]
     */
    public const STATUTS = [
        'en_attente_triage' => ['A trier', 'sges-badge-danger'],
        'en_attente' => ['En attente', 'sges-badge-warning'],
        'en_cours' => ['En cours', 'sges-badge-info'],
        'sorti' => ['Sorti', 'sges-badge-neutral'],
        'hospitalise' => ['Hospitalise', 'sges-badge-primary'],
    ];

    public static function trouver(int $id): array
    {
        $passage = PassageUrgence::find($id);

        if ($passage === null) {
            throw new InvalidArgumentException('Passage aux urgences introuvable.');
        }

        return $passage;
    }

    /**
     * File active enrichie du temps d'attente (minutes depuis l'arrivee).
     */
    public static function fileActive(int $etablissementId): array
    {
        $maintenant = time();

        return array_map(static function (array $passage) use ($maintenant): array {
            $passage['minutes_attente'] = max(0, (int) floor(($maintenant - strtotime($passage['heure_arrivee'])) / 60));

            return $passage;
        }, PassageUrgence::listerActifs($etablissementId));
    }

    /**
     * Capacite des urgences : pas de file d'attente illimitee - le nombre de patients actifs ne peut
     * depasser le nombre de box des salles d'urgence. Au-dela, l'admission est suspendue.
     *
     * @return array{total:int, occupes:int, libres:int, saturee:bool}
     */
    public static function capacite(int $etablissementId): array
    {
        $total = \App\Models\Lit::compterUrgencesTotal($etablissementId);
        $occupes = count(PassageUrgence::listerActifs($etablissementId));
        $libres = max(0, $total - $occupes);

        return ['total' => $total, 'occupes' => $occupes, 'libres' => $libres, 'saturee' => $total > 0 && $libres <= 0];
    }

    /**
     * Affectation d'une patiente a un medecin par l'infirmier urgentiste. Refusee si le medecin est
     * deja avec une patiente en cours (un patient a la fois). Declenche l'alerte cote medecin.
     *
     * @return array<string, string>
     */
    public static function affecter(int $id, int $medecinId, int $etablissementId): array
    {
        if ($medecinId <= 0) {
            return ['medecin' => 'Selectionnez un medecin a qui affecter la patiente.'];
        }
        if (PassageUrgence::medecinAEnCours($medecinId, $etablissementId)) {
            return ['medecin' => 'Ce medecin est deja avec une patiente en cours. Choisissez un medecin disponible.'];
        }
        PassageUrgence::affecterMedecin($id, $medecinId);

        return [];
    }

    /**
     * Medecins urgentistes disponibles (sans patiente en cours) de l'etablissement.
     *
     * @return array<int, array<string, mixed>>
     */
    public static function medecinsDisponibles(int $etablissementId): array
    {
        $medecins = \App\Models\Utilisateur::listerParEtablissementEtRoles($etablissementId, ['urgentiste']);

        return array_values(array_filter(
            $medecins,
            static fn (array $u): bool => !PassageUrgence::medecinAEnCours((int) $u['id'], $etablissementId)
        ));
    }

    /**
     * @return array<string, string>
     */
    public static function validerArrivee(array $donnees, int $patientId): array
    {
        $erreurs = [];

        if (trim($donnees['motif'] ?? '') === '') {
            $erreurs['motif'] = "Le motif d'arrivee est obligatoire.";
        }

        if (PassageUrgence::trouverActifPourPatient($patientId) !== null) {
            $erreurs['patient'] = 'Ce patient a deja un passage aux urgences en cours.';
        }

        return $erreurs;
    }

    /**
     * Arrivee d'un patient connu : l'infirmier chef triage (niveau) et peut affecter directement a un
     * medecin des la creation. Le passage entre en_attente (pret pour la prise en charge).
     * $donnees : motif, niveau_triage, medecin_id (?).
     */
    public static function enregistrerArrivee(int $patientId, int $etablissementId, array $donnees): int
    {
        return PassageUrgence::creerTrie([
            'patient_id' => $patientId,
            'etablissement_id' => $etablissementId,
            'motif' => trim((string) $donnees['motif']),
            'niveau_triage' => $donnees['niveau_triage'] ?? null,
            'medecin_id' => !empty($donnees['medecin_id']) ? (int) $donnees['medecin_id'] : null,
        ]);
    }

    /**
     * Arrivee d'un patient a l'identite INCONNUE (urgence vitale, patient inconscient) : on ne saisit
     * que le motif et le niveau de priorite. Un dossier patient provisoire ("Inconnu(e)") est cree ;
     * l'equipe soignante renseignera l'identite reelle par la suite (edition de la fiche patient).
     */
    public static function enregistrerArriveeInconnu(int $etablissementId, string $motif, string $niveau, ?int $medecinId = null): int
    {
        $patientId = \App\Models\Patient::create([
            'etablissement_id' => $etablissementId,
            'nom' => 'Inconnu(e)',
            'prenom' => 'Patient',
            'date_naissance' => '1900-01-01',
            'sexe' => 'M',
            'adresse' => null,
            'telephone' => null,
            'email' => null,
            'groupe_sanguin' => 'inconnu',
            'statut' => 'actif',
        ]);

        return PassageUrgence::creerTrie([
            'patient_id' => $patientId,
            'etablissement_id' => $etablissementId,
            'motif' => trim($motif),
            'niveau_triage' => $niveau,
            'medecin_id' => $medecinId,
        ]);
    }

    /**
     * Triage (infirmier) : niveau de priorite + observations + lit de salle d'urgence
     * optionnel. Transactionnel si un lit est attribue.
     *
     * @return array<string, string>
     * @throws TransitionInvalideException
     */
    public static function trier(int $id, array $donnees, int $triagePar, int $etablissementId): array
    {
        $passage = self::trouver($id);
        WorkflowEngine::verifierTransition('passage_urgence', $passage['statut'], 'en_attente');

        if (!array_key_exists($donnees['niveau_triage'] ?? '', self::NIVEAUX_TRIAGE)) {
            return ['niveau_triage' => 'Le niveau de priorite est obligatoire.'];
        }

        $litId = (int) ($donnees['lit_id'] ?? 0);
        $observations = trim($donnees['observations_triage'] ?? '');

        $pdo = Database::getConnection();
        $pdo->beginTransaction();

        try {
            PassageUrgence::trier($id, $donnees['niveau_triage'], $observations !== '' ? $observations : null, $triagePar);

            if ($litId > 0) {
                $erreurLit = self::occuperLitUrgence($id, $litId, $etablissementId);

                if ($erreurLit !== null) {
                    $pdo->rollBack();

                    return ['lit_id' => $erreurLit];
                }
            }

            $pdo->commit();
        } catch (\Throwable $exception) {
            $pdo->rollBack();
            throw $exception;
        }

        return [];
    }

    /**
     * Prise en charge : le medecin qui agit devient le medecin affecte. Peut
     * court-circuiter le triage (cas de reanimation).
     *
     * @throws TransitionInvalideException
     */
    public static function prendreEnCharge(int $id, int $medecinId): void
    {
        $passage = self::trouver($id);
        WorkflowEngine::verifierTransition('passage_urgence', $passage['statut'], 'en_cours');
        PassageUrgence::prendreEnCharge($id, $medecinId);
    }

    /**
     * Attribution (ou changement) de lit de salle d'urgence en dehors du triage.
     *
     * @return array<string, string>
     */
    public static function attribuerLit(int $id, int $litId, int $etablissementId): array
    {
        $passage = self::trouver($id);

        if (in_array($passage['statut'], ['sorti', 'hospitalise'], true)) {
            return ['lit_id' => 'Ce passage est clos.'];
        }

        $pdo = Database::getConnection();
        $pdo->beginTransaction();

        try {
            $erreur = self::occuperLitUrgence($id, $litId, $etablissementId, (int) ($passage['lit_id'] ?? 0));

            if ($erreur !== null) {
                $pdo->rollBack();

                return ['lit_id' => $erreur];
            }

            $pdo->commit();
        } catch (\Throwable $exception) {
            $pdo->rollBack();
            throw $exception;
        }

        return [];
    }

    /**
     * Sortie simple (retour a domicile) : le lit d'urgence part en nettoyage.
     *
     * @throws TransitionInvalideException
     */
    public static function sortir(int $id): void
    {
        $passage = self::trouver($id);
        WorkflowEngine::verifierTransition('passage_urgence', $passage['statut'], 'sorti');

        $pdo = Database::getConnection();
        $pdo->beginTransaction();

        try {
            PassageUrgence::cloturer($id, 'sorti');
            self::libererLitUrgence($passage);
            $pdo->commit();
        } catch (\Throwable $exception) {
            $pdo->rollBack();
            throw $exception;
        }
    }

    /**
     * Cloture "hospitalise" : appelee par le controleur APRES la creation reelle de
     * l'hospitalisation (le controleur orchestre HospitalisationService puis ce service,
     * un service n'en appelle jamais un autre). Libere le lit d'urgence.
     *
     * @throws TransitionInvalideException
     */
    public static function marquerHospitalise(int $id, int $hospitalisationId): void
    {
        $passage = self::trouver($id);
        WorkflowEngine::verifierTransition('passage_urgence', $passage['statut'], 'hospitalise');

        $pdo = Database::getConnection();
        $pdo->beginTransaction();

        try {
            PassageUrgence::cloturer($id, 'hospitalise', $hospitalisationId);
            self::libererLitUrgence($passage);
            $pdo->commit();
        } catch (\Throwable $exception) {
            $pdo->rollBack();
            throw $exception;
        }
    }

    /**
     * Occupe un lit de salle d'urgence pour ce passage (liberant l'eventuel lit precedent).
     * Retourne un message d'erreur, ou null si l'attribution a reussi.
     */
    private static function occuperLitUrgence(int $passageId, int $litId, int $etablissementId, int $ancienLitId = 0): ?string
    {
        $lit = Lit::find($litId);

        if ($lit === null || (int) $lit['etablissement_id'] !== $etablissementId) {
            return 'Choisir un lit de votre etablissement.';
        }

        if ($lit['type_chambre'] !== 'salle_urgence') {
            return "Choisir un lit d'une salle d'urgence.";
        }

        if ($lit['statut'] !== 'disponible' || ($lit['chambre_statut'] ?? 'active') !== 'active') {
            return 'Ce lit n\'est pas disponible (lit occupe ou salle indisponible).';
        }

        if ($ancienLitId > 0) {
            $ancienLit = Lit::find($ancienLitId);

            if ($ancienLit !== null && $ancienLit['statut'] === 'occupe') {
                Lit::updateStatut($ancienLitId, 'disponible');
            }
        }

        Lit::updateStatut($litId, 'occupe');
        PassageUrgence::attribuerLit($passageId, $litId);

        return null;
    }

    private static function libererLitUrgence(array $passage): void
    {
        if (empty($passage['lit_id'])) {
            return;
        }

        $lit = Lit::find((int) $passage['lit_id']);

        if ($lit !== null && $lit['statut'] === 'occupe') {
            Lit::updateStatut((int) $lit['id'], 'nettoyage');
        }
    }
}
