<?php

declare(strict_types=1);

namespace App\Services;

/**
 * Moteur de transition de statut minimal (tache 1.5, 3.24). Centralise les regles de
 * changement de statut ("Ces regles sont centralisees dans le Workflow Engine et non
 * dispersees dans les modules", 3.24) plutot que de les laisser dispersees dans chaque
 * service metier. Les workflows metier riches decrits en 3.24 (Patient, Consultation,
 * Laboratoire, Bloc operatoire, Facturation...) dependent de modules qui n'existent pas
 * encore et seront ajoutes ici au fil de l'eau, conformement a DEVELOPMENT_ORDER.md
 * ("Enrichi au fil de chaque module utilisant un statut").
 */
final class WorkflowEngine
{
    /**
     * @var array<string, array<string, list<string>>>
     */
    private const TRANSITIONS = [
        'etablissement' => [
            'actif' => ['suspendu'],
            'suspendu' => ['actif'],
            'maintenance' => ['actif'],
            'archive' => [],
        ],
        'utilisateur' => [
            'actif' => ['suspendu', 'desactive'],
            'suspendu' => ['actif', 'desactive'],
            'desactive' => [],
        ],
        // Etendu en tache 2.6 (3.4.16) : archive redevient reversible (restauration ->
        // actif), decede est un fait medical irreversible qui ne peut mener qu'a
        // archive (jamais retour a actif), anonymise est terminal.
        'patient' => [
            'actif' => ['archive', 'decede'],
            'archive' => ['actif', 'anonymise'],
            'decede' => ['archive'],
            'anonymise' => [],
        ],
        'allergie' => [
            'actif' => ['archive'],
            'resolu' => ['archive'],
            'archive' => [],
        ],
        'antecedent' => [
            'actif' => ['archive'],
            'resolu' => ['archive'],
            'sous_surveillance' => ['archive'],
            'critique' => ['archive'],
            'archive' => [],
        ],
        // Statuts strictement cliniques (3.4.10) ; l'archivage (Soft Delete, Administrateur
        // uniquement) est distinct et gere via deleted_at, pas via cette carte de transitions.
        'vaccination' => [
            'planifiee' => ['administree', 'reportee', 'annulee'],
            'reportee' => ['planifiee', 'administree', 'annulee'],
            'administree' => ['incident_vaccinal'],
            'annulee' => [],
            'incident_vaccinal' => [],
        ],
        'document' => [
            'actif' => ['archive'],
            'archive' => [],
        ],
        'contact_urgence' => [
            'actif' => ['archive'],
            'archive' => [],
        ],
        'assurance' => [
            'en_attente_activation' => ['active', 'refusee', 'archivee'],
            'active' => ['suspendue', 'expiree', 'archivee'],
            'suspendue' => ['active', 'archivee'],
            'expiree' => ['archivee'],
            'refusee' => ['archivee'],
            'archivee' => [],
        ],
        'transfert' => [
            'en_attente' => ['accepte', 'refuse', 'annule'],
            'accepte' => [],
            'refuse' => [],
            'annule' => [],
        ],
        // Le renouvellement (3.4.18) ne transitionne pas une carte existante vers un nouvel
        // etat : il cree une nouvelle ligne et desactive l'ancienne (voir CarteService).
        'carte_patient' => [
            'active' => ['suspendue', 'desactivee'],
            'suspendue' => ['active', 'desactivee'],
            'desactivee' => [],
            'expiree' => ['desactivee'],
        ],
        'ressource_planifiable' => [
            'actif' => ['archive'],
            'archive' => ['actif'],
        ],
        // Cablee en tache 3.3 (3.5.6, 3.5.8). Le report (3.5.7) ne transite jamais statut
        // (voir DATABASE_SCHEMA.md table 5) : seules confirmation et annulation passent par
        // ce moteur. reporte/termine n'ont volontairement aucune transition sortante ici -
        // reporte reste une valeur reservee jamais ecrite par le perimetre "de base", et
        // l'annulation d'un rendez-vous deja termine est explicitement interdite (3.5.6).
        // Etendue en tache 3.6 (3.5.13 a 3.5.16, parcours du jour J) : en_attente/confirme
        // peuvent aussi checker-in (arrive), puis arrive -> en_consultation (appel du
        // patient), puis en_consultation -> termine (check-out). Annulation non permise une
        // fois le check-in effectue (non demande par la specification, coherent avec "avant sa
        // realisation effective" deja retenu en 3.3).
        'rendez_vous' => [
            'en_attente' => ['confirme', 'annule', 'arrive'],
            'confirme' => ['annule', 'arrive'],
            'arrive' => ['en_consultation'],
            'en_consultation' => ['termine'],
        ],
        // Cablee en tache 3.8 (3.6.13, RCS-002/RCS-003) : "Enregistrer brouillon" reste en
        // en_cours (aucune transition), la cloture est la seule transition ; cloturee n'a
        // volontairement aucune transition sortante - la correction post-cloture (3.6.15) ne
        // change jamais le statut, elle versionne le contenu (table 84).
        'consultation' => [
            'en_cours' => ['cloturee'],
        ],
        // Cablee en tache 3.9 (3.7.11, ROR-002/ROR-003) : un brouillon se signe ou s'annule ;
        // une ordonnance signee reste annulable (aucune delivrance sans module Pharmacie) ;
        // annulee est terminal - la correction post-signature ne modifie jamais l'originale,
        // elle emet une nouvelle ordonnance liee par ordonnance_origine_id. "expiree" n'est
        // pas un statut stocke (calculee a l'affichage depuis la duree de validite).
        'ordonnance' => [
            'brouillon' => ['signee', 'annulee'],
            'signee' => ['annulee'],
        ],
        // Cablee en tache 3.4 (3.5.9). propose -> en_attente correspond a un refus du patient
        // pour ce creneau precis (il reste inscrit) ; satisfait/expire sont terminaux.
        'liste_attente' => [
            'en_attente' => ['propose', 'expire'],
            'propose' => ['satisfait', 'en_attente', 'expire'],
        ],
        // Module Services + Hospitalisations (22/07/2026). Un LIT n'est plus que disponible/occupe :
        // l'occupation est pilotee par l'admission (disponible -> occupe) et la sortie (occupe ->
        // disponible). Les etats operationnels (nettoyage / hors service) vivent sur la CHAMBRE.
        'lit' => [
            'disponible' => ['occupe'],
            'occupe' => ['disponible'],
        ],
        'chambre' => [
            'active' => ['nettoyage', 'hors_service'],
            'nettoyage' => ['active', 'hors_service'],
            'hors_service' => ['active'],
        ],
        'hospitalisation' => [
            'en_cours' => ['terminee'],
        ],
        'service' => [
            'actif' => ['archive'],
            'archive' => ['actif'],
        ],
        // Module Urgences (14/07/2026, chapitre 3.9-C). La prise en charge peut
        // court-circuiter le triage (cas de reanimation) ; un patient peut sortir avant
        // triage ou avant prise en charge (parti sans soins) ; sorti et hospitalise
        // sont terminaux.
        'passage_urgence' => [
            'en_attente_triage' => ['en_attente', 'en_cours', 'sorti'],
            'en_attente' => ['en_cours', 'sorti'],
            'en_cours' => ['sorti', 'hospitalise'],
            'sorti' => [],
            'hospitalise' => [],
        ],
        // Module Traitements (14/07/2026, chapitre 3.9-D). Les transitions automatiques
        // (en_attente -> en_cours a la date de debut, en_cours -> a_renouveler a la date
        // de fin depassee, a_renouveler -> expire apres 14 jours) sont appliquees
        // paresseusement par TraitementService et respectent cette carte.
        'traitement' => [
            'en_attente' => ['en_cours', 'arrete'],
            'en_cours' => ['suspendu', 'a_renouveler', 'termine', 'arrete'],
            'suspendu' => ['en_cours', 'termine', 'arrete'],
            'a_renouveler' => ['en_cours', 'termine', 'arrete', 'expire'],
            'termine' => [],
            'arrete' => [],
            'expire' => [],
        ],
    ];

    public static function peutTransitionner(string $typeEntite, string $statutActuel, string $statutCible): bool
    {
        return in_array($statutCible, self::TRANSITIONS[$typeEntite][$statutActuel] ?? [], true);
    }

    /**
     * @return list<string> les statuts cibles atteignables depuis le statut actuel, pour
     * construire des actions d'interface sans dupliquer la carte de transitions dans les vues.
     */
    public static function transitionsPossibles(string $typeEntite, string $statutActuel): array
    {
        return self::TRANSITIONS[$typeEntite][$statutActuel] ?? [];
    }

    /**
     * @throws TransitionInvalideException si la transition n'est pas autorisee
     */
    public static function verifierTransition(string $typeEntite, string $statutActuel, string $statutCible): void
    {
        if ($statutActuel === $statutCible) {
            throw new TransitionInvalideException(
                "Transition inutile : {$typeEntite} est deja au statut {$statutCible}."
            );
        }

        if (!self::peutTransitionner($typeEntite, $statutActuel, $statutCible)) {
            throw new TransitionInvalideException(
                "Transition invalide : {$typeEntite} ne peut pas passer de {$statutActuel} a {$statutCible}."
            );
        }
    }
}
