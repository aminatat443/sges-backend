<?php

declare(strict_types=1);

namespace App\Services;

use App\Models\ListeAttente;
use App\Models\RessourcePlanifiable;
use InvalidArgumentException;

/**
 * Liste d'attente (3.5.9, tache 3.4). Perimetre "de base" documente dans
 * DATABASE_SCHEMA.md table 35 : la detection automatique de creneaux liberes, la
 * proposition et le delai de reponse automatiques restent hors perimetre (aucune
 * infrastructure de planification de taches dans ce projet) - seules les actions
 * manuelles du personnel (proposer/satisfaire/refuser/expirer) sont implementees.
 */
final class ListeAttenteService
{
    private const PAR_PAGE = 20;
    private const PRIORITES = ['normale', 'urgente'];

    public static function lister(int $page, array $filtres, int $etablissementId, ?int $professionnelRessourceId = null): array
    {
        $page = max(1, $page);
        $resultat = ListeAttente::paginate($page, self::PAR_PAGE, $filtres, $etablissementId, $professionnelRessourceId);

        return [
            'inscriptions' => $resultat['data'],
            'total' => $resultat['total'],
            'page' => $page,
            'parPage' => self::PAR_PAGE,
            'totalPages' => (int) max(1, ceil($resultat['total'] / self::PAR_PAGE)),
        ];
    }

    public static function listerPourPatient(int $patientId): array
    {
        return ListeAttente::listerPourPatient($patientId);
    }

    public static function trouver(int $id): array
    {
        $inscription = ListeAttente::find($id);

        if ($inscription === null) {
            throw new InvalidArgumentException('Inscription introuvable.');
        }

        return $inscription;
    }

    /**
     * @return array<string, string>
     */
    public static function valider(array $donnees, int $patientId, int $etablissementId): array
    {
        $erreurs = [];

        $professionnelId = trim((string) ($donnees['professionnel_ressource_id'] ?? '')) !== ''
            ? (int) $donnees['professionnel_ressource_id']
            : null;

        if ($professionnelId !== null) {
            $professionnel = RessourcePlanifiable::find($professionnelId);

            if (
                $professionnel === null
                || $professionnel['type'] !== 'professionnel'
                || $professionnel['statut'] !== 'actif'
                || (int) $professionnel['etablissement_id'] !== $etablissementId
            ) {
                $erreurs['professionnel_ressource_id'] = 'Professionnel invalide.';
            }
        }

        if (!in_array($donnees['priorite'] ?? '', self::PRIORITES, true)) {
            $erreurs['priorite'] = 'La priorite est obligatoire.';
        }

        if ($erreurs !== []) {
            return $erreurs;
        }

        // 3.5.9, regle obligatoire : "un patient ne peut etre inscrit qu'une seule fois par
        // creneau recherche" - de base, une seule inscription active par patient+professionnel
        // (y compris la valeur "indifferent").
        if (ListeAttente::existeInscriptionActive($patientId, $professionnelId)) {
            $erreurs['professionnel_ressource_id'] = 'Ce patient est deja inscrit en liste d\'attente pour ce professionnel (ou "indifferent").';
        }

        return $erreurs;
    }

    public static function creer(int $patientId, int $etablissementId, array $donnees): int
    {
        $professionnelId = trim((string) ($donnees['professionnel_ressource_id'] ?? '')) !== ''
            ? (int) $donnees['professionnel_ressource_id']
            : null;

        return ListeAttente::create([
            'patient_id' => $patientId,
            'etablissement_id' => $etablissementId,
            'professionnel_ressource_id' => $professionnelId,
            'specialite' => trim($donnees['specialite'] ?? '') !== '' ? trim($donnees['specialite']) : null,
            'priorite' => $donnees['priorite'],
            'date_inscription' => date('Y-m-d'),
            'statut' => 'en_attente',
        ]);
    }

    public static function peutProposer(array $inscription): bool
    {
        return $inscription['statut'] === 'en_attente';
    }

    public static function peutExpirer(array $inscription): bool
    {
        return in_array($inscription['statut'], ['en_attente', 'propose'], true);
    }

    public static function peutSatisfaire(array $inscription): bool
    {
        return $inscription['statut'] === 'propose';
    }

    public static function peutRefuser(array $inscription): bool
    {
        return $inscription['statut'] === 'propose';
    }

    /**
     * @throws TransitionInvalideException
     */
    public static function proposer(int $id): void
    {
        self::transitionner($id, 'propose');
    }

    /**
     * @throws TransitionInvalideException
     */
    public static function satisfaire(int $id): void
    {
        self::transitionner($id, 'satisfait');
    }

    /**
     * @throws TransitionInvalideException
     */
    public static function refuser(int $id): void
    {
        self::transitionner($id, 'en_attente');
    }

    /**
     * @throws TransitionInvalideException
     */
    public static function expirer(int $id): void
    {
        self::transitionner($id, 'expire');
    }

    /**
     * @throws TransitionInvalideException
     */
    private static function transitionner(int $id, string $statutCible): void
    {
        $inscription = self::trouver($id);
        WorkflowEngine::verifierTransition('liste_attente', $inscription['statut'], $statutCible);
        ListeAttente::updateStatut($id, $statutCible);
    }
}
